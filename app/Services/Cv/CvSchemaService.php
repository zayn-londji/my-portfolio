<?php

namespace App\Services\Cv;

use App\Models\CaseStudy;
use App\Models\User;
use Illuminate\Support\Str;

class CvSchemaService
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public function templates(): array
    {
        return [
            'timeline-ribbon' => [
                'key' => 'timeline-ribbon',
                'name' => 'Timeline & Bandeau',
                'badge' => 'Signature',
                'tagline' => 'Bandeau contact encadré, colonne teintée continue et timeline à nœuds creux.',
                'layout' => 'sidebar-left',
                'supports_sidebar' => true,
                'timeline' => true,
                'header_summary' => true,
                'preview_colors' => ['#0f172a', '#0ea5e9', '#d9f4fa'],
                'default_design' => [
                    'primary_color' => '#0f172a',
                    'accent_color' => '#0ea5e9',
                    'text_color' => '#1e293b',
                    'muted_color' => '#64748b',
                    'sidebar_bg' => '#d9f4fa',
                    'font_pairing' => 'jakarta-jakarta',
                    'divider_style' => 'none',
                    'skills_style' => 'bullet-list',
                    'sidebar_width' => 33,
                    'section_gap' => 20,
                    'item_gap' => 12,
                    'show_photo' => true,
                    'photo_shape' => 'square',
                    'show_icons' => true,
                ],
            ],
            'organic-timeline' => [
                'key' => 'organic-timeline',
                'name' => 'Éditorial Timeline',
                'badge' => 'Timeline',
                'tagline' => 'En-tête courbe épuré, 2 colonnes claires et timeline verticale sombre.',
                'layout' => 'sidebar-left',
                'supports_sidebar' => true,
                'timeline' => true,
                'header_summary' => true,
                'preview_colors' => ['#0f2942', '#475569', '#f1f5f9'],
                'default_design' => [
                    'primary_color' => '#0f2942',
                    'accent_color' => '#475569',
                    'text_color' => '#1f2937',
                    'muted_color' => '#6b7280',
                    'sidebar_bg' => '#f8fafc',
                    'font_pairing' => 'dmsans-inter',
                    'divider_style' => 'none',
                    'skills_style' => 'dots',
                    'sidebar_width' => 31,
                    'section_gap' => 20,
                    'item_gap' => 12,
                    'show_photo' => true,
                    'photo_shape' => 'rounded',
                    'show_icons' => true,
                ],
            ],
            'harvard-ats' => [
                'key' => 'harvard-ats',
                'name' => 'Harvard / ATS Pure',
                'badge' => 'ATS',
                'tagline' => '1 colonne classique, filets fins aérés, 100 % lisible par les robots ATS.',
                'layout' => 'single',
                'supports_sidebar' => false,
                'timeline' => false,
                'header_summary' => false,
                'preview_colors' => ['#111827', '#374151', '#f9fafb'],
                'default_design' => [
                    'primary_color' => '#111827',
                    'accent_color' => '#1f2937',
                    'text_color' => '#111827',
                    'muted_color' => '#4b5563',
                    'sidebar_bg' => '#ffffff',
                    'font_pairing' => 'merriweather-inter',
                    'divider_style' => 'underline-thin',
                    'section_gap' => 18,
                    'item_gap' => 10,
                    'show_photo' => false,
                    'show_icons' => false,
                    'skills_style' => 'ats-list',
                ],
            ],
            'executive' => [
                'key' => 'executive',
                'name' => 'Executive Dirigeant',
                'badge' => 'Direction',
                'tagline' => 'En-tête éditorial sobre, KPIs fins et lignes de séparation généreusement aérées.',
                'layout' => 'single',
                'supports_sidebar' => false,
                'timeline' => false,
                'header_summary' => false,
                'preview_colors' => ['#0d1118', '#2563eb', '#f3f4f6'],
                'default_design' => [
                    'primary_color' => '#0d1118',
                    'accent_color' => '#2563eb',
                    'text_color' => '#1f2937',
                    'muted_color' => '#5b6472',
                    'sidebar_bg' => '#f8fafc',
                    'font_pairing' => 'jakarta-jakarta',
                    'divider_style' => 'top-rule',
                    'section_gap' => 20,
                    'item_gap' => 12,
                    'show_photo' => true,
                    'photo_shape' => 'rounded',
                    'show_icons' => true,
                    'skills_style' => 'grid-2',
                ],
            ],
            'modern-left' => [
                'key' => 'modern-left',
                'name' => 'Modern Split Gauche',
                'badge' => '2 col.',
                'tagline' => 'Colonne latérale sombre continue multi-pages et barres d’accent nettes.',
                'layout' => 'sidebar-left',
                'supports_sidebar' => true,
                'timeline' => false,
                'header_summary' => false,
                'preview_colors' => ['#0f172a', '#38bdf8', '#f1f5f9'],
                'default_design' => [
                    'primary_color' => '#0f172a',
                    'accent_color' => '#38bdf8',
                    'text_color' => '#1e293b',
                    'muted_color' => '#64748b',
                    'sidebar_bg' => '#0f172a',
                    'font_pairing' => 'jakarta-jakarta',
                    'divider_style' => 'accent-bar',
                    'section_gap' => 20,
                    'item_gap' => 11,
                    'show_photo' => true,
                    'photo_shape' => 'circle',
                    'show_icons' => true,
                    'sidebar_width' => 33,
                    'skills_style' => 'bars',
                ],
            ],
            'modern-right' => [
                'key' => 'modern-right',
                'name' => 'Modern Split Droite',
                'badge' => '2 col.',
                'tagline' => 'Expériences immédiatement à gauche, infos et compétences sur colonne droite continue.',
                'layout' => 'sidebar-right',
                'supports_sidebar' => true,
                'timeline' => false,
                'header_summary' => false,
                'preview_colors' => ['#111827', '#0f766e', '#f4f7f6'],
                'default_design' => [
                    'primary_color' => '#111827',
                    'accent_color' => '#0f766e',
                    'text_color' => '#1f2937',
                    'muted_color' => '#6b7280',
                    'sidebar_bg' => '#f4f7f6',
                    'font_pairing' => 'dmsans-inter',
                    'divider_style' => 'underline-thin',
                    'section_gap' => 20,
                    'item_gap' => 11,
                    'show_photo' => true,
                    'photo_shape' => 'rounded',
                    'show_icons' => true,
                    'sidebar_width' => 31,
                    'skills_style' => 'dots',
                ],
            ],
            'swiss-grid' => [
                'key' => 'swiss-grid',
                'name' => 'Swiss Grid Minimal',
                'badge' => 'Suisse',
                'tagline' => 'Grille typographique suisse, filets fins horizontaux avec air généreux dessous.',
                'layout' => 'swiss',
                'supports_sidebar' => false,
                'timeline' => false,
                'header_summary' => false,
                'preview_colors' => ['#111111', '#dc2626', '#f5f5f5'],
                'default_design' => [
                    'primary_color' => '#111111',
                    'accent_color' => '#dc2626',
                    'text_color' => '#171717',
                    'muted_color' => '#525252',
                    'sidebar_bg' => '#fafafa',
                    'font_pairing' => 'inter-inter',
                    'divider_style' => 'top-rule',
                    'section_gap' => 18,
                    'item_gap' => 11,
                    'show_photo' => false,
                    'show_icons' => false,
                    'skills_style' => 'ats-list',
                ],
            ],
            'kora-editorial' => [
                'key' => 'kora-editorial',
                'name' => 'Kora Editorial',
                'badge' => 'Éditorial',
                'tagline' => 'Signature crème éditoriale, bandeau anthracite et accent bleu ZL.',
                'layout' => 'sidebar-left',
                'supports_sidebar' => true,
                'timeline' => false,
                'header_summary' => false,
                'preview_colors' => ['#0d1118', '#2563eb', '#f5f5e9'],
                'default_design' => [
                    'primary_color' => '#0d1118',
                    'accent_color' => '#2563eb',
                    'text_color' => '#1c1c1c',
                    'muted_color' => '#616161',
                    'sidebar_bg' => '#f5f5e9',
                    'font_pairing' => 'syne-jakarta',
                    'divider_style' => 'accent-bar',
                    'section_gap' => 19,
                    'item_gap' => 11,
                    'show_photo' => true,
                    'photo_shape' => 'rounded',
                    'show_icons' => true,
                    'sidebar_width' => 32,
                    'skills_style' => 'pills',
                ],
            ],
            'tech-compact' => [
                'key' => 'tech-compact',
                'name' => 'Tech / Product Compact',
                'badge' => 'Compact',
                'tagline' => 'Haute densité maîtrisée, colonne continue et stack lisible sur 1 page.',
                'layout' => 'sidebar-left',
                'supports_sidebar' => true,
                'timeline' => false,
                'header_summary' => false,
                'preview_colors' => ['#0b1220', '#4f46e5', '#eef2ff'],
                'default_design' => [
                    'primary_color' => '#0b1220',
                    'accent_color' => '#4f46e5',
                    'text_color' => '#1e293b',
                    'muted_color' => '#475569',
                    'sidebar_bg' => '#f8fafc',
                    'font_pairing' => 'jetbrains-inter',
                    'divider_style' => 'underline-thin',
                    'section_gap' => 14,
                    'item_gap' => 8,
                    'show_photo' => false,
                    'show_icons' => true,
                    'sidebar_width' => 30,
                    'density' => 'compact',
                    'font_size_scale' => 94,
                    'line_height' => 1.34,
                    'margin_mm' => 10,
                    'margin_top_mm' => 13,
                    'margin_bottom_mm' => 11,
                    'skills_style' => 'pills',
                ],
            ],
        ];
    }

    public function templateExists(string $key): bool
    {
        return array_key_exists($key, $this->templates());
    }

    /**
     * @return array<string, mixed>
     */
    public function templateMeta(string $key): array
    {
        $templates = $this->templates();

        return $templates[$key] ?? $templates['executive'];
    }

    /**
     * @return array<string, array{label: string, default_column: string, singleton?: bool}>
     */
    public function sectionTypes(): array
    {
        return [
            'summary' => ['label' => 'Résumé exécutif', 'default_column' => 'main', 'singleton' => true],
            'experience' => ['label' => 'Expériences', 'default_column' => 'main'],
            'education' => ['label' => 'Formation', 'default_column' => 'main'],
            'skills' => ['label' => 'Compétences', 'default_column' => 'sidebar'],
            'languages' => ['label' => 'Langues', 'default_column' => 'sidebar'],
            'projects' => ['label' => 'Projets & Réalisations', 'default_column' => 'main'],
            'certifications' => ['label' => 'Certifications', 'default_column' => 'sidebar'],
            'publications' => ['label' => 'Publications & Conférences', 'default_column' => 'main'],
            'awards' => ['label' => 'Distinctions & Prix', 'default_column' => 'sidebar'],
            'volunteering' => ['label' => 'Bénévolat & Engagement', 'default_column' => 'main'],
            'interests' => ['label' => 'Centres d’intérêt', 'default_column' => 'sidebar'],
            'references' => ['label' => 'Références', 'default_column' => 'main'],
            'custom' => ['label' => 'Section personnalisée', 'default_column' => 'main'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function locales(): array
    {
        return [
            'fr' => 'Français',
            'en' => 'English',
            'es' => 'Español',
            'de' => 'Deutsch',
        ];
    }

    /**
     * @return array<string, array{label: string, primary: string, accent: string, sidebar_bg: string}>
     */
    public function colorPalettes(): array
    {
        return [
            'zayn-blue' => [
                'label' => 'Bleu Signature',
                'primary' => '#0d1118',
                'accent' => '#2563eb',
                'sidebar_bg' => '#f5f5e9',
            ],
            'obsidian-slate' => [
                'label' => 'Anthracite Dark',
                'primary' => '#0f172a',
                'accent' => '#38bdf8',
                'sidebar_bg' => '#0f172a',
            ],
            'emerald-exec' => [
                'label' => 'Émeraude Exécutif',
                'primary' => '#064e3b',
                'accent' => '#059669',
                'sidebar_bg' => '#ecfdf5',
            ],
            'burgundy-classic' => [
                'label' => 'Bordeaux Classique',
                'primary' => '#3b0a1a',
                'accent' => '#9f1239',
                'sidebar_bg' => '#fdf2f4',
            ],
            'indigo-tech' => [
                'label' => 'Indigo Tech',
                'primary' => '#0b1220',
                'accent' => '#4f46e5',
                'sidebar_bg' => '#eef2ff',
            ],
            'mono-ink' => [
                'label' => 'Noir & Encre',
                'primary' => '#111827',
                'accent' => '#374151',
                'sidebar_bg' => '#f3f4f6',
            ],
        ];
    }

    /**
     * @return array<string, array{label: string, heading: string, body: string, google_fonts_query: string}>
     */
    public function fontPairings(): array
    {
        return [
            'jakarta-jakarta' => [
                'label' => 'Plus Jakarta Sans (Éditorial)',
                'heading' => "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif",
                'body' => "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif",
                'google_fonts_query' => 'family=Plus+Jakarta+Sans:wght@400;500;600;700;800',
            ],
            'syne-jakarta' => [
                'label' => 'Syne + Plus Jakarta (Kora)',
                'heading' => "'Syne', 'Plus Jakarta Sans', ui-sans-serif, sans-serif",
                'body' => "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif",
                'google_fonts_query' => 'family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Syne:wght@600;700;800',
            ],
            'inter-inter' => [
                'label' => 'Inter (Swiss / Minimal)',
                'heading' => "'Inter', ui-sans-serif, system-ui, sans-serif",
                'body' => "'Inter', ui-sans-serif, system-ui, sans-serif",
                'google_fonts_query' => 'family=Inter:wght@400;500;600;700;800',
            ],
            'dmsans-inter' => [
                'label' => 'DM Sans + Inter (Moderne)',
                'heading' => "'DM Sans', 'Inter', ui-sans-serif, sans-serif",
                'body' => "'Inter', ui-sans-serif, system-ui, sans-serif",
                'google_fonts_query' => 'family=DM+Sans:wght@500;600;700&family=Inter:wght@400;500;600;700',
            ],
            'merriweather-inter' => [
                'label' => 'Merriweather + Inter (Classique ATS)',
                'heading' => "'Merriweather', Georgia, serif",
                'body' => "'Inter', ui-sans-serif, system-ui, sans-serif",
                'google_fonts_query' => 'family=Inter:wght@400;500;600;700&family=Merriweather:wght@400;700;900',
            ],
            'jetbrains-inter' => [
                'label' => 'Space Grotesk + Inter (Tech)',
                'heading' => "'Space Grotesk', 'Inter', ui-sans-serif, sans-serif",
                'body' => "'Inter', ui-sans-serif, system-ui, sans-serif",
                'google_fonts_query' => 'family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function uiStrings(string $locale): array
    {
        return match ($locale) {
            'en' => [
                'present' => 'Present',
                'contact' => 'Contact',
                'links' => 'Links',
                'social_links' => 'Links & Social',
                'profile' => 'Profile',
                'mobility' => 'Availability / Mobility',
                'key_figures' => 'Key Highlights',
                'page' => 'Page',
            ],
            'es' => [
                'present' => 'Actualidad',
                'contact' => 'Contacto',
                'links' => 'Enlaces',
                'social_links' => 'Redes y Enlaces',
                'profile' => 'Perfil',
                'mobility' => 'Disponibilidad / Movilidad',
                'key_figures' => 'Indicadores clave',
                'page' => 'Página',
            ],
            'de' => [
                'present' => 'Heute',
                'contact' => 'Kontakt',
                'links' => 'Links',
                'social_links' => 'Links & Profile',
                'profile' => 'Profil',
                'mobility' => 'Verfügbarkeit / Mobilität',
                'key_figures' => 'Kennzahlen',
                'page' => 'Seite',
            ],
            default => [
                'present' => 'Aujourd’hui',
                'contact' => 'Contact',
                'links' => 'Liens',
                'social_links' => 'Réseaux & Liens',
                'profile' => 'Profil',
                'mobility' => 'Disponibilité / Mobilité',
                'key_figures' => 'Chiffres clés',
                'page' => 'Page',
            ],
        };
    }

    public function defaultSectionTitle(string $type, string $locale = 'fr'): string
    {
        $map = [
            'fr' => [
                'summary' => 'Résumé exécutif',
                'experience' => 'Expériences professionnelles',
                'education' => 'Formation & Diplômes',
                'skills' => 'Compétences',
                'languages' => 'Langues',
                'projects' => 'Projets & Réalisations',
                'certifications' => 'Certifications',
                'publications' => 'Publications & Conférences',
                'awards' => 'Distinctions & Prix',
                'volunteering' => 'Engagements & Bénévolat',
                'interests' => 'Centres d’intérêt',
                'references' => 'Références',
                'custom' => 'Section personnalisée',
            ],
            'en' => [
                'summary' => 'Executive Summary',
                'experience' => 'Experience',
                'education' => 'Education',
                'skills' => 'Skills',
                'languages' => 'Languages',
                'projects' => 'Projects & Achievements',
                'certifications' => 'Certifications',
                'publications' => 'Publications & Talks',
                'awards' => 'Awards & Honors',
                'volunteering' => 'Volunteering',
                'interests' => 'Interests',
                'references' => 'References',
                'custom' => 'Custom Section',
            ],
            'es' => [
                'summary' => 'Resumen ejecutivo',
                'experience' => 'Experiencia profesional',
                'education' => 'Formación',
                'skills' => 'Habilidades',
                'languages' => 'Idiomas',
                'projects' => 'Proyectos',
                'certifications' => 'Certificaciones',
                'publications' => 'Publicaciones',
                'awards' => 'Premios',
                'volunteering' => 'Voluntariado',
                'interests' => 'Intereses',
                'references' => 'Referencias',
                'custom' => 'Sección personalizada',
            ],
            'de' => [
                'summary' => 'Profil',
                'experience' => 'Berufserfahrung',
                'education' => 'Ausbildung',
                'skills' => 'Kompetenzen',
                'languages' => 'Sprachen',
                'projects' => 'Projekte',
                'certifications' => 'Zertifizierungen',
                'publications' => 'Publikationen',
                'awards' => 'Auszeichnungen',
                'volunteering' => 'Ehrenamt',
                'interests' => 'Interessen',
                'references' => 'Referenzen',
                'custom' => 'Benutzerdefinierter Abschnitt',
            ],
        ];

        $lang = $map[$locale] ?? $map['fr'];

        return $lang[$type] ?? ucfirst($type);
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultBasics(?User $user = null): array
    {
        return [
            'full_name' => $user?->name ?: 'Votre Nom',
            'headline' => 'Titre de votre poste ou positionnement',
            'tagline' => '',
            'email' => $user?->email ?: '',
            'phone' => $user?->phone ?: '',
            'location' => $user?->country ?: '',
            'mobility' => '',
            'website' => '',
            'links' => [],
            'kpis' => [],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function defaultSections(string $locale = 'fr'): array
    {
        $isEn = $locale === 'en';

        return [
            [
                'id' => Str::uuid()->toString(),
                'type' => 'summary',
                'title' => $this->defaultSectionTitle('summary', $locale),
                'enabled' => true,
                'column' => 'main',
                'content' => $isEn
                    ? 'Results-driven professional with a strong track record in delivering measurable business impact across strategy, operations, and execution.'
                    : 'Professionnel orienté résultats avec une solide expérience dans la conception de systèmes, le pilotage de projets et la croissance mesurable.',
                'items' => [],
            ],
            [
                'id' => Str::uuid()->toString(),
                'type' => 'experience',
                'title' => $this->defaultSectionTitle('experience', $locale),
                'enabled' => true,
                'column' => 'main',
                'content' => '',
                'items' => [
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'role' => $isEn ? 'Role / Position Title' : 'Intitulé du poste',
                        'company' => $isEn ? 'Company Name' : 'Nom de l’entreprise',
                        'location' => $isEn ? 'City, Country' : 'Ville, Pays',
                        'start_date' => '2023-01',
                        'end_date' => '',
                        'current' => true,
                        'summary' => '',
                        'highlights' => $isEn
                            ? "Led key initiative resulting in **+35% efficiency**.\nManaged cross-functional team of 5 specialists."
                            : "Piloté un projet stratégique ayant généré **+35 % de performance**.\nCoordonné une équipe pluridisciplinaire de 5 personnes.",
                        'tags' => '',
                        'url' => '',
                    ],
                ],
            ],
            [
                'id' => Str::uuid()->toString(),
                'type' => 'education',
                'title' => $this->defaultSectionTitle('education', $locale),
                'enabled' => true,
                'column' => 'main',
                'content' => '',
                'items' => [
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'degree' => $isEn ? 'Master / Bachelor Degree' : 'Diplôme / Master / Licence',
                        'school' => $isEn ? 'University / School' : 'Université / École',
                        'location' => '',
                        'start_date' => '2018',
                        'end_date' => '2021',
                        'current' => false,
                        'details' => '',
                    ],
                ],
            ],
            [
                'id' => Str::uuid()->toString(),
                'type' => 'projects',
                'title' => $this->defaultSectionTitle('projects', $locale),
                'enabled' => true,
                'column' => 'main',
                'content' => '',
                'items' => [],
            ],
            [
                'id' => Str::uuid()->toString(),
                'type' => 'skills',
                'title' => $this->defaultSectionTitle('skills', $locale),
                'enabled' => true,
                'column' => 'sidebar',
                'content' => '',
                'items' => [
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'category' => $isEn ? 'Core Expertise' : 'Domaine principal',
                        'items' => $isEn ? 'Strategy, Analytics, Project Management' : 'Stratégie, Pilotage, Analyse de données',
                        'level' => 85,
                    ],
                ],
            ],
            [
                'id' => Str::uuid()->toString(),
                'type' => 'languages',
                'title' => $this->defaultSectionTitle('languages', $locale),
                'enabled' => true,
                'column' => 'sidebar',
                'content' => '',
                'items' => [
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'name' => $isEn ? 'English' : 'Français',
                        'level_label' => $isEn ? 'Native / C2' : 'Langue maternelle / C2',
                        'level' => 100,
                    ],
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'name' => $isEn ? 'French' : 'Anglais',
                        'level_label' => $isEn ? 'Fluent / C1' : 'Courant / C1',
                        'level' => 85,
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultDesign(string $template = 'executive'): array
    {
        $base = [
            'primary_color' => '#0d1118',
            'accent_color' => '#2563eb',
            'text_color' => '#1f2937',
            'muted_color' => '#5b6472',
            'sidebar_bg' => '#f5f5e9',
            'font_pairing' => 'jakarta-jakarta',
            'page_format' => 'A4',
            'density' => 'balanced',
            'font_size_scale' => 100,
            'line_height' => 1.48,
            'summary_line_height' => 1.62,
            'header_gap' => 9,
            'margin_mm' => 13,
            'margin_top_mm' => 16,
            'margin_bottom_mm' => 14,
            'sidebar_width' => 32,
            'section_gap' => 20,
            'item_gap' => 12,
            'bullet_gap' => 4,
            'divider_style' => 'underline-thin',
            'date_format' => 'month_year',
            'show_photo' => true,
            'photo_shape' => 'rounded',
            'show_icons' => true,
            'social_links_placement' => 'ribbon',
            'tags_style' => 'subtle',
            'skills_style' => 'pills',
            'header_align' => 'left',
        ];

        $meta = $this->templateMeta($template);

        return array_merge($base, $meta['default_design'] ?? []);
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultItemForSection(string $type): array
    {
        $id = Str::uuid()->toString();

        return match ($type) {
            'experience' => [
                'id' => $id,
                'enabled' => true,
                'role' => '',
                'company' => '',
                'location' => '',
                'start_date' => '',
                'end_date' => '',
                'current' => false,
                'summary' => '',
                'highlights' => '',
                'tags' => '',
                'url' => '',
            ],
            'education' => [
                'id' => $id,
                'enabled' => true,
                'degree' => '',
                'school' => '',
                'location' => '',
                'start_date' => '',
                'end_date' => '',
                'current' => false,
                'details' => '',
            ],
            'skills' => [
                'id' => $id,
                'enabled' => true,
                'category' => '',
                'items' => '',
                'level' => 80,
            ],
            'languages' => [
                'id' => $id,
                'enabled' => true,
                'name' => '',
                'level_label' => 'B2 / Courant',
                'level' => 75,
            ],
            'projects' => [
                'id' => $id,
                'enabled' => true,
                'name' => '',
                'role' => '',
                'date' => '',
                'url' => '',
                'impact' => '',
                'description' => '',
                'tags' => '',
            ],
            'certifications' => [
                'id' => $id,
                'enabled' => true,
                'name' => '',
                'issuer' => '',
                'date' => '',
                'credential_id' => '',
                'url' => '',
            ],
            'publications' => [
                'id' => $id,
                'enabled' => true,
                'title' => '',
                'publisher' => '',
                'date' => '',
                'url' => '',
                'summary' => '',
            ],
            'awards' => [
                'id' => $id,
                'enabled' => true,
                'title' => '',
                'issuer' => '',
                'date' => '',
                'summary' => '',
            ],
            'volunteering' => [
                'id' => $id,
                'enabled' => true,
                'role' => '',
                'organization' => '',
                'start_date' => '',
                'end_date' => '',
                'current' => false,
                'summary' => '',
            ],
            'interests' => [
                'id' => $id,
                'enabled' => true,
                'label' => '',
                'details' => '',
            ],
            'references' => [
                'id' => $id,
                'enabled' => true,
                'name' => '',
                'role' => '',
                'contact' => '',
                'note' => '',
            ],
            default => [
                'id' => $id,
                'enabled' => true,
                'title' => '',
                'subtitle' => '',
                'date' => '',
                'description' => '',
                'url' => '',
            ],
        };
    }

    /**
     * @param  array<string, mixed>  $basics
     * @return array<string, mixed>
     */
    public function normalizeBasics(array $basics): array
    {
        $links = [];
        foreach (($basics['links'] ?? []) as $link) {
            if (! is_array($link)) {
                continue;
            }
            $links[] = [
                'label' => trim((string) ($link['label'] ?? '')),
                'url' => trim((string) ($link['url'] ?? '')),
                'platform' => trim((string) ($link['platform'] ?? 'link')) ?: 'link',
            ];
        }

        $kpis = [];
        foreach (array_slice(is_array($basics['kpis'] ?? null) ? $basics['kpis'] : [], 0, 6) as $kpi) {
            if (! is_array($kpi)) {
                continue;
            }
            $kpis[] = [
                'value' => trim((string) ($kpi['value'] ?? '')),
                'label' => trim((string) ($kpi['label'] ?? '')),
            ];
        }

        return [
            'full_name' => (string) ($basics['full_name'] ?? ''),
            'headline' => (string) ($basics['headline'] ?? ''),
            'tagline' => (string) ($basics['tagline'] ?? ''),
            'email' => (string) ($basics['email'] ?? ''),
            'phone' => (string) ($basics['phone'] ?? ''),
            'location' => (string) ($basics['location'] ?? ''),
            'mobility' => (string) ($basics['mobility'] ?? ''),
            'website' => (string) ($basics['website'] ?? ''),
            'links' => array_values($links),
            'kpis' => array_values($kpis),
        ];
    }

    /**
     * @param  array<int, mixed>  $sections
     * @return array<int, array<string, mixed>>
     */
    public function normalizeSections(array $sections, string $locale = 'fr'): array
    {
        $types = $this->sectionTypes();
        $normalized = [];

        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }

            $type = (string) ($section['type'] ?? 'custom');
            if (! array_key_exists($type, $types)) {
                $type = 'custom';
            }

            $defaultColumn = $types[$type]['default_column'] ?? 'main';
            $column = ($section['column'] ?? $defaultColumn) === 'sidebar' ? 'sidebar' : 'main';

            $items = [];
            foreach (is_array($section['items'] ?? null) ? $section['items'] : [] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $defaults = $this->defaultItemForSection($type);
                $merged = array_merge($defaults, $item);
                $merged['id'] = filled($item['id'] ?? null) ? (string) $item['id'] : Str::uuid()->toString();
                $merged['enabled'] = array_key_exists('enabled', $item) ? (bool) $item['enabled'] : true;
                if (isset($merged['current'])) {
                    $merged['current'] = (bool) $merged['current'];
                }
                if (isset($merged['level'])) {
                    $merged['level'] = max(5, min(100, (int) $merged['level']));
                }
                $items[] = $merged;
            }

            $normalized[] = [
                'id' => filled($section['id'] ?? null) ? (string) $section['id'] : Str::uuid()->toString(),
                'type' => $type,
                'title' => (string) ($section['title'] ?? $this->defaultSectionTitle($type, $locale)),
                'enabled' => array_key_exists('enabled', $section) ? (bool) $section['enabled'] : true,
                'page_break_before' => (bool) ($section['page_break_before'] ?? false),
                'column' => $column,
                'content' => (string) ($section['content'] ?? ''),
                'items' => array_values($items),
            ];
        }

        return array_values($normalized);
    }

    /**
     * @param  array<string, mixed>  $design
     * @return array<string, mixed>
     */
    public function normalizeDesign(array $design, string $template = 'executive'): array
    {
        $defaults = $this->defaultDesign($template);
        $merged = array_merge($defaults, $design);

        $merged['primary_color'] = $this->sanitizeHexColor($merged['primary_color'] ?? null, $defaults['primary_color']);
        $merged['accent_color'] = $this->sanitizeHexColor($merged['accent_color'] ?? null, $defaults['accent_color']);
        $merged['text_color'] = $this->sanitizeHexColor($merged['text_color'] ?? null, $defaults['text_color']);
        $merged['muted_color'] = $this->sanitizeHexColor($merged['muted_color'] ?? null, $defaults['muted_color']);
        $merged['sidebar_bg'] = $this->sanitizeHexColor($merged['sidebar_bg'] ?? null, $defaults['sidebar_bg']);

        $merged['font_pairing'] = array_key_exists((string) $merged['font_pairing'], $this->fontPairings())
            ? (string) $merged['font_pairing']
            : 'jakarta-jakarta';

        $merged['page_format'] = in_array($merged['page_format'], ['A4', 'letter'], true)
            ? $merged['page_format']
            : 'A4';

        $merged['density'] = in_array($merged['density'], ['compact', 'balanced', 'airy'], true)
            ? $merged['density']
            : 'balanced';

        $merged['font_size_scale'] = max(85, min(115, (int) ($merged['font_size_scale'] ?? 100)));
        $merged['line_height'] = round(max(1.15, min(1.80, (float) ($merged['line_height'] ?? 1.48))), 2);
        $merged['summary_line_height'] = round(max(1.20, min(2.00, (float) ($merged['summary_line_height'] ?? 1.62))), 2);
        $merged['header_gap'] = max(3, min(20, (int) ($merged['header_gap'] ?? 9)));
        $merged['margin_mm'] = max(6, min(24, (int) ($merged['margin_mm'] ?? 13)));
        $merged['margin_top_mm'] = max(8, min(28, (int) ($merged['margin_top_mm'] ?? 16)));
        $merged['margin_bottom_mm'] = max(8, min(28, (int) ($merged['margin_bottom_mm'] ?? 14)));
        $merged['sidebar_width'] = max(24, min(40, (int) ($merged['sidebar_width'] ?? 32)));
        $merged['section_gap'] = max(10, min(34, (int) ($merged['section_gap'] ?? 20)));
        $merged['item_gap'] = max(6, min(24, (int) ($merged['item_gap'] ?? 12)));
        $merged['bullet_gap'] = max(1, min(10, (int) ($merged['bullet_gap'] ?? 4)));
        $merged['divider_style'] = in_array($merged['divider_style'], ['none', 'underline-thin', 'top-rule', 'accent-bar'], true)
            ? $merged['divider_style']
            : 'underline-thin';

        $merged['date_format'] = in_array($merged['date_format'], ['month_year', 'numeric', 'year'], true)
            ? $merged['date_format']
            : 'month_year';

        $merged['show_photo'] = (bool) ($merged['show_photo'] ?? true);
        $merged['photo_shape'] = in_array($merged['photo_shape'], ['circle', 'rounded', 'square'], true)
            ? $merged['photo_shape']
            : 'rounded';
        $merged['show_icons'] = (bool) ($merged['show_icons'] ?? true);
        $merged['social_links_placement'] = in_array($merged['social_links_placement'] ?? 'ribbon', ['ribbon', 'icons-only', 'sidebar'], true)
            ? $merged['social_links_placement']
            : 'ribbon';
        $merged['tags_style'] = in_array($merged['tags_style'] ?? 'subtle', ['subtle', 'pills', 'text', 'hidden'], true)
            ? $merged['tags_style']
            : 'subtle';
        $merged['skills_style'] = in_array($merged['skills_style'], ['pills', 'bars', 'dots', 'ats-list', 'bullet-list', 'grid-2'], true)
            ? $merged['skills_style']
            : 'pills';
        $merged['header_align'] = in_array($merged['header_align'], ['left', 'center'], true)
            ? $merged['header_align']
            : 'left';

        return $merged;
    }

    public function sanitizeHexColor(mixed $value, string $fallback): string
    {
        $str = trim((string) $value);
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $str) === 1) {
            return strtolower($str);
        }

        return $fallback;
    }

    public function formatRichText(?string $text): string
    {
        $raw = trim((string) $text);
        if ($raw === '') {
            return '';
        }

        $escaped = e($raw);
        $bolded = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $escaped) ?? $escaped;

        return nl2br($bolded, false);
    }

    /**
     * @return array<int, string>
     */
    public function splitLines(?string $text): array
    {
        $raw = trim((string) $text);
        if ($raw === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];

        return array_values(array_filter(
            array_map(fn (string $l): string => trim(ltrim(trim($l), '-•* ')), $lines),
            fn (string $l): bool => $l !== ''
        ));
    }

    /**
     * @return array<int, string>
     */
    public function splitTags(?string $text): array
    {
        $raw = trim((string) $text);
        if ($raw === '') {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', preg_split('/[,;|]+/', $raw) ?: []),
            fn (string $t): bool => $t !== ''
        ));
    }

    public function formatDateRange(
        ?string $start,
        ?string $end,
        bool $current,
        string $dateFormat = 'month_year',
        string $locale = 'fr'
    ): string {
        $s = $this->formatSingleDate($start, $dateFormat, $locale);
        $present = $this->uiStrings($locale)['present'];

        if ($current) {
            return $s !== '' ? "{$s} – {$present}" : $present;
        }

        $e = $this->formatSingleDate($end, $dateFormat, $locale);

        if ($s !== '' && $e !== '') {
            return $s === $e ? $s : "{$s} – {$e}";
        }

        return $s !== '' ? $s : $e;
    }

    public function formatSingleDate(?string $value, string $dateFormat = 'month_year', string $locale = 'fr'): string
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return '';
        }

        if (preg_match('/^(\d{4})-(\d{2})$/', $raw, $m) === 1) {
            $year = $m[1];
            $month = max(1, min(12, (int) $m[2]));

            if ($dateFormat === 'year') {
                return $year;
            }

            if ($dateFormat === 'numeric') {
                return sprintf('%02d/%s', $month, $year);
            }

            $months = [
                'fr' => ['', 'Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'],
                'en' => ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                'es' => ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'],
                'de' => ['', 'Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'],
            ];

            $label = ($months[$locale] ?? $months['fr'])[$month] ?? sprintf('%02d', $month);

            return "{$label} {$year}";
        }

        return $raw;
    }

    public function googleFontsUrl(string $fontPairingKey): string
    {
        $pairings = $this->fontPairings();
        $query = ($pairings[$fontPairingKey] ?? $pairings['jakarta-jakarta'])['google_fonts_query'];

        return "https://fonts.googleapis.com/css2?{$query}&display=swap";
    }

    public function isDarkColor(string $hex): bool
    {
        $clean = ltrim($this->sanitizeHexColor($hex, '#0d1118'), '#');
        $r = hexdec(substr($clean, 0, 2));
        $g = hexdec(substr($clean, 2, 2));
        $b = hexdec(substr($clean, 4, 2));
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;

        return $luminance < 0.5;
    }

    /**
     * @return array<string, mixed>
     */
    public function caseStudyToProjectItem(CaseStudy $caseStudy): array
    {
        $metricsParts = [];
        foreach ((array) ($caseStudy->metrics ?? []) as $metric) {
            if (is_array($metric) && filled($metric['value'] ?? null)) {
                $metricsParts[] = trim($metric['value'].' '.($metric['label'] ?? ''));
            }
        }

        $deliverables = [];
        foreach ((array) ($caseStudy->deliverables ?? []) as $d) {
            if (is_string($d) && trim($d) !== '') {
                $deliverables[] = trim($d);
            } elseif (is_array($d) && filled($d['label'] ?? $d['name'] ?? null)) {
                $deliverables[] = trim((string) ($d['label'] ?? $d['name']));
            }
        }

        return [
            'id' => Str::uuid()->toString(),
            'enabled' => true,
            'name' => trim($caseStudy->client_name.' — '.$caseStudy->title),
            'role' => trim((string) ($caseStudy->category ?: $caseStudy->industry)),
            'date' => trim((string) ($caseStudy->timeline ?? '')),
            'url' => trim((string) ($caseStudy->website_url ?: route('case-studies.show', $caseStudy))),
            'impact' => implode(' · ', array_slice($metricsParts, 0, 3)),
            'description' => trim((string) $caseStudy->summary),
            'tags' => implode(', ', array_slice($deliverables, 0, 6)),
        ];
    }

    public function safeUrl(?string $url): ?string
    {
        $trimmed = trim((string) $url);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^https?:\/\//i', $trimmed) === 1 || str_starts_with($trimmed, 'mailto:') || str_starts_with($trimmed, 'tel:')) {
            return $trimmed;
        }

        if (preg_match('/^[a-z0-9.-]+\.[a-z]{2,}(\/.*)?$/i', $trimmed) === 1) {
            return 'https://'.$trimmed;
        }

        return null;
    }

    public function shortDisplayUrl(?string $url): string
    {
        $trimmed = trim((string) $url);
        if ($trimmed === '') {
            return '';
        }

        return rtrim(preg_replace('#^https?://(www\.)?#i', '', $trimmed) ?? $trimmed, '/');
    }
}
