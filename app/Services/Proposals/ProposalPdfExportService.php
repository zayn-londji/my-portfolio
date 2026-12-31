<?php

namespace App\Services\Proposals;

use App\Models\Proposal;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Throwable;

class ProposalPdfExportService
{
    public function filenameFor(Proposal $proposal): string
    {
        $base = Str::slug($proposal->company_name ?: $proposal->client_name ?: $proposal->slug);

        return 'proposition-'.($base !== '' ? $base : 'client').'.pdf';
    }

    public function generatePdfBytes(Proposal $proposal): ?string
    {
        if (! class_exists(Mpdf::class)) {
            return null;
        }

        $tempDir = (string) config('cv.mpdf_temp_dir', storage_path('app/private/mpdf-temp'));
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $tempFiles = [];

        try {
            $proposal->loadMissing(['caseStudies' => fn ($query) => $query->published()]);

            $site = SiteSetting::allKeyed();
            $authorAvatarPath = $this->resolveLocalImageForMpdf(
                (string) ($site['author_avatar'] ?? SiteSetting::AVATAR_PLACEHOLDER),
                $tempDir,
                $tempFiles
            );

            $reframingImagePath = $this->resolveLocalImageForMpdf(
                $proposal->reframing_image,
                $tempDir,
                $tempFiles
            );

            $caseStudyImages = [];
            foreach ($proposal->caseStudies as $caseStudy) {
                $caseStudyImages[$caseStudy->id] = $this->resolveLocalImageForMpdf(
                    $caseStudy->cover_image,
                    $tempDir,
                    $tempFiles
                );
            }

            $customProofImages = [];
            foreach (array_values(array_filter((array) ($proposal->custom_proofs ?? []), 'is_array')) as $index => $proof) {
                $customProofImages[$index] = $this->resolveLocalImageForMpdf(
                    $proof['image'] ?? null,
                    $tempDir,
                    $tempFiles
                );
            }

            $fontConfig = $this->buildFontConfig();

            $html = view('proposals.mpdf.document', [
                'proposal' => $proposal,
                'site' => $site,
                'authorAvatarPath' => $authorAvatarPath,
                'reframingImagePath' => $reframingImagePath,
                'caseStudyImages' => $caseStudyImages,
                'customProofImages' => $customProofImages,
                'fontFamily' => $fontConfig['default_font'],
            ])->render();

            $mpdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'orientation' => 'P',
                'tempDir' => $tempDir,
                'fontDir' => $fontConfig['fontDir'],
                'fontdata' => $fontConfig['fontdata'],
                'default_font' => $fontConfig['default_font'],
                'margin_left' => 14,
                'margin_right' => 14,
                'margin_top' => 14,
                'margin_bottom' => 16,
                'margin_header' => 0,
                'margin_footer' => 6,
                'autoScriptToLang' => true,
            ]);

            $mpdf->SetTitle('Proposition stratégique — '.$proposal->displayClientLabel());
            $mpdf->SetAuthor((string) ($site['site_name'] ?: 'Zayn LONDJI'));
            $mpdf->SetCreator('Zayn LONDJI — Studio de Propositions');

            $clientFooter = e($proposal->displayClientLabel());
            $siteFooter = e((string) ($site['site_name'] ?: 'Zayn LONDJI'));
            $mpdf->SetHTMLFooter(
                '<table width="100%" style="border-top:1px solid #e2e2d5;padding-top:5px;font-family:'.$fontConfig['default_font'].',sans-serif;font-size:8pt;color:#64748b;">'
                .'<tr>'
                .'<td align="left">'.$siteFooter.' · Proposition confidentielle — '.$clientFooter.'</td>'
                .'<td align="right">Page {PAGENO} / {nbpg}</td>'
                .'</tr>'
                .'</table>'
            );

            $mpdf->WriteHTML($html);

            $bytes = (string) $mpdf->Output('', Destination::STRING_RETURN);

            return str_starts_with($bytes, '%PDF') ? $bytes : null;
        } catch (Throwable $e) {
            Log::warning('Proposal mPDF generation failed', [
                'proposal_id' => $proposal->id,
                'message' => $e->getMessage(),
            ]);

            return null;
        } finally {
            foreach ($tempFiles as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }
    }

    /**
     * Resolves a public/storage image path to a local PNG/JPEG path safe for mPDF.
     *
     * @param  array<int, string>  $tempFiles
     */
    private function resolveLocalImageForMpdf(?string $path, string $tempDir, array &$tempFiles): ?string
    {
        $clean = trim((string) $path);
        if ($clean === '' || Str::startsWith($clean, ['http://', 'https://'])) {
            return null;
        }

        $relative = ltrim($clean, '/');
        $absolute = null;

        if (Str::startsWith($relative, 'images/')) {
            $candidate = public_path($relative);
            if (is_file($candidate)) {
                $absolute = $candidate;
            }
        } elseif (Storage::disk('public')->exists($relative)) {
            $candidate = Storage::disk('public')->path($relative);
            if (is_file($candidate)) {
                $absolute = $candidate;
            }
        }

        if ($absolute === null) {
            return null;
        }

        $ext = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
        if (! in_array($ext, ['webp', 'jpg', 'jpeg', 'png', 'gif'], true)) {
            return null;
        }

        // Convert WebP and downscale large PNG/JPEG images to JPEG q=82 (max 1200px wide)
        // so mPDF outputs crisp, lightweight PDFs (~400-800 KB instead of 6 MB) for WhatsApp/3G.
        if (function_exists('imagecreatetruecolor') && function_exists('imagejpeg')) {
            $source = match ($ext) {
                'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($absolute) : false,
                'png' => function_exists('imagecreatefrompng') ? @imagecreatefrompng($absolute) : false,
                'jpg', 'jpeg' => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($absolute) : false,
                'gif' => function_exists('imagecreatefromgif') ? @imagecreatefromgif($absolute) : false,
                default => false,
            };

            if ($source !== false) {
                $width = imagesx($source);
                $height = imagesy($source);
                $needsOptimization = $ext === 'webp' || $ext === 'png' || $width > 1200 || filesize($absolute) > 250000;

                if ($needsOptimization && $width > 0 && $height > 0) {
                    $maxWidth = 1200;
                    if ($width > $maxWidth) {
                        $newWidth = $maxWidth;
                        $newHeight = (int) max(1, round($height * ($maxWidth / $width)));
                    } else {
                        $newWidth = $width;
                        $newHeight = $height;
                    }

                    $canvas = imagecreatetruecolor($newWidth, $newHeight);
                    $white = imagecolorallocate($canvas, 255, 255, 255);
                    imagefill($canvas, 0, 0, $white);
                    imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

                    $jpgPath = $tempDir.DIRECTORY_SEPARATOR.'prop_img_'.Str::uuid()->toString().'.jpg';
                    imagejpeg($canvas, $jpgPath, 82);
                    imagedestroy($canvas);
                    imagedestroy($source);
                    $tempFiles[] = $jpgPath;

                    return $jpgPath;
                }

                imagedestroy($source);
            }
        }

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true)) {
            return $absolute;
        }

        return null;
    }

    /**
     * @return array{fontDir: array<int, string>, fontdata: array<string, mixed>, default_font: string}
     */
    private function buildFontConfig(): array
    {
        $defaultConfig = (new ConfigVariables())->getDefaults();
        $defaultFontConfig = (new FontVariables())->getDefaults();

        $fontDir = $defaultConfig['fontDir'];
        $fontdata = $defaultFontConfig['fontdata'];
        $cvFontDir = resource_path('fonts/cv');
        $defaultFont = 'dejavusans';

        if (
            is_dir($cvFontDir)
            && is_file($cvFontDir.DIRECTORY_SEPARATOR.'PlusJakartaSans-Regular.ttf')
            && is_file($cvFontDir.DIRECTORY_SEPARATOR.'PlusJakartaSans-Bold.ttf')
        ) {
            $fontDir[] = $cvFontDir;
            $entry = [
                'R' => 'PlusJakartaSans-Regular.ttf',
                'B' => 'PlusJakartaSans-Bold.ttf',
            ];
            if (is_file($cvFontDir.DIRECTORY_SEPARATOR.'PlusJakartaSans-Italic.ttf')) {
                $entry['I'] = 'PlusJakartaSans-Italic.ttf';
            }
            if (is_file($cvFontDir.DIRECTORY_SEPARATOR.'PlusJakartaSans-BoldItalic.ttf')) {
                $entry['BI'] = 'PlusJakartaSans-BoldItalic.ttf';
            }
            $fontdata['jakarta'] = $entry;
            $defaultFont = 'jakarta';
        }

        return [
            'fontDir' => $fontDir,
            'fontdata' => $fontdata,
            'default_font' => $defaultFont,
        ];
    }
}
