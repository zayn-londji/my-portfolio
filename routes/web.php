<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MemberAreaController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'home'])->name('home');

Route::get('/etudes-de-cas', [SiteController::class, 'caseStudies'])->name('case-studies.index');
Route::get('/etudes-de-cas/{caseStudy}', [SiteController::class, 'showCaseStudy'])->name('case-studies.show');

Route::get('/services', [SiteController::class, 'services'])->name('services');

Route::get('/formations', [SiteController::class, 'courses'])->name('courses.index');
Route::get('/formations/{course}', [SiteController::class, 'showCourse'])->name('courses.show');

Route::get('/blog', [SiteController::class, 'blog'])->name('blog.index');
Route::get('/blog/{post}', [SiteController::class, 'showPost'])->name('blog.show');

Route::get('/a-propos', [SiteController::class, 'about'])->name('about');
Route::get('/contact', [SiteController::class, 'contact'])->name('contact');

// Authentification Membres
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/connexion', [AuthController::class, 'login'])->name('login.store');

    Route::get('/inscription', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/inscription', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/deconnexion', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Espace Membre & LMS
Route::middleware('auth')->prefix('mon-espace')->name('member.')->group(function () {
    Route::get('/', [MemberAreaController::class, 'dashboard'])->name('dashboard');
    Route::get('/profil', [MemberAreaController::class, 'profile'])->name('profile');
    Route::put('/profil', [MemberAreaController::class, 'updateProfile'])->name('profile.update');
    Route::post('/formations/{course}/rejoindre', [MemberAreaController::class, 'enrollFree'])->name('courses.enroll-free');
    Route::get('/formations/{course}', [MemberAreaController::class, 'learn'])->name('courses.learn');
    Route::get('/formations/{course}/supports/{resourceIndex}', [MemberAreaController::class, 'downloadCourseResource'])
        ->whereNumber('resourceIndex')
        ->name('courses.resources.download');
    Route::get('/formations/{course}/lecons/{lesson}/supports/{resourceIndex}', [MemberAreaController::class, 'downloadLessonResource'])
        ->whereNumber('resourceIndex')
        ->name('courses.lessons.resources.download');
});
