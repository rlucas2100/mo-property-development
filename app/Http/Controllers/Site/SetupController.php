<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\User;
use App\Support\Installer;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolesSeeder;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * The first visit after uploading: make the first owner account, and optionally
 * add the starter homes and the sample data. Shuts itself for good once any
 * account exists. On the live site it asks for SETUP_CODE from the .env file,
 * so nobody else can get there first.
 */
class SetupController extends Controller
{
    public function show(): Response|RedirectResponse|HttpResponse
    {
        if (Installer::hasUsers()) {
            return to_route('login');
        }

        return Inertia::render('Setup', [
            'needsCode' => $this->needsCode(),
            'codeMissing' => app()->isProduction() && blank(config('site.setup_code')),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ])->withViewData('noindex', true);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_if(Installer::hasUsers(), 404);

        $data = $request->validate([
            'code' => [$this->needsCode() ? 'required' : 'nullable', 'string'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'content' => ['boolean'],
            'sample' => ['boolean'],
        ]);

        if (app()->isProduction() && blank(config('site.setup_code'))) {
            throw ValidationException::withMessages(['code' => 'Add a SETUP_CODE line to the .env file on the server first.']);
        }
        if ($this->needsCode() && ! hash_equals((string) config('site.setup_code'), (string) $data['code'])) {
            throw ValidationException::withMessages(['code' => 'That code doesn\'t match SETUP_CODE in the .env file.']);
        }

        (new RolesSeeder)->run();   // safe to repeat; makes sure the roles exist before the first owner
        $user = User::query()->create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->assignRole('owner');
        $user->forceFill(['email_verified_at' => now()])->save();

        Auth::login($user);
        $request->session()->regenerate();

        if ($data['content'] ?? false) {
            (new ContentSeeder)->run();
        }
        if ($data['sample'] ?? false) {
            @set_time_limit(300);
            (new ContentSeeder)->run();
            (new SampleDataSeeder)->run();
        }

        Activity::log('setup', 'Site set up by '.$user->name);
        $this->toast('Welcome, '.$user->firstName().'. The site is ready.');

        return to_route('admin.dashboard');
    }

    private function needsCode(): bool
    {
        return app()->isProduction() || filled(config('site.setup_code'));
    }
}
