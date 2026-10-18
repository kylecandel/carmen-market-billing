<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StallController;
use App\Http\Controllers\TenantAccountController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\TenantPortalController;
use App\Http\Controllers\MarketSectionController;
use App\Http\Controllers\PenaltyController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\OnlinePaymentController;
use App\Models\Billing;

// Public: max 10 login attempts per minute
Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// Everything below requires a valid login token
Route::middleware('auth:sanctum')->group(function () {

    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::post('auth/change-password', [AuthController::class, 'changePassword']);

    // Any logged-in user: where to send GCash/Maya payments
    Route::get('payment-info', [SettingController::class, 'paymentInfo']);

    // Admin only
    Route::middleware('role:Admin')->group(function () {
        Route::apiResource('tenants', TenantController::class)->only(['index', 'show']);

        Route::apiResource('tenant-accounts', TenantAccountController::class)->except(['show']);
        Route::post('tenant-accounts/{id}/deactivate', [TenantAccountController::class, 'deactivate']);
        Route::post('tenant-accounts/{id}/activate', [TenantAccountController::class, 'activate']);

        Route::apiResource('stalls', StallController::class);
        Route::apiResource('sections', MarketSectionController::class)->except(['show']);
        Route::apiResource('billings', BillingController::class)->except(['index', 'show']);

        Route::post('billings/generate-monthly', function () {
            Artisan::call('billings:generate-monthly');
            return response()->json(['message' => trim(Artisan::output())]);
        });

        Route::get('settings', [SettingController::class, 'index']);
        Route::put('settings', [SettingController::class, 'update']);
        Route::apiResource('users', UserController::class)->only(['index', 'store', 'update']);
        Route::post('users/{id}/lock', [UserController::class, 'lock']);
        Route::post('users/{id}/unlock', [UserController::class, 'unlock']);
        Route::post('users/{id}/reset-password', [UserController::class, 'resetPassword']);
    });

    // Admin and Treasurer
        Route::middleware('role:Admin,Treasurer')->group(function () {
        Route::apiResource('billings', BillingController::class)->only(['index', 'show']);
        Route::apiResource('payments', PaymentController::class);
        Route::post('payments/sync-online', [OnlinePaymentController::class, 'syncAll']);
        Route::get('reports/summary', [ReportController::class, 'summary']);
        Route::get('reports', [ReportController::class, 'range']);
        Route::get('penalties', [PenaltyController::class, 'index']);
        Route::get('receipts/{paymentId}', [ReceiptController::class, 'generate']);

        Route::post('billings/check-overdue', function () {
            $count = Billing::markOverdue();
            return response()->json(['message' => "{$count} billing(s) marked as overdue."]);
        });
    });

    // Tenant only: always scoped to the logged-in tenant
        Route::middleware('role:Tenant')->prefix('my')->group(function () {
        Route::get('billings', [TenantPortalController::class, 'billings']);
        Route::get('payments', [TenantPortalController::class, 'payments']);
        Route::post('payments', [TenantPortalController::class, 'submitPayment']);
        Route::get('receipts/{paymentId}', [TenantPortalController::class, 'receipt']);
        Route::post('checkout', [OnlinePaymentController::class, 'start']);
        Route::post('checkout/confirm', [OnlinePaymentController::class, 'confirmMine']);
        Route::get('notifications', [TenantPortalController::class, 'notifications']);
        Route::post('notifications/read', [TenantPortalController::class, 'markNotificationsRead']);
    });
});