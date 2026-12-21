<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('code', [AuthController::class, 'requestCode'])
        ->middleware('throttle:login-code')
        ->name('code');
    Route::post('verify', [AuthController::class, 'verify'])
        ->middleware('throttle:login-verify')
        ->name('verify');
    Route::middleware('auth:api')->group(function (): void {
        Route::get('me', [AuthController::class, 'me'])
            ->name('me');
        Route::post('refresh', [AuthController::class, 'refresh'])
            ->name('refresh');
        Route::post('logout', [AuthController::class, 'logout'])
            ->name('logout');
    });
});
