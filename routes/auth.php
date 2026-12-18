<?php

use App\Http\Controllers\AccountStatusController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication Routes - SmartCare HMS
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    // Login Routes
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    // Account status check for the sign in page. It sits outside the guest
    // middleware so an open session does not block it, and it never says whether
    // an identifier exists. 60 checks per minute per IP.
    Route::post('account-status', [AccountStatusController::class, 'show'])
        ->middleware('throttle:60,1')
        ->name('account.status');

    // Account status for the pending account created or checked in this
    // browser session. It takes no identifier input, so it cannot be used to
    // look up another account. 60 checks per minute per IP.
    Route::post('account-status/pending', [AccountStatusController::class, 'pending'])
        ->middleware('throttle:60,1')
        ->name('account.status.pending');

    // Forgot Password Routes
    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    // Reset Password Routes (the link is single use and expires in 15 minutes)
    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('password.store');

    // Register Routes
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');
    Route::post('register', [RegisteredUserController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});