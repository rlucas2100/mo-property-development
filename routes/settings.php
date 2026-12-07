<?php

use App\Http\Controllers\Settings\AlertController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

/*
| Each person's own account pages (from the starter kit), under
| /{APP_PREFIX}/admin/account. Loaded inside the admin group, so already signed in.
*/

Route::get('account', fn () => redirect()->route('profile.edit'))->name('account');

Route::get('account/profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::patch('account/profile', [ProfileController::class, 'update'])->name('profile.update');

Route::get('account/security', [SecurityController::class, 'edit'])
    ->middleware(RequirePassword::class)
    ->name('security.edit');

Route::put('account/password', [SecurityController::class, 'update'])
    ->middleware('throttle:6,1')
    ->name('user-password.update');

Route::inertia('account/appearance', 'settings/Appearance')->name('appearance.edit');

// Text message alerts to this person's mobile.
Route::get('account/alerts', [AlertController::class, 'edit'])->name('alerts.edit');
Route::put('account/alerts', [AlertController::class, 'update'])->name('alerts.update');
Route::post('account/alerts/code', [AlertController::class, 'sendCode'])->middleware('throttle:4,10')->name('alerts.code');
Route::post('account/alerts/confirm', [AlertController::class, 'confirm'])->middleware('throttle:10,10')->name('alerts.confirm');
Route::delete('account/alerts/number', [AlertController::class, 'forget'])->name('alerts.forget');
Route::post('account/alerts/test', [AlertController::class, 'test'])->middleware('throttle:3,10')->name('alerts.test');
