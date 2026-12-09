<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\CalendarController;
use App\Http\Controllers\Admin\ChargeController;
use App\Http\Controllers\Admin\ComplianceController;
use App\Http\Controllers\Admin\ContactController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\Admin\EnquiryController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\GuideController;
use App\Http\Controllers\Admin\IssueController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\MoneyController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PaymentRequestController;
use App\Http\Controllers\Admin\PhotoController;
use App\Http\Controllers\Admin\PropertyController;
use App\Http\Controllers\Admin\ReadingController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\SampleDataController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TaskController;
use App\Http\Controllers\Admin\TenancyController;
use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ViewingController;
use Illuminate\Support\Facades\Route;

/*
| Admin pages, under /{APP_PREFIX}/admin, named "admin.*". Everyone signed in has
| a role; what each role may do is in database/seeders/RolesSeeder.php.
*/

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('search', SearchController::class)->name('search');
Route::put('reading', [ReadingController::class, 'update'])->name('reading.update');
Route::get('guide', [GuideController::class, 'index'])->name('guide');
Route::get('guide/{topic}', [GuideController::class, 'show'])->name('guide.show');
Route::get('agent-guide', [GuideController::class, 'agents'])->name('agent-guide');
Route::get('agent-guide/{topic}', [GuideController::class, 'agent'])->name('agent-guide.show');

// Messages from tenants, with their short versions.
Route::middleware('can:manage messages')->group(function () {
    Route::resource('messages', MessageController::class)->except('edit');
    Route::post('messages/{message}/summarise', [MessageController::class, 'summarise'])->name('messages.summarise');
    Route::post('messages/{message}/issue', [MessageController::class, 'makeIssue'])->name('messages.issue');

    Route::resource('enquiries', EnquiryController::class)->only(['index', 'show', 'update', 'destroy']);
    Route::resource('viewings', ViewingController::class)->only(['index', 'store', 'update', 'destroy']);
});

// Repairs and complaints.
Route::middleware('can:manage repairs')->group(function () {
    Route::resource('issues', IssueController::class)->except('edit');
    Route::post('issues/{issue}/updates', [IssueController::class, 'addUpdate'])->name('issues.updates.store');
    Route::post('issues/{issue}/photos', [IssueController::class, 'addPhotos'])->name('issues.photos.store');
});

// Homes, rooms, photos and certificates.
Route::middleware('can:manage properties')->group(function () {
    Route::resource('properties', PropertyController::class)->except('show');
    Route::post('properties/{property}/calendar-sync', [PropertyController::class, 'syncCalendar'])->name('properties.calendar-sync');
    Route::post('properties/{property}/rooms', [RoomController::class, 'store'])->name('rooms.store');
    Route::put('rooms/{room}', [RoomController::class, 'update'])->name('rooms.update');
    Route::delete('rooms/{room}', [RoomController::class, 'destroy'])->name('rooms.destroy');
    Route::post('photos', [PhotoController::class, 'store'])->name('photos.store');
    Route::put('photos/order', [PhotoController::class, 'reorder'])->name('photos.reorder');
    Route::put('photos/{photo}', [PhotoController::class, 'update'])->name('photos.update');
    Route::delete('photos/{photo}', [PhotoController::class, 'destroy'])->name('photos.destroy');
    Route::get('compliance', [ComplianceController::class, 'index'])->name('compliance.index');
    Route::put('compliance/{property}/{type}', [ComplianceController::class, 'update'])->name('compliance.update');
});

// Tenants and tenancies.
Route::middleware('can:manage tenants')->group(function () {
    Route::resource('tenants', TenantController::class);
    Route::resource('tenancies', TenancyController::class)->except('index');
    Route::post('tenancies/{tenancy}/portal-link', [TenancyController::class, 'portalLink'])->name('tenancies.portal-link');
    Route::get('tenancies/{tenancy}/statement', [TenancyController::class, 'statement'])->name('tenancies.statement');
});

// Money: rent in, costs out, exports for the accountant.
Route::middleware('can:view analytics')->group(function () {
    Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('analytics/statistics.csv', [AnalyticsController::class, 'csv'])->name('analytics.csv');
    Route::get('analytics/report.pdf', [AnalyticsController::class, 'pdf'])->name('analytics.pdf');
});
Route::get('money', [MoneyController::class, 'index'])->middleware('can:view money')->name('money.index');
Route::get('money/export', [MoneyController::class, 'export'])->middleware('can:view money')->name('money.export');
Route::middleware('can:manage money')->group(function () {
    Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::delete('payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
    Route::post('charges', [ChargeController::class, 'store'])->name('charges.store');
    Route::delete('charges/{charge}', [ChargeController::class, 'destroy'])->name('charges.destroy');
    Route::resource('expenses', ExpenseController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('payment-requests', [PaymentRequestController::class, 'store'])->name('payment-requests.store');
    Route::delete('payment-requests/{paymentRequest}', [PaymentRequestController::class, 'destroy'])->name('payment-requests.destroy');
});

// Calendar and short stays.
Route::get('calendar', [CalendarController::class, 'index'])->name('calendar');
Route::get('calendar/events', [CalendarController::class, 'events'])->name('calendar.events');
Route::post('calendar/private-link', [CalendarController::class, 'privateLink'])->name('calendar.private-link');
Route::middleware('can:manage bookings')->group(function () {
    Route::resource('bookings', BookingController::class)->except('show');
});

// Contacts, documents and jobs.
Route::resource('contacts', ContactController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('can:manage repairs');
Route::middleware('can:manage documents')->group(function () {
    Route::resource('documents', DocumentController::class)->only(['index', 'store', 'show', 'destroy']);
});
Route::resource('tasks', TaskController::class)->only(['index', 'store', 'update', 'destroy']);

// Owner only.
Route::middleware('can:manage settings')->group(function () {
    Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('settings/run-now', [SettingsController::class, 'runNow'])->name('settings.run-now');
    Route::post('settings/location-database', [SettingsController::class, 'geoip'])->middleware('throttle:3,10')->name('settings.geoip');
    Route::delete('sample-data', [SampleDataController::class, 'destroy'])->name('sample-data.destroy');
    Route::post('sample-data/refresh', [SampleDataController::class, 'refresh'])->name('sample-data.refresh');
});
Route::middleware('can:manage users')->group(function () {
    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
});
