<?php

namespace App\Services\Cv;

use App\Models\Resume;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;

class CvDocxExportService
{
    public function __construct(
        private readonly CvSchemaService $schema,
    ) {}

    public function generateDocxBytes(Resume $resume): string
    {
        $basics = $resume->resolvedBasics();
        $sections = array_values(array_filter(
            $resume->resolvedSections(),
            fn (array $s): bool => (bool) ($s['enabled'] ?? true)
        ));
        $design = $resume->resolvedDesign();
        $locale = $resume->locale ?: 'fr';

        $primary = ltrim($design['primary_color'] ?? '#0d1118', '#');
        $accent = ltrim($design['accent_color'] ?? '#2563eb', '#');
        $textHex = ltrim($design['text_color'] ?? '#1f2937', '#');
        $mutedHex = ltrim($design['muted_color'] ?? '#5b6472', '#');
        $fontName = ($design['font_pairing'] ?? '') === 'merriweather-inter' ? 'Georgia' : 'Calibri';

        $marginTwip = (int) round(max(6, min(24, (int) ($design['margin_mm'] ?? 13))) * 56.6929);
        $marginTopTwip = (int) round(max(8, min(28, (int) ($design['margin_top_mm'] ?? 16))) * 56.6929);
        $marginBottomTwip = (int) round(max(8, min(28, (int) ($design['margin_bottom_mm'] ?? 14))) * 56.6929);
        $isLetter = ($design['page_format'] ?? 'A4') === 'letter';

        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName($fontName);
        $phpWord->setDefaultFontSize(10);

        $props = $phpWord->getDocInfo();
        $props->setCreator('Zayn LONDJI — CV Studio');
        $props->setTitle((string) ($basics['full_name'] ?: $resume->title));

        $sectionStyle = [
            'marginTop' => $marginTopTwip,
            'marginBottom' => $marginBottomTwip,
            'marginLeft' => $marginTwip,
            'marginRight' => $marginTwip,
            'pageSizeW' => $isLetter ? 12240 : 11906,
            'pageSizeH' => $isLetter ? 15840 : 16838,
        ];

        $doc = $phpWord->addSection($sectionStyle);
        $contentWidth = $sectionStyle['pageSizeW'] - (2 * $marginTwip);

        // Header block
        $doc->addText(
            (string) ($basics['full_name'] ?: $resume->title),
            ['name' => $fontName, 'size' => 22, 'bold' => true, 'color' => $primary],
            ['spaceAfter' => 40]
        );

        if (filled($basics['headline'] ?? '')) {
            $doc->addText(
                (string) $basics['headline'],
                ['name' => $fontName, 'size' => 11.5, 'bold' => true, 'color' => $accent],
                ['spaceAfter' => 40]
            );
        }

        if (filled($basics['tagline'] ?? '')) {
            $doc->addText(
                (string) $basics['tagline'],
                ['name' => $fontName, 'size' => 9.5, 'color' => $mutedHex],
                ['spaceAfter' => 60]
            );
        }

        $contactParts = array_filter([
            $basics['email'] ?? '',
            $basics['phone'] ?? '',
            $basics['location'] ?? '',
            $basics['mobility'] ?? '',
            $this->schema->shortDisplayUrl($basics['website'] ?? ''),
        ]);
        foreach ($basics['links'] ?? [] as $lnk) {
            if (filled($lnk['url'] ?? '')) {
                $contactParts[] = $lnk['label'] ?: $this->schema->shortDisplayUrl($lnk['url']);
            }
        }

        if (! empty($contactParts)) {
            $doc->addText(
                implode('  ·  ', $contactParts),
                ['name' => $fontName, 'size' => 8.8, 'color' => $mutedHex],
                [
                    'spaceAfter' => 140,
                    'borderBottomSize' => 10,
                    'borderBottomColor' => $accent,
                    'borderBottomSpace' => 6,
                ]
            );
        }

        // Sections
        foreach ($sections as $sec) {
            $type = $sec['type'] ?? 'custom';
            $items = array_values(array_filter($sec['items'] ?? [], fn ($it) => (bool) ($it['enabled'] ?? true)));
            $hasContent = $type === 'summary' ? filled($sec['content'] ?? '') : (filled($sec['content'] ?? '') || count($items) > 0);
            if (! $hasContent) {
                continue;
            }

            if ($sec['page_break_before'] ?? false) {
                $doc->addPageBreak();
            }

            $doc->addText(
                mb_strtoupper((string) $sec['title']),
                ['name' => $fontName, 'size' => 10, 'bold' => true, 'color' => $primary],
                [
                    'spaceBefore' => 180,
                    'spaceAfter' => 90,
                    'borderBottomSize' => 4,
                    'borderBottomColor' => 'CBD5E1',
                    'borderBottomSpace' => 3,
                    'keepNext' => true,
                ]
            );

            if ($type === 'summary') {
                $doc->addText(
                    $this->stripBold((string) ($sec['content'] ?? '')),
                    ['name' => $fontName, 'size' => 9.8, 'color' => $textHex],
                    ['spaceAfter' => 80, 'lineHeight' => 1.15]
                );

                continue;
            }

            if (filled($sec['content'] ?? '')) {
                $doc->addText(
                    $this->stripBold((string) $sec['content']),
                    ['name' => $fontName, 'size' => 9.5, 'color' => $textHex],
                    ['spaceAfter' => 70]
                );
            }

            foreach ($items as $item) {
                switch ($type) {
                    case 'experience':
                        $dateRange = $this->schema->formatDateRange(
                            $item['start_date'] ?? '',
                            $item['end_date'] ?? '',
                            (bool) ($item['current'] ?? false),
                            $design['date_format'],
                            $locale
                        );
                        $this->addHeaderRow($doc, $contentWidth, (string) ($item['role'] ?: 'Poste'), $dateRange, $fontName, $primary, $mutedHex);

                        $sub = implode(', ', array_filter([$item['company'] ?? '', $item['location'] ?? '']));
                        if ($sub !== '') {
                            $doc->addText($sub, ['name' => $fontName, 'size' => 9.2, 'bold' => true, 'color' => $accent], ['spaceAfter' => 35]);
                        }
                        if (filled($item['summary'] ?? '')) {
                            $doc->addText($this->stripBold((string) $item['summary']), ['name' => $fontName, 'size' => 9.2, 'color' => $textHex], ['spaceAfter' => 30]);
                        }
                        foreach ($this->schema->splitLines($item['highlights'] ?? '') as $bullet) {
                            $doc->addListItem(
                                $this->stripBold($bullet),
                                0,
                                ['name' => $fontName, 'size' => 9.2, 'color' => $textHex],
                                null,
                                ['spaceAfter' => 25]
                            );
                        }
                        if (filled($item['tags'] ?? '')) {
                            $doc->addText('Mots-clés : '.$item['tags'], ['name' => $fontName, 'size' => 8.2, 'italic' => true, 'color' => $mutedHex], ['spaceAfter' => 70]);
                        } else {
                            $doc->addText('', ['size' => 2], ['spaceAfter' => 50]);
                        }
                        break;

                    case 'education':
                        $dateRange = $this->schema->formatDateRange(
                            $item['start_date'] ?? '',
                            $item['end_date'] ?? '',
                            (bool) ($item['current'] ?? false),
                            $design['date_format'],
                            $locale
                        );
                        $this->addHeaderRow($doc, $contentWidth, (string) ($item['degree'] ?: 'Diplôme'), $dateRange, $fontName, $primary, $mutedHex);
                        $sub = implode(', ', array_filter([$item['school'] ?? '', $item['location'] ?? '']));
                        if ($sub !== '') {
                            $doc->addText($sub, ['name' => $fontName, 'size' => 9.2, 'color' => $accent], ['spaceAfter' => 25]);
                        }
                        if (filled($item['details'] ?? '')) {
                            $doc->addText($this->stripBold((string) $item['details']), ['name' => $fontName, 'size' => 9, 'color' => $textHex], ['spaceAfter' => 60]);
                        }
                        break;

                    case 'skills':
                        $run = $doc->addTextRun(['spaceAfter' => 45]);
                        if (filled($item['category'] ?? '')) {
                            $run->addText($item['category'].' : ', ['name' => $fontName, 'size' => 9.3, 'bold' => true, 'color' => $primary]);
                        }
                        $run->addText((string) ($item['items'] ?? ''), ['name' => $fontName, 'size' => 9.2, 'color' => $textHex]);
                        break;

                    case 'languages':
                        $run = $doc->addTextRun(['spaceAfter' => 35]);
                        $run->addText((string) ($item['name'] ?? ''), ['name' => $fontName, 'size' => 9.3, 'bold' => true, 'color' => $primary]);
                        if (filled($item['level_label'] ?? '')) {
                            $run->addText(' — '.$item['level_label'], ['name' => $fontName, 'size' => 9.1, 'color' => $mutedHex]);
                        }
                        break;

                    case 'projects':
                        $this->addHeaderRow($doc, $contentWidth, (string) ($item['name'] ?: 'Projet'), (string) ($item['date'] ?? ''), $fontName, $primary, $mutedHex);
                        if (filled($item['role'] ?? '')) {
                            $doc->addText((string) $item['role'], ['name' => $fontName, 'size' => 9, 'bold' => true, 'color' => $accent], ['spaceAfter' => 20]);
                        }
                        if (filled($item['impact'] ?? '')) {
                            $doc->addText('Impact : '.$item['impact'], ['name' => $fontName, 'size' => 8.8, 'bold' => true, 'color' => $primary], ['spaceAfter' => 25]);
                        }
                        if (filled($item['description'] ?? '')) {
                            $doc->addText($this->stripBold((string) $item['description']), ['name' => $fontName, 'size' => 9.1, 'color' => $textHex], ['spaceAfter' => 55]);
                        }
                        break;

                    case 'certifications':
                    case 'awards':
                        $label = (string) ($item['name'] ?? $item['title'] ?? '');
                        $this->addHeaderRow($doc, $contentWidth, $label, (string) ($item['date'] ?? ''), $fontName, $primary, $mutedHex);
                        if (filled($item['issuer'] ?? '')) {
                            $doc->addText((string) $item['issuer'], ['name' => $fontName, 'size' => 8.8, 'color' => $mutedHex], ['spaceAfter' => 45]);
                        }
                        break;

                    case 'references':
                        $doc->addText((string) ($item['name'] ?? ''), ['name' => $fontName, 'size' => 9.3, 'bold' => true, 'color' => $primary], ['spaceAfter' => 15]);
                        $refMeta = implode(' · ', array_filter([$item['role'] ?? '', $item['contact'] ?? '']));
                        if ($refMeta !== '') {
                            $doc->addText($refMeta, ['name' => $fontName, 'size' => 8.8, 'color' => $mutedHex], ['spaceAfter' => 50]);
                        }
                        break;

                    case 'interests':
                        $line = implode(' — ', array_filter([$item['label'] ?? '', $item['details'] ?? '']));
                        $doc->addText($line, ['name' => $fontName, 'size' => 9.1, 'color' => $textHex], ['spaceAfter' => 30]);
                        break;

                    default:
                        $label = (string) ($item['title'] ?? $item['role'] ?? '');
                        $this->addHeaderRow($doc, $contentWidth, $label, (string) ($item['date'] ?? ''), $fontName, $primary, $mutedHex);
                        if (filled($item['subtitle'] ?? $item['publisher'] ?? $item['organization'] ?? '')) {
                            $doc->addText((string) ($item['subtitle'] ?? $item['publisher'] ?? $item['organization']), ['name' => $fontName, 'size' => 9, 'color' => $accent], ['spaceAfter' => 20]);
                        }
                        if (filled($item['description'] ?? $item['summary'] ?? '')) {
                            $doc->addText($this->stripBold((string) ($item['description'] ?? $item['summary'])), ['name' => $fontName, 'size' => 9, 'color' => $textHex], ['spaceAfter' => 50]);
                        }
                        break;
                }
            }
        }

        $tmpDir = storage_path('app/private/cv-tmp');
        if (! is_dir($tmpDir)) {
            @mkdir($tmpDir, 0775, true);
        }

        $tmpFile = $tmpDir.DIRECTORY_SEPARATOR.'cv_'.Str::uuid()->toString().'.docx';

        try {
            $writer = IOFactory::createWriter($phpWord, 'Word2007');
            $writer->save($tmpFile);

            return (string) file_get_contents($tmpFile);
        } finally {
            if (is_file($tmpFile)) {
                @unlink($tmpFile);
            }
        }
    }

    private function addHeaderRow($doc, int $contentWidth, string $left, string $right, string $fontName, string $primary, string $mutedHex): void
    {
        $table = $doc->addTable([
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'cellMargin' => 0,
            'alignment' => JcTable::CENTER,
            'width' => $contentWidth,
        ]);
        $row = $table->addRow();
        $leftW = (int) round($contentWidth * 0.74);
        $rightW = $contentWidth - $leftW;

        $row->addCell($leftW, ['borderSize' => 0])->addText(
            $left,
            ['name' => $fontName, 'size' => 10, 'bold' => true, 'color' => $primary],
            ['spaceAfter' => 15]
        );
        $row->addCell($rightW, ['borderSize' => 0])->addText(
            $right,
            ['name' => $fontName, 'size' => 8.6, 'color' => $mutedHex],
            ['alignment' => Jc::END, 'spaceAfter' => 15]
        );
    }

    private function stripBold(string $text): string
    {
        return trim(str_replace('**', '', $text));
    }
}
