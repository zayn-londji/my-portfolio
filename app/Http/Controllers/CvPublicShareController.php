<?php

namespace App\Http\Controllers;

use App\Models\Resume;
use App\Services\Cv\CvPdfExportService;
use App\Services\Cv\CvSchemaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CvPublicShareController extends Controller
{
    public function show(Request $request, string $token, CvSchemaService $schema): Response
    {
        $resume = $this->resolveShareResume($token);

        if (filled($resume->share_password_hash) && ! $this->isUnlocked($request, $resume)) {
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

        $basics = $resume->resolvedBasics();
        $sections = $resume->resolvedSections();
        $design = $resume->resolvedDesign();
        $photoUrl = ($resume->hasValidPhotoPath() && Storage::disk('local')->exists($resume->photo_path))
            ? route('cv.share.photo', ['token' => $token])
            : null;

        return response(
            view('cv.share', [
                'resume' => $resume,
                'token' => $token,
                'basics' => $basics,
                'sections' => $sections,
                'design' => $design,
                'locale' => $resume->locale ?: 'fr',
                'template' => $resume->template ?: 'timeline-ribbon',
                'photoUrl' => $photoUrl,
                'schema' => $schema,
            ])->render(),
            200,
            [
                'Content-Type' => 'text/html; charset=UTF-8',
                'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            ]
        );
    }

    public function unlock(Request $request, string $token): RedirectResponse
    {
        $resume = $this->resolveShareResume($token);

        $validated = $request->validate([
            'password' => ['required', 'string', 'max:120'],
        ]);

        if (! filled($resume->share_password_hash) || ! Hash::check($validated['password'], $resume->share_password_hash)) {
            return back()->withErrors(['password' => 'Mot de passe incorrect.']);
        }

        $request->session()->put('cv_share_unlocked_'.$resume->id, true);

        return redirect()->route('cv.share.show', ['token' => $token]);
    }

    public function pdf(Request $request, string $token, CvPdfExportService $pdfService): Response
    {
        $resume = $this->resolveShareResume($token);

        if (filled($resume->share_password_hash) && ! $this->isUnlocked($request, $resume)) {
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

    public function photo(Request $request, string $token): StreamedResponse
    {
        $resume = $this->resolveShareResume($token);

        if (filled($resume->share_password_hash) && ! $this->isUnlocked($request, $resume)) {
            abort(403);
        }

        abort_unless($resume->hasValidPhotoPath(), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($resume->photo_path), 404);

        $mime = $disk->mimeType($resume->photo_path) ?: 'image/jpeg';
        abort_unless(str_starts_with($mime, 'image/'), 404);

        return $disk->response($resume->photo_path, null, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=1800',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    private function resolveShareResume(string $token): Resume
    {
        $resume = Resume::where('share_token', $token)->firstOrFail();
        abort_unless($resume->isShareAccessible(), 404);

        return $resume;
    }

    private function isUnlocked(Request $request, Resume $resume): bool
    {
        return (bool) $request->session()->get('cv_share_unlocked_'.$resume->id, false);
    }
}
