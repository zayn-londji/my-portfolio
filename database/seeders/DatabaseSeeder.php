<?php

namespace Database\Seeders;

use App\Models\CaseStudy;
use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = config('app.admin_password');

        if (! is_string($adminPassword) || strlen($adminPassword) < 16) {
            throw new RuntimeException('Définissez ZAYN_ADMIN_PASSWORD (16 caractères minimum) avant de lancer les seeders.');
        }

        $zayn = User::updateOrCreate(
            ['email' => 'contact@zaynlondji.com'],
            [
                'name' => 'Zayn LONDJI',
                'password' => Hash::make($adminPassword),
                'is_admin' => true,
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'membre@zaynlondji.com'],
            [
                'name' => 'Alex Martin (Membre)',
                'password' => Hash::make(Str::random(64)),
                'is_admin' => false,
                'role' => 'member',
                'country' => 'Cameroun',
            ]
        );

        $caseStudies = [
            [
                'slug' => 'marius-feudjio-ecosysteme-digital-complet',
                'title' => 'De zéro à une présence digitale complète et autonome pour un cabinet juridique.',
                'client_name' => 'Marius Feudjio',
                'industry' => 'Services Juridiques & Conseil',
                'timeline' => 'Accompagnement A → Z',
                'category' => 'Accompagnement A→Z',
                'summary' => 'Conception intégrale de l’identité, du positionnement, du site web, du référencement local (Google Business Profile) et de l’acquisition SEA — pour permettre au client de se concentrer à 100 % sur son métier.',
                'challenge' => "Partir d'une feuille blanche dans un secteur où la crédibilité, la clarté du discours et la visibilité locale font toute la différence. L'objectif n'était pas de livrer un simple site vitrine, mais un système complet qui inspire immédiatement confiance et génère des demandes qualifiées.",
                'solution' => "Nous avons structuré le projet étape par étape : définition de la stratégie et du positionnement, direction de marque, architecture et développement du site web, optimisation de la fiche Google Business Profile, campagnes Google Ads (SEA) ciblées et mise en place d'une base éditoriale SEO durable.",
                'deliverables' => [
                    'Stratégie digitale & positionnement',
                    'Identité visuelle & Branding',
                    'Site web haute performance',
                    'Google Business Profile & SEO Local',
                    'Campagnes d’acquisition SEA',
                    'Rédaction & architecture de contenu',
                ],
                'metrics' => [
                    ['value' => '100', 'suffix' => '%', 'label' => 'Prise en charge de A à Z'],
                    ['value' => 'Top 3', 'suffix' => '', 'label' => 'Visibilité locale sur requêtes clés'],
                    ['value' => '360', 'suffix' => '°', 'label' => 'Écosystème prêt à évoluer (outils métier)'],
                ],
                'cover_image' => '/images/mockups/marius-feudjio.png',
                'is_featured' => true,
                'sort_order' => 1,
                'published_at' => now()->subDays(14),
            ],
            [
                'slug' => 'drilcon-group-erp-metier-et-seo',
                'title' => 'Déploiement d’un ERP sur mesure et refonte SEO pour un groupe industriel.',
                'client_name' => 'Drilcon Group',
                'industry' => 'Industrie & Ingénierie',
                'timeline' => 'Système & Acquisition',
                'category' => 'ERP & Outils Métier',
                'summary' => 'Allier visibilité organique B2B et efficacité interne : refonte de la présence web, stratégie SEO sectorielle et conception d’un ERP métier pragmatique adapté aux réalités du terrain.',
                'challenge' => 'Les équipes perdaient un temps considérable sur des suivis dispersés tandis que la présence digitale ne reflétait pas la dimension industrielle du groupe.',
                'solution' => "D'un côté, une vitrine digitale structurée pour le référencement naturel et la crédibilité B2B. De l'autre, un ERP sur mesure conçu autour des flux réels de l'entreprise — simple à adopter, utile au quotidien et évolutif.",
                'deliverables' => [
                    'ERP sur mesure adapté aux flux internes',
                    'Refonte web & architecture B2B',
                    'Stratégie SEO technique & éditoriale',
                    'Tableaux de bord de pilotage',
                ],
                'metrics' => [
                    ['value' => '1', 'suffix' => ' ERP', 'label' => 'Outil métier centralisé en production'],
                    ['value' => '3', 'suffix' => 'x', 'label' => 'Gain de clarté dans le suivi opérationnel'],
                    ['value' => '+140', 'suffix' => '%', 'label' => 'Visibilité organique sur les offres clés'],
                ],
                'cover_image' => '/images/mockups/drilcon-group.png',
                'is_featured' => true,
                'sort_order' => 2,
                'published_at' => now()->subDays(28),
            ],
            [
                'slug' => 'ogti-safety-center-acquisition-seo',
                'title' => 'Accélération de la visibilité organique et structuration de l’acquisition pour OGTI Safety Center.',
                'client_name' => 'OGTI Safety Center',
                'industry' => 'Formation & Sécurité Industrielle',
                'timeline' => 'Croissance SEO',
                'category' => 'SEO & Acquisition',
                'summary' => 'Audit technique, refonte sémantique et architecture de contenus pensée pour capter les décideurs et responsables HSE sur Google.',
                'challenge' => 'Un catalogue de formations pointu mais sous-exposé sur les moteurs de recherche face à des acteurs historiques.',
                'solution' => 'Cartographie complète des intentions de recherche métier, optimisation technique et maillage interne, création de pages piliers orientées conversion et suivi continu des positions.',
                'deliverables' => [
                    'Audit SEO technique & sémantique',
                    'Architecture de pages orientées intention',
                    'Optimisation Google Business & autorité locale',
                    'Reporting & pilotage des KPIs',
                ],
                'metrics' => [
                    ['value' => '+210', 'suffix' => '%', 'label' => 'Trafic organique qualifié'],
                    ['value' => 'Top 5', 'suffix' => '', 'label' => 'Sur les requêtes formation sécurité'],
                    ['value' => '2.6', 'suffix' => 'x', 'label' => 'Volume de demandes entrantes'],
                ],
                'cover_image' => '/images/mockups/ogti-safety-center.jpg',
                'is_featured' => true,
                'sort_order' => 3,
                'published_at' => now()->subDays(45),
            ],
            [
                'slug' => 'studio-motion-design-et-videos-ia',
                'title' => 'Production de vidéos Motion Design & workflows créatifs IA pour marques ambitieuses.',
                'client_name' => 'Zayn Motion Studio',
                'industry' => 'Branding, Motion & IA',
                'timeline' => 'Production continue',
                'category' => 'IA & Motion Design',
                'summary' => 'Conception de capsules Motion Design haute finition et de vidéos génératives IA avec synchronisation rythmique, sound design et identité sur mesure.',
                'challenge' => 'Les organisations ont besoin de contenus vidéo percutants et différenciants, sans les délais ni les coûts prohibitifs des studios traditionnels.',
                'solution' => "Combinaison d'une direction artistique rigoureuse, de pipelines Motion Design déterministes et des meilleurs modèles IA pour livrer des formats 9:16 et 16:9 prêts à diffuser.",
                'deliverables' => [
                    'Direction artistique & script',
                    'Motion Design 9:16 (Reels/Shorts) & 16:9',
                    'Production vidéo assistée par IA',
                    'Sound design & habillage de marque',
                ],
                'metrics' => [
                    ['value' => '4', 'suffix' => 'x', 'label' => 'Plus rapide qu’une production classique'],
                    ['value' => '100', 'suffix' => '%', 'label' => 'Aligné sur la charte de marque'],
                    ['value' => 'HD', 'suffix' => '', 'label' => 'Rendu broadcast 9:16 & 16:9'],
                ],
                'cover_image' => '/images/mockups/hellosem.png',
                'is_featured' => false,
                'sort_order' => 4,
                'published_at' => now()->subDays(10),
            ],
            [
                'slug' => 'kmertrade-plateforme-professionnels-afrique',
                'title' => 'Conception d’une marketplace et annuaire vidéo de professionnels pour l’Afrique francophone.',
                'client_name' => 'KmerTrade',
                'industry' => 'Marketplace & Services',
                'timeline' => 'Produit complet',
                'category' => 'Web & Plateformes',
                'summary' => 'Architecture et design d’une plateforme reliant commerçants, artisans et prestataires vérifiés avec boutiques en vidéo, annuaire géolocalisé et paiements Mobile Money.',
                'challenge' => 'Créer une expérience de confiance pour les échanges locaux en combinant annuaire de professionnels, fiches produits claires et contact direct via WhatsApp.',
                'solution' => "Conception d'une interface lumineuse et intuitive mettant en avant les profils vérifiés, les boutiques vidéo, la recherche multi-critères par ville/métier et un parcours mobile-first.",
                'deliverables' => [
                    'Architecture produit & UX/UI',
                    'Annuaire géolocalisé & filtres avancés',
                    'Module Boutiques en vidéo',
                    'Intégration WhatsApp & Mobile Money',
                ],
                'metrics' => [
                    ['value' => '68+', 'suffix' => '', 'label' => 'Professionnels vérifiés au lancement'],
                    ['value' => '196+', 'suffix' => '', 'label' => 'Annonces actives structurées'],
                    ['value' => '3', 'suffix' => ' pays', 'label' => 'Zone CFA couverte'],
                ],
                'cover_image' => '/images/mockups/kmertrade.png',
                'is_featured' => false,
                'sort_order' => 5,
                'published_at' => now()->subDays(18),
            ],
            [
                'slug' => 'drilcon-aqua-distribution-commande-directe',
                'title' => 'Plateforme de commande d’eau et calculateur WhatsApp pour particuliers et entreprises.',
                'client_name' => 'Drilcon Aqua',
                'industry' => 'Distribution & E-commerce Local',
                'timeline' => 'Lancement digital',
                'category' => 'Accompagnement A→Z',
                'summary' => 'Déploiement de la filiale Drilcon Aqua (Opur & Supermont) à Yaoundé avec catalogue clair, calculateur de commande instantané et tunnel de conversion WhatsApp.',
                'challenge' => "Simplifier la commande de bonbonnes et palettes d'eau aussi bien pour les foyers que pour les entreprises, hôtels et événements, sans friction de paiement complexe.",
                'solution' => "Création d'une vitrine rapide et rassurante dotée d'un calculateur de tarifs en temps réel (gros / détail / consigne) relié directement à WhatsApp et soutenue par le SEO local.",
                'deliverables' => [
                    'Identité digitale filiale & UX',
                    'Catalogue produits Opur & Supermont',
                    'Calculateur de commande instantané',
                    'Tunnel WhatsApp & SEO local Yaoundé',
                ],
                'metrics' => [
                    ['value' => '2', 'suffix' => ' clics', 'label' => 'Pour calculer et commander'],
                    ['value' => 'B2B', 'suffix' => '/B2C', 'label' => 'Offres particuliers, entreprises & événements'],
                    ['value' => '100', 'suffix' => '%', 'label' => 'Cohérent avec l’écosystème Drilcon'],
                ],
                'cover_image' => '/images/mockups/drilcon-aqua.png',
                'is_featured' => false,
                'sort_order' => 6,
                'published_at' => now()->subDays(22),
            ],
            [
                'slug' => 'sem-hosting-infrastructure-hebergement-web',
                'title' => 'Identité digitale et plateforme de vente pour une offre d’hébergement web performante.',
                'client_name' => 'SEM Hosting',
                'industry' => 'Cloud & Hébergement Web',
                'timeline' => 'Produit propre',
                'category' => 'Web & Plateformes',
                'summary' => 'Création de l’univers de marque et du site web de SEM Hosting (« Hébergez. Déployez. Grandissez. »), pensé pour les entrepreneurs, agences et développeurs.',
                'challenge' => "Rendre l'hébergement web lisible, rassurant et rapide à souscrire sur un marché où les offres techniques paraissent souvent opaques.",
                'solution' => 'Positionnement clair axé sur la performance et le support humain, grilles tarifaires transparentes et parcours orienté conversion.',
                'deliverables' => [
                    'Positionnement & branding produit',
                    'Design UI/UX orienté conversion',
                    'Architecture SEO technique',
                    'Parcours de souscription fluide',
                ],
                'metrics' => [
                    ['value' => '99.9', 'suffix' => '%', 'label' => 'Disponibilité infrastructure'],
                    ['value' => '24/7', 'suffix' => '', 'label' => 'Support technique dédié'],
                    ['value' => '100', 'suffix' => '%', 'label' => 'Écosystème propriétaire'],
                ],
                'cover_image' => '/images/mockups/sem-hosting.png',
                'is_featured' => false,
                'sort_order' => 7,
                'published_at' => now()->subDays(32),
            ],
            [
                'slug' => 'inko-app-univers-tatouage-branding-web',
                'title' => 'Direction artistique sombre et plateforme de mise en relation dédiée au tatouage.',
                'client_name' => 'INKO App',
                'industry' => 'Lifestyle & Application',
                'timeline' => 'Design & Web',
                'category' => 'Web & Plateformes',
                'summary' => 'Création d’une vitrine éditoriale sombre à forte personnalité pour connecter passionnés de tatouage et artistes sélectionnés.',
                'challenge' => "Traduire l'esthétique exigeante de l'univers du tatouage tout en gardant une lecture claire des fonctionnalités de l'application.",
                'solution' => "Direction artistique haut contraste (noir profond, accents rouges et typographie affirmée) mettant en scène les écrans de l'application et les galeries d'artistes.",
                'deliverables' => [
                    'Direction artistique & UI sombre',
                    'Site vitrine produit & présentation app',
                    'Optimisation mobile & vitesse',
                ],
                'metrics' => [
                    ['value' => '100', 'suffix' => '%', 'label' => 'Identité visuelle sur mesure'],
                    ['value' => 'Mobile', 'suffix' => ' First', 'label' => 'Expérience fluide sur smartphone'],
                ],
                'cover_image' => '/images/mockups/inko-app.png',
                'is_featured' => false,
                'sort_order' => 8,
                'published_at' => now()->subDays(40),
            ],
            [
                'slug' => 'avanzza-viajes-site-voyage-multilingue-seo',
                'title' => 'Un site de voyage multilingue qui allie design éditorial et référencement local.',
                'client_name' => 'Avanzza S.L.',
                'industry' => 'Tourisme & Voyage',
                'timeline' => 'Refonte & SEO',
                'category' => 'SEO & Acquisition',
                'summary' => 'Conception d’un portail de voyage multilingue mettant en valeur les destinations et circuits tout en maximisant la visibilité sur les recherches locales.',
                'challenge' => 'Présenter une offre touristique riche dans plusieurs langues sans alourdir la navigation ni diluer le SEO.',
                'solution' => 'Architecture multilingue propre, fiches destinations inspirantes, formulaires de demande rapide et maillage SEO structuré.',
                'deliverables' => [
                    'Site web multilingue sur mesure',
                    'Architecture SEO international & local',
                    'Fiches circuits & demande de devis',
                ],
                'metrics' => [
                    ['value' => 'Multi', 'suffix' => 'lingue', 'label' => 'Architecture SEO internationale'],
                    ['value' => '+160', 'suffix' => '%', 'label' => 'Visibilité sur requêtes destinations'],
                ],
                'cover_image' => '/images/mockups/avanzza.png',
                'is_featured' => false,
                'sort_order' => 9,
                'published_at' => now()->subDays(52),
            ],
            [
                'slug' => 'cugit-consulting-presence-b2b',
                'title' => 'Refonte de la vitrine digitale et structuration de l’offre pour un cabinet de conseil.',
                'client_name' => 'CUGIT Consulting',
                'industry' => 'Conseil & Ingénierie IT',
                'timeline' => 'Refonte complète',
                'category' => 'Accompagnement A→Z',
                'summary' => 'Clarification du discours B2B, refonte graphique moderne et optimisation de la prise de contact pour positionner le cabinet auprès des grands comptes.',
                'challenge' => 'Rendre une expertise technique complexe immédiatement compréhensible par des décideurs métiers et directions générales.',
                'solution' => 'Hiérarchisation claire des expertises, design institutionnel contemporain et parcours de conversion épuré.',
                'deliverables' => [
                    'Architecture de contenu B2B',
                    'Design & développement WordPress',
                    'Optimisation SEO & performance',
                ],
                'metrics' => [
                    ['value' => 'B2B', 'suffix' => '', 'label' => 'Positionnement grands comptes'],
                    ['value' => '95+', 'suffix' => '', 'label' => 'Score performance & accessibilité'],
                ],
                'cover_image' => '/images/mockups/cugit.png',
                'is_featured' => false,
                'sort_order' => 10,
                'published_at' => now()->subDays(60),
            ],
        ];

        foreach ($caseStudies as $data) {
            CaseStudy::updateOrCreate(['slug' => $data['slug']], $data);
        }

        $posts = [
            [
                'slug' => 'construire-un-ecosysteme-digital-coherent-avant-de-faire-de-la-pub',
                'title' => 'Pourquoi bâtir un écosystème digital cohérent avant d’investir un euro en publicité',
                'excerpt' => 'Un site rapide, un positionnement clair et un SEO local solide multiplient l’efficacité de chaque campagne. Retour d’expérience terrain.',
                'category' => 'Stratégie & Acquisition',
                'tags' => ['Stratégie', 'SEO', 'SEA', 'Branding'],
                'reading_time_minutes' => 6,
                'is_premium' => false,
                'price_cents' => 0,
                'meta_title' => 'Construire un écosystème digital cohérent avant la publicité | Zayn LONDJI',
                'meta_description' => 'Comment structurer votre marque, votre site et votre acquisition organique avant d’accélérer avec le SEA.',
                'status' => 'published',
                'published_via' => 'manual',
                'published_at' => now()->subDays(5),
                'author_id' => $zayn->id,
                'content_markdown' => <<<'MD'
La majorité des organisations qui dépensent en publicité en ligne font face au même plafond : le coût d'acquisition grimpe pendant que la conversion stagne.

## Le vrai problème n'est pas le canal, c'est la fondation

Envoyer du trafic vers un site qui manque de clarté, sans preuve concrète ni parcours fluide, revient à remplir un seau percé. Avant d'appuyer sur l'accélérateur (Google Ads, Meta Ads), trois piliers doivent être alignés :

1. **Un positionnement lisible en 5 secondes** : qui vous aidez, quel problème concret vous résolvez, et quelle est la prochaine étape.
2. **Des preuves tangibles** : études de cas structurées, résultats mesurables, fiche Google Business Profile irréprochable.
3. **Un socle technique propre** : temps de chargement, architecture SEO, tracking fiable.

## L'approche A → Z

Lorsque ces fondations sont posées ensemble — branding, web, SEO local et contenu — chaque campagne SEA devient un multiplicateur plutôt qu'une perfusion temporaire. C'est cette cohérence qui transforme une présence en ligne en véritable actif durable.
MD,
            ],
            [
                'slug' => 'automatiser-sa-publication-et-ses-operations-avec-mcp-et-ia',
                'title' => 'Automatisations IA & serveurs MCP : passer du gadget aux vrais gains opérationnels',
                'excerpt' => 'Guide complet et architecture concrète pour connecter vos agents IA (Antigravity, Codex) à votre site, votre CRM et vos outils métier.',
                'category' => 'IA & Automatisation',
                'tags' => ['IA', 'MCP', 'Laravel', 'Automatisation'],
                'reading_time_minutes' => 11,
                'is_premium' => true,
                'price_cents' => 1900,
                'price_xaf' => 12000,
                'meta_title' => 'Automatisations IA & MCP en entreprise — Dossier Premium | Zayn LONDJI',
                'meta_description' => 'Architecture, sécurité et cas d’usage concrets pour déployer des workflows IA et MCP utiles en production.',
                'status' => 'published',
                'published_via' => 'antigravity',
                'published_at' => now()->subDays(2),
                'author_id' => $zayn->id,
                'content_markdown' => <<<'MD'
L'intelligence artificielle n'a de valeur en entreprise que lorsqu'elle est branchée sur vos vrais flux de travail : votre base de connaissances, votre CMS, votre ERP ou votre pipeline commercial.

Le protocole **MCP (Model Context Protocol)** change la donne en permettant à un agent IA d'interagir de manière structurée et sécurisée avec vos outils internes.

## 1. Identifier les tâches à fort levier

Ne commencez pas par automatiser ce qui est rare. Ciblez les boucles répétitives à forte friction : rédaction et publication d'articles SEO, enrichissement de fiches clients, génération de rapports hebdomadaires ou qualification de leads.

## 2. L'architecture d'une API « Agent-Ready » sous Laravel

Pour publier un article en un clic depuis Codex ou Antigravity :

- Authentification par **Bearer Token** (Laravel Sanctum) avec scopes dédiés (`posts:publish`).
- Endpoint idempotent `POST /api/v1/posts` acceptant Markdown, métadonnées SEO, statut (`draft` ou `published`) et drapeau `is_premium`.
- Validation stricte et journalisation de la source (`published_via`).

## 3. Sécurité & contrôle humain

Gardez toujours un mode `draft` par défaut pour les sujets sensibles, limitez les permissions des tokens par usage, et auditez vos logs. L'objectif : gagner des heures chaque semaine sans jamais sacrifier la qualité éditoriale.
MD,
            ],
            [
                'slug' => 'quand-construire-un-outil-metier-laravel-plutot-que-multiplier-les-saas',
                'title' => 'ERP léger sous Laravel vs empilement de SaaS : comment arbitrer intelligemment',
                'excerpt' => 'Au-delà d’un certain seuil, empiler 8 abonnements coûte plus cher en temps qu’un petit outil interne taillé pour vos équipes.',
                'category' => 'Systèmes & Outils',
                'tags' => ['Laravel', 'ERP', 'Productivité'],
                'reading_time_minutes' => 7,
                'is_premium' => false,
                'price_cents' => 0,
                'meta_title' => 'Outil métier Laravel vs empilement de SaaS | Zayn LONDJI',
                'meta_description' => 'Les critères concrets pour décider quand développer un outil interne sur mesure avec Laravel.',
                'status' => 'published',
                'published_via' => 'manual',
                'published_at' => now()->subDays(12),
                'author_id' => $zayn->id,
                'content_markdown' => <<<'MD'
Les outils SaaS sont formidables pour démarrer vite. Mais dès qu'une entreprise structure ses opérations, l'empilement d'abonnements crée des silos : copier-coller entre tableurs, données contradictoires et factures mensuelles qui s'accumulent.

## La règle pragmatique

Un bon outil métier n'a pas besoin de 200 fonctionnalités. Il doit couvrir **les 20 % d'opérations qui représentent 80 % du quotidien de vos équipes** : devis, suivi de chantiers ou dossiers, facturation, alertes et tableaux de bord.

Avec Laravel et Livewire, on peut livrer une première version utile en quelques semaines — un outil qui vous appartient, sans friction et pensé autour de votre réalité terrain.
MD,
            ],
        ];

        foreach ($posts as $data) {
            Post::updateOrCreate(['slug' => $data['slug']], $data);
        }

        $courses = [
            [
                'slug' => 'systeme-seo-acquisition-locale-et-nationale',
                'title' => 'Système SEO & Acquisition Locale de A à Z',
                'subtitle' => 'La méthode terrain pour positionner durablement un site et une fiche Google Business Profile.',
                'description' => "Une formation opérationnelle basée sur des cas réels (PME, cabinets, groupes industriels). De l'audit technique à l'architecture sémantique, jusqu'au pilotage des résultats sur Google Search Console et Google Business Profile.",
                'level' => 'Tous niveaux',
                'duration_label' => '6h30 · 28 vidéos',
                'price_cents' => 14900,
                'price_xaf' => 95000,
                'highlights' => [
                    'Audit technique & sémantique complet pas à pas',
                    'Dominer Google Maps & Google Business Profile',
                    'Templates d’architecture de contenu & maillage interne',
                    'Études de cas réelles décortiquées en vidéo',
                ],
                'modules' => [
                    ['title' => 'Module 1 — Fondations & Intention de recherche', 'lessons' => ['Comprendre la logique business du SEO', 'Cartographier les requêtes rentables (Aperçu gratuit)', 'Structurer son arborescence']],
                    ['title' => 'Module 2 — SEO Technique & Performance', 'lessons' => ['Indexation, crawl et Core Web Vitals', 'Données structurées (JSON-LD)', 'Corriger les erreurs qui bloquent le trafic']],
                    ['title' => 'Module 3 — SEO Local & Google Business Profile', 'lessons' => ['Optimisation complète de la fiche', 'Stratégie d’avis et signaux locaux', 'Coupler SEO Local et SEA']],
                ],
                'is_published' => true,
                'is_featured' => true,
            ],
            [
                'slug' => 'automatisations-ia-mcp-workflows-pro',
                'title' => 'Automatisations IA & Workflows MCP en Production',
                'subtitle' => 'Connectez vos agents IA à vos sites, bases de données et outils métier pour multiplier votre productivité.',
                'description' => 'Apprenez à concevoir des automatisations IA fiables (sans dépendre de bricolages fragiles) : serveurs MCP, publication automatisée, pipelines de contenu et intégrations API.',
                'level' => 'Intermédiaire',
                'duration_label' => '5h00 · 22 vidéos',
                'price_cents' => 19900,
                'price_xaf' => 130000,
                'highlights' => [
                    'Comprendre et déployer des connecteurs MCP',
                    'Automatiser sa veille, sa rédaction et sa publication',
                    'Connecter IA + API Laravel / WordPress proprement',
                    'Exemples de workflows prêts à cloner',
                ],
                'modules' => [
                    ['title' => 'Module 1 — Architecture d’un système IA utile', 'lessons' => ['Sortir du chat pour passer aux workflows (Aperçu gratuit)', 'Choisir les bons modèles et coûts']],
                    ['title' => 'Module 2 — Maîtriser MCP & APIs', 'lessons' => ['Brancher ses outils existants', 'Sécuriser les accès et tokens']],
                ],
                'is_published' => true,
                'is_featured' => true,
            ],
            [
                'slug' => 'motion-design-et-videos-ia-studio',
                'title' => 'Production Vidéo Motion Design & IA pour Marques',
                'subtitle' => 'Créez des vidéos 9:16 et 16:9 de niveau studio en combinant direction artistique, motion design et IA.',
                'description' => "Tout mon workflow de création vidéo : du script à la direction artistique, jusqu'au rendu final synchronisé avec sound design — pour vos clients ou votre propre marque.",
                'level' => 'Créatif & Stratégique',
                'duration_label' => '4h15 · 18 vidéos',
                'price_cents' => 12900,
                'price_xaf' => 85000,
                'highlights' => [
                    'Écrire des scripts qui retiennent l’attention',
                    'Direction artistique & rythme visuel',
                    'Combiner Motion Design et génération IA proprement',
                    'Export et déclinaisons Reels / YouTube / LinkedIn',
                ],
                'modules' => [
                    ['title' => 'Module 1 — Direction Artistique & Narration', 'lessons' => ['Les codes d’une vidéo qui marque (Aperçu gratuit)', 'Construire un storyboard efficace']],
                    ['title' => 'Module 2 — Production & Finition', 'lessons' => ['Synchronisation voix, rythme et SFX', 'Workflow de rendu multi-formats']],
                ],
                'is_published' => true,
                'is_featured' => true,
            ],
            [
                'slug' => 'google-business-profile-seo-local-express',
                'title' => 'Mini-Formation : Dominer Google Maps & Google Business Profile',
                'subtitle' => 'La checklist opérationnelle gratuite pour transformer votre fiche Google en machine à appels entrants.',
                'description' => "En moins d'une heure, optimisez chaque levier de votre fiche Google Business Profile : catégories, services, photos géolocalisées, stratégie d'avis et posts locaux. 100 % gratuit dans votre espace membre.",
                'level' => 'Débutant',
                'duration_label' => '55 min · 5 leçons (Gratuit)',
                'price_cents' => 0,
                'price_xaf' => 0,
                'highlights' => [
                    'Choisir la bonne catégorie principale et les catégories secondaires',
                    'Structurer ses services, produits et FAQ pour Google',
                    'Système simple pour obtenir des avis 5 étoiles chaque semaine',
                    'Checklist téléchargeable prête à appliquer',
                ],
                'modules' => [
                    [
                        'title' => 'Module 1 — Fondations de la fiche',
                        'lessons' => [
                            'Pourquoi Google Maps convertit mieux que la publicité (Aperçu gratuit)',
                            'Audit express de votre fiche en 5 points',
                            'Optimiser catégories, description et zone desservie',
                        ],
                    ],
                    [
                        'title' => 'Module 2 — Signaux locaux & Conversion',
                        'lessons' => [
                            'Stratégie d’avis clients et réponses optimisées SEO',
                            'Plan d’action hebdomadaire en 15 minutes',
                        ],
                    ],
                ],
                'is_published' => true,
                'is_featured' => false,
            ],
            [
                'slug' => 'demarrer-automatisations-ia-sans-coder',
                'title' => 'Initiation : Vos 3 premières automatisations IA utiles',
                'subtitle' => 'Passez de la théorie à la pratique gratuitement : veille, rédaction assistée et qualification de leads.',
                'description' => 'Une formation gratuite orientée résultats pour entrepreneurs, indépendants et équipes marketing qui veulent gagner 3 à 5 heures par semaine grâce à des workflows IA simples et fiables.',
                'level' => 'Tous niveaux',
                'duration_label' => '1h15 · 6 leçons (Gratuit)',
                'price_cents' => 0,
                'price_xaf' => 0,
                'highlights' => [
                    'Identifier les 20 % de tâches à automatiser en priorité',
                    'Structurer des prompts métier réutilisables',
                    'Connecter formulaires, emails et CRM sans coder',
                    'Éviter les 5 pièges classiques des automatisations IA',
                ],
                'modules' => [
                    [
                        'title' => 'Module 1 — Méthode & Outils',
                        'lessons' => [
                            'Cartographier ses tâches répétitives (Aperçu gratuit)',
                            'Choisir la bonne stack (n8n, Make, Zapier, IA)',
                            'Écrire des prompts fiables pour la production',
                        ],
                    ],
                    [
                        'title' => 'Module 2 — 3 Workflows prêts à l’emploi',
                        'lessons' => [
                            'Workflow 1 : Qualifier automatiquement ses demandes entrantes',
                            'Workflow 2 : Transformer une note vocale en post LinkedIn structuré',
                            'Workflow 3 : Synthèse hebdomadaire automatique de vos KPIs',
                        ],
                    ],
                ],
                'is_published' => true,
                'is_featured' => false,
            ],
        ];

        foreach ($courses as $data) {
            $course = Course::updateOrCreate(['slug' => $data['slug']], $data);

            if ($course->lessons()->count() === 0 && ! empty($data['modules'])) {
                $sortOrder = 1;
                foreach ($data['modules'] as $module) {
                    foreach ($module['lessons'] ?? [] as $lessonTitle) {
                        $isPreview = str_contains(mb_strtolower($lessonTitle), 'aperçu');
                        CourseLesson::create([
                            'course_id' => $course->id,
                            'module_title' => $module['title'],
                            'title' => $lessonTitle,
                            'slug' => Str::slug($lessonTitle).'-'.$sortOrder,
                            'duration_minutes' => 12,
                            'is_free_preview' => $isPreview,
                            'sort_order' => $sortOrder++,
                        ]);
                    }
                }
            }
        }
    }
}
