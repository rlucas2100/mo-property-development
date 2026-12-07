<?php

namespace App\Providers;

use App\Models\Area;
use App\Models\Booking;
use App\Models\Charge;
use App\Models\ComplianceItem;
use App\Models\Contact;
use App\Models\ConversionEvent;
use App\Models\Document;
use App\Models\Enquiry;
use App\Models\Expense;
use App\Models\Issue;
use App\Models\Message;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Viewing;
use App\Services\Analytics\Consent;
use App\Services\Analytics\ConversionRecorder;
use App\Services\Analytics\Dashboard;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAccess();
        $this->configureRateLimiting();
        $this->configureAnalytics();
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(app()->isProduction());

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Short names in the database instead of class names (photos, documents, jobs, activity).
        Relation::morphMap([
            'area' => Area::class,
            'booking' => Booking::class,
            'compliance_item' => ComplianceItem::class,
            'contact' => Contact::class,
            'document' => Document::class,
            'enquiry' => Enquiry::class,
            'expense' => Expense::class,
            'issue' => Issue::class,
            'message' => Message::class,
            'payment' => Payment::class,
            'property' => Property::class,
            'room' => Room::class,
            'tenancy' => Tenancy::class,
            'tenant' => Tenant::class,
            'user' => User::class,
            'viewing' => Viewing::class,
        ]);

        // Long and not known to be leaked beats short with symbols: a few random
        // words are easier to remember and type (NCSC's "three random words").
        Password::defaults(fn (): Password => app()->isProduction()
            ? Password::min(12)->uncompromised()
            : Password::min(8));
    }

    protected function configureAccess(): void
    {
        // The owner role can do everything; other roles get what RolesSeeder gives them.
        Gate::before(fn (User $user) => $user->hasRole('owner') ? true : null);
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('enquiries', fn (Request $request) => [
            Limit::perMinute(5)->by('enquiry-minute|'.$request->ip()),
            Limit::perDay(30)->by('enquiry-day|'.$request->ip()),
        ]);

        RateLimiter::for('portal', fn (Request $request) => Limit::perMinute(30)->by('portal|'.$request->ip()));

        // Statistics: plenty for a real visitor. The address is only used, scrambled, to count.
        RateLimiter::for('analytics', fn (Request $request) => Limit::perMinute(120)->by('analytics|'.hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'))));
    }

    protected function configureAnalytics(): void
    {
        // Enquiries, viewings, tenancies and bookings feed the "enquiry to tenancy" figures.
        ConversionRecorder::listen();

        // Any change to the figures clears the stored dashboard.
        foreach ([Payment::class, Charge::class, Expense::class, Issue::class, Tenancy::class, Booking::class, Enquiry::class, Viewing::class, Property::class, Room::class, ConversionEvent::class] as $model) {
            $model::saved(fn () => Dashboard::flush());
            $model::deleted(fn () => Dashboard::flush());
        }
        $this->app->terminating(fn () => Dashboard::flushPending());
        Queue::after(fn () => Dashboard::flushPending());
        Queue::failing(fn () => Dashboard::flushPending());

        // Anyone who signs in is staff: leave their visits out of the statistics from now on,
        // even after they sign out.
        Event::listen(Login::class, function () {
            try {
                Cookie::queue(Consent::make(request(), (string) config('analytics.cookies.staff'), '1', 60 * 24 * 365));
            } catch (Throwable) {
                // Never stand in the way of signing in.
            }
        });
    }
}
