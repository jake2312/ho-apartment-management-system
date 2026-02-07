<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\LeaseController;
use App\Http\Controllers\Api\MaintenanceCommentController;
use App\Http\Controllers\Api\MaintenanceRequestController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\TenantController;
use App\Http\Controllers\Api\UnitController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::apiResource('tenants', TenantController::class);
    Route::apiResource('units', UnitController::class);
    Route::apiResource('leases', LeaseController::class);
    Route::post('/leases/{lease}/move-out', [LeaseController::class, 'moveOut']);

    Route::apiResource('invoices', InvoiceController::class);
    Route::post('/invoices/generate-monthly', [InvoiceController::class, 'generateMonthly']);
    Route::post('/invoices/{invoice}/mark-paid', [InvoiceController::class, 'markPaid']);

    Route::apiResource('payments', PaymentController::class)->only(['index', 'store', 'destroy']);

    Route::apiResource('maintenance-requests', MaintenanceRequestController::class)
        ->parameters(['maintenance-requests' => 'maintenanceRequest']);
    Route::get('/maintenance-requests/{maintenanceRequest}/comments', [MaintenanceCommentController::class, 'index']);
    Route::post('/maintenance-requests/{maintenanceRequest}/comments', [MaintenanceCommentController::class, 'store']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead']);
    Route::post('/notifications/{notificationId}/mark-read', [NotificationController::class, 'markRead']);
    Route::get('/notifications/alert-logs/list', [NotificationController::class, 'alertLogs']);
});
