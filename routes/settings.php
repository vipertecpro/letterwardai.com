<?php

use App\Http\Controllers\Settings\BillingSettingsController;
use App\Http\Controllers\Settings\CompanySettingsController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::redirect('settings', '/app/settings/company')->name('settings.index');

Route::get('settings/company', [CompanySettingsController::class, 'edit'])->name('settings.company.edit');
Route::patch('settings/company', [CompanySettingsController::class, 'update'])->name('settings.company.update');
Route::get('settings/billing', [BillingSettingsController::class, 'edit'])->name('settings.billing.edit');
Route::post('settings/billing/portal', [BillingSettingsController::class, 'portal'])
    ->middleware('throttle:billing-checkout')
    ->name('settings.billing.portal');
Route::get('settings/profile', [ProfileController::class, 'edit'])->name('settings.profile.edit');
Route::patch('settings/profile', [ProfileController::class, 'update'])->name('settings.profile.update');
Route::get('settings/delete-account', [ProfileController::class, 'deleteAccount'])->name('settings.profile.delete-account');
Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('settings.profile.destroy');

Route::get('settings/security', [SecurityController::class, 'edit'])
    ->middleware(RequirePassword::class)
    ->name('settings.security.edit');

Route::put('settings/password', [SecurityController::class, 'update'])
    ->middleware('throttle:6,1')
    ->name('settings.password.update');

Route::redirect('settings/appearance', '/app/settings/company');
