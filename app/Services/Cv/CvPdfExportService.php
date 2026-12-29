<?php

namespace App\Services\Cv;

use App\Models\Resume;
use App\Models\ResumeCoverLetter;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Symfony\Component\Process\Process;
use Throwable;

class CvPdfExportService
{
    public function __construct(
        private readonly CvSchemaService $schema,
    ) {}

    public function activeDriver(): string
    {
        $configured = strtolower(trim((string) config('cv.pdf_driver', 'mpdf')));

        if ($configured === 'print') {
            return 'print';
        }

        if ($configured === 'mpdf') {
            return class_exists(Mpdf::class) ? 'mpdf' : 'print';
        }

        if ($configured === 'gotenberg') {
            return filled(config('cv.gotenberg_url')) ? 'gotenberg' : 'print';
        }

        if ($configured === 'chromium') {
            return $this->detectChromeBinary() !== null ? 'chromium' : 'print';
        }

        // auto mode: native PHP mPDF (Coolify-ready) -> Gotenberg -> Local Chromium -> Print fallback
        if (class_exists(Mpdf::class)) {
            return 'mpdf';
        }

        if (filled(config('cv.gotenberg_url'))) {
            return 'gotenberg';
        }

        if ($this->detectChromeBinary() !== null) {
            return 'chromium';
        }

        return 'print';
    }

    public function canGenerateServerPdf(): bool
    {
        return in_array($this->activeDriver(), ['mpdf', 'gotenberg', 'chromium'], true);
    }

    public function detectChromeBinary(): ?string
    {
        $configured = trim((string) config('cv.chrome_binary', ''));
        if ($configured !== '' && is_file($configured)) {
            return $configured;
        }

        $candidates = [
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
            '/usr/bin/chromium',
            '/usr/bin/chromium-browser',
            '/usr/bin/google-chrome',
            '/usr/bin/google-chrome-stable',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    public function renderStandaloneHtml(Resume $resume, bool $forPrintView = false, bool $autoPrint = false): string
    {
        $basics = $resume->resolvedBasics();
        $sections = $resume->resolvedSections();
        $design = $resume->resolvedDesign();

        return view('cv.print', [
            'resume' => $resume,
            'basics' => $basics,
            'sections' => $sections,
            'design' => $design,
            'locale' => $resume->locale ?: 'fr',
            'template' => $resume->template ?: 'timeline-ribbon',
            'photoUrl' => $resume->photoDataUri(),
            'schema' => $this->schema,
            'showToolbar' => $forPrintView,
            'autoPrint' => $autoPrint,
        ])->render();
    }

    public function generatePdfBytes(Resume $resume): ?string
    {
        $driver = $this->activeDriver();
        if ($driver === 'print') {
            return null;
        }

        if ($driver === 'mpdf') {
            return $this->renderWithMpdf($resume);
        }

        $html = $this->renderStandaloneHtml($resume, forPrintView: false, autoPrint: false);
        $design = $resume->resolvedDesign();
        $isLetter = ($design['page_format'] ?? 'A4') === 'letter';

        return match ($driver) {
            'gotenberg' => $this->renderWithGotenberg($html, $isLetter),
            'chromium' => $this->renderWithChromium($html),
            default => null,
        };
    }

    /**
     * Generates a clean vector PDF purely in PHP via mPDF (identical approach to drilcon-erp).
     * Requires zero Chromium, zero Node, and zero extra Coolify container.
     */
    private function renderWithMpdf(Resume $resume): ?string
    {
        $tempDir = (string) config('cv.mpdf_temp_dir', storage_path('app/private/mpdf-temp'));
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $tempPhoto = null;

        try {
            $basics = $resume->resolvedBasics();
            $sections = $resume->resolvedSections();
            $design = $resume->resolvedDesign();
            $template = $resume->template ?: 'timeline-ribbon';
            $locale = $resume->locale ?: 'fr';
            $isLetter = ($design['page_format'] ?? 'A4') === 'letter';

            [$photoPath, $tempPhoto] = $this->resolvePhotoPathForMpdf($resume, $tempDir);

            $html = view('cv.mpdf.document', [
                'resume' => $resume,
                'basics' => $basics,
                'sections' => $sections,
                'design' => $design,
                'locale' => $locale,
                'template' => $template,
                'photoPath' => $photoPath,
                'schema' => $this->schema,
                'pdfService' => $this,
            ])->render();

            $fullBleed = in_array($template, ['timeline-ribbon', 'modern-left', 'modern-right', 'executive', 'tech-compact', 'organic-timeline'], true);
            $padSideMm = $fullBleed ? 0 : max(6, min(24, (int) ($design['margin_mm'] ?? 13)));
            $padTopMm = $fullBleed ? 0 : max(8, min(28, (int) ($design['margin_top_mm'] ?? 16)));
            $padBottomMm = $fullBleed ? 0 : max(8, min(28, (int) ($design['margin_bottom_mm'] ?? 14)));

            $mpdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => $isLetter ? 'Letter' : 'A4',
                'orientation' => 'P',
                'tempDir' => $tempDir,
                'default_font' => ($design['font_pairing'] ?? '') === 'merriweather-inter' ? 'dejavuserif' : 'dejavusans',
                'margin_left' => $padSideMm,
                'margin_right' => $padSideMm,
                'margin_top' => $padTopMm,
                'margin_bottom' => $padBottomMm,
                'margin_header' => 0,
                'margin_footer' => 0,
                'autoScriptToLang' => true,
            ]);

            $mpdf->SetTitle((string) ($basics['full_name'] ?: $resume->title));
            $mpdf->SetAuthor((string) ($basics['full_name'] ?: 'Zayn LONDJI'));
            $mpdf->SetCreator('Zayn LONDJI — CV Studio');
            $mpdf->WriteHTML($html);

            $bytes = (string) $mpdf->Output('', Destination::STRING_RETURN);

            return str_starts_with($bytes, '%PDF') ? $bytes : null;
        } catch (Throwable $e) {
            Log::warning('CV mPDF generation failed', ['message' => $e->getMessage()]);

            return null;
        } finally {
            if ($tempPhoto && is_file($tempPhoto)) {
                @unlink($tempPhoto);
            }
        }
    }

    /**
     * Resolves private CV photo to a local file path mPDF can embed.
     * Automatically converts WebP to PNG via GD (mPDF handles PNG/JPEG reliably).
     *
     * @return array{0: ?string, 1: ?string} [usablePath, tempFileToCleanup]
     */
    private function resolvePhotoPathForMpdf(Resume $resume, string $tempDir): array
    {
        if (! $resume->hasValidPhotoPath()) {
            return [null, null];
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($resume->photo_path)) {
            return [null, null];
        }

        $absolute = $disk->path($resume->photo_path);
        $ext = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));

        if ($ext === 'webp' && function_exists('imagecreatefromwebp')) {
            $img = @imagecreatefromwebp($absolute);
            if ($img !== false) {
                $pngPath = $tempDir.DIRECTORY_SEPARATOR.'cv_photo_'.Str::uuid()->toString().'.png';
                imagealphablending($img, false);
                imagesavealpha($img, true);
                imagepng($img, $pngPath);
                imagedestroy($img);

                return [$pngPath, $pngPath];
            }

            return [null, null];
        }

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true)) {
            return [$absolute, null];
        }

        return [null, null];
    }

    /**
     * Mixes two hex colors together for crisp mPDF-compatible tints (replaces CSS color-mix()).
     */
    public function mixHex(string $hex1, string $hex2 = '#ffffff', float $weightHex2 = 0.5): string
    {
        $c1 = ltrim($this->schema->sanitizeHexColor($hex1, '#0d1118'), '#');
        $c2 = ltrim($this->schema->sanitizeHexColor($hex2, '#ffffff'), '#');
        $w = max(0.0, min(1.0, $weightHex2));

        $r = (int) round(hexdec(substr($c1, 0, 2)) * (1 - $w) + hexdec(substr($c2, 0, 2)) * $w);
        $g = (int) round(hexdec(substr($c1, 2, 2)) * (1 - $w) + hexdec(substr($c2, 2, 2)) * $w);
        $b = (int) round(hexdec(substr($c1, 4, 2)) * (1 - $w) + hexdec(substr($c2, 4, 2)) * $w);

        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    private function renderWithGotenberg(string $html, bool $isLetter): ?string
    {
        $baseUrl = rtrim((string) config('cv.gotenberg_url'), '/');
        if ($baseUrl === '') {
            return null;
        }

        try {
            $response = Http::timeout((int) config('cv.pdf_timeout', 30))
                ->attach('files', $html, 'index.html')
                ->post($baseUrl.'/forms/chromium/convert/html', [
                    'paperWidth' => $isLetter ? '8.5' : '8.27',
                    'paperHeight' => $isLetter ? '11' : '11.69',
                    'marginTop' => '0',
                    'marginBottom' => '0',
                    'marginLeft' => '0',
                    'marginRight' => '0',
                    'printBackground' => 'true',
                    'preferCssPageSize' => 'true',
                ]);

            if (! $response->successful()) {
                Log::warning('CV Gotenberg PDF failed', [
                    'status' => $response->status(),
                    'body' => Str::limit($response->body(), 300),
                ]);

                return null;
            }

            $bytes = $response->body();

            return str_starts_with($bytes, '%PDF') ? $bytes : null;
        } catch (Throwable $e) {
            Log::warning('CV Gotenberg exception', ['message' => $e->getMessage()]);

            return null;
        }
    }

    private function renderWithChromium(string $html): ?string
    {
        $binary = $this->detectChromeBinary();
        if ($binary === null) {
            return null;
        }

        $tmpDir = storage_path('app/private/cv-tmp');
        if (! is_dir($tmpDir)) {
            @mkdir($tmpDir, 0775, true);
        }

        $token = Str::uuid()->toString();
        $htmlPath = $tmpDir.DIRECTORY_SEPARATOR.$token.'.html';
        $pdfPath = $tmpDir.DIRECTORY_SEPARATOR.$token.'.pdf';

        try {
            file_put_contents($htmlPath, $html);

            $fileUrl = 'file:///'.ltrim(str_replace('\\', '/', $htmlPath), '/');

            $process = new Process([
                $binary,
                '--headless=new',
                '--disable-gpu',
                '--no-sandbox',
                '--disable-dev-shm-usage',
                '--disable-javascript',
                '--no-pdf-header-footer',
                '--print-to-pdf='.$pdfPath,
                $fileUrl,
            ]);
            $process->setTimeout((int) config('cv.pdf_timeout', 30));
            $process->run();

            if (! $process->isSuccessful() || ! is_file($pdfPath)) {
                Log::warning('CV Chromium PDF failed', [
                    'exit_code' => $process->getExitCode(),
                    'error' => Str::limit($process->getErrorOutput(), 400),
                ]);

                return null;
            }

            $bytes = file_get_contents($pdfPath);

            return is_string($bytes) && str_starts_with($bytes, '%PDF') ? $bytes : null;
        } catch (Throwable $e) {
            Log::warning('CV Chromium exception', ['message' => $e->getMessage()]);

            return null;
        } finally {
            @unlink($htmlPath);
            @unlink($pdfPath);
        }
    }

    public function safeFilename(Resume $resume, string $ext): string
    {
        $slug = Str::slug($resume->title ?: 'cv');
        if ($slug === '') {
            $slug = 'cv';
        }

        return $slug.'.'.ltrim($ext, '.');
    }

    public function generateCoverLetterPdfBytes(Resume $resume, ResumeCoverLetter $letter): ?string
    {
        $tempDir = (string) config('cv.mpdf_temp_dir', storage_path('app/private/mpdf-temp'));
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        try {
            $basics = $resume->resolvedBasics();
            $design = $resume->resolvedDesign();
            $locale = $resume->locale ?: 'fr';
            $isLetter = ($design['page_format'] ?? 'A4') === 'letter';

            $html = view('cv.mpdf.cover-letter', [
                'resume' => $resume,
                'letter' => $letter,
                'basics' => $basics,
                'design' => $design,
                'locale' => $locale,
                'schema' => $this->schema,
                'pdfService' => $this,
            ])->render();

            $mpdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => $isLetter ? 'Letter' : 'A4',
                'orientation' => 'P',
                'tempDir' => $tempDir,
                'default_font' => ($design['font_pairing'] ?? '') === 'merriweather-inter' ? 'dejavuserif' : 'dejavusans',
                'margin_left' => 0,
                'margin_right' => 0,
                'margin_top' => 0,
                'margin_bottom' => 0,
                'margin_header' => 0,
                'margin_footer' => 0,
                'autoScriptToLang' => true,
            ]);

            $mpdf->SetTitle((string) ($letter->title ?: 'Lettre de motivation'));
            $mpdf->SetAuthor((string) ($basics['full_name'] ?: 'Zayn LONDJI'));
            $mpdf->SetCreator('Zayn LONDJI — CV Studio');
            $mpdf->WriteHTML($html);

            $bytes = (string) $mpdf->Output('', Destination::STRING_RETURN);

            return str_starts_with($bytes, '%PDF') ? $bytes : null;
        } catch (Throwable $e) {
            Log::warning('CV Cover Letter mPDF failed', ['message' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Merges the CV PDF and its matching Cover Letter PDF via FPDI (already bundled with mPDF)
     * so each document keeps its own exact @page rules and sidebar SVG backgrounds.
     */
    public function generatePackPdfBytes(Resume $resume, ResumeCoverLetter $letter): ?string
    {
        $cvBytes = $this->renderWithMpdf($resume);
        $letterBytes = $this->generateCoverLetterPdfBytes($resume, $letter);

        if ($cvBytes === null || $letterBytes === null) {
            return null;
        }

        $tempDir = (string) config('cv.mpdf_temp_dir', storage_path('app/private/mpdf-temp'));
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $cvFile = $tempDir.DIRECTORY_SEPARATOR.'pack_cv_'.Str::uuid()->toString().'.pdf';
        $letterFile = $tempDir.DIRECTORY_SEPARATOR.'pack_letter_'.Str::uuid()->toString().'.pdf';

        try {
            file_put_contents($cvFile, $cvBytes);
            file_put_contents($letterFile, $letterBytes);

            $design = $resume->resolvedDesign();
            $isLetter = ($design['page_format'] ?? 'A4') === 'letter';

            $merger = new Mpdf([
                'mode' => 'utf-8',
                'format' => $isLetter ? 'Letter' : 'A4',
                'tempDir' => $tempDir,
                'margin_left' => 0,
                'margin_right' => 0,
                'margin_top' => 0,
                'margin_bottom' => 0,
            ]);
            $merger->SetTitle(($resume->title ?: 'CV').' + Lettre de motivation');

            foreach ([$cvFile, $letterFile] as $file) {
                $pageCount = $merger->setSourceFile($file);
                for ($p = 1; $p <= $pageCount; $p++) {
                    $tplId = $merger->importPage($p);
                    $size = $merger->getTemplateSize($tplId);
                    $merger->AddPage($size['orientation'], '', '', '', '', 0, 0, 0, 0, 0, 0, '', '', '', '', 0, 0, 0, 0, '', [$size['width'], $size['height']]);
                    $merger->useTemplate($tplId);
                }
            }

            $bytes = (string) $merger->Output('', Destination::STRING_RETURN);

            return str_starts_with($bytes, '%PDF') ? $bytes : null;
        } catch (Throwable $e) {
            Log::warning('CV Pack PDF merge failed', ['message' => $e->getMessage()]);

            return null;
        } finally {
            @unlink($cvFile);
            @unlink($letterFile);
        }
    }
}
