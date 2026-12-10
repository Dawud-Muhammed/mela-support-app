<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Middleware\AddNoIndexHeaders;
use Illuminate\Support\Facades\Route;

$staffLoginPath = config('portal.staff_login_path', 'union/access');

Route::middleware(['guest', AddNoIndexHeaders::class])->group(function () use ($staffLoginPath) {
    Route::get($staffLoginPath, [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post($staffLoginPath, [AuthenticatedSessionController::class, 'store']);

    Route::get('union/forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('union/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('union/reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('union/reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

Route::middleware(['auth', AddNoIndexHeaders::class])->group(function () {
    Route::get('union/confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('union/confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
