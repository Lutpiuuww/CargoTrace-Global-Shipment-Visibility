<?php

use App\Http\Controllers\Web\AppController;
use App\Http\Controllers\Web\BookingController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/app');
Route::middleware('guest')->group(function () {
    Route::view('/register', 'auth.login', ['registering' => true])->name('register');
    Route::post('/register', [AppController::class, 'register'])->middleware('throttle:5,1');
    Route::get('/login', [AppController::class, 'loginPage'])->name('login');
    Route::post('/login', [AppController::class, 'login'])->middleware('throttle:5,1');
});
Route::middleware(['auth', 'active'])->group(function () {
    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('/', [BookingController::class, 'index'])->name('index');
        Route::get('/new', [BookingController::class, 'create'])->name('create');
        Route::post('/quote', [BookingController::class, 'quote'])->middleware('throttle:30,1')->name('quote');
        Route::post('/', [BookingController::class, 'store'])->middleware('throttle:15,1')->name('store');
        Route::get('/tariffs', [BookingController::class, 'tariffs'])->name('tariffs');
        Route::post('/tariffs', [BookingController::class, 'saveTariff'])->middleware('throttle:15,1')->name('tariffs.store');
        Route::post('/tariffs/{rate}/toggle', [BookingController::class, 'toggleTariff'])->whereNumber('rate')->name('tariffs.toggle');
        Route::get('/{order}', [BookingController::class, 'show'])->whereNumber('order')->name('show');
        Route::post('/{order}/pay', [BookingController::class, 'pay'])->whereNumber('order')->middleware('throttle:15,1')->name('pay');
        Route::post('/{order}/fulfill', [BookingController::class, 'fulfill'])->whereNumber('order')->middleware('throttle:15,1')->name('fulfill');
        Route::get('/{order}/invoice.pdf', [BookingController::class, 'invoice'])->whereNumber('order')->middleware('throttle:20,1')->name('invoice');
    });
    Route::get('/app', [AppController::class, 'index'])->name('app');
    Route::get('/shipments/{shipment}/report.pdf', \App\Http\Controllers\Web\ShipmentReportController::class)
        ->whereNumber('shipment')->middleware('throttle:20,1')->name('shipments.report');
    Route::post('/logout', [AppController::class, 'logout'])->name('logout');
});
