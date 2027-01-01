<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CvPublicShareController;
use App\Http\Controllers\CvStudioController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\MemberAreaController;
use App\Http\Controllers\ProposalPublicController;
use App\Http\Middleware\EnsureCvStudioAccess;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

// SEO technique (dynamique)
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('seo.llms');
Route::get('/site.webmanifest', [SeoController::class, 'manifest'])->name('seo.manifest');
Route::get('/indexnow-{key}.txt', [SeoController::class, 'indexNowKey'])
    ->where('key', '[A-Za-z0-9\-]{8,128}')
    ->name('seo.indexnow');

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
Route::get('/politique-de-confidentialite', [SiteController::class, 'legalPage'])->defaults('page', 'confidentialite')->name('legal.privacy');
Route::redirect('/confidentialite', '/politique-de-confidentialite', 301)->name('legal.privacy.legacy');
Route::get('/cookies', [SiteController::class, 'legalPage'])->defaults('page', 'cookies')->name('legal.cookies');
Route::get('/mentions-legales', [SiteController::class, 'legalPage'])->defaults('page', 'mentions-legales')->name('legal.notices');
Route::get('/conditions-utilisation', [SiteController::class, 'legalPage'])->defaults('page', 'conditions-utilisation')->name('legal.terms');

// Tunnel de commande & Paiements (PayPal Business + Fapshi Mobile Money)
Route::prefix('commander')->name('checkout.')->group(function () {
    Route::get('/{type}/{slug}', [CheckoutController::class, 'show'])
        ->whereIn('type', ['course', 'post'])
        ->name('show');
    Route::post('/paypal/creer', [CheckoutController::class, 'createPayPal'])
        ->middleware('throttle:15,1')
        ->name('paypal.create');
    Route::get('/paypal/retour', [CheckoutController::class, 'handlePayPalReturn'])->name('paypal.return');
    Route::get('/paypal/annulation', [CheckoutController::class, 'handlePayPalCancel'])->name('paypal.cancel');

    Route::post('/fapshi/creer', [CheckoutController::class, 'createFapshi'])
        ->middleware('throttle:15,1')
        ->name('fapshi.create');
    Route::get('/fapshi/retour', [CheckoutController::class, 'handleFapshiReturn'])->name('fapshi.return');
});

// Authentification Membres
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/connexion', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.store');

    Route::get('/inscription', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/inscription', [AuthController::class, 'register'])
        ->middleware('throttle:10,1')
        ->name('register.store');

    Route::get('/mot-de-passe-oublie', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [AuthController::class, 'sendResetLink'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('/reinitialiser-mot-de-passe/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reinitialiser-mot-de-passe', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:6,1')
        ->name('password.update');
});

// Google OAuth (connexion / inscription invité OU liaison de compte membre connecté)
Route::prefix('auth/google')->name('auth.google.')->group(function () {
    Route::get('/redirect', [GoogleAuthController::class, 'redirect'])
        ->middleware('throttle:20,1')
        ->name('redirect');
    Route::get('/callback', [GoogleAuthController::class, 'callback'])->name('callback');
});

// Vérification d’adresse email
Route::middleware('auth')->group(function () {
    Route::get('/verifier-email', [AuthController::class, 'showVerificationNotice'])->name('verification.notice');
    Route::get('/verifier-email/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/verifier-email/renvoyer', [AuthController::class, 'resendVerificationEmail'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::post('/deconnexion', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Espace Membre & LMS
Route::middleware('auth')->prefix('mon-espace')->name('member.')->group(function () {
    Route::get('/', [MemberAreaController::class, 'dashboard'])->name('dashboard');
    Route::get('/profil', [MemberAreaController::class, 'profile'])->name('profile');
    Route::put('/profil', [MemberAreaController::class, 'updateProfile'])->name('profile.update');
    Route::delete('/profil/google', [GoogleAuthController::class, 'unlink'])->name('profile.google.unlink');
    Route::get('/formations/{course}', [MemberAreaController::class, 'learn'])->name('courses.learn');

    Route::middleware('verified')->group(function () {
        Route::post('/formations/{course}/rejoindre', [MemberAreaController::class, 'enrollFree'])->name('courses.enroll-free');
        Route::get('/formations/{course}/supports/{resourceIndex}', [MemberAreaController::class, 'downloadCourseResource'])
            ->whereNumber('resourceIndex')
            ->name('courses.resources.download');
        Route::get('/formations/{course}/lecons/{lesson}/supports/{resourceIndex}', [MemberAreaController::class, 'downloadLessonResource'])
            ->whereNumber('resourceIndex')
            ->name('courses.lessons.resources.download');
    });
});

// CV Studio Privé (Admins + Membres explicitement autorisés, strictement noindex)
Route::middleware(['auth', EnsureCvStudioAccess::class])->group(function () {
    Route::get('/mon-espace/cv', [CvStudioController::class, 'index'])->name('cv.index');
    Route::post('/mon-espace/cv', [CvStudioController::class, 'store'])->name('cv.store');
    Route::post('/mon-espace/cv/importer', [CvStudioController::class, 'import'])->name('cv.import');
    Route::post('/mon-espace/cv/{resume}/dupliquer', [CvStudioController::class, 'duplicate'])->name('cv.duplicate');
    Route::delete('/mon-espace/cv/{resume}', [CvStudioController::class, 'destroy'])->name('cv.destroy');

    Route::get('/cv-studio/{resume}', [CvStudioController::class, 'studio'])->name('cv.studio');
    Route::get('/cv-studio/{resume}/photo', [CvStudioController::class, 'photo'])->name('cv.photo');
    Route::get('/cv-studio/{resume}/imprimer', [CvStudioController::class, 'print'])->name('cv.print');
    Route::get('/cv-studio/{resume}/export/pdf', [CvStudioController::class, 'exportPdf'])->name('cv.export.pdf');
    Route::get('/cv-studio/{resume}/export/docx', [CvStudioController::class, 'exportDocx'])->name('cv.export.docx');
    Route::get('/cv-studio/{resume}/export/json', [CvStudioController::class, 'exportJson'])->name('cv.export.json');
    Route::get('/cv-studio/{resume}/export/txt', [CvStudioController::class, 'exportTxt'])->name('cv.export.txt');
    Route::get('/cv-studio/{resume}/lettre/{letter}/pdf', [CvStudioController::class, 'exportCoverLetterPdf'])->name('cv.letter.pdf');
    Route::get('/cv-studio/{resume}/lettre/{letter}/pack-pdf', [CvStudioController::class, 'exportPackPdf'])->name('cv.letter.pack-pdf');
});

// Liens privés de partage CV (strictement noindex, token secret, mot de passe & expiration optionnels)
Route::prefix('cv/partage')->name('cv.share.')->group(function () {
    Route::get('/{token}', [CvPublicShareController::class, 'show'])->name('show');
    Route::post('/{token}/deverrouiller', [CvPublicShareController::class, 'unlock'])
        ->middleware('throttle:10,1')
        ->name('unlock');
    Route::get('/{token}/apercu.pdf', [CvPublicShareController::class, 'previewPdf'])->name('preview-pdf');
    Route::get('/{token}/pdf', [CvPublicShareController::class, 'pdf'])->name('pdf');
    Route::get('/{token}/pack-pdf', [CvPublicShareController::class, 'packPdf'])->name('pack-pdf');
    Route::get('/{token}/lettre-pdf', [CvPublicShareController::class, 'letterPdf'])->name('letter-pdf');
    Route::get('/{token}/photo', [CvPublicShareController::class, 'photo'])->name('photo');
    Route::get('/{token}/aller', [CvPublicShareController::class, 'go'])->name('go');
});

// Propositions Stratégiques Clients (strictement privées & noindex, lien direct sans code par défaut)
Route::prefix('proposition')
    ->name('proposals.')
    ->middleware(\App\Http\Middleware\NoIndexProposalResponses::class)
    ->group(function () {
        Route::get('/{slug}', [ProposalPublicController::class, 'show'])->name('show');
        Route::post('/{slug}/deverrouiller', [ProposalPublicController::class, 'unlock'])
            ->middleware('throttle:10,1')
            ->name('unlock');
        Route::get('/{slug}/whatsapp', [ProposalPublicController::class, 'whatsapp'])->name('whatsapp');
        Route::get('/{slug}/pdf', [ProposalPublicController::class, 'pdf'])
            ->middleware('throttle:20,1')
            ->name('pdf');
        Route::get('/{slug}/etude/{caseStudy}', [ProposalPublicController::class, 'caseStudy'])->name('case-study');
        Route::get('/{slug}/reserver', [ProposalPublicController::class, 'booking'])->name('booking');
    });
