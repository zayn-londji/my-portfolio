<?php

namespace App\Services\Cv;

use App\Models\Resume;
use App\Models\ResumeCoverLetter;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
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

            $fontConfig = $this->buildMpdfFontConfig((string) ($design['font_pairing'] ?? 'jakarta-jakarta'));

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
                'headingFont' => $fontConfig['heading_font'],
                'bodyFont' => $fontConfig['body_font'],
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
                'fontDir' => $fontConfig['fontDir'],
                'fontdata' => $fontConfig['fontdata'],
                'default_font' => $fontConfig['default_font'],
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

    /**
     * Registers bundled static OFL TrueType fonts for mPDF when present on disk.
     *
     * @return array{fontDir: array<int, string>, fontdata: array<string, mixed>, default_font: string, heading_font: string, body_font: string}
     */
    private function buildMpdfFontConfig(string $fontPairing): array
    {
        $defaultConfig = (new ConfigVariables())->getDefaults();
        $defaultFontConfig = (new FontVariables())->getDefaults();

        $fontDir = $defaultConfig['fontDir'];
        $fontdata = $defaultFontConfig['fontdata'];

        $cvFontDir = resource_path('fonts/cv');
        $available = [];

        if (is_dir($cvFontDir)) {
            $fontDir[] = $cvFontDir;

            $families = [
                'jakarta' => [
                    'R' => 'PlusJakartaSans-Regular.ttf',
                    'B' => 'PlusJakartaSans-Bold.ttf',
                    'I' => 'PlusJakartaSans-Italic.ttf',
                    'BI' => 'PlusJakartaSans-BoldItalic.ttf',
                ],
                'inter' => [
                    'R' => 'Inter-Regular.ttf',
                    'B' => 'Inter-Bold.ttf',
                    'I' => 'Inter-Italic.ttf',
                    'BI' => 'Inter-BoldItalic.ttf',
                ],
                'dmsans' => [
                    'R' => 'DMSans-Regular.ttf',
                    'B' => 'DMSans-Bold.ttf',
                    'I' => 'DMSans-Italic.ttf',
                    'BI' => 'DMSans-BoldItalic.ttf',
                ],
                'merriweather' => [
                    'R' => 'Merriweather-Regular.ttf',
                    'B' => 'Merriweather-Bold.ttf',
                    'I' => 'Merriweather-Italic.ttf',
                    'BI' => 'Merriweather-BoldItalic.ttf',
                ],
            ];

            foreach ($families as $key => $files) {
                if (is_file($cvFontDir.DIRECTORY_SEPARATOR.$files['R']) && is_file($cvFontDir.DIRECTORY_SEPARATOR.$files['B'])) {
                    $entry = [
                        'R' => $files['R'],
                        'B' => $files['B'],
                    ];
                    if (is_file($cvFontDir.DIRECTORY_SEPARATOR.$files['I'])) {
                        $entry['I'] = $files['I'];
                    }
                    if (is_file($cvFontDir.DIRECTORY_SEPARATOR.$files['BI'])) {
                        $entry['BI'] = $files['BI'];
                    }
                    $fontdata[$key] = $entry;
                    $available[$key] = true;
                }
            }
        }

        $sansFallback = isset($available['jakarta'])
            ? 'jakarta'
            : (isset($available['inter']) ? 'inter' : 'dejavusans');
        $interFallback = isset($available['inter']) ? 'inter' : $sansFallback;

        [$heading, $body] = match ($fontPairing) {
            'merriweather-inter' => [
                isset($available['merriweather']) ? 'merriweather' : 'dejavuserif',
                $interFallback,
            ],
            'inter-inter' => [$interFallback, $interFallback],
            'dmsans-inter' => [
                isset($available['dmsans']) ? 'dmsans' : $sansFallback,
                $interFallback,
            ],
            'syne-jakarta' => [$sansFallback, $sansFallback],
            'jetbrains-inter' => [$interFallback, $interFallback],
            default => [$sansFallback, $sansFallback],
        };

        return [
            'fontDir' => $fontDir,
            'fontdata' => $fontdata,
            'default_font' => $body,
            'heading_font' => $heading,
            'body_font' => $body,
        ];
    }

    /**
     * Generates a crisp vector SVG icon data-URI tinted for mPDF rendering.
     */
    public function svgIconDataUri(string $icon, string $hexColor = '#2563eb'): string
    {
        $color = $this->schema->sanitizeHexColor($hexColor, '#2563eb');
        $icon = strtolower(trim($icon));

        $inner = match ($icon) {
            'mail' => '<rect width="20" height="16" x="2" y="4" rx="2" fill="none" stroke="'.$color.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" fill="none" stroke="'.$color.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
            'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" fill="none" stroke="'.$color.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
            'location' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" fill="none" stroke="'.$color.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="10" r="3" fill="none" stroke="'.$color.'" stroke-width="2"/>',
            'mobility' => '<circle cx="12" cy="12" r="10" fill="none" stroke="'.$color.'" stroke-width="2"/><path d="m16 12-4-4-4 4" fill="none" stroke="'.$color.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M12 16V8" fill="none" stroke="'.$color.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
            'globe' => '<circle cx="12" cy="12" r="10" fill="none" stroke="'.$color.'" stroke-width="2"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20" fill="none" stroke="'.$color.'" stroke-width="2"/><path d="M2 12h20" fill="none" stroke="'.$color.'" stroke-width="2"/>',
            'linkedin' => '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-4 0v7h-4v-7a6 6 0 0 1 6-6ZM2 9h4v12H2z" fill="'.$color.'"/><circle cx="4" cy="4" r="2" fill="'.$color.'"/>',
            'github' => '<path d="M12 2C6.48 2 2 6.58 2 12.23c0 4.52 2.87 8.35 6.84 9.7.5.1.68-.22.68-.49 0-.24-.01-.88-.01-1.72-2.78.62-3.37-1.37-3.37-1.37-.45-1.18-1.11-1.49-1.11-1.49-.91-.64.07-.62.07-.62 1 .07 1.53 1.06 1.53 1.06.9 1.56 2.35 1.11 2.92.85.09-.66.35-1.11.63-1.37-2.22-.26-4.56-1.14-4.56-5.07 0-1.12.39-2.03 1.03-2.75-.1-.26-.45-1.3.1-2.71 0 0 .84-.28 2.75 1.05a9.35 9.35 0 0 1 5 0c1.91-1.33 2.75-1.05 2.75-1.05.55 1.41.2 2.45.1 2.71.64.72 1.03 1.63 1.03 2.75 0 3.94-2.34 4.81-4.57 5.06.36.32.68.94.68 1.9 0 1.37-.01 2.48-.01 2.82 0 .27.18.59.69.49A10.22 10.22 0 0 0 22 12.23C22 6.58 17.52 2 12 2Z" fill="'.$color.'"/>',
            'twitter', 'x' => '<path d="M18.9 2H22l-6.77 7.74L23.2 22h-6.24l-4.89-6.4L6.47 22H3.36l7.24-8.28L1 2h6.4l4.42 5.84L18.9 2Zm-1.09 18h1.73L6.48 3.9H4.63L17.81 20Z" fill="'.$color.'"/>',
            'youtube' => '<path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33Z" fill="none" stroke="'.$color.'" stroke-width="2" stroke-linejoin="round"/><path d="m9.75 15.02 5.75-3.27-5.75-3.27v6.54Z" fill="'.$color.'"/>',
            'instagram' => '<rect width="20" height="20" x="2" y="2" rx="5" fill="none" stroke="'.$color.'" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="'.$color.'" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1.2" fill="'.$color.'"/>',
            'behance' => '<path d="M3 7h5.2a2.8 2.8 0 0 1 0 5.6H3V7Zm0 5.6h5.8a2.9 2.9 0 0 1 0 5.8H3v-5.8ZM15 8h5M14.5 14a3.5 3.5 0 1 1 7 0h-7Zm0 0c0 2 1.5 3.5 3.7 3.5 1.3 0 2.3-.5 2.9-1.2" fill="none" stroke="'.$color.'" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>',
            'dribbble' => '<circle cx="12" cy="12" r="10" fill="none" stroke="'.$color.'" stroke-width="2"/><path d="M19.13 5.09C15.22 9.14 10 10.44 2.25 10.94M21.75 12.84c-6.62-1.41-12.14 1-16.38 6.32M8.56 2.75c4.37 6 6 9.42 8 17.72" fill="none" stroke="'.$color.'" stroke-width="1.8"/>',
            default => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" fill="none" stroke="'.$color.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" fill="none" stroke="'.$color.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
        };

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">'.$inner.'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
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

            $fontConfig = $this->buildMpdfFontConfig((string) ($design['font_pairing'] ?? 'jakarta-jakarta'));

            $html = view('cv.mpdf.cover-letter', [
                'resume' => $resume,
                'letter' => $letter,
                'basics' => $basics,
                'design' => $design,
                'locale' => $locale,
                'schema' => $this->schema,
                'pdfService' => $this,
                'headingFont' => $fontConfig['heading_font'],
                'bodyFont' => $fontConfig['body_font'],
            ])->render();

            $mpdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => $isLetter ? 'Letter' : 'A4',
                'orientation' => 'P',
                'tempDir' => $tempDir,
                'fontDir' => $fontConfig['fontDir'],
                'fontdata' => $fontConfig['fontdata'],
                'default_font' => $fontConfig['default_font'],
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
