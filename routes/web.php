<?php

use App\Http\Controllers\Site\AnalyticsController;
use App\Http\Controllers\Site\AreaController;
use App\Http\Controllers\Site\CalendarFeedController;
use App\Http\Controllers\Site\CookieController;
use App\Http\Controllers\Site\CronController;
use App\Http\Controllers\Site\EnquiryController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\MediaController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\PaymentController;
use App\Http\Controllers\Site\PropertyController;
use App\Http\Controllers\Site\PwaController;
use App\Http\Controllers\Site\RoomController;
use App\Http\Controllers\Site\SetupController;
use App\Http\Controllers\Site\SitemapController;
use App\Http\Controllers\Site\StripeWebhookController;
use App\Http\Controllers\Site\TenantPortalController;
use App\Http\Middleware\CollectAnalytics;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
| The public website, under /{APP_PREFIX}. Admin pages are in routes/admin.php.
*/

Route::get('/', HomeController::class)->name('home');

Route::get('homes', [PropertyController::class, 'index'])->name('properties.index');
Route::get('homes/{property:slug}', [PropertyController::class, 'show'])->name('properties.show');
Route::get('homes/{property:slug}/rooms/{room:slug}', [RoomController::class, 'show'])->scopeBindings()->name('rooms.show');
Route::get('short-stays', [PropertyController::class, 'shortStays'])->name('short-stays');

Route::get('london', [AreaController::class, 'region'])->defaults('region', 'london')->name('london');
Route::get('surrey', [AreaController::class, 'region'])->defaults('region', 'surrey')->name('surrey');
Route::get('areas/{area:slug}', [AreaController::class, 'show'])->name('areas.show');

Route::get('enquire', [EnquiryController::class, 'create'])->name('enquiries.create');
Route::post('enquire', [EnquiryController::class, 'store'])->middleware('throttle:enquiries')->name('enquiries.store');
Route::get('enquire/thank-you', [EnquiryController::class, 'thanks'])->name('enquiries.thanks');

Route::get('tenants', [PageController::class, 'tenants'])->name('tenants.help');
Route::get('landlords', [PageController::class, 'landlords'])->name('landlords');
Route::get('about', [PageController::class, 'about'])->name('about');
Route::get('privacy', [PageController::class, 'privacy'])->name('privacy');
Route::get('accessibility', [PageController::class, 'accessibility'])->name('accessibility');
Route::get('credits', [PageController::class, 'credits'])->name('credits');

// Cookie choices: the banner and the Cookies page save them here.
Route::get('cookies', [PageController::class, 'cookies'])->name('cookies');
Route::post('cookies', [CookieController::class, 'store'])->middleware('throttle:30,1')->name('cookies.store');

// A tenant's private link: report a repair, send a message, see progress. No login.
Route::middleware('throttle:portal')->group(function () {
    Route::get('my-home/{token}', [TenantPortalController::class, 'show'])->name('tenant.portal');
    Route::post('my-home/{token}/repairs', [TenantPortalController::class, 'report'])->name('tenant.portal.report');
    Route::post('my-home/{token}/messages', [TenantPortalController::class, 'message'])->name('tenant.portal.message');
});

// Online payment links (only when Stripe is set up).
Route::get('pay/{paymentRequest:uuid}', [PaymentController::class, 'show'])->name('pay.show');
Route::post('pay/{paymentRequest:uuid}', [PaymentController::class, 'checkout'])->middleware('throttle:10,1')->name('pay.checkout');
Route::get('pay/{paymentRequest:uuid}/done', [PaymentController::class, 'done'])->name('pay.done');

// First visit after uploading: make the first account. Shuts once any account exists.
Route::get('setup', [SetupController::class, 'show'])->name('setup');
Route::post('setup', [SetupController::class, 'store'])->middleware('throttle:6,1')->name('setup.store');

// For machines (photos, calendar apps, Stripe, cron, search engines): no cookies or sessions.
Route::withoutMiddleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class, HandleInertiaRequests::class])
    ->group(function () {
        Route::get('media/photos/{file}', [MediaController::class, 'photo'])->where('file', '[a-z0-9]{26}-\d{2,4}\.(webp|jpg)')->name('media.photo');
        Route::get('calendar/{property:slug}/{token}.ics', [CalendarFeedController::class, 'availability'])->name('calendar.availability');
        Route::get('calendar/private/{token}.ics', [CalendarFeedController::class, 'private'])->name('calendar.private');
        Route::get('manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
        Route::get('my-home/{token}/app.webmanifest', [PwaController::class, 'tenant'])->middleware('throttle:portal')->name('tenant.portal.manifest');
        Route::get('sw.js', [PwaController::class, 'serviceWorker'])->name('pwa.sw');
        Route::get('offline', [PwaController::class, 'offline'])->name('pwa.offline');
        Route::get('sitemap.xml', SitemapController::class)->name('sitemap');
        // Visitor statistics, only from people who said yes to them (checked by CollectAnalytics).
        Route::post('analytics/collect', AnalyticsController::class)->middleware(['throttle:analytics', CollectAnalytics::class])->name('analytics.collect');
        Route::post('stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');
        // Background jobs, for an online cron service to open every 15 minutes.
        Route::get('cron/{token}', CronController::class)->middleware('throttle:30,1')->name('cron');
        Route::get('up', fn () => response()->json(['status' => 'ok']))->name('health');
    });
