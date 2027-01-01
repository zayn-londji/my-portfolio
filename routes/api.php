<?php

use App\Http\Controllers\Api\CspReportController;
use App\Http\Controllers\Api\PostApiController;
use App\Http\Controllers\CheckoutController;
use Illuminate\Support\Facades\Route;

Route::post('/csp-report', CspReportController::class)
    ->middleware('throttle:30,1')
    ->name('csp.report');

// Webhook Fapshi (vérifié serveur-à-serveur via GET /payment-status/{transId})
Route::post('/webhooks/fapshi', [CheckoutController::class, 'handleFapshiWebhook'])
    ->middleware('throttle:60,1')
    ->name('webhooks.fapshi');

Route::prefix('v1')->middleware(['auth:sanctum', 'can:publish-posts', 'throttle:60,1'])->group(function () {
    Route::get('/posts', [PostApiController::class, 'index']);
    Route::post('/posts', [PostApiController::class, 'store']);
    Route::get('/posts/{post}', [PostApiController::class, 'show']);
    Route::match(['put', 'patch'], '/posts/{post}', [PostApiController::class, 'update']);
    Route::delete('/posts/{post}', [PostApiController::class, 'destroy']);
});
