<?php

namespace App\Http\Controllers;

use App\Models\Resume;
use App\Models\ResumeCoverLetter;
use App\Services\Cv\CvDocxExportService;
use App\Services\Cv\CvImportExportService;
use App\Services\Cv\CvPdfExportService;
use App\Services\Cv\CvSchemaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CvStudioController extends Controller
{
    public function index(Request $request, CvSchemaService $schema): View
    {
        $user = $request->user();
        $resumes = $user->resumes()->latest('updated_at')->get();
        $templates = $schema->templates();
        $locales = $schema->locales();
        $remainingSlots = $user->remainingCvSlots();
        $canCreate = $user->canCreateMoreResumes();

        return view('member.cv.index', compact(
            'user',
            'resumes',
            'templates',
            'locales',
            'remainingSlots',
            'canCreate',
        ));
    }

    public function store(Request $request, CvSchemaService $schema): RedirectResponse
    {
        Gate::authorize('create', Resume::class);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'template' => ['required', 'string', Rule::in(array_keys($schema->templates()))],
            'locale' => ['required', 'string', Rule::in(array_keys($schema->locales()))],
            'is_master' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $resume = Resume::create([
            'user_id' => $user->id,
            'title' => $validated['title'],
            'template' => $validated['template'],
            'locale' => $validated['locale'],
            'is_master' => (bool) ($validated['is_master'] ?? false),
            'basics' => $schema->defaultBasics($user),
            'sections' => $schema->defaultSections($validated['locale']),
            'design' => $schema->defaultDesign($validated['template']),
        ]);

        return redirect()->route('cv.studio', $resume);
    }

    public function duplicate(Request $request, Resume $resume): RedirectResponse
    {
        Gate::authorize('duplicate', $resume);
        Gate::authorize('create', Resume::class);

        $copy = $resume->duplicateFor($request->user());

        return redirect()->route('cv.studio', $copy)
            ->with('status', 'Copie créée : '.$copy->title);
    }

    public function destroy(Resume $resume): RedirectResponse
    {
        Gate::authorize('delete', $resume);

        $resume->delete();

        return back()->with('status', 'Le CV a bien été déplacé dans la corbeille.');
    }

    public function studio(Request $request, Resume $resume): View
    {
        Gate::authorize('update', $resume);

        return view('cv.studio', [
            'resume' => $resume,
        ]);
    }

    public function photo(Resume $resume): StreamedResponse
    {
        Gate::authorize('view', $resume);

        abort_unless($resume->hasValidPhotoPath(), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($resume->photo_path), 404);

        $mime = $disk->mimeType($resume->photo_path) ?: 'image/jpeg';
        abort_unless(str_starts_with($mime, 'image/'), 404);

        return $disk->response($resume->photo_path, null, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=3600',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    public function print(Request $request, Resume $resume, CvPdfExportService $pdfService): Response
    {
        Gate::authorize('export', $resume);

        $html = $pdfService->renderStandaloneHtml(
            $resume,
            forPrintView: true,
            autoPrint: $request->boolean('auto'),
        );

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    public function exportPdf(Resume $resume, CvPdfExportService $pdfService): Response|RedirectResponse
    {
        Gate::authorize('export', $resume);

        $bytes = $pdfService->generatePdfBytes($resume);
        if ($bytes !== null) {
            $resume->forceFill(['last_exported_at' => now()])->saveQuietly();
            $filename = $pdfService->safeFilename($resume, 'pdf');

            return response($bytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            ]);
        }

        // Graceful fallback (e.g. Coolify without Gotenberg/Chromium configured yet)
        return redirect()->route('cv.print', ['resume' => $resume, 'auto' => 1]);
    }

    public function exportJson(Resume $resume, CvImportExportService $importExport, CvPdfExportService $pdfService): Response
    {
        Gate::authorize('export', $resume);

        $resume->forceFill(['last_exported_at' => now()])->saveQuietly();
        $payload = $importExport->toJsonPayload($resume);
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
        $filename = $pdfService->safeFilename($resume, 'json');

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    public function exportTxt(Resume $resume, CvImportExportService $importExport, CvPdfExportService $pdfService): Response
    {
        Gate::authorize('export', $resume);

        $resume->forceFill(['last_exported_at' => now()])->saveQuietly();
        $txt = $importExport->toAtsMarkdown($resume);
        $filename = $pdfService->safeFilename($resume, 'txt');

        return response($txt, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    public function exportDocx(Resume $resume, CvDocxExportService $docxService, CvPdfExportService $pdfService): Response
    {
        Gate::authorize('export', $resume);

        $resume->forceFill(['last_exported_at' => now()])->saveQuietly();
        $bytes = $docxService->generateDocxBytes($resume);
        $filename = $pdfService->safeFilename($resume, 'docx');

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    public function exportCoverLetterPdf(Resume $resume, ResumeCoverLetter $letter, CvPdfExportService $pdfService): Response
    {
        Gate::authorize('export', $resume);
        abort_unless((int) $letter->resume_id === (int) $resume->id, 404);

        $bytes = $pdfService->generateCoverLetterPdfBytes($resume, $letter);
        abort_if($bytes === null, 503, 'Impossible de générer la lettre en PDF.');

        $filename = $pdfService->safeFilename($resume, 'lettre.pdf');

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    public function exportPackPdf(Resume $resume, ResumeCoverLetter $letter, CvPdfExportService $pdfService): Response
    {
        Gate::authorize('export', $resume);
        abort_unless((int) $letter->resume_id === (int) $resume->id, 404);

        $bytes = $pdfService->generatePackPdfBytes($resume, $letter);
        abort_if($bytes === null, 503, 'Impossible de générer le pack PDF.');

        $filename = $pdfService->safeFilename($resume, 'pack-cv-lettre.pdf');

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }
}
