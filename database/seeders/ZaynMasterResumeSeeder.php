<?php

namespace Database\Seeders;

use App\Models\Resume;
use App\Models\ResumeCoverLetter;
use App\Models\User;
use App\Services\Cv\CvSchemaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ZaynMasterResumeSeeder extends Seeder
{
    public const MASTER_UUID = '8aaecffc-c666-48cf-b0d8-a9c0c937ad73';

    public function run(): void
    {
        self::seedForAdmin(forceUpdate: false);
    }

    public static function seedForAdmin(bool $forceUpdate = false): ?Resume
    {
        $admin = User::where('email', 'contact@zaynlondji.com')->first()
            ?? User::where('is_admin', true)->orderBy('id')->first();

        if (! $admin) {
            return null;
        }

        if (! $admin->cv_studio_enabled) {
            $admin->forceFill(['cv_studio_enabled' => true])->saveQuietly();
        }

        $existing = Resume::withTrashed()->where('uuid', self::MASTER_UUID)->first()
            ?? Resume::where('user_id', $admin->id)->where('is_master', true)->first();

        if ($existing && $existing->trashed() && ! $forceUpdate) {
            return $existing;
        }

        if ($existing && ! $forceUpdate) {
            if ($existing->coverLetters()->count() === 0) {
                ResumeCoverLetter::create(array_merge(
                    self::coverLetterAttributes($admin),
                    ['resume_id' => $existing->id, 'user_id' => $admin->id]
                ));
            }

            return $existing;
        }

        $schema = app(CvSchemaService::class);
        $title = 'Zayn LONDJI — CV Maître 2026 (CMO, Acquisition & IA Appliquée)';

        $basics = [
            'full_name' => 'Zayn LONDJI',
            'headline' => 'Stratège Digital (SEO/GEO/Ads), Architecte Web & Spécialiste IA Appliquée',
            'tagline' => 'SEO · GEO · Ads · Laravel / WordPress · Agents & Workflows IA · Vidéo & Création IA',
            'email' => 'hello@zaynlondji.com',
            'phone' => '+237 6 93 90 89 87',
            'location' => 'Yaoundé, Cameroun',
            'mobility' => 'Remote / Hybride',
            'website' => 'https://zaynlondji.com',
            'links' => [
                ['label' => '@zayn-londji', 'url' => 'https://www.linkedin.com/in/zayn-londji', 'platform' => 'linkedin'],
                ['label' => '@zaynlondji', 'url' => 'https://github.com/zaynlondji', 'platform' => 'github'],
            ],
            'kpis' => [
                ['value' => '45+', 'label' => 'Articles SEO/GEO Top 1'],
                ['value' => '313', 'label' => 'Opérations tracées ERP'],
                ['value' => '5–10 min', 'label' => 'Par devis pro-forma PDF'],
                ['value' => '13+', 'label' => 'Sites & plateformes livrés'],
            ],
        ];

        $sections = [
            [
                'id' => Str::uuid()->toString(),
                'type' => 'summary',
                'title' => 'Profil',
                'enabled' => true,
                'page_break_before' => false,
                'column' => 'main',
                'content' => 'Stratège digital, bâtisseur de systèmes et **spécialiste IA appliquée** : j’aligne **acquisition mesurable** (SEO, GEO, Google & Meta Ads), **développement web** (Laravel, WordPress, Drupal) et **IA générative & opérationnelle** (agents autonomes, RAG, workflows n8n/Make, **création de vidéos et visuels IA** à fort impact). De la direction créative à la mise en production d’ERP métier, je livre des écosystèmes complets orientés résultats.',
                'items' => [],
            ],
            [
                'id' => Str::uuid()->toString(),
                'type' => 'experience',
                'title' => 'Expériences professionnelles',
                'enabled' => true,
                'page_break_before' => false,
                'column' => 'main',
                'content' => '',
                'items' => [
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'role' => 'Directeur Marketing Digital (CMO) & Architecte Produit',
                        'company' => 'DRILCON GROUP',
                        'location' => 'Yaoundé, Cameroun (Hybride)',
                        'start_date' => '2024-01',
                        'end_date' => '',
                        'current' => true,
                        'summary' => '',
                        'highlights' => "Structuré le moteur d’acquisition multi-filiales (**DRILCON GROUP, AQUA, HOME**) et publié **45+ articles SEO & GEO** positionnés jusqu’au Top 1 Google et cités par les moteurs IA.\nConçu et déployé l’**ERP/CRM métier BTP & Géophysique (Laravel 12)** : devis PDF réduits à **5–10 min** (vs plusieurs heures) et **313 opérations tracées** (176 études, 137 forages).\nPiloté Google, Meta, YouTube & TikTok Ads (avec **créatifs et spots vidéo générés par IA**), intégré un **assistant IA RAG Gemini** et un module financier anti-double-comptage.",
                        'tags' => 'SEO/GEO, Laravel 12, IA RAG, Vidéo IA, Ads',
                        'url' => 'https://www.drilcongroup.com/',
                    ],
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'role' => 'Consultant Développement Web, CRM & Analytics',
                        'company' => 'Mixxit',
                        'location' => 'Portugal (Remote)',
                        'start_date' => '2025-09',
                        'end_date' => '2026-03',
                        'current' => false,
                        'summary' => '',
                        'highlights' => "Audité la stratégie de communication web et le tunnel de conversion.\nRéalisé la refonte complète **WordPress / Elementor** avec **intégration native Zoho CRM**.\nDéployé le tracking avancé **GTM / GA4** et structuré la stratégie éditoriale.",
                        'tags' => 'WordPress, Elementor, Zoho CRM, GA4/GTM',
                        'url' => '',
                    ],
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'role' => 'Consultant Acquisition & Plateforme Web',
                        'company' => 'OGTI Safety Center',
                        'location' => 'Douala, Cameroun (Remote)',
                        'start_date' => '2024-05',
                        'end_date' => '',
                        'current' => true,
                        'summary' => '',
                        'highlights' => "Conçu le site métier, la gestion des formations et l’**authentification des certificats par QR code**.\nAtteint la **1re position Google** sur des formations clés (travail en hauteur, SST/RCP) et **4,7/5 (~48 avis GBP)**.\nAutomatisé les flux internes et le reporting via **Make / n8n** et piloté Google Ads.",
                        'tags' => 'SEO n°1, QR Code, Make/n8n, Google Ads',
                        'url' => 'https://www.ogti-safety.com/',
                    ],
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'role' => 'Fondateur & Consultant Web / Growth',
                        'company' => 'Hello SEM · SEM Hosting · Zayn LONDJI',
                        'location' => 'International (Remote)',
                        'start_date' => '2024-01',
                        'end_date' => '',
                        'current' => true,
                        'summary' => '',
                        'highlights' => "Livré **13+ sites & plateformes** et réalisé **25+ audits SEO techniques** (Afrique & Europe).\nProduit des **vidéos promotionnelles IA, visuels de marque & workflows IA** sur mesure, tout en pilotant Google/Meta Ads et le CRM.\nAnimé des formations (WordPress, Meta Ads, CM) et déployé des offres d’hébergement web.",
                        'tags' => 'Stratégie, Vidéo & Création IA, WordPress, Ads',
                        'url' => 'https://zaynlondji.com',
                    ],
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'role' => 'Chef de Projets Web & Outils Open Source',
                        'company' => 'CUGIT Consulting',
                        'location' => 'Douala, Cameroun',
                        'start_date' => '2023-03',
                        'end_date' => '2024-01',
                        'current' => false,
                        'summary' => '',
                        'highlights' => "Développé la vitrine institutionnelle sous **Drupal** et structuré le discours B2B.\nDéployé en production : **GED (Alfresco)**, **ERP (Dolibarr)** et **Marketing Automation (Mautic)**.\nFormé les équipes internes en infographie et Community Management.",
                        'tags' => 'Drupal, Dolibarr, Mautic, Alfresco',
                        'url' => '',
                    ],
                ],
            ],
            [
                'id' => Str::uuid()->toString(),
                'type' => 'education',
                'title' => 'Diplômes & Formations',
                'enabled' => true,
                'page_break_before' => false,
                'column' => 'main',
                'content' => '',
                'items' => [
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'degree' => 'Licence Professionnelle en Génie Logiciel',
                        'school' => 'Institut de Management et de l’Entrepreneuriat (IME)',
                        'location' => 'Bafoussam',
                        'start_date' => '2024',
                        'end_date' => '2025',
                        'current' => false,
                        'details' => '',
                    ],
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'degree' => 'BTS en Génie Logiciel',
                        'school' => 'Institut de Management et de l’Entrepreneuriat (IME)',
                        'location' => 'Bafoussam',
                        'start_date' => '2020',
                        'end_date' => '2022',
                        'current' => false,
                        'details' => '',
                    ],
                ],
            ],
            [
                'id' => Str::uuid()->toString(),
                'type' => 'projects',
                'title' => 'Réalisations récentes & Études de cas',
                'enabled' => true,
                'page_break_before' => true,
                'column' => 'main',
                'content' => '',
                'items' => [
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'name' => 'ERP / CRM BTP & Géophysique — DRILCON GROUP',
                        'role' => 'Architecture, Produit & Acquisition 360°',
                        'date' => '2024–2026',
                        'url' => 'https://www.drilcongroup.com/',
                        'impact' => 'Devis 5–10 min · 313 opérations · 45+ articles Top 1',
                        'description' => 'ERP métier Laravel 12 : devis et rapports géophysiques mPDF vérifiables, carte Leaflet, finance anti-double-comptage et assistant IA RAG Gemini.',
                        'tags' => 'Laravel 12, mPDF, RAG Gemini, SEO/GEO',
                    ],
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'name' => 'OGTI Safety Center — Web, Certificats QR & SEO n°1',
                        'role' => 'Conception, SEO local & Acquisition',
                        'date' => '2024–2026',
                        'url' => 'https://www.ogti-safety.com/',
                        'impact' => '1re position Google · 4,7/5 (~48 avis GBP)',
                        'description' => 'Site métier, gestion des formations, certificats authentifiés par QR code, Google/Social Ads et automatisations Make/n8n.',
                        'tags' => 'WordPress, QR Code, SEO Local, Google Ads',
                    ],
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'name' => 'zaynlondji.com & CV Studio interne',
                        'role' => 'Plateforme éditoriale, LMS & SaaS privé',
                        'date' => '2026',
                        'url' => 'https://zaynlondji.com',
                        'impact' => '9 templates PDF mPDF · DOCX · ATS Matcher · Coolify',
                        'description' => 'Écosystème Laravel 13 / Livewire 4 / Filament 5 : blog premium (PayPal, Mobile Money), LMS, API éditoriale et Studio CV (ATS, lettre, partage privé).',
                        'tags' => 'Laravel 13, Livewire 4, Filament 5, mPDF, Docker',
                    ],
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'name' => 'Studio Créatif IA — Vidéos, Visuels & Agents sur mesure',
                        'role' => 'Direction créative IA, Production vidéo & Workflows',
                        'date' => '2024–2026',
                        'url' => 'https://zaynlondji.com',
                        'impact' => 'Spots vidéo & créatifs Ads IA · Agents & workflows autonomes',
                        'description' => 'Vidéos promotionnelles, séquences produit, visuels de marque et créatifs Ads générés par IA, couplés à des agents métiers (RAG, MCP, n8n).',
                        'tags' => 'Vidéo IA, Création Visuelle IA, Agents IA, MCP, n8n',
                    ],
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'name' => 'Ma’în al-’Ilm — Plateforme éducative & carte géolocalisée',
                        'role' => 'Développement Laravel mobile-first',
                        'date' => '2025–2026',
                        'url' => '',
                        'impact' => 'Cours audio transcrits · Bibliothèque PDF · Carte interactive',
                        'description' => 'Plateforme mobile-first gratuite : cours audio transcrits, bibliothèque PDF synchronisée, carte des mosquées et annuaire enseignants/Markaz.',
                        'tags' => 'Laravel, UX Mobile-First, Géolocalisation',
                    ],
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'name' => 'KmerTrade — Marketplace & annuaire vidéo',
                        'role' => 'Architecture produit & UX/UI',
                        'date' => '2025',
                        'url' => '',
                        'impact' => '68+ pros vérifiés · 196+ annonces · 3 pays zone CFA',
                        'description' => 'Marketplace reliant commerçants, artisans et prestataires vérifiés avec boutiques vidéo, annuaire géolocalisé et intégration WhatsApp / Mobile Money.',
                        'tags' => 'Produit, Marketplace, Mobile Money',
                    ],
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'name' => 'Avanzza S.L. — Portail de voyage multilingue',
                        'role' => 'Refonte web & SEO international',
                        'date' => '2024–2025',
                        'url' => '',
                        'impact' => '+160 % de visibilité sur les requêtes destinations',
                        'description' => 'Portail multilingue orienté conversion : architecture SEO internationale, fiches circuits structurées et tunnels de devis.',
                        'tags' => 'Multilingue, SEO International, Conversion',
                    ],
                ],
            ],
            [
                'id' => Str::uuid()->toString(),
                'type' => 'skills',
                'title' => 'Compétences clés',
                'enabled' => true,
                'page_break_before' => false,
                'column' => 'sidebar',
                'content' => '',
                'items' => [
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'category' => 'Acquisition, SEO/GEO & Ads',
                        'items' => 'SEO Technique & Sémantique, GEO (IA), Google Ads, Meta / TikTok / YouTube Ads, Google Business Profile, Ahrefs, Semrush',
                        'level' => 95,
                    ],
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'category' => 'Web & Outils Métier',
                        'items' => 'Laravel 12/13, Livewire, Filament, WordPress / Elementor, Drupal, Shopify, React, Tailwind CSS, Docker / Coolify',
                        'level' => 92,
                    ],
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'category' => 'IA Appliquée, Création IA & Data',
                        'items' => 'Vidéo IA (Veo / Kling / Runway), Visuels & Direction Créative IA, Agents IA, RAG & Serveurs MCP, Workflows IA (n8n / Make / Zapier), Prompt Engineering & APIs IA, GA4 / GTM, Looker Studio, Power BI',
                        'level' => 92,
                    ],
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'category' => 'CRM, Open Source & Design',
                        'items' => 'Zoho CRM, HubSpot, Mautic, Dolibarr ERP, Alfresco GED, Figma, Canva, Suite Adobe',
                        'level' => 86,
                    ],
                ],
            ],
            [
                'id' => Str::uuid()->toString(),
                'type' => 'certifications',
                'title' => 'Certifications',
                'enabled' => true,
                'page_break_before' => false,
                'column' => 'sidebar',
                'content' => '',
                'items' => [
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'name' => 'Meta Certified Digital Marketing Associate',
                        'issuer' => 'Meta Blueprint (11 badges)',
                        'date' => '2024',
                        'credential_id' => '',
                        'url' => '',
                    ],
                    [
                        'id' => Str::uuid()->toString(),
                        'enabled' => true,
                        'name' => 'Scrum Foundation Professional Certificate',
                        'issuer' => 'CertiProf',
                        'date' => '2023',
                        'credential_id' => '87543973',
                        'url' => '',
                    ],
                ],
            ],
            [
                'id' => Str::uuid()->toString(),
                'type' => 'languages',
                'title' => 'Langues',
                'enabled' => true,
                'page_break_before' => false,
                'column' => 'sidebar',
                'content' => '',
                'items' => [
                    ['id' => Str::uuid()->toString(), 'enabled' => true, 'name' => 'Français', 'level_label' => 'Langue maternelle / C2', 'level' => 100],
                    ['id' => Str::uuid()->toString(), 'enabled' => true, 'name' => 'Anglais', 'level_label' => 'Professionnel / B2', 'level' => 75],
                ],
            ],
            [
                'id' => Str::uuid()->toString(),
                'type' => 'custom',
                'title' => 'Chiffres clés',
                'enabled' => true,
                'page_break_before' => true,
                'column' => 'sidebar',
                'content' => '',
                'items' => [
                    ['id' => Str::uuid()->toString(), 'enabled' => true, 'title' => '45+ articles SEO & GEO', 'subtitle' => 'Top 1 Google & cités par les IA', 'date' => '', 'description' => ''],
                    ['id' => Str::uuid()->toString(), 'enabled' => true, 'title' => '313 opérations tracées', 'subtitle' => 'ERP BTP & Géophysique (DRILCON)', 'date' => '', 'description' => ''],
                    ['id' => Str::uuid()->toString(), 'enabled' => true, 'title' => '5–10 min par devis PDF', 'subtitle' => 'Contre plusieurs heures auparavant', 'date' => '', 'description' => ''],
                    ['id' => Str::uuid()->toString(), 'enabled' => true, 'title' => '13+ sites & 25+ audits', 'subtitle' => 'Livrés en Afrique & Europe', 'date' => '', 'description' => ''],
                ],
            ],
            [
                'id' => Str::uuid()->toString(),
                'type' => 'references',
                'title' => 'Références',
                'enabled' => true,
                'page_break_before' => false,
                'column' => 'sidebar',
                'content' => '',
                'items' => [
                    ['id' => Str::uuid()->toString(), 'enabled' => true, 'name' => 'Arole FOGUE', 'role' => 'Directeur, DRILCON GROUP', 'contact' => '+237 656 191 879', 'note' => ''],
                    ['id' => Str::uuid()->toString(), 'enabled' => true, 'name' => 'Zagari GANTAR', 'role' => 'Directeur, OGTI Safety Center', 'contact' => '+237 698 934 541', 'note' => ''],
                ],
            ],
            [
                'id' => Str::uuid()->toString(),
                'type' => 'interests',
                'title' => 'Centres d’intérêt',
                'enabled' => true,
                'page_break_before' => false,
                'column' => 'sidebar',
                'content' => '',
                'items' => [
                    ['id' => Str::uuid()->toString(), 'enabled' => true, 'label' => 'Lecture · Voyage · Boxe anglaise', 'details' => ''],
                ],
            ],
        ];

        $design = array_merge($schema->defaultDesign('timeline-ribbon'), [
            'primary_color' => '#0f172a',
            'accent_color' => '#2563eb',
            'text_color' => '#334155',
            'muted_color' => '#64748b',
            'sidebar_bg' => '#f6f8fc',
            'font_pairing' => 'jakarta-jakarta',
            'divider_style' => 'underline-thin',
            'skills_style' => 'ats-list',
            'social_links_placement' => 'sidebar',
            'tags_style' => 'subtle',
            'page_format' => 'A4',
            'density' => 'balanced',
            'font_size_scale' => 95,
            'line_height' => 1.48,
            'summary_line_height' => 1.65,
            'header_gap' => 9,
            'margin_mm' => 14,
            'margin_top_mm' => 17,
            'margin_bottom_mm' => 15,
            'sidebar_width' => 31,
            'section_gap' => 18,
            'item_gap' => 12,
            'bullet_gap' => 3,
            'show_photo' => false,
            'show_icons' => true,
        ]);

        $payload = [
            'user_id' => $admin->id,
            'title' => $title,
            'locale' => 'fr',
            'template' => 'timeline-ribbon',
            'is_master' => true,
            'basics' => $schema->normalizeBasics($basics),
            'sections' => $schema->normalizeSections($sections, 'fr'),
            'design' => $schema->normalizeDesign($design, 'timeline-ribbon'),
        ];

        if ($existing) {
            $existing->forceFill($payload)->save();
            $resume = $existing->refresh();
        } else {
            $resume = Resume::create(array_merge(['uuid' => self::MASTER_UUID], $payload));
        }

        $snapshotLabel = 'Refonte Design v4 — Typographie Plus Jakarta Sans & Mise en page aérée';
        if ($resume->snapshots()->latest('id')->value('label') !== $snapshotLabel) {
            $resume->createSnapshot($snapshotLabel);
        }

        ResumeCoverLetter::updateOrCreate(
            ['resume_id' => $resume->id, 'user_id' => $admin->id],
            self::coverLetterAttributes($admin)
        );

        return $resume;
    }

    /**
     * @return array<string, mixed>
     */
    private static function coverLetterAttributes(User $admin): array
    {
        $dateFormatted = now()->locale('fr')->translatedFormat('d F Y');

        return [
            'title' => 'Lettre de motivation — Zayn LONDJI (2026)',
            'recipient_name' => '',
            'recipient_role' => 'Direction / Recrutement',
            'recipient_company' => '',
            'recipient_address' => '',
            'location_date' => "Yaoundé, le {$dateFormatted}",
            'subject' => 'Candidature — Stratège Digital, Architecte Web & Spécialiste IA Appliquée',
            'salutation' => 'Madame, Monsieur,',
            'body' => "C’est avec un vif intérêt que je vous soumets ma candidature. Stratège digital, bâtisseur de systèmes et spécialiste IA appliquée, j’aligne acquisition mesurable (SEO, GEO, Google & Meta Ads), développement web (Laravel, WordPress, Drupal) et IA générative & opérationnelle (agents autonomes, RAG, workflows n8n/Make, production de vidéos promotionnelles et créatifs visuels générés par IA).\n\nEn tant que Directeur Marketing Digital (CMO) & Architecte Produit chez DRILCON GROUP, j’ai structuré le moteur d’acquisition multi-filiales (45+ articles SEO/GEO positionnés jusqu’au Top 1 Google et cités par les moteurs IA), produit des créatifs et spots vidéo IA pour les campagnes Ads, et conçu l’ERP/CRM métier BTP & Géophysique sous Laravel 12 : production de devis PDF réduite à 5–10 minutes, 313 opérations tracées et assistant IA RAG Gemini intégré.\n\nEn parallèle, j’ai accompagné OGTI Safety Center (1re position Google sur des formations clés, authentification des certificats par QR code, note Google Business Profile de 4,7/5) ainsi que Mixxit au Portugal (refonte WordPress / Elementor, intégration native Zoho CRM et tracking GTM/GA4), tout en livrant plus de 13 plateformes, 25 audits techniques et des contenus vidéo/visuels IA sur mesure en Afrique et en Europe.\n\nJe serais ravi d’échanger avec vous sur la manière dont ce profil hybride — acquisition, ingénierie produit et IA créative/opérationnelle — peut accélérer vos priorités.",
            'closing' => 'Je vous prie d’agréer, Madame, Monsieur, l’expression de mes salutations distinguées.',
            'signature_name' => 'Zayn LONDJI',
            'inherit_resume_design' => true,
        ];
    }
}
