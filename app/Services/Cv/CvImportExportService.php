<?php

namespace App\Services\Cv;

use App\Models\Resume;
use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;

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

    /**
     * Accepts native "zayn-cv/v1" payloads and standard JSON Resume payloads.
     *
     * @param  array<string, mixed>  $payload
     * @return array{title: string, locale: string, template: string, is_master: bool, basics: array<string, mixed>, sections: array<int, array<string, mixed>>, design: array<string, mixed>}
     */
    public function fromJsonPayload(array $payload, User $user): array
    {
        // 1. Native zayn-cv/v1 format
        if (($payload['schema'] ?? null) === 'zayn-cv/v1' || (isset($payload['basics']) && isset($payload['sections']) && is_array($payload['sections']))) {
            $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [];
            $locale = array_key_exists((string) ($meta['locale'] ?? 'fr'), $this->schema->locales())
                ? (string) ($meta['locale'] ?? 'fr')
                : 'fr';
            $template = $this->schema->templateExists((string) ($meta['template'] ?? 'executive'))
                ? (string) ($meta['template'] ?? 'executive')
                : 'executive';

            $basics = $this->schema->normalizeBasics(is_array($payload['basics'] ?? null) ? $payload['basics'] : $this->schema->defaultBasics($user));
            $sections = $this->schema->normalizeSections(is_array($payload['sections'] ?? null) ? $payload['sections'] : [], $locale);
            $design = $this->schema->normalizeDesign(is_array($payload['design'] ?? null) ? $payload['design'] : [], $template);

            $title = trim((string) ($meta['title'] ?? $payload['title'] ?? ($basics['full_name'] ? 'CV — '.$basics['full_name'] : 'CV importé')));

            return [
                'title' => Str::limit($title !== '' ? $title : 'CV importé', 180, ''),
                'locale' => $locale,
                'template' => $template,
                'is_master' => false,
                'basics' => $basics,
                'sections' => $sections,
                'design' => $design,
            ];
        }

        // 2. Standard JSON Resume format
        if (isset($payload['basics']) && is_array($payload['basics'])) {
            return $this->convertJsonResume($payload);
        }

        throw new InvalidArgumentException('Format JSON non reconnu. Utilisez un export zayn-cv/v1 ou un fichier JSON Resume valide.');
    }

    /**
     * @param  array<string, mixed>  $jr
     * @return array{title: string, locale: string, template: string, is_master: bool, basics: array<string, mixed>, sections: array<int, array<string, mixed>>, design: array<string, mixed>}
     */
    private function convertJsonResume(array $jr): array
    {
        $locale = 'fr';
        $template = 'executive';
        $b = is_array($jr['basics'] ?? null) ? $jr['basics'] : [];
        $loc = is_array($b['location'] ?? null) ? $b['location'] : [];

        $locationParts = array_filter([
            trim((string) ($loc['city'] ?? '')),
            trim((string) ($loc['region'] ?? '')),
            trim((string) ($loc['countryCode'] ?? '')),
        ]);

        $links = [];
        foreach ((array) ($b['profiles'] ?? []) as $profile) {
            if (! is_array($profile)) {
                continue;
            }
            $network = trim((string) ($profile['network'] ?? 'Lien'));
            $links[] = [
                'label' => $network !== '' ? $network : 'Lien',
                'url' => trim((string) ($profile['url'] ?? '')),
                'platform' => strtolower($network) ?: 'link',
            ];
        }

        $basics = $this->schema->normalizeBasics([
            'full_name' => (string) ($b['name'] ?? ''),
            'headline' => (string) ($b['label'] ?? ''),
            'tagline' => '',
            'email' => (string) ($b['email'] ?? ''),
            'phone' => (string) ($b['phone'] ?? ''),
            'location' => implode(', ', $locationParts),
            'mobility' => '',
            'website' => (string) ($b['url'] ?? $b['website'] ?? ''),
            'links' => $links,
            'kpis' => [],
        ]);

        $sections = [];

        if (filled($b['summary'] ?? null)) {
            $sections[] = [
                'id' => Str::uuid()->toString(),
                'type' => 'summary',
                'title' => $this->schema->defaultSectionTitle('summary', $locale),
                'enabled' => true,
                'column' => 'main',
                'content' => (string) $b['summary'],
                'items' => [],
            ];
        }

        if (! empty($jr['work']) && is_array($jr['work'])) {
            $items = [];
            foreach ($jr['work'] as $w) {
                if (! is_array($w)) {
                    continue;
                }
                $end = trim((string) ($w['endDate'] ?? ''));
                $highlights = array_filter(array_map('strval', (array) ($w['highlights'] ?? [])));
                $items[] = [
                    'id' => Str::uuid()->toString(),
                    'enabled' => true,
                    'role' => (string) ($w['position'] ?? ''),
                    'company' => (string) ($w['name'] ?? $w['company'] ?? ''),
                    'location' => (string) ($w['location'] ?? ''),
                    'start_date' => $this->shortDate((string) ($w['startDate'] ?? '')),
                    'end_date' => $this->shortDate($end),
                    'current' => $end === '',
                    'summary' => (string) ($w['summary'] ?? ''),
                    'highlights' => implode("\n", $highlights),
                    'tags' => '',
                    'url' => (string) ($w['url'] ?? ''),
                ];
            }
            $sections[] = [
                'id' => Str::uuid()->toString(),
                'type' => 'experience',
                'title' => $this->schema->defaultSectionTitle('experience', $locale),
                'enabled' => true,
                'column' => 'main',
                'content' => '',
                'items' => $items,
            ];
        }

        if (! empty($jr['education']) && is_array($jr['education'])) {
            $items = [];
            foreach ($jr['education'] as $ed) {
                if (! is_array($ed)) {
                    continue;
                }
                $degreeParts = array_filter([
                    trim((string) ($ed['studyType'] ?? '')),
                    trim((string) ($ed['area'] ?? '')),
                ]);
                $end = trim((string) ($ed['endDate'] ?? ''));
                $items[] = [
                    'id' => Str::uuid()->toString(),
                    'enabled' => true,
                    'degree' => implode(' — ', $degreeParts),
                    'school' => (string) ($ed['institution'] ?? ''),
                    'location' => '',
                    'start_date' => $this->shortDate((string) ($ed['startDate'] ?? '')),
                    'end_date' => $this->shortDate($end),
                    'current' => $end === '',
                    'details' => (string) ($ed['score'] ?? ''),
                ];
            }
            $sections[] = [
                'id' => Str::uuid()->toString(),
                'type' => 'education',
                'title' => $this->schema->defaultSectionTitle('education', $locale),
                'enabled' => true,
                'column' => 'main',
                'content' => '',
                'items' => $items,
            ];
        }

        if (! empty($jr['projects']) && is_array($jr['projects'])) {
            $items = [];
            foreach ($jr['projects'] as $p) {
                if (! is_array($p)) {
                    continue;
                }
                $highlights = array_filter(array_map('strval', (array) ($p['highlights'] ?? [])));
                $items[] = [
                    'id' => Str::uuid()->toString(),
                    'enabled' => true,
                    'name' => (string) ($p['name'] ?? ''),
                    'role' => is_array($p['roles'] ?? null) ? implode(', ', $p['roles']) : '',
                    'date' => $this->shortDate((string) ($p['startDate'] ?? '')),
                    'url' => (string) ($p['url'] ?? ''),
                    'impact' => implode(' · ', array_slice($highlights, 0, 2)),
                    'description' => (string) ($p['description'] ?? ''),
                    'tags' => is_array($p['keywords'] ?? null) ? implode(', ', $p['keywords']) : '',
                ];
            }
            $sections[] = [
                'id' => Str::uuid()->toString(),
                'type' => 'projects',
                'title' => $this->schema->defaultSectionTitle('projects', $locale),
                'enabled' => true,
                'column' => 'main',
                'content' => '',
                'items' => $items,
            ];
        }

        if (! empty($jr['skills']) && is_array($jr['skills'])) {
            $items = [];
            foreach ($jr['skills'] as $s) {
                if (! is_array($s)) {
                    continue;
                }
                $items[] = [
                    'id' => Str::uuid()->toString(),
                    'enabled' => true,
                    'category' => (string) ($s['name'] ?? ''),
                    'items' => is_array($s['keywords'] ?? null) ? implode(', ', $s['keywords']) : '',
                    'level' => 80,
                ];
            }
            $sections[] = [
                'id' => Str::uuid()->toString(),
                'type' => 'skills',
                'title' => $this->schema->defaultSectionTitle('skills', $locale),
                'enabled' => true,
                'column' => 'sidebar',
                'content' => '',
                'items' => $items,
            ];
        }

        if (! empty($jr['languages']) && is_array($jr['languages'])) {
            $items = [];
            foreach ($jr['languages'] as $l) {
                if (! is_array($l)) {
                    continue;
                }
                $items[] = [
                    'id' => Str::uuid()->toString(),
                    'enabled' => true,
                    'name' => (string) ($l['language'] ?? ''),
                    'level_label' => (string) ($l['fluency'] ?? ''),
                    'level' => 80,
                ];
            }
            $sections[] = [
                'id' => Str::uuid()->toString(),
                'type' => 'languages',
                'title' => $this->schema->defaultSectionTitle('languages', $locale),
                'enabled' => true,
                'column' => 'sidebar',
                'content' => '',
                'items' => $items,
            ];
        }

        if (! empty($jr['certificates']) && is_array($jr['certificates'])) {
            $items = [];
            foreach ($jr['certificates'] as $c) {
                if (! is_array($c)) {
                    continue;
                }
                $items[] = [
                    'id' => Str::uuid()->toString(),
                    'enabled' => true,
                    'name' => (string) ($c['name'] ?? ''),
                    'issuer' => (string) ($c['issuer'] ?? ''),
                    'date' => $this->shortDate((string) ($c['date'] ?? '')),
                    'credential_id' => '',
                    'url' => (string) ($c['url'] ?? ''),
                ];
            }
            $sections[] = [
                'id' => Str::uuid()->toString(),
                'type' => 'certifications',
                'title' => $this->schema->defaultSectionTitle('certifications', $locale),
                'enabled' => true,
                'column' => 'sidebar',
                'content' => '',
                'items' => $items,
            ];
        }

        if (! empty($jr['interests']) && is_array($jr['interests'])) {
            $items = [];
            foreach ($jr['interests'] as $in) {
                if (! is_array($in)) {
                    continue;
                }
                $items[] = [
                    'id' => Str::uuid()->toString(),
                    'enabled' => true,
                    'label' => (string) ($in['name'] ?? ''),
                    'details' => is_array($in['keywords'] ?? null) ? implode(', ', $in['keywords']) : '',
                ];
            }
            $sections[] = [
                'id' => Str::uuid()->toString(),
                'type' => 'interests',
                'title' => $this->schema->defaultSectionTitle('interests', $locale),
                'enabled' => true,
                'column' => 'sidebar',
                'content' => '',
                'items' => $items,
            ];
        }

        $title = $basics['full_name'] !== '' ? 'CV — '.$basics['full_name'] : 'CV importé (JSON Resume)';

        return [
            'title' => Str::limit($title, 180, ''),
            'locale' => $locale,
            'template' => $template,
            'is_master' => false,
            'basics' => $basics,
            'sections' => $this->schema->normalizeSections($sections, $locale),
            'design' => $this->schema->defaultDesign($template),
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

    private function shortDate(string $date): string
    {
        $trimmed = trim($date);
        if (preg_match('/^(\d{4}-\d{2})-\d{2}$/', $trimmed, $m) === 1) {
            return $m[1];
        }

        return $trimmed;
    }
}
