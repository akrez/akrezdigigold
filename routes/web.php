<?php

use App\Http\Controllers\DivarController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ShellController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/divar', [DivarController::class, 'index'])->name('divar.index');
Route::get('/divar/{id}', [DivarController::class, 'show'])->name('divar.show');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::controller(ShellController::class)->prefix(config('app.shell_prefix'))->name('shell.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
    });
});
