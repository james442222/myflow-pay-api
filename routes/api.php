<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentLinkController;
use App\Http\Controllers\WithdrawalController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

use App\Http\Controllers\AuthController;

Route::middleware('throttle:auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::match(['get', 'post'], '/verify-email', [AuthController::class, 'verifyEmail']);
    Route::post('register', [AuthController::class, 'register']);
    Route::post('verify-password', [AuthController::class, 'verifyPassword']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);
});

Route::middleware('throttle:api')->group(function () {
    Route::post('email/resend', [AuthController::class, 'resendEmail']);
    Route::post('update-password', [AuthController::class, 'updatePassword']);
    Route::get('connection-logs/{client}', [AuthController::class, 'getConnectionLogs']);
    
    Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
        return $request->user();
    });

    Route::middleware('auth:sanctum')->post('onboarding', [AuthController::class, 'onboarding']);
    Route::apiResource('clients', ClientController::class);
    Route::post('clients/{client}/update-avatar', [ClientController::class, 'updateAvatar']);
    Route::middleware('auth:sanctum')->post('clients/{client}/regenerate-key', [ClientController::class, 'regenerateApiKey']);

    Route::get('payments/stats', [PaymentController::class, 'stats']);
    
    // SECURITY: Strict rate limiting on payment creation endpoints (10 per minute per IP)
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('payments', [PaymentController::class, 'store']);
        Route::put('payments/{id}/customer-info', [PaymentController::class, 'updateCustomerInfo']);
    });
    Route::apiResource('payments', PaymentController::class)->only(['index', 'show']);

    Route::get('payment-links/resolve/{slug}', [PaymentLinkController::class, 'resolve']);
    Route::get('payment-links/download/{slug}', [PaymentLinkController::class, 'download']);
    Route::get('payment-links/{id}/transactions', [PaymentLinkController::class, 'transactions']);
    Route::apiResource('payment-links', PaymentLinkController::class);

    Route::get('withdrawals/balance', [WithdrawalController::class, 'balance']);
    Route::apiResource('withdrawals', WithdrawalController::class)->only(['index', 'store']);

    // Admin Routes Protected by Sanctum
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('admin/overview', [\App\Http\Controllers\AdminController::class, 'overview']);
        Route::get('admin/clients', [\App\Http\Controllers\AdminController::class, 'clients']);
        Route::get('admin/transactions', [\App\Http\Controllers\AdminController::class, 'transactions']);
        Route::post('admin/clients/{id}/status', [\App\Http\Controllers\AdminController::class, 'toggleClientStatus']);
        
        // System Config
        Route::get('admin/system/config', [\App\Http\Controllers\AdminConfigController::class, 'index']);
        Route::post('admin/system/config/mail', [\App\Http\Controllers\AdminConfigController::class, 'updateMail']);
    });
});

// Webhook endpoint (sans middleware d'auth, car appelé par le fournisseur externe)
// On applique une limite plus large pour les webhooks
Route::middleware('throttle:60,1')->post('webhooks/shwary', [PaymentController::class, 'webhook']);
Route::middleware('throttle:60,1')->post('webhooks/payments', [PaymentController::class, 'webhook']);
