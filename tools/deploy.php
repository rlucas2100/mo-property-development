<?php

/*
|--------------------------------------------------------------------------
| Make the live copy of the site, and list what to upload
|--------------------------------------------------------------------------
|
|   php tools/deploy.php             build, stage, and list what to upload
|   php tools/deploy.php --uploaded  run after uploading: remembers what is on
|                                    the server, so next time only changes are listed
|
| The live server (IONOS shared hosting) has no command line, so everything is
| prepared here, in .deploy/ (left out of git):
|
|   stage/mohit-app/     The app. It goes NEXT TO mysite/ on the server, not
|                        inside it, so nobody can download the code or settings.
|   stage/mysite/mohit/  The public files, served at www.ryanlucas.co.uk/mohit.
|   production.env       The live settings, made once with new secret codes.
|                        Add the database details, then upload it as
|                        mohit-app/.env (first time only).
|   upload.txt           The sftp lines for this upload.
|
| Nothing here connects to the server: Ryan uploads with sftp himself.
*/

declare(strict_types=1);

const APP_FOLDER = 'mohit-app';        // next to mysite/ on the server
const WEB_FOLDER = 'mysite/mohit';     // www.ryanlucas.co.uk/mohit
const SITE = 'https://www.ryanlucas.co.uk/mohit';

$root = dirname(__DIR__);
$deploy = $root.'/.deploy';
$stage = $deploy.'/stage';
$app = $stage.'/'.APP_FOLDER;
$web = $stage.'/'.WEB_FOLDER;
$uploadedFile = $deploy.'/uploaded.json';
$productionEnv = $deploy.'/production.env';

$args = array_slice($argv, 1);

if (array_intersect($args, ['-h', '--help'])) {
    echo "php tools/deploy.php             build, stage, and list what to upload\n";
    echo "php tools/deploy.php --uploaded  run after uploading, so next time only changes are listed\n";
    exit(0);
}

if (in_array('--uploaded', $args, true)) {
    is_dir($stage) || fail('Nothing has been staged yet. Run php tools/deploy.php first.');
    file_put_contents($uploadedFile, json_encode(['uploaded_at' => date('c'), 'files' => hashes($stage)], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    say('Noted. Next time, only the files that have changed will be listed.');
    exit(0);
}

/* ---------------------------------------------------------------------- */
step('1. Checking');

PHP_VERSION_ID >= 80300 || fail('PHP 8.3 or newer is needed.');
is_file($root.'/.env') || fail('There is no .env file. Copy .env.example to .env first.');
is_file($root.'/.env.production.example') || fail('.env.production.example is missing.');

$local = envFile($root.'/.env');

// The page links are built from the routes, so the build must see the /mohit prefix.
if (trim($local['APP_PREFIX'] ?? '', '/') !== 'mohit') {
    fail('The local .env must have APP_PREFIX=mohit while building, because the links in the pages are made from it.');
}

// Without the local database the route step of the build takes about 3 minutes.
if (($local['DB_CONNECTION'] ?? '') === 'mysql') {
    try {
        new PDO(
            sprintf('mysql:host=%s;port=%s', $local['DB_HOST'] ?? '127.0.0.1', $local['DB_PORT'] ?? '3306'),
            $local['DB_USERNAME'] ?? 'root',
            $local['DB_PASSWORD'] ?? '',
            [PDO::ATTR_TIMEOUT => 2],
        );
    } catch (Throwable) {
        say("  The local MySQL isn't running, so the build will take about 3 minutes.");
        say('  Starting MySQL from Laragon first makes it take a few seconds.');
    }
}

/* ---------------------------------------------------------------------- */
step('2. Building the pages and styles');

run('npm run build', $root);
is_file($root.'/public/build/manifest.json') || fail("The build didn't make public/build/manifest.json.");

/* ---------------------------------------------------------------------- */
step('3. Copying the app to .deploy/stage/'.APP_FOLDER);

// Keep last time's PHP packages if composer.lock hasn't changed: unpacking them takes minutes.
$keptVendor = $deploy.'/vendor-kept';
removeFolder($keptVendor);
if (is_dir("{$app}/vendor") && is_file("{$app}/composer.lock") && sha1_file("{$app}/composer.lock") === sha1_file("{$root}/composer.lock")) {
    rename("{$app}/vendor", $keptVendor) || fail("Couldn't set aside the packages from last time.");
}

removeFolder($stage);

foreach (['app', 'config', 'database/migrations', 'database/seeders', 'resources/views', 'routes'] as $folder) {
    copyTree("{$root}/{$folder}", "{$app}/{$folder}");
}

// The local bootstrap/cache lists the developer-only packages: the server makes its own.
copyTree("{$root}/bootstrap", "{$app}/bootstrap", fn (string $path, bool $isFolder) => ! $isFolder && preg_match('#^cache/.+\.php$#', $path) === 1);

// Storage: only the empty folders (each keeps its .gitignore). No local logs, sessions or uploads.
copyTree("{$root}/storage", "{$app}/storage", fn (string $path, bool $isFolder) => $isFolder
    ? in_array(explode('/', $path)[0], ['inertia-devtools', 'pail'], true)
    : basename($path) !== '.gitignore');

foreach (['artisan', 'composer.json', 'composer.lock'] as $file) {
    copy("{$root}/{$file}", "{$app}/{$file}") || fail("Couldn't copy {$file}.");
}

// A second lock: if a hosting setting ever points a web address at this folder, Apache refuses.
file_put_contents("{$app}/.htaccess", <<<'HTACCESS'
    # The app's code and settings. Nothing in this folder is for the web.
    <IfModule mod_authz_core.c>
        Require all denied
    </IfModule>
    <IfModule !mod_authz_core.c>
        Order allow,deny
        Deny from all
    </IfModule>

    HTACCESS);

/* ---------------------------------------------------------------------- */
step('4. Adding the PHP packages (without the developer tools)');

if (is_dir($keptVendor)) {
    rename($keptVendor, "{$app}/vendor") || fail("Couldn't put back the packages from last time.");
}
run('composer install --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts', $app);

// Start the live copy once with throwaway settings, to catch anything that needs a developer tool.
run('"'.PHP_BINARY.'" artisan about --only=environment', $app, [
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
    'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
    'APP_PREFIX' => '',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'CACHE_STORE' => 'array',
    'SESSION_DRIVER' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'LOG_CHANNEL' => 'stderr',
]);

// The check made cache files: the server makes its own on the first visit.
foreach ([...glob("{$app}/bootstrap/cache/*.php") ?: [], ...glob("{$app}/storage/framework/views/*.php") ?: [], ...glob("{$app}/storage/logs/*.log") ?: []] as $made) {
    unlink($made);
}

/* ---------------------------------------------------------------------- */
step('5. Copying the public files to .deploy/stage/'.WEB_FOLDER);

copyTree("{$root}/public", $web, fn (string $path) => in_array($path, ['index.php', 'hot', 'fonts-manifest.dev.json'], true)
    || $path === 'storage' || str_starts_with($path, 'storage/'));

// The front door, pointing at the app next to mysite/.
file_put_contents("{$web}/index.php", <<<'PHP'
    <?php

    /*
    | The live site's front door (made by tools/deploy.php). The app itself is in
    | mohit-app/, next to mysite/, where the web can't reach it.
    */

    use Illuminate\Foundation\Application;
    use Illuminate\Http\Request;

    define('LARAVEL_START', microtime(true));

    $appPath = dirname(__DIR__, 2).'/mohit-app';

    if (file_exists($maintenance = $appPath.'/storage/framework/maintenance.php')) {
        require $maintenance;
    }

    require $appPath.'/vendor/autoload.php';

    /** @var Application $app */
    $app = require_once $appPath.'/bootstrap/app.php';
    $app->usePublicPath(__DIR__);

    $app->handleRequest(Request::capture());

    PHP);

// IONOS hosts many sites per server, so Apache's idea of the web root isn't the real folder.
// Rewrite rules in a sub-folder must then be told their address, or every page but the
// home page gives "not found".
$base = rtrim((string) parse_url(SITE, PHP_URL_PATH), '/').'/';
$rules = preg_replace('/^([ \t]*)RewriteEngine On[ \t]*\r?$/m', '$0'."\n".'${1}RewriteBase '.$base, (string) file_get_contents("{$web}/.htaccess"), 1, $found);
(is_string($rules) && $found === 1) || fail('public/.htaccess has no "RewriteEngine On" line to add the RewriteBase after.');
file_put_contents("{$web}/.htaccess", $rules);

// The built files have a fingerprint in their names, so browsers can keep them for a year.
file_put_contents("{$web}/build/assets/.htaccess", <<<'HTACCESS'
    <IfModule mod_headers.c>
        Header set Cache-Control "public, max-age=31536000, immutable"
    </IfModule>

    HTACCESS);

/* ---------------------------------------------------------------------- */
step('6. Live settings');

$firstSettings = ! is_file($productionEnv);
if ($firstSettings) {
    $settings = (string) file_get_contents($root.'/.env.production.example');
    $fresh = [
        'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
        'SETUP_CODE' => setupCode(),
        'CRON_TOKEN' => bin2hex(random_bytes(20)),
    ];
    foreach ($fresh as $key => $value) {
        $settings = (string) preg_replace("/^{$key}=.*$/m", "{$key}={$value}", $settings, 1);
    }
    file_put_contents($productionEnv, '# Made by tools/deploy.php on '.date('j F Y').'. Keep this file private.'."\n".$settings);
    say('  Made .deploy/production.env with a new app key, setup code and cron code.');
}

$production = envFile($productionEnv);
$blank = array_values(array_filter(['DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'], fn (string $key) => ($production[$key] ?? '') === ''));
if ($blank !== []) {
    say('  Still to fill in, in .deploy/production.env: '.implode(', ', $blank).' (from the IONOS panel, Hosting > Databases).');
}
$notInLive = array_values(array_diff(array_keys(envFile($root.'/.env.example')), array_keys($production)));
if ($notInLive !== []) {
    say('  New settings in .env.example that production.env doesn\'t have yet: '.implode(', ', $notInLive));
}

/* ---------------------------------------------------------------------- */
step('7. What to upload');

$now = hashes($stage);
$before = is_file($uploadedFile) ? (json_decode((string) file_get_contents($uploadedFile), true)['files'] ?? null) : null;

$lines = ['lcd '.str_replace('\\', '/', $stage)];
$notes = [];

if (! is_array($before)) {
    // sftp's "put -r" only copies into a folder that already exists on the server.
    $lines[] = '-mkdir '.APP_FOLDER;
    $lines[] = 'put -r '.APP_FOLDER;
    $lines[] = '-mkdir '.WEB_FOLDER;
    $lines[] = 'put -r '.WEB_FOLDER.' '.dirname(WEB_FOLDER).'/';
    if ($blank === []) {
        $lines[] = 'put ../production.env '.APP_FOLDER.'/.env';
    } else {
        $notes[] = 'Fill in the database details in .deploy/production.env, then also run: put ../production.env '.APP_FOLDER.'/.env';
    }
    $notes[] = 'This is the first upload: the PHP packages are about 15,000 small files, so allow 15 to 30 minutes.';
    $notes[] = 'If it stops part-way, type the same put line again with -a added (put -ar ...): it carries on where it stopped.';
} else {
    $changed = array_keys(array_filter($now, fn (string $hash, string $path) => ($before[$path] ?? null) !== $hash, ARRAY_FILTER_USE_BOTH));
    $gone = array_values(array_diff(array_keys($before), array_keys($now)));

    // Folders where much has changed go up whole.
    foreach ([APP_FOLDER.'/vendor', WEB_FOLDER.'/build'] as $folder) {
        $inside = array_values(array_filter($changed, fn (string $path) => str_starts_with($path, $folder.'/')));
        if (count($inside) > 25) {
            $lines[] = 'put -r '.$folder.' '.dirname($folder).'/';
            $changed = array_values(array_diff($changed, $inside));
        }
    }

    // New folders first, parents before children.
    $existing = [];
    foreach (array_keys($before) as $path) {
        for ($folder = dirname($path); $folder !== '.'; $folder = dirname($folder)) {
            $existing[$folder] = true;
        }
    }
    $newFolders = [];
    foreach ($changed as $path) {
        for ($folder = dirname($path); $folder !== '.' && ! isset($existing[$folder]); $folder = dirname($folder)) {
            $newFolders[$folder] = true;
        }
    }
    $newFolders = array_keys($newFolders);
    sort($newFolders);
    foreach ($newFolders as $folder) {
        $lines[] = '-mkdir '.$folder;
    }

    // Database updates go up last: the next visit runs them, and they may use the new code.
    usort($changed, fn (string $a, string $b) => str_starts_with($a, APP_FOLDER.'/database/migrations/') <=> str_starts_with($b, APP_FOLDER.'/database/migrations/'));
    foreach ($changed as $path) {
        $lines[] = 'put '.$path.' '.dirname($path).'/';
    }

    // Files that are no longer part of the site. Old built files and packages do no harm.
    foreach ($gone as $path) {
        if (! str_starts_with($path, WEB_FOLDER.'/build/') && ! str_starts_with($path, APP_FOLDER.'/vendor/')) {
            $lines[] = '-rm '.$path;
        }
    }

    if (count($lines) === 1) {
        say('  Nothing has changed since the last upload.');
        exit(0);
    }
}

// The server rebuilds its package list on the next visit (needed after package changes).
$lines[] = '-rm '.APP_FOLDER.'/bootstrap/cache/packages.php';
$lines[] = '-rm '.APP_FOLDER.'/bootstrap/cache/services.php';
$lines[] = 'bye';

file_put_contents($deploy.'/upload.txt', implode("\n", $lines)."\n");

say('');
say('  In a terminal, run "sftp mysite", type the password, then paste these lines');
say('  (they are also in .deploy/upload.txt):');
say('');
foreach (array_slice($lines, 0, 40) as $line) {
    say('    '.$line);
}
if (count($lines) > 40) {
    say('    ... and '.(count($lines) - 40).' more lines in .deploy/upload.txt');
}
say('');
foreach ($notes as $note) {
    say('  '.$note);
}
say('  When the upload has finished, run: php tools/deploy.php --uploaded');

if (! is_array($before)) {
    say('');
    say('  After the first upload:');
    say('   1. Open '.SITE.'/setup, enter SETUP_CODE from .deploy/production.env, and make the first account.');
    say('   2. At a free cron service (for example cron-job.org), add '.SITE.'/cron/<CRON_TOKEN from production.env>');
    say('      to run every 15 minutes. It adds rent, sends reminders and texts, and deletes old enquiries.');
}

/* ====================================================================== */

function say(string $text): void
{
    echo $text, PHP_EOL;
}

function step(string $title): void
{
    echo PHP_EOL, $title, PHP_EOL;
}

function fail(string $text): never
{
    fwrite(STDERR, PHP_EOL.'Stopped: '.$text.PHP_EOL);
    exit(1);
}

/** Run a command, showing its output. Stops everything if it fails. */
function run(string $command, string $cwd, array $env = []): void
{
    say('  > '.$command);
    $process = proc_open($command, [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipes, $cwd, $env === [] ? null : array_merge(getenv(), $env));
    is_resource($process) || fail("Couldn't start: {$command}");
    $code = proc_close($process);
    $code === 0 || fail("This step didn't work (exit code {$code}): {$command}");
}

/** @return array<string, string> the KEY=value lines of an env file */
function envFile(string $path): array
{
    $values = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (preg_match('/^\s*([A-Z0-9_]+)\s*=\s*(.*?)\s*$/', $line, $m) === 1) {
            $values[$m[1]] = trim($m[2], '"\'');
        }
    }

    return $values;
}

/** Copy a folder. $skip gets each path (relative, with forward slashes) and whether it is a folder. */
function copyTree(string $from, string $to, ?callable $skip = null): void
{
    is_dir($from) || fail("Missing folder: {$from}");
    is_dir($to) || mkdir($to, 0775, true);

    $items = new RecursiveIteratorIterator(
        new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS),
            fn (SplFileInfo $item) => $skip === null || ! $skip(relativePath($from, $item->getPathname()), $item->isDir()),
        ),
        RecursiveIteratorIterator::SELF_FIRST,
    );

    foreach ($items as $item) {
        $target = $to.'/'.relativePath($from, $item->getPathname());
        if ($item->isDir()) {
            is_dir($target) || mkdir($target, 0775, true);
        } else {
            copy($item->getPathname(), $target) || fail('Couldn\'t copy '.$item->getPathname());
        }
    }
}

/** Delete a folder inside .deploy/, and nothing outside it. */
function removeFolder(string $folder): void
{
    preg_match('#/\.deploy/[^/]+$#', str_replace('\\', '/', $folder)) === 1 || fail("Refusing to delete {$folder}");
    if (! is_dir($folder)) {
        return;
    }

    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($items as $item) {
        $item->isDir() && ! $item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($folder);
}

/** @return array<string, string> each file's path (relative, forward slashes) and fingerprint */
function hashes(string $folder): array
{
    $hashes = [];
    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS));
    foreach ($items as $item) {
        if ($item->isFile()) {
            $hashes[relativePath($folder, $item->getPathname())] = (string) sha1_file($item->getPathname());
        }
    }
    ksort($hashes);

    return $hashes;
}

function relativePath(string $base, string $path): string
{
    return str_replace('\\', '/', substr($path, strlen(rtrim($base, '/\\')) + 1));
}

/** Easy to read and type: no 0/O or 1/I/L. Like K7QM-R4XT-9WHN. */
function setupCode(): string
{
    $letters = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < 12; $i++) {
        $code .= ($i > 0 && $i % 4 === 0 ? '-' : '').$letters[random_int(0, strlen($letters) - 1)];
    }

    return $code;
}
