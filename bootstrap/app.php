<?php

use App\Http\Middleware\EnsureInstalled;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RecordLastSeen;
use App\Http\Middleware\RedirectToHttps;
use App\Http\Middleware\RunAutomation;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // Everything lives under one folder of ryanlucas.co.uk (APP_PREFIX, "mohit").
        using: function () {
            $prefix = config('app.prefix');

            Route::middleware('web')->prefix($prefix)->group(base_path('routes/web.php'));

            Route::middleware(['web', 'auth', RecordLastSeen::class, RunAutomation::class])
                ->prefix(trim($prefix.'/admin', '/'))
                ->group(function () {
                    Route::name('admin.')->group(base_path('routes/admin.php'));
                    require base_path('routes/settings.php');   // account pages from the starter kit
                });

            // On a laptop the site starts at "/": send that to the folder.
            if ($prefix !== '') {
                Route::redirect('/', '/'.$prefix);
            }
        },
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Plain random codes and choices, read by the page's script or the statistics address.
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state', 'tyr_consent', 'tyr_vid', 'tyr_sid', 'tyr_staff']);

        $middleware->web(prepend: [RedirectToHttps::class, EnsureInstalled::class, SecurityHeaders::class], append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            // Only the first 20 files go in the Link header: listing all of them made it longer
            // than the live server accepts (about 8,000 characters), which gave a 500 error.
            // The page itself still preloads every file.
            AddLinkHeadersForPreloadedAssets::using(20),
        ]);

        // Stripe signs its webhook calls instead of sending a CSRF token.
        $middleware->validateCsrfTokens(except: ['*/stripe/webhook']);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Friendly error pages in the site's own style (the full details stay in the log).
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();

            if ($status === 419) {
                return Inertia::flash('toast', ['type' => 'error', 'message' => 'That page had been open for a while, so nothing was saved. Please try again.'])->back();
            }

            if (app()->hasDebugModeEnabled() || $request->expectsJson() || ! in_array($status, [403, 404, 429, 500, 503], true)) {
                return $response;
            }

            return Inertia::render('Error', ['status' => $status])
                ->toResponse($request)
                ->setStatusCode($status);
        });
    })->create();
