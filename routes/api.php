<?php

use App\Http\Controllers\Api\PostApiController;
use App\Http\Controllers\CheckoutController;
use Illuminate\Support\Facades\Route;

// Webhook Fapshi (vérifié serveur-à-serveur via GET /payment-status/{transId})
Route::post('/webhooks/fapshi', [CheckoutController::class, 'handleFapshiWebhook'])
    ->name('webhooks.fapshi');

Route::prefix('v1')->middleware(['auth:sanctum', 'can:publish-posts'])->group(function () {
    Route::get('/posts', [PostApiController::class, 'index']);
    Route::post('/posts', [PostApiController::class, 'store']);
    Route::get('/posts/{post}', [PostApiController::class, 'show']);
    Route::match(['put', 'patch'], '/posts/{post}', [PostApiController::class, 'update']);
    Route::delete('/posts/{post}', [PostApiController::class, 'destroy']);
});
