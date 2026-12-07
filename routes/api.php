<?php

use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\DelaySettingsController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\WorkspaceController;
use App\Http\Controllers\Api\FacilityMapController;
use App\Http\Controllers\Api\SessionController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\ShipmentExceptionController;
use App\Http\Controllers\Api\AssistantController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [SessionController::class, 'register'])->middleware('throttle:5,1');
Route::post('/login', [SessionController::class, 'login'])->middleware('throttle:5,1');
Route::post('/logout', [SessionController::class, 'logout'])->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
    Route::get('/user', [SessionController::class, 'user']);
    Route::post('/assistant/chat', [AssistantController::class, 'chat'])->middleware('throttle:8,1');
    Route::get('/workspace/summary', [WorkspaceController::class, 'summary']);
    Route::get('/workspace/insights', [WorkspaceController::class, 'insights']);
    Route::get('/workspace/operations', [WorkspaceController::class, 'operations']);
    Route::get('/map/facilities', [FacilityMapController::class, 'index'])->middleware('throttle:5,1');
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read'])->whereNumber('notification');
    Route::apiResource('carriers', CarrierController::class);
    Route::apiResource('locations', LocationController::class);
    Route::get('/shipments', [ShipmentController::class, 'index']);
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->whereNumber('shipment');
    Route::get('/shipments/{shipment}/tracking', [ShipmentController::class, 'tracking'])->whereNumber('shipment');
    Route::get('/shipments/{shipment}/map', [ShipmentController::class, 'map'])->whereNumber('shipment');
    Route::get('/shipments/{shipment}/weather', [ShipmentController::class, 'weather'])->whereNumber('shipment')->middleware('throttle:30,1');
    Route::get('/shipments/{shipment}/route-conditions', [ShipmentController::class, 'routeConditions'])->whereNumber('shipment')->middleware('throttle:20,1');
    Route::get('/shipments/{shipment}/exceptions', [ShipmentController::class, 'exceptions'])->whereNumber('shipment');
    Route::get('/exceptions/{exception}', [ShipmentExceptionController::class, 'show'])->whereNumber('exception');

    Route::middleware('role:ADMINISTRATOR,LOGISTICS_OPERATOR')->group(function (): void {
        Route::get('/delay-settings', [DelaySettingsController::class, 'show']);
        Route::put('/shipments/{shipment}/carrier-route', [ShipmentController::class, 'saveCarrierRoute'])->whereNumber('shipment');
        Route::post('/shipments', [ShipmentController::class, 'store']);
        Route::patch('/shipments/{shipment}', [ShipmentController::class, 'update'])->whereNumber('shipment');
        Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])->whereNumber('shipment');
        Route::post('/shipments/{shipment}/status', [ShipmentController::class, 'transitionStatus'])->whereNumber('shipment');
        Route::post('/shipments/{shipment}/tracking', [ShipmentController::class, 'storeTrackingEvent'])->whereNumber('shipment');
        Route::post('/shipments/{shipment}/exceptions', [ShipmentController::class, 'storeException'])->whereNumber('shipment');
        Route::get('/exceptions', [ShipmentExceptionController::class, 'index']);
        Route::patch('/exceptions/{exception}', [ShipmentExceptionController::class, 'update'])->whereNumber('exception');
    });
    Route::put('/delay-settings', [DelaySettingsController::class, 'update'])->middleware('role:ADMINISTRATOR');
    Route::middleware('role:ADMINISTRATOR')->group(function () {
        Route::get('/workspace/users', [WorkspaceController::class, 'users']);
        Route::post('/workspace/users', [WorkspaceController::class, 'saveUser']);
        Route::patch('/workspace/users/{user}', [WorkspaceController::class, 'saveUser'])->whereNumber('user');
        Route::get('/workspace/audits', [WorkspaceController::class, 'audits']);
        Route::get('/workspace/audits/{audit}', [WorkspaceController::class, 'auditDetail'])->whereNumber('audit');
    });
});
