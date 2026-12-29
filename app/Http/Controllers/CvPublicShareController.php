<?php

namespace App\Http\Controllers;

use App\Models\CaseStudy;
use App\Models\Resume;
use App\Models\ResumeShareLink;
use App\Services\Cv\CvPdfExportService;
use App\Services\Cv\CvSchemaService;
use App\Services\Cv\CvShareTrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CvPublicShareController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware(\App\Http\Middleware\NoIndexCvShareResponses::class),
            new Middleware(\App\Http\Middleware\ThrottleCvSharePdfRequests::class, only: ['previewPdf', 'pdf', 'packPdf', 'letterPdf']),
        ];
    }

    public function show(
        Request $request,
        string $token,
        CvSchemaService $schema,
        CvShareTrackingService $tracker
    ): Response {
        $resolved = $this->resolveTarget($token);

        if ($resolved['type'] === 'link') {
            /** @var ResumeShareLink $link */
            $link = $resolved['link'];
            $resume = $link->resume;

            if (! $link->isAccessible() || ! $resume) {
                return response(
                    view('cv.share-expired', ['shareLink' => $link])->render(),
                    410,
                    ['X-Robots-Tag' => 'noindex, nofollow, noarchive']
                );
            }

            if ($link->requiresPassword() && ! $this->isLinkUnlocked($request, $link)) {
                return response(
                    view('cv.share-password', ['resume' => $resume, 'token' => $token, 'shareLink' => $link])->render(),
                    200,
                    ['X-Robots-Tag' => 'noindex, nofollow, noarchive']
                );
            }

            $tracker->recordEvent(
                $link,
                $request,
                'cv_opened',
                '/cv/partage/'.$token,
                'CV consulté : '.($resume->title ?: 'CV')
            );

            $featuredCaseStudies = $link->show_portfolio_bridge
                ? CaseStudy::whereNotNull('published_at')
                    ->orderByDesc('is_featured')
                    ->orderBy('sort_order')
                    ->limit(3)
                    ->get()
                : collect();

            $coverLetter = $link->include_cover_letter ? $resume->coverLetters()->first() : null;
            $photoUrl = ($resume->hasValidPhotoPath() && Storage::disk('local')->exists($resume->photo_path))
                ? route('cv.share.photo', ['token' => $token])
                : null;

            return response(
                view('cv.share', [
                    'resume' => $resume,
                    'shareLink' => $link,
                    'coverLetter' => $coverLetter,
                    'featuredCaseStudies' => $featuredCaseStudies,
                    'token' => $token,
                    'basics' => $resume->resolvedBasics(),
                    'sections' => $resume->resolvedSections(),
                    'design' => $resume->resolvedDesign(),
                    'locale' => $resume->locale ?: 'fr',
                    'template' => $resume->template ?: 'timeline-ribbon',
                    'photoUrl' => $photoUrl,
                    'allowDownload' => (bool) $link->allow_download,
                    'schema' => $schema,
                ])->render(),
                200,
                [
                    'Content-Type' => 'text/html; charset=UTF-8',
                    'X-Robots-Tag' => 'noindex, nofollow, noarchive',
                ]
            )->withCookie($tracker->makeCookie($link));
        }

        // Legacy single-link fallback
        /** @var Resume $resume */
        $resume = $resolved['resume'];

        if (filled($resume->share_password_hash) && ! $this->isLegacyUnlocked($request, $resume)) {
            return response(
                view('cv.share-password', ['resume' => $resume, 'token' => $token])->render(),
                200,
                ['X-Robots-Tag' => 'noindex, nofollow, noarchive']
            );
        }

        $sessionKey = 'cv_share_viewed_'.$resume->id;
        if (! $request->session()->has($sessionKey)) {
            $resume->increment('share_views_count');
            $request->session()->put($sessionKey, true);
        }

        $photoUrl = ($resume->hasValidPhotoPath() && Storage::disk('local')->exists($resume->photo_path))
            ? route('cv.share.photo', ['token' => $token])
            : null;

        return response(
            view('cv.share', [
                'resume' => $resume,
                'shareLink' => null,
                'coverLetter' => null,
                'featuredCaseStudies' => collect(),
                'token' => $token,
                'basics' => $resume->resolvedBasics(),
                'sections' => $resume->resolvedSections(),
                'design' => $resume->resolvedDesign(),
                'locale' => $resume->locale ?: 'fr',
                'template' => $resume->template ?: 'timeline-ribbon',
                'photoUrl' => $photoUrl,
                'allowDownload' => (bool) $resume->share_allow_download,
                'schema' => $schema,
            ])->render(),
            200,
            [
                'Content-Type' => 'text/html; charset=UTF-8',
                'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            ]
        );
    }

    public function unlock(Request $request, string $token): RedirectResponse|Response
    {
        $resolved = $this->resolveTarget($token);

        $validated = $request->validate([
            'password' => ['required', 'string', 'max:120'],
        ]);

        if ($resolved['type'] === 'link') {
            /** @var ResumeShareLink $link */
            $link = $resolved['link'];
            if (! $link->isAccessible()) {
                return response(
                    view('cv.share-expired', ['shareLink' => $link])->render(),
                    410,
                    ['X-Robots-Tag' => 'noindex, nofollow, noarchive']
                );
            }

            if (! $link->requiresPassword() || ! Hash::check($validated['password'], $link->password_hash)) {
                return back()->withErrors(['password' => 'Mot de passe incorrect.']);
            }

            $request->session()->put('cv_share_link_unlocked_'.$link->id, true);

            return redirect()->route('cv.share.show', ['token' => $token]);
        }

        /** @var Resume $resume */
        $resume = $resolved['resume'];
        if (! filled($resume->share_password_hash) || ! Hash::check($validated['password'], $resume->share_password_hash)) {
            return back()->withErrors(['password' => 'Mot de passe incorrect.']);
        }

        $request->session()->put('cv_share_unlocked_'.$resume->id, true);

        return redirect()->route('cv.share.show', ['token' => $token]);
    }

    public function previewPdf(
        Request $request,
        string $token,
        CvPdfExportService $pdfService,
        CvShareTrackingService $tracker
    ): Response {
        $resolved = $this->resolveTarget($token);

        if ($resolved['type'] === 'link') {
            /** @var ResumeShareLink $link */
            $link = $resolved['link'];
            $resume = $link->resume;
            if (! $link->isAccessible() || ! $resume) {
                return response(
                    view('cv.share-expired', ['shareLink' => $link])->render(),
                    410,
                    ['X-Robots-Tag' => 'noindex, nofollow, noarchive']
                );
            }
            if ($link->requiresPassword() && ! $this->isLinkUnlocked($request, $link)) {
                abort(403, 'Ce CV est protégé par mot de passe.');
            }

            $bytes = $pdfService->generatePdfBytes($resume);
            abort_if($bytes === null, 503, 'Génération PDF temporairement indisponible.');

            $filename = $pdfService->safeFilename($resume, 'pdf');

            return response($bytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.$filename.'"',
                'Cache-Control' => 'private, max-age=120',
                'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            ])->withCookie($tracker->makeCookie($link));
        }

        /** @var Resume $resume */
        $resume = $resolved['resume'];
        if (filled($resume->share_password_hash) && ! $this->isLegacyUnlocked($request, $resume)) {
            abort(403, 'Ce CV est protégé par mot de passe.');
        }

        $bytes = $pdfService->generatePdfBytes($resume);
        abort_if($bytes === null, 503, 'Génération PDF temporairement indisponible.');

        $filename = $pdfService->safeFilename($resume, 'pdf');

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, max-age=120',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    public function pdf(
        Request $request,
        string $token,
        CvPdfExportService $pdfService,
        CvShareTrackingService $tracker
    ): Response {
        $resolved = $this->resolveTarget($token);

        if ($resolved['type'] === 'link') {
            /** @var ResumeShareLink $link */
            $link = $resolved['link'];
            $resume = $link->resume;
            if (! $link->isAccessible() || ! $resume) {
                return response(view('cv.share-expired', ['shareLink' => $link])->render(), 410, ['X-Robots-Tag' => 'noindex, nofollow, noarchive']);
            }
            if ($link->requiresPassword() && ! $this->isLinkUnlocked($request, $link)) {
                abort(403, 'Ce CV est protégé par mot de passe.');
            }
            if (! $link->allow_download) {
                abort(403, 'Le téléchargement PDF n’est pas autorisé sur ce lien.');
            }

            $bytes = $pdfService->generatePdfBytes($resume);
            abort_if($bytes === null, 503, 'Génération PDF temporairement indisponible.');

            $tracker->recordEvent($link, $request, 'pdf_downloaded', '/cv/partage/'.$token.'/pdf', 'CV PDF téléchargé');
            $filename = $pdfService->safeFilename($resume, 'pdf');

            return response($bytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            ])->withCookie($tracker->makeCookie($link));
        }

        /** @var Resume $resume */
        $resume = $resolved['resume'];
        if (filled($resume->share_password_hash) && ! $this->isLegacyUnlocked($request, $resume)) {
            abort(403, 'Ce CV est protégé par mot de passe.');
        }
        if (! $resume->share_allow_download) {
            abort(403, 'Le téléchargement PDF n’est pas autorisé sur ce lien.');
        }

        $bytes = $pdfService->generatePdfBytes($resume);
        abort_if($bytes === null, 503, 'Génération PDF temporairement indisponible.');

        $resume->increment('share_downloads_count');
        $filename = $pdfService->safeFilename($resume, 'pdf');

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    public function packPdf(
        Request $request,
        string $token,
        CvPdfExportService $pdfService,
        CvShareTrackingService $tracker
    ): Response {
        $link = $tracker->resolveLinkFromToken($token);
        abort_if(! $link || ! $link->resume, 404);

        if (! $link->isAccessible()) {
            return response(view('cv.share-expired', ['shareLink' => $link])->render(), 410, ['X-Robots-Tag' => 'noindex, nofollow, noarchive']);
        }
        if ($link->requiresPassword() && ! $this->isLinkUnlocked($request, $link)) {
            abort(403, 'Ce CV est protégé par mot de passe.');
        }
        abort_unless($link->allow_download && $link->include_cover_letter, 403);

        $letter = $link->resume->coverLetters()->first();
        abort_unless($letter !== null, 404);

        $bytes = $pdfService->generatePackPdfBytes($link->resume, $letter);
        abort_if($bytes === null, 503, 'Génération du Pack PDF temporairement indisponible.');

        $tracker->recordEvent($link, $request, 'pack_downloaded', '/cv/partage/'.$token.'/pack-pdf', 'Pack CV + Lettre téléchargé');
        $filename = $pdfService->safeFilename($link->resume, 'pdf');
        $packFilename = preg_replace('/\.pdf$/i', '-pack-cv-lettre.pdf', $filename) ?: 'pack-cv-lettre.pdf';

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$packFilename.'"',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ])->withCookie($tracker->makeCookie($link));
    }

    public function letterPdf(
        Request $request,
        string $token,
        CvPdfExportService $pdfService,
        CvShareTrackingService $tracker
    ): Response {
        $link = $tracker->resolveLinkFromToken($token);
        abort_if(! $link || ! $link->resume, 404);

        if (! $link->isAccessible()) {
            return response(view('cv.share-expired', ['shareLink' => $link])->render(), 410, ['X-Robots-Tag' => 'noindex, nofollow, noarchive']);
        }
        if ($link->requiresPassword() && ! $this->isLinkUnlocked($request, $link)) {
            abort(403, 'Ce CV est protégé par mot de passe.');
        }
        abort_unless($link->allow_download && $link->include_cover_letter, 403);

        $letter = $link->resume->coverLetters()->first();
        abort_unless($letter !== null, 404);

        $bytes = $pdfService->generateCoverLetterPdfBytes($link->resume, $letter);
        abort_if($bytes === null, 503, 'Génération PDF temporairement indisponible.');

        $tracker->recordEvent($link, $request, 'letter_downloaded', '/cv/partage/'.$token.'/lettre-pdf', 'Lettre PDF téléchargée');

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="lettre-de-motivation.pdf"',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ])->withCookie($tracker->makeCookie($link));
    }

    public function go(
        Request $request,
        string $token,
        CvShareTrackingService $tracker
    ): RedirectResponse {
        $link = $tracker->resolveLinkFromToken($token);
        abort_if(! $link, 404);

        $target = (string) $request->query('target', 'home');
        $slug = trim((string) $request->query('slug', ''));

        $destinationUrl = route('home');
        $destinationPath = '/';
        $destinationTitle = 'Accueil portfolio';

        switch ($target) {
            case 'case-studies':
                $destinationUrl = route('case-studies.index');
                $destinationPath = '/etudes-de-cas';
                $destinationTitle = 'Études de cas';
                break;

            case 'case-study':
                $cs = $slug !== '' ? CaseStudy::where('slug', $slug)->whereNotNull('published_at')->first() : null;
                if ($cs) {
                    $destinationUrl = route('case-studies.show', $cs);
                    $destinationPath = '/etudes-de-cas/'.$cs->slug;
                    $destinationTitle = 'Étude de cas : '.$cs->title;
                } else {
                    $destinationUrl = route('case-studies.index');
                    $destinationPath = '/etudes-de-cas';
                    $destinationTitle = 'Études de cas';
                }
                break;

            case 'services':
                $destinationUrl = route('services');
                $destinationPath = '/services';
                $destinationTitle = 'Services & Offres';
                break;

            case 'about':
                $destinationUrl = route('about');
                $destinationPath = '/a-propos';
                $destinationTitle = 'À propos';
                break;

            case 'blog':
                $destinationUrl = route('blog.index');
                $destinationPath = '/blog';
                $destinationTitle = 'Blog & Articles';
                break;

            case 'contact':
                $destinationUrl = route('contact');
                $destinationPath = '/contact';
                $destinationTitle = 'Page Contact';
                break;

            default:
                $destinationUrl = route('home');
                $destinationPath = '/';
                $destinationTitle = 'Accueil portfolio';
                break;
        }

        if ($link->isAccessible()) {
            $tracker->recordEvent(
                $link,
                $request,
                'cta_clicked',
                $destinationPath,
                $destinationTitle,
                ['target' => $target]
            );
        }

        return redirect()->to($destinationUrl)->withCookie($tracker->makeCookie($link));
    }

    public function photo(Request $request, string $token): StreamedResponse
    {
        $resolved = $this->resolveTarget($token);

        if ($resolved['type'] === 'link') {
            /** @var ResumeShareLink $link */
            $link = $resolved['link'];
            $resume = $link->resume;
            abort_if(! $link->isAccessible() || ! $resume, 410);
            if ($link->requiresPassword() && ! $this->isLinkUnlocked($request, $link)) {
                abort(403);
            }
        } else {
            /** @var Resume $resume */
            $resume = $resolved['resume'];
            if (filled($resume->share_password_hash) && ! $this->isLegacyUnlocked($request, $resume)) {
                abort(403);
            }
        }

        abort_unless($resume->hasValidPhotoPath(), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($resume->photo_path), 404);

        $mime = $disk->mimeType($resume->photo_path) ?: 'image/jpeg';
        abort_unless(str_starts_with($mime, 'image/'), 404);

        return $disk->response($resume->photo_path, null, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=300',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    /**
     * @return array{type: 'link', link: ResumeShareLink}|array{type: 'legacy', resume: Resume}
     */
    private function resolveTarget(string $token): array
    {
        $link = ResumeShareLink::with(['resume', 'user'])
            ->where('token', $token)
            ->first();

        if ($link) {
            return ['type' => 'link', 'link' => $link];
        }

        $resume = Resume::where('share_token', $token)->first();
        abort_if(! $resume || ! $resume->isShareAccessible(), 404);

        return ['type' => 'legacy', 'resume' => $resume];
    }

    private function isLinkUnlocked(Request $request, ResumeShareLink $link): bool
    {
        return (bool) $request->session()->get('cv_share_link_unlocked_'.$link->id, false);
    }

    private function isLegacyUnlocked(Request $request, Resume $resume): bool
    {
        return (bool) $request->session()->get('cv_share_unlocked_'.$resume->id, false);
    }
}
