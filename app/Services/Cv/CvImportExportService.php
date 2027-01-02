<?php

namespace App\Services\Cv;

use App\Models\Resume;

class CvImportExportService
{
    public function __construct(
        private readonly CvSchemaService $schema,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toJsonPayload(Resume $resume): array
    {
        return [
            'schema' => 'zayn-cv/v1',
            'exported_at' => now()->toIso8601String(),
            'meta' => [
                'title' => $resume->title,
                'locale' => $resume->locale,
                'template' => $resume->template,
                'is_master' => $resume->is_master,
            ],
            'basics' => $resume->resolvedBasics(),
            'sections' => $resume->resolvedSections(),
            'design' => $resume->resolvedDesign(),
        ];
    }

    public function toAtsMarkdown(Resume $resume): string
    {
        $basics = $resume->resolvedBasics();
        $sections = $resume->resolvedSections();
        $design = $resume->resolvedDesign();
        $locale = $resume->locale ?: 'fr';

        $out = [];
        $out[] = strtoupper((string) ($basics['full_name'] ?: $resume->title));
        if (filled($basics['headline'] ?? null)) {
            $out[] = $basics['headline'];
        }

        $contact = array_filter([
            $basics['location'] ?? '',
            $basics['email'] ?? '',
            $basics['phone'] ?? '',
            $basics['website'] ?? '',
            $basics['mobility'] ?? '',
        ]);
        if (! empty($contact)) {
            $out[] = implode(' | ', $contact);
        }

        foreach ($basics['links'] ?? [] as $link) {
            if (filled($link['url'] ?? null)) {
                $out[] = ($link['label'] ?: 'Lien').': '.$link['url'];
            }
        }

        $out[] = '';

        foreach ($sections as $section) {
            if (! ($section['enabled'] ?? true)) {
                continue;
            }

            $out[] = '## '.strtoupper((string) $section['title']);

            if ($section['type'] === 'summary') {
                if (filled($section['content'] ?? null)) {
                    $out[] = strip_tags(str_replace('**', '', (string) $section['content']));
                }
                $out[] = '';

                continue;
            }

            if (filled($section['content'] ?? null)) {
                $out[] = strip_tags(str_replace('**', '', (string) $section['content']));
            }

            foreach ($section['items'] ?? [] as $item) {
                if (! ($item['enabled'] ?? true)) {
                    continue;
                }

                switch ($section['type']) {
                    case 'experience':
                        $date = $this->schema->formatDateRange($item['start_date'] ?? '', $item['end_date'] ?? '', (bool) ($item['current'] ?? false), $design['date_format'], $locale);
                        $head = implode(' — ', array_filter([$item['role'] ?? '', $item['company'] ?? '']));
                        $meta = implode(' | ', array_filter([$item['location'] ?? '', $date]));
                        if ($head !== '') {
                            $out[] = $head.($meta !== '' ? " ({$meta})" : '');
                        }
                        if (filled($item['summary'] ?? null)) {
                            $out[] = str_replace('**', '', (string) $item['summary']);
                        }
                        foreach ($this->schema->splitLines($item['highlights'] ?? '') as $line) {
                            $out[] = '- '.str_replace('**', '', $line);
                        }
                        if (filled($item['tags'] ?? null)) {
                            $out[] = 'Tags: '.$item['tags'];
                        }
                        break;

                    case 'education':
                        $date = $this->schema->formatDateRange($item['start_date'] ?? '', $item['end_date'] ?? '', (bool) ($item['current'] ?? false), $design['date_format'], $locale);
                        $line = implode(' — ', array_filter([$item['degree'] ?? '', $item['school'] ?? '', $item['location'] ?? '', $date]));
                        if ($line !== '') {
                            $out[] = $line;
                        }
                        if (filled($item['details'] ?? null)) {
                            $out[] = str_replace('**', '', (string) $item['details']);
                        }
                        break;

                    case 'skills':
                        $line = ($item['category'] ?? '') !== ''
                            ? $item['category'].': '.($item['items'] ?? '')
                            : (string) ($item['items'] ?? '');
                        if (trim($line) !== '') {
                            $out[] = '- '.$line;
                        }
                        break;

                    case 'languages':
                        $line = implode(' — ', array_filter([$item['name'] ?? '', $item['level_label'] ?? '']));
                        if ($line !== '') {
                            $out[] = '- '.$line;
                        }
                        break;

                    case 'projects':
                        $line = implode(' | ', array_filter([$item['name'] ?? '', $item['role'] ?? '', $item['date'] ?? '']));
                        if ($line !== '') {
                            $out[] = $line;
                        }
                        if (filled($item['impact'] ?? null)) {
                            $out[] = 'Impact: '.$item['impact'];
                        }
                        if (filled($item['description'] ?? null)) {
                            $out[] = str_replace('**', '', (string) $item['description']);
                        }
                        if (filled($item['url'] ?? null)) {
                            $out[] = $item['url'];
                        }
                        break;

                    case 'certifications':
                    case 'awards':
                        $label = $item['name'] ?? $item['title'] ?? '';
                        $line = implode(' — ', array_filter([$label, $item['issuer'] ?? '', $item['date'] ?? '']));
                        if ($line !== '') {
                            $out[] = '- '.$line;
                        }
                        break;

                    case 'publications':
                        $line = implode(' — ', array_filter([$item['title'] ?? '', $item['publisher'] ?? '', $item['date'] ?? '']));
                        if ($line !== '') {
                            $out[] = '- '.$line;
                        }
                        if (filled($item['summary'] ?? null)) {
                            $out[] = '  '.str_replace('**', '', (string) $item['summary']);
                        }
                        break;

                    case 'volunteering':
                        $date = $this->schema->formatDateRange($item['start_date'] ?? '', $item['end_date'] ?? '', (bool) ($item['current'] ?? false), $design['date_format'], $locale);
                        $line = implode(' — ', array_filter([$item['role'] ?? '', $item['organization'] ?? '', $date]));
                        if ($line !== '') {
                            $out[] = '- '.$line;
                        }
                        if (filled($item['summary'] ?? null)) {
                            $out[] = '  '.str_replace('**', '', (string) $item['summary']);
                        }
                        break;

                    case 'interests':
                        $line = implode(': ', array_filter([$item['label'] ?? '', $item['details'] ?? '']));
                        if ($line !== '') {
                            $out[] = '- '.$line;
                        }
                        break;

                    case 'references':
                        $line = implode(' — ', array_filter([$item['name'] ?? '', $item['role'] ?? '', $item['contact'] ?? '']));
                        if ($line !== '') {
                            $out[] = '- '.$line;
                        }
                        break;

                    default:
                        $line = implode(' — ', array_filter([$item['title'] ?? '', $item['subtitle'] ?? '', $item['date'] ?? '']));
                        if ($line !== '') {
                            $out[] = $line;
                        }
                        if (filled($item['description'] ?? null)) {
                            $out[] = str_replace('**', '', (string) $item['description']);
                        }
                        break;
                }
            }

            $out[] = '';
        }

        return trim(implode("\n", $out))."\n";
    }
}
