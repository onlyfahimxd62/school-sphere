<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Saas\DashboardController as SaasDashboard;
use App\Http\Controllers\Tenant\DashboardController as TenantDashboard;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| The web group is split in two:
|
|  1. The "central" group runs on the marketing domain and the super-admin
|     surface. It uses the `central` middleware which forces tenant
|     resolution into central mode.
|
|  2. The default group runs on tenant subdomains and resolves a tenant
|     from the host. Routes register inside this group can assume a tenant
|     is always available.
|
*/

// Public landing page (works on both central and tenant hosts).
Route::get('/', function () {
    return view('public.home');
})->name('home');

// Authentication endpoints.
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    Route::get('/forgot-password', [PasswordController::class, 'showRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'reset'])->name('password.update');
});

Route::get('/2fa', [TwoFactorController::class, 'challenge'])->name('2fa.challenge');
Route::post('/2fa', [TwoFactorController::class, 'verify'])->name('2fa.verify');

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Super-admin surface (central host).
Route::prefix('saas')
    ->middleware(['auth', 'tenant:central'])
    ->name('saas.')
    ->group(function () {
        Route::get('/dashboard', SaasDashboard::class)->name('dashboard');

        Route::view('/tenants', 'saas.tenants.index')->middleware('perm:tenants.view')->name('tenants.index');
        Route::view('/plans', 'saas.plans.index')->middleware('perm:plans.view')->name('plans.index');
        Route::view('/subscriptions', 'saas.subscriptions.index')->middleware('perm:subscriptions.view')->name('subscriptions.index');
        Route::view('/invoices', 'saas.invoices.index')->middleware('perm:saas_invoices.view')->name('invoices.index');
        Route::view('/support', 'saas.support.index')->middleware('perm:saas_support.view')->name('support.index');
        Route::view('/leads', 'saas.leads.index')->middleware('perm:saas_leads.view')->name('leads.index');
    });

// Payment gateway browser-facing return URLs (signed, no auth required —
// users are mid-redirect from the gateway hosted page).
Route::prefix('pay')->name('payments.')->group(function () {
    Route::get('/bkash/callback', fn () => redirect()->route('login'))->name('bkash.callback');
    Route::get('/sslcommerz/success', fn () => redirect()->route('login'))->name('sslcommerz.success');
    Route::post('/sslcommerz/success', fn () => redirect()->route('login'));
    Route::post('/sslcommerz/fail', fn () => redirect()->route('login'))->name('sslcommerz.fail');
    Route::post('/sslcommerz/cancel', fn () => redirect()->route('login'))->name('sslcommerz.cancel');
    Route::get('/stripe/success', fn () => redirect()->route('login'))->name('stripe.success');
    Route::get('/stripe/cancel', fn () => redirect()->route('login'))->name('stripe.cancel');
});

// Tenant surface — every authenticated user lands here.
Route::middleware(['auth', 'verified', 'tenant'])
    ->name('tenant.')
    ->group(function () {
        Route::get('/dashboard', TenantDashboard::class)->name('dashboard');

        require __DIR__ . '/tenant.php';
    });
