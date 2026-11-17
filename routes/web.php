<?php

use App\Http\Controllers\Web\AppController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/app');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AppController::class, 'loginPage'])->name('login');
    Route::post('/login', [AppController::class, 'login'])->middleware('throttle:5,1');
});
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/app', [AppController::class, 'index'])->name('app');
    Route::get('/shipments/{shipment}/report.pdf', \App\Http\Controllers\Web\ShipmentReportController::class)
        ->whereNumber('shipment')->middleware('throttle:20,1')->name('shipments.report');
    Route::post('/logout', [AppController::class, 'logout'])->name('logout');
});
