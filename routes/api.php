<?php

use App\Http\Controllers\Api\CaseStudyApiController;
use App\Http\Controllers\Api\CourseApiController;
use App\Http\Controllers\Api\CourseLessonApiController;
use App\Http\Controllers\Api\CspReportController;
use App\Http\Controllers\Api\MediaApiController;
use App\Http\Controllers\Api\PostApiController;
use App\Http\Controllers\Api\ProposalApiController;
use App\Http\Controllers\Api\ProposalLibraryApiController;
use App\Http\Controllers\CheckoutController;
use Illuminate\Support\Facades\Route;

Route::post('/csp-report', CspReportController::class)
    ->middleware('throttle:30,1')
    ->name('csp.report');

// Webhook Fapshi (vérifié serveur-à-serveur via GET /payment-status/{transId})
Route::post('/webhooks/fapshi', [CheckoutController::class, 'handleFapshiWebhook'])
    ->middleware('throttle:60,1')
    ->name('webhooks.fapshi');

Route::prefix('v1')->middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    // Articles (Blog)
    Route::get('/posts', [PostApiController::class, 'index'])->middleware('can:api-posts-read');
    Route::post('/posts', [PostApiController::class, 'store'])->middleware('can:api-posts-write');
    Route::get('/posts/{post}', [PostApiController::class, 'show'])->middleware('can:api-posts-read');
    Route::match(['put', 'patch'], '/posts/{post}', [PostApiController::class, 'update'])->middleware('can:api-posts-write');
    Route::delete('/posts/{post}', [PostApiController::class, 'destroy'])->middleware('can:api-posts-delete');

    // Réalisations (Études de cas)
    Route::get('/case-studies', [CaseStudyApiController::class, 'index'])->middleware('can:api-content-read');
    Route::post('/case-studies', [CaseStudyApiController::class, 'store'])->middleware('can:api-content-write');
    Route::get('/case-studies/{caseStudy}', [CaseStudyApiController::class, 'show'])->middleware('can:api-content-read');
    Route::match(['put', 'patch'], '/case-studies/{caseStudy}', [CaseStudyApiController::class, 'update'])->middleware('can:api-content-write');
    Route::delete('/case-studies/{caseStudy}', [CaseStudyApiController::class, 'destroy'])->middleware('can:api-content-delete');

    // Formations & Leçons
    Route::get('/courses', [CourseApiController::class, 'index'])->middleware('can:api-content-read');
    Route::post('/courses', [CourseApiController::class, 'store'])->middleware('can:api-content-write');
    Route::get('/courses/{course}', [CourseApiController::class, 'show'])->middleware('can:api-content-read');
    Route::match(['put', 'patch'], '/courses/{course}', [CourseApiController::class, 'update'])->middleware('can:api-content-write');
    Route::delete('/courses/{course}', [CourseApiController::class, 'destroy'])->middleware('can:api-content-delete');

    Route::get('/courses/{course}/lessons', [CourseLessonApiController::class, 'index'])->middleware('can:api-content-read');
    Route::post('/courses/{course}/lessons', [CourseLessonApiController::class, 'store'])->middleware('can:api-content-write');
    Route::post('/courses/{course}/lessons/reorder', [CourseLessonApiController::class, 'reorder'])->middleware('can:api-content-write');
    Route::scopeBindings()->group(function () {
        Route::get('/courses/{course}/lessons/{lesson}', [CourseLessonApiController::class, 'show'])->middleware('can:api-content-read');
        Route::match(['put', 'patch'], '/courses/{course}/lessons/{lesson}', [CourseLessonApiController::class, 'update'])->middleware('can:api-content-write');
        Route::delete('/courses/{course}/lessons/{lesson}', [CourseLessonApiController::class, 'destroy'])->middleware('can:api-content-delete');
    });

    // Médiathèque
    Route::get('/media', [MediaApiController::class, 'index'])->middleware('can:api-media-read');
    Route::post('/media', [MediaApiController::class, 'store'])->middleware(['can:api-media-upload', 'throttle:30,1']);
    Route::delete('/media/{mediaId}', [MediaApiController::class, 'destroy'])->middleware('can:api-media-delete');

    // Propositions clients (Studio de propositions)
    Route::get('/proposal-templates', [ProposalLibraryApiController::class, 'templates'])->middleware('can:api-content-read');
    Route::get('/proposal-bricks', [ProposalLibraryApiController::class, 'bricks'])->middleware('can:api-content-read');
    Route::get('/proposal-proofs', [ProposalLibraryApiController::class, 'proofs'])->middleware('can:api-content-read');

    Route::get('/proposals', [ProposalApiController::class, 'index'])->middleware('can:api-content-read');
    Route::post('/proposals', [ProposalApiController::class, 'store'])->middleware('can:api-content-write');
    Route::get('/proposals/{proposal}', [ProposalApiController::class, 'show'])->middleware('can:api-content-read');
    Route::match(['put', 'patch'], '/proposals/{proposal}', [ProposalApiController::class, 'update'])->middleware('can:api-content-write');
    Route::post('/proposals/{proposal}/duplicate', [ProposalApiController::class, 'duplicate'])->middleware('can:api-content-write');
    Route::delete('/proposals/{proposal}', [ProposalApiController::class, 'destroy'])->middleware('can:api-content-delete');
});
