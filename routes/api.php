<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentLinkController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\WithdrawalController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
*/

Route::middleware('throttle:auth')->group(function (): void {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);
});

Route::get('email/verify/{client}/{hash}', [AuthController::class, 'verifyEmail'])
    ->middleware(['signed', 'throttle:auth'])
    ->name('verification.verify');

// Hosted checkout. Scoped by the link slug or by the payment reference issued
// when the payment was created, never by a caller-supplied client id.
Route::middleware('throttle:checkout')->group(function (): void {
    Route::get('payment-links/resolve/{slug}', [CheckoutController::class, 'resolve']);
    Route::get('payment-links/download/{slug}', [CheckoutController::class, 'download']);
    Route::post('payments', [CheckoutController::class, 'store']);
    Route::get('payments/{payment}/status', [CheckoutController::class, 'status']);
    Route::put('payments/{payment}/customer-info', [CheckoutController::class, 'updateCustomerInfo']);
});

Route::post('webhooks/shwary', [WebhookController::class, 'shwary'])
    ->middleware('throttle:webhook')
    ->name('webhooks.shwary');

/*
|--------------------------------------------------------------------------
| Authenticated merchant routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('user', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('onboarding', [AuthController::class, 'onboarding']);
    Route::post('email/resend', [AuthController::class, 'resendVerificationEmail'])->middleware('throttle:auth');
    Route::post('update-password', [AuthController::class, 'updatePassword']);
    Route::get('connection-logs', [AuthController::class, 'connectionLogs']);

    Route::put('profile', [ClientController::class, 'update']);
    Route::post('profile/avatar', [ClientController::class, 'updateAvatar']);
    Route::post('profile/regenerate-key', [ClientController::class, 'regenerateApiKey']);

    Route::get('payments/stats', [PaymentController::class, 'stats']);
    Route::get('payments', [PaymentController::class, 'index']);
    Route::get('payments/{payment}', [PaymentController::class, 'show']);

    Route::get('payment-links/{paymentLink}/transactions', [PaymentLinkController::class, 'transactions']);
    Route::apiResource('payment-links', PaymentLinkController::class);

    Route::get('withdrawals/balance', [WithdrawalController::class, 'balance']);
    Route::apiResource('withdrawals', WithdrawalController::class)->only(['index', 'store']);

    Route::middleware('admin')->prefix('admin')->group(function (): void {
        Route::get('overview', [AdminController::class, 'overview']);
        Route::get('clients', [AdminController::class, 'clients']);
        Route::patch('clients/{client}/status', [AdminController::class, 'updateClientStatus']);
        Route::get('transactions', [AdminController::class, 'transactions']);
        Route::get('system/health', [SystemController::class, 'health']);
    });
});
