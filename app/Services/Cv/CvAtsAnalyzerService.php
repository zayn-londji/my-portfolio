<?php

namespace App\Services\Cv;

use App\Models\Resume;
use Illuminate\Support\Str;

class CvAtsAnalyzerService
{
    /** @var array<int, string> */
    private const ACTION_VERBS = [
        // French
        'pilot', 'conçu', 'concevoir', 'développ', 'optimis', 'génér', 'augment', 'dirig',
        'structur', 'déploy', 'automatis', 'lanc', 'anim', 'gér', 'coordonn', 'form',
        'audit', 'rédu', 'multipli', 'doubl', 'livr', 'intégr', 'cré', 'refon',
        'accélér', 'amélior', 'négoci', 'accompagn', 'supervis', 'défin', 'implement',
        'implément', 'administr', 'orchestr', 'architect', 'migr', 'analys', 'recrut',
        // English
        'led', 'lead', 'built', 'build', 'scaled', 'scale', 'launched', 'launch',
        'architected', 'improved', 'improve', 'managed', 'manage', 'delivered', 'deliver',
        'automated', 'automate', 'increased', 'increase', 'reduced', 'reduce', 'created',
        'developed', 'optimized', 'generated', 'designed', 'spearheaded', 'drove', 'owned',
        'migrated', 'integrated', 'streamlined', 'achieved', 'mentored', 'directed',
    ];

    /** @var array<int, string> */
    private const STOP_WORDS = [
        // FR
        'les', 'des', 'une', 'est', 'sont', 'pour', 'par', 'dans', 'avec', 'sur', 'aux',
        'ces', 'cet', 'cette', 'mais', 'donc', 'car', 'plus', 'moins', 'tout', 'tous',
        'toute', 'toutes', 'nous', 'vous', 'ils', 'elles', 'notre', 'votre', 'leur', 'leurs',
        'qui', 'que', 'quoi', 'dont', 'sans', 'sous', 'chez', 'vers', 'entre', 'comme',
        'être', 'etre', 'avoir', 'faire', 'ainsi', 'afin', 'selon', 'aussi', 'très', 'tres',
        'bien', 'poste', 'entreprise', 'équipe', 'equipe', 'missions', 'profil', 'recherchons',
        'recherche', 'candidat', 'candidats', 'expérience', 'experience', 'ans', 'année',
        'annees', 'mois', 'offre', 'emploi', 'travail', 'temps', 'plein', 'cdi', 'cdd',
        'remote', 'hybride', 'salaire', 'atout', 'atouts', 'maîtrise', 'maitrise', 'bon',
        'bonne', 'niveau', 'minimum', 'ideale', 'idéal', 'idéale', 'sera', 'seront',
        // EN
        'the', 'and', 'for', 'with', 'that', 'this', 'from', 'are', 'was', 'were', 'will',
        'have', 'has', 'had', 'not', 'but', 'you', 'your', 'our', 'their', 'they', 'who',
        'all', 'can', 'more', 'most', 'such', 'into', 'than', 'then', 'when', 'where',
        'what', 'which', 'while', 'about', 'after', 'before', 'other', 'strong', 'good',
        'work', 'working', 'team', 'role', 'company', 'years', 'year', 'experience', 'skills',
        'required', 'preferred', 'responsibilities', 'ability', 'join', 'looking', 'must',
        'using', 'within', 'across', 'including', 'bonus', 'plus', 'great', 'high', 'new',
    ];

    /** @var array<int, string> */
    private const KNOWN_PHRASES = [
        'google ads', 'meta ads', 'facebook ads', 'linkedin ads', 'tiktok ads',
        'google analytics', 'google tag manager', 'looker studio', 'power bi',
        'data studio', 'zoho crm', 'search console', 'core web vitals',
        'marketing automation', 'community management', 'growth marketing',
        'project management', 'scrum master', 'tailwind css', 'react native',
        'node js', 'ci cd', 'landing page', 'lead generation', 'seo local',
        'seo technique', 'content marketing', 'email marketing', 'social media',
    ];

    public function __construct(
        private readonly CvSchemaService $schema,
    ) {}

    /**
     * @return array{
     *   score: int,
     *   grade: string,
     *   word_count: int,
     *   estimated_pages: int,
     *   checks: array<int, array{key: string, label: string, status: string, points: int, max_points: int, hint: string}>,
     *   gaps: array<int, string>,
     *   job_match: ?array{match_percent: int, total_keywords: int, matched_keywords: array<int, string>, missing_keywords: array<int, string>}
     * }
     */
    public function analyze(Resume $resume, ?string $jobDescription = null): array
    {
        $basics = $resume->resolvedBasics();
        $sections = array_values(array_filter(
            $resume->resolvedSections(),
            fn (array $s): bool => (bool) ($s['enabled'] ?? true)
        ));

        $fullText = $this->extractFullText($basics, $sections);
        $wordCount = $this->countWords($fullText);
        $estimatedPages = $wordCount > 680 ? 2 : 1;

        $checks = [];

        // 1. Contact & Identity (15 pts)
        $contactPts = 0;
        $missingContact = [];
        if (filled($basics['full_name'] ?? '')) { $contactPts += 3; } else { $missingContact[] = 'nom'; }
        if (filled($basics['headline'] ?? '')) { $contactPts += 3; } else { $missingContact[] = 'titre'; }
        if (filled($basics['email'] ?? '')) { $contactPts += 3; } else { $missingContact[] = 'email'; }
        if (filled($basics['phone'] ?? '')) { $contactPts += 2; } else { $missingContact[] = 'téléphone'; }
        if (filled($basics['location'] ?? '')) { $contactPts += 2; } else { $missingContact[] = 'ville'; }
        $hasLink = filled($basics['website'] ?? '') || count(array_filter($basics['links'] ?? [], fn ($l) => filled($l['url'] ?? ''))) > 0;
        if ($hasLink) { $contactPts += 2; } else { $missingContact[] = 'lien LinkedIn/web'; }

        $checks[] = [
            'key' => 'contact',
            'label' => 'Coordonnées & Identité',
            'status' => $contactPts >= 13 ? 'pass' : ($contactPts >= 9 ? 'warn' : 'fail'),
            'points' => $contactPts,
            'max_points' => 15,
            'hint' => empty($missingContact)
                ? 'En-tête complet et prêt pour les recruteurs.'
                : 'À compléter : '.implode(', ', $missingContact).'.',
        ];

        // 2. Executive summary (15 pts)
        $summarySection = collect($sections)->firstWhere('type', 'summary');
        $summaryWords = $summarySection ? $this->countWords((string) ($summarySection['content'] ?? '')) : 0;
        if ($summaryWords >= 25 && $summaryWords <= 95) {
            $sumPts = 15;
            $sumStatus = 'pass';
            $sumHint = "Résumé bien calibré ({$summaryWords} mots).";
        } elseif ($summaryWords > 0) {
            $sumPts = 9;
            $sumStatus = 'warn';
            $sumHint = $summaryWords < 25
                ? "Résumé un peu court ({$summaryWords} mots — ciblez 30 à 80 mots)."
                : "Résumé dense ({$summaryWords} mots — essayez de synthétiser sous 90 mots).";
        } else {
            $sumPts = 0;
            $sumStatus = 'fail';
            $sumHint = 'Ajoutez un résumé exécutif de 3 à 4 lignes orienté valeur.';
        }

        $checks[] = [
            'key' => 'summary',
            'label' => 'Résumé exécutif calibré',
            'status' => $sumStatus,
            'points' => $sumPts,
            'max_points' => 15,
            'hint' => $sumHint,
        ];

        // Collect experience & project text
        $experienceItems = [];
        $projectItems = [];
        $educationItems = [];
        $skillsCount = 0;
        $languagesCount = 0;
        $emptyBlocks = 0;

        foreach ($sections as $sec) {
            $enabledItems = array_values(array_filter($sec['items'] ?? [], fn ($it) => (bool) ($it['enabled'] ?? true)));
            if ($sec['type'] !== 'summary' && empty($enabledItems) && blank($sec['content'] ?? '')) {
                $emptyBlocks++;
            }

            if ($sec['type'] === 'experience') {
                $experienceItems = array_merge($experienceItems, $enabledItems);
            } elseif ($sec['type'] === 'projects') {
                $projectItems = array_merge($projectItems, $enabledItems);
            } elseif ($sec['type'] === 'education') {
                $educationItems = array_merge($educationItems, $enabledItems);
            } elseif ($sec['type'] === 'skills') {
                foreach ($enabledItems as $sk) {
                    $skillsCount += count($this->schema->splitTags($sk['items'] ?? ''));
                }
            } elseif ($sec['type'] === 'languages') {
                $languagesCount += count($enabledItems);
            }
        }

        $expText = $this->extractExperienceAndProjectsText($experienceItems, $projectItems);
        $expLower = $this->normalizeText($expText);

        // 3. Action verbs (20 pts)
        $verbHits = 0;
        foreach (self::ACTION_VERBS as $verb) {
            if (str_contains($expLower, $this->normalizeText($verb))) {
                $verbHits++;
            }
        }
        $verbPts = min(20, $verbHits * 4);
        $checks[] = [
            'key' => 'action_verbs',
            'label' => 'Verbes d’action forts',
            'status' => $verbPts >= 16 ? 'pass' : ($verbPts >= 8 ? 'warn' : 'fail'),
            'points' => $verbPts,
            'max_points' => 20,
            'hint' => $verbHits >= 4
                ? "{$verbHits} verbes d’action détectés dans vos réalisations."
                : "Seulement {$verbHits} verbe(s) d’action fort(s) détecté(s) — commencez vos puces par « Piloté », « Conçu », « Automatisé », « Généré »…",
        ];

        // 4. Quantified results / KPIs (20 pts)
        preg_match_all('/(\+\s?\d+|\d+\s?\+|\d+(?:[.,]\d+)?\s?%|\d+\s?(?:€|eur|usd|\$|fcfa|xaf|k€|k\$|m€|m\$|x\b))/iu', $expText, $kpiMatches);
        $kpiHits = count($kpiMatches[0] ?? []);
        $kpiPts = min(20, $kpiHits * 5);
        $checks[] = [
            'key' => 'metrics',
            'label' => 'Résultats chiffrés & KPIs',
            'status' => $kpiPts >= 15 ? 'pass' : ($kpiPts >= 5 ? 'warn' : 'fail'),
            'points' => $kpiPts,
            'max_points' => 20,
            'hint' => $kpiHits >= 3
                ? "{$kpiHits} indicateurs chiffrés détectés (fort impact recruteur)."
                : "Ajoutez des chiffres concrets (%, €, leads, délais, +15 articles, 25+ audits) pour prouver votre impact.",
        ];

        // 5. Completeness & Skills structure (15 pts)
        $compPts = 0;
        $compHints = [];
        if (count($experienceItems) >= 1) { $compPts += 5; } else { $compHints[] = '1+ expérience'; }
        if (count($educationItems) >= 1) { $compPts += 3; } else { $compHints[] = '1+ formation'; }
        if ($skillsCount >= 5) { $compPts += 5; } elseif ($skillsCount > 0) { $compPts += 3; $compHints[] = '5+ compétences'; } else { $compHints[] = 'compétences'; }
        if ($languagesCount >= 1) { $compPts += 2; } else { $compHints[] = 'langues'; }

        $checks[] = [
            'key' => 'completeness',
            'label' => 'Structure & Compétences',
            'status' => $compPts >= 13 ? 'pass' : ($compPts >= 9 ? 'warn' : 'fail'),
            'points' => $compPts,
            'max_points' => 15,
            'hint' => empty($compHints)
                ? "{$skillsCount} compétences structurées et {$languagesCount} langue(s)."
                : 'À enrichir : '.implode(', ', $compHints).'.',
        ];

        // 6. Readability, density & timeline gaps (15 pts)
        $gaps = $this->detectChronologicalGaps($experienceItems);
        $readPts = 15;
        $readNotes = [];

        if ($wordCount < 180) {
            $readPts -= 7;
            $readNotes[] = "Contenu léger ({$wordCount} mots — visez 250 à 850 mots).";
        } elseif ($wordCount > 1050) {
            $readPts -= 4;
            $readNotes[] = "CV très long ({$wordCount} mots — synthétisez pour la lecture rapide).";
        }
        if ($emptyBlocks > 0) {
            $readPts -= min(4, $emptyBlocks * 2);
            $readNotes[] = "{$emptyBlocks} section(s) vide(s) activée(s) — masquez-la ou remplissez-la.";
        }
        if (count($gaps) > 0) {
            $readPts -= 4;
            $readNotes[] = 'Écart chronologique > 12 mois détecté.';
        }
        $readPts = max(0, $readPts);

        $checks[] = [
            'key' => 'readability',
            'label' => 'Lisibilité & Chronologie ATS',
            'status' => $readPts >= 13 ? 'pass' : ($readPts >= 8 ? 'warn' : 'fail'),
            'points' => $readPts,
            'max_points' => 15,
            'hint' => empty($readNotes)
                ? "Densité équilibrée ({$wordCount} mots) et chronologie cohérente."
                : implode(' ', $readNotes),
        ];

        $total = array_sum(array_column($checks, 'points'));
        $grade = match (true) {
            $total >= 85 => 'Excellent',
            $total >= 70 => 'Bon',
            $total >= 45 => 'À renforcer',
            default => 'Incomplet',
        };

        $jobText = trim((string) ($jobDescription ?? ''));
        $jobMatch = $jobText !== '' ? $this->matchJobDescription($fullText, $jobText) : null;

        return [
            'score' => $total,
            'grade' => $grade,
            'word_count' => $wordCount,
            'estimated_pages' => $estimatedPages,
            'checks' => $checks,
            'gaps' => $gaps,
            'job_match' => $jobMatch,
        ];
    }

    /**
     * @return array{match_percent: int, total_keywords: int, matched_keywords: array<int, string>, missing_keywords: array<int, string>}
     */
    private function matchJobDescription(string $cvText, string $jobText): array
    {
        $keywords = $this->extractJobKeywords($jobText);
        $cvNorm = ' '.$this->normalizeText($cvText).' ';

        $matched = [];
        $missing = [];

        foreach ($keywords as $kw) {
            $needle = $this->normalizeText($kw);
            if ($needle === '') {
                continue;
            }

            $found = str_contains($cvNorm, ' '.$needle.' ')
                || (strlen($needle) >= 4 && str_contains($cvNorm, $needle));

            if ($found) {
                $matched[] = $kw;
            } else {
                $missing[] = $kw;
            }
        }

        $total = count($matched) + count($missing);
        $pct = $total > 0 ? (int) round((count($matched) / $total) * 100) : 0;

        return [
            'match_percent' => $pct,
            'total_keywords' => $total,
            'matched_keywords' => array_slice($matched, 0, 25),
            'missing_keywords' => array_slice($missing, 0, 20),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function extractJobKeywords(string $jobText): array
    {
        $normalizedJob = $this->normalizeText($jobText);
        $foundPhrases = [];

        foreach (self::KNOWN_PHRASES as $phrase) {
            if (str_contains(' '.$normalizedJob.' ', ' '.$phrase.' ')) {
                $foundPhrases[$phrase] = 100;
            }
        }

        $rawTokens = preg_split('/[^\p{L}\p{N}#+-]+/u', $jobText) ?: [];
        $freq = [];
        $display = [];

        foreach ($rawTokens as $tok) {
            $clean = trim($tok, '.-+/');
            if ($clean === '') {
                continue;
            }

            $lower = $this->normalizeText($clean);
            $len = mb_strlen($lower);

            $isShortTech = in_array($lower, ['seo', 'sea', 'crm', 'erp', 'gtm', 'ga4', 'sql', 'php', 'css', 'api', 'b2b', 'b2c', 'ux', 'ui', 'kpi', 'roi', 'cmo', 'n8n', 'aws', 'git', 'ads'], true);
            if (! $isShortTech && ($len < 4 || is_numeric($lower))) {
                continue;
            }

            if (in_array($lower, self::STOP_WORDS, true)) {
                continue;
            }

            $freq[$lower] = ($freq[$lower] ?? 0) + 1;
            if (! isset($display[$lower])) {
                $display[$lower] = (preg_match('/^[A-Z0-9]{2,5}$/', $clean) === 1 || $isShortTech)
                    ? strtoupper($clean)
                    : mb_strtolower($clean);
            }
        }

        // Remove unigrams already represented inside high-value phrases
        foreach (array_keys($foundPhrases) as $phrase) {
            foreach (explode(' ', $phrase) as $part) {
                unset($freq[$part]);
            }
        }

        arsort($freq);

        $ordered = array_keys($foundPhrases);
        foreach (array_slice(array_keys($freq), 0, max(0, 35 - count($ordered))) as $k) {
            $ordered[] = $display[$k];
        }

        return array_values(array_slice(array_unique($ordered), 0, 35));
    }

    /**
     * @param  array<int, array<string, mixed>>  $experiences
     * @return array<int, string>
     */
    private function detectChronologicalGaps(array $experiences): array
    {
        $ranges = [];
        foreach ($experiences as $exp) {
            $start = $this->parseMonthIndex((string) ($exp['start_date'] ?? ''));
            if ($start === null) {
                continue;
            }
            $end = ($exp['current'] ?? false)
                ? ((int) now()->format('Y') * 12 + (int) now()->format('n'))
                : $this->parseMonthIndex((string) ($exp['end_date'] ?? ''), true);
            if ($end === null || $end < $start) {
                continue;
            }
            $ranges[] = ['start' => $start, 'end' => $end, 'label' => (string) ($exp['company'] ?: $exp['role'] ?: 'Expérience')];
        }

        if (count($ranges) < 2) {
            return [];
        }

        usort($ranges, fn ($a, $b) => $a['start'] <=> $b['start']);

        $gaps = [];
        $maxEnd = $ranges[0]['end'];
        for ($i = 1; $i < count($ranges); $i++) {
            $diff = $ranges[$i]['start'] - $maxEnd;
            if ($diff > 12) {
                $gaps[] = "Écart d’environ {$diff} mois avant « {$ranges[$i]['label']} ».";
            }
            if ($ranges[$i]['end'] > $maxEnd) {
                $maxEnd = $ranges[$i]['end'];
            }
        }

        return $gaps;
    }

    private function parseMonthIndex(string $date, bool $endOfYear = false): ?int
    {
        $raw = trim($date);
        if (preg_match('/^(\d{4})-(\d{2})$/', $raw, $m) === 1) {
            return ((int) $m[1]) * 12 + max(1, min(12, (int) $m[2]));
        }
        if (preg_match('/^(\d{4})$/', $raw, $m) === 1) {
            return ((int) $m[1]) * 12 + ($endOfYear ? 12 : 1);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $basics
     * @param  array<int, array<string, mixed>>  $sections
     */
    private function extractFullText(array $basics, array $sections): string
    {
        $chunks = [
            $basics['full_name'] ?? '',
            $basics['headline'] ?? '',
            $basics['tagline'] ?? '',
            $basics['location'] ?? '',
            $basics['mobility'] ?? '',
        ];

        foreach ($sections as $sec) {
            $chunks[] = $sec['title'] ?? '';
            $chunks[] = $sec['content'] ?? '';
            foreach ($sec['items'] ?? [] as $item) {
                if (! ($item['enabled'] ?? true)) {
                    continue;
                }
                foreach ($item as $k => $v) {
                    if (is_string($v) && ! in_array($k, ['id', 'url', 'start_date', 'end_date'], true)) {
                        $chunks[] = $v;
                    }
                }
            }
        }

        return str_replace('**', '', implode(' ', array_filter($chunks)));
    }

    /**
     * @param  array<int, array<string, mixed>>  $experiences
     * @param  array<int, array<string, mixed>>  $projects
     */
    private function extractExperienceAndProjectsText(array $experiences, array $projects): string
    {
        $chunks = [];
        foreach (array_merge($experiences, $projects) as $item) {
            foreach (['summary', 'highlights', 'description', 'impact', 'role', 'tags'] as $field) {
                if (filled($item[$field] ?? '')) {
                    $chunks[] = (string) $item[$field];
                }
            }
        }

        return str_replace('**', '', implode("\n", $chunks));
    }

    private function countWords(string $text): int
    {
        $clean = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
        if ($clean === '') {
            return 0;
        }

        return count(preg_split('/\s+/u', $clean) ?: []);
    }

    private function normalizeText(string $text): string
    {
        $lower = mb_strtolower($text);
        $ascii = Str::ascii($lower);

        return trim(preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $ascii) ?? '');
    }
}
