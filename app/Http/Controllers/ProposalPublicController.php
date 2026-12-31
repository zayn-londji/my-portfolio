<?php

namespace App\Http\Controllers;

use App\Models\CaseStudy;
use App\Models\Proposal;
use App\Services\Proposals\ProposalPdfExportService;
use App\Services\Proposals\ProposalTrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class ProposalPublicController extends Controller
{
    public function show(Request $request, string $slug, ProposalTrackingService $tracker): Response
    {
        $proposal = Proposal::query()
            ->with(['caseStudies' => fn ($query) => $query->published()])
            ->where('slug', $slug)
            ->firstOrFail();

        $isPreview = $tracker->isAdminPreview($request);

        if (! $isPreview && ! $proposal->isAccessible()) {
            return response(
                view('proposals.expired', ['proposal' => $proposal])->render(),
                410,
                ['X-Robots-Tag' => 'noindex, nofollow, noarchive']
            );
        }

        if (! $isPreview && $proposal->requiresAccessCode() && ! $this->isUnlocked($request, $proposal)) {
            return response(
                view('proposals.locked', ['proposal' => $proposal])->render(),
                200,
                ['X-Robots-Tag' => 'noindex, nofollow, noarchive']
            );
        }

        $tracker->recordEvent($proposal, $request, 'opened');

        return response(
            view('proposals.show', [
                'proposal' => $proposal,
                'isPreview' => $isPreview,
            ])->render(),
            200,
            ['X-Robots-Tag' => 'noindex, nofollow, noarchive']
        );
    }

    public function unlock(Request $request, string $slug, ProposalTrackingService $tracker): RedirectResponse
    {
        $proposal = Proposal::query()
            ->where('slug', $slug)
            ->firstOrFail();

        if (! $proposal->isAccessible()) {
            return redirect()->route('proposals.show', ['slug' => $proposal->slug]);
        }

        $validated = $request->validate([
            'access_code' => ['required', 'string', 'max:60'],
        ], [
            'access_code.required' => 'Veuillez saisir le code d’accès reçu.',
        ]);

        if (! $proposal->requiresAccessCode() || ! Hash::check($validated['access_code'], (string) $proposal->access_code_hash)) {
            return back()
                ->withErrors(['access_code' => 'Ce code d’accès est incorrect. Vérifiez votre message WhatsApp.'])
                ->withInput();
        }

        $request->session()->put($this->unlockSessionKey($proposal), true);
        $tracker->recordEvent($proposal, $request, 'unlocked');

        return redirect()->route('proposals.show', ['slug' => $proposal->slug]);
    }

    public function whatsapp(Request $request, string $slug, ProposalTrackingService $tracker): RedirectResponse
    {
        $proposal = Proposal::query()
            ->where('slug', $slug)
            ->firstOrFail();

        $option = trim((string) $request->query('option', ''));
        $note = trim((string) $request->query('note', ''));
        $bricksRaw = trim((string) $request->query('bricks', ''));
        $selectedBricks = $bricksRaw !== ''
            ? array_values(array_filter(array_map('trim', explode('|', $bricksRaw))))
            : [];

        $tracker->recordEvent($proposal, $request, 'whatsapp_clicked', array_filter([
            'option' => $option !== '' ? $option : null,
            'note' => $note !== '' ? $note : null,
            'bricks' => $selectedBricks !== [] ? $selectedBricks : null,
        ]));

        $url = $proposal->buildClientWhatsappUrl(
            $option !== '' ? $option : null,
            $note !== '' ? $note : null,
            $selectedBricks
        );

        return redirect()->away($url ?: route('contact'));
    }

    public function caseStudy(Request $request, string $slug, CaseStudy $caseStudy, ProposalTrackingService $tracker): RedirectResponse
    {
        $proposal = Proposal::query()
            ->where('slug', $slug)
            ->firstOrFail();

        $tracker->recordEvent($proposal, $request, 'case_study_clicked', [
            'case_study_slug' => $caseStudy->slug,
        ]);

        return redirect()->route('case-studies.show', $caseStudy);
    }

    public function booking(Request $request, string $slug, ProposalTrackingService $tracker): RedirectResponse
    {
        $proposal = Proposal::query()
            ->where('slug', $slug)
            ->firstOrFail();

        $tracker->recordEvent($proposal, $request, 'booking_clicked');

        $url = $proposal->resolvedBookingUrl();

        return redirect()->away($url ?: route('contact'));
    }

    public function pdf(
        Request $request,
        string $slug,
        ProposalTrackingService $tracker,
        ProposalPdfExportService $pdfService
    ): Response|RedirectResponse {
        $proposal = Proposal::query()
            ->with(['caseStudies' => fn ($query) => $query->published()])
            ->where('slug', $slug)
            ->firstOrFail();

        $isPreview = $tracker->isAdminPreview($request);

        if (! $isPreview) {
            if (! $proposal->isAccessible()) {
                return response(
                    view('proposals.expired', ['proposal' => $proposal])->render(),
                    410,
                    ['X-Robots-Tag' => 'noindex, nofollow, noarchive']
                );
            }

            if (! $proposal->allow_pdf_download) {
                abort(403, 'Le téléchargement PDF n’est pas activé pour cette proposition.');
            }

            if ($proposal->requiresAccessCode() && ! $this->isUnlocked($request, $proposal)) {
                return redirect()->route('proposals.show', ['slug' => $proposal->slug]);
            }
        }

        $bytes = $pdfService->generatePdfBytes($proposal);
        if ($bytes === null) {
            abort(503, 'La génération PDF est momentanément indisponible.');
        }

        $tracker->recordEvent($proposal, $request, 'pdf_downloaded');

        $filename = $pdfService->filenameFor($proposal);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    protected function isUnlocked(Request $request, Proposal $proposal): bool
    {
        return (bool) $request->session()->get($this->unlockSessionKey($proposal), false);
    }

    protected function unlockSessionKey(Proposal $proposal): string
    {
        return 'proposal_unlocked_'.$proposal->id;
    }
}
