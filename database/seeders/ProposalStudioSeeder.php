<?php

namespace Database\Seeders;

use App\Models\CaseStudy;
use App\Models\ProposalBrick;
use App\Models\ProposalTemplate;
use Illuminate\Database\Seeder;

class ProposalStudioSeeder extends Seeder
{
    public function run(): void
    {
        $bricksData = [
            [
                'slug' => 'site-web-vitrine-catalogue',
                'title' => 'Site web vitrine & catalogue évolutif',
                'category' => 'fondations',
                'badge_label' => 'Fondation',
                'typical_duration' => '2 à 3 semaines',
                'why_it_matters' => 'Sur les réseaux sociaux, vos produits et vos informations se noient dans le fil d’actualité. Un site web rapide et bien rangé devient votre boutique officielle : disponible 24h/24, rassurant pour les nouveaux clients et entièrement sous votre contrôle.',
                'deliverables' => [
                    'Design mobile-first fluide sur smartphone (connexions 3G/4G)',
                    'Catalogue clair (catégories, photos, prix ou demande de devis)',
                    'Pages essentielles : À propos, Services/Produits, Contact & localisation',
                    'Bouton de commande / échange direct vers WhatsApp pré-rempli',
                    'Interface simple pour ajouter ou modifier vos produits en autonomie',
                ],
                'client_impact' => 'Vos prospects voient immédiatement votre sérieux, parcourent toute votre offre sans redemander les prix en commentaire et passent à l’action beaucoup plus vite.',
                'indicative_price_xaf' => 350000,
                'indicative_price_eur' => 550,
                'default_questions' => [
                    [
                        'id' => 'q-domain-name',
                        'question' => 'Disposez-vous déjà d’un nom de domaine et d’un hébergement web ?',
                        'type' => 'yes_no_unsure',
                        'helper_text' => 'Exemple : votreentreprise.com ou votreentreprise.cm.',
                        'required' => false,
                    ],
                    [
                        'id' => 'q-product-assets',
                        'question' => 'Avez-vous déjà vos photos, descriptions et tarifs produits/services prêts ?',
                        'type' => 'yes_no_unsure',
                        'helper_text' => 'Même un dossier sur téléphone ou WhatsApp peut servir de point de départ.',
                        'required' => false,
                    ],
                ],
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'seo-local-google-business-profile',
                'title' => 'SEO local & Google Business Profile',
                'category' => 'visibilite',
                'badge_label' => 'Visibilité',
                'typical_duration' => '2 semaines (mise en place)',
                'why_it_matters' => 'Quand un client cherche un prestataire sérieux près de chez lui, il tape directement sur Google ou Google Maps. Sans fiche optimisée ni SEO local, ce sont vos concurrents qui récupèrent les appels les plus qualifiés gratuitement.',
                'deliverables' => [
                    'Création ou optimisation complète de votre fiche Google Business Profile',
                    'Structuration des catégories, services, zone desservie et photos géolocalisées',
                    'Optimisation SEO on-page du site (titres, pages services, données structurées)',
                    'Système simple pour collecter des avis clients authentiques chaque semaine',
                ],
                'client_impact' => 'Vous apparaissez devant des personnes qui vous cherchent activement, sans devoir payer à chaque clic.',
                'indicative_price_xaf' => 180000,
                'indicative_price_eur' => 280,
                'default_questions' => [
                    [
                        'id' => 'q-gbp-access',
                        'question' => 'Avez-vous déjà une fiche Google (Google Maps) à votre nom ?',
                        'type' => 'yes_no_unsure',
                        'helper_text' => 'Si oui, vérifiez avec quelle adresse Gmail elle est administrée.',
                        'required' => false,
                    ],
                ],
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'audit-structuration-page-facebook',
                'title' => 'Audit & structuration professionnelle de la page Facebook / Instagram',
                'category' => 'fondations',
                'badge_label' => 'Fondation',
                'typical_duration' => '1 semaine',
                'why_it_matters' => 'Beaucoup d’entrepreneurs dépensent en boosts sur une page mal configurée ou dont ils n’ont même pas les accès complets dans Meta Business Suite. Sécuriser et clarifier la page évite de perdre votre audience et votre budget.',
                'deliverables' => [
                    'Vérification de la propriété et sécurisation des accès Meta Business Suite',
                    'Refonte de la bio, visuels, boutons d’action (WhatsApp / Site) et informations',
                    'Structuration des publications épinglées (offre, preuves, comment commander)',
                    'Recommandations éditoriales simples pour convertir les abonnés en acheteurs',
                ],
                'client_impact' => 'Une page crédible, sécurisée et orientée vente : chaque visiteur comprend immédiatement ce que vous vendez et comment commander.',
                'indicative_price_xaf' => 120000,
                'indicative_price_eur' => 190,
                'default_questions' => [
                    [
                        'id' => 'q-fb-admin-access',
                        'question' => 'Avez-vous les accès administrateur complets à votre page Facebook (Meta Business Suite) ?',
                        'type' => 'yes_no_unsure',
                        'helper_text' => 'Essentiel avant de lancer des publicités professionnelles ou modifier la page.',
                        'required' => true,
                    ],
                    [
                        'id' => 'q-fb-history',
                        'question' => 'Qui a créé votre page Facebook actuelle et à peu près quand ?',
                        'type' => 'text',
                        'helper_text' => 'Ex. : créée par un ancien prestataire en 2022, ou par moi-même.',
                        'required' => false,
                    ],
                ],
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'slug' => 'campagnes-meta-ads',
                'title' => 'Campagnes publicitaires Meta Ads (Facebook & Instagram)',
                'category' => 'acquisition',
                'badge_label' => 'Acquisition',
                'typical_duration' => 'Lancement 7 j + pilotage mensuel',
                'why_it_matters' => 'Un simple bouton « Booster » diffuse surtout vers des curieux qui likent sans acheter. De vraies campagnes Meta Ads ciblent les bons profils avec un suivi précis des messages et commandes générés.',
                'deliverables' => [
                    'Configuration propre du compte publicitaire, Pixel / suivi des conversions',
                    'Ciblage géographique et d’intérêts aligné sur votre clientèle réelle',
                    'Création des audiences, textes publicitaires et tests de créas',
                    'Suivi hebdomadaire des résultats (coût par message/demande) et optimisation',
                ],
                'client_impact' => 'Vous ne dépensez plus à l’aveugle : chaque franc investi est orienté vers des conversations et des ventes mesurables.',
                'indicative_price_xaf' => 200000,
                'indicative_price_eur' => 320,
                'default_questions' => [
                    [
                        'id' => 'q-ads-budget',
                        'question' => 'Avez-vous déjà un budget publicitaire mensuel prévu (hors accompagnement) ?',
                        'type' => 'text',
                        'helper_text' => 'Indiquez une fourchette approximative, même indicative.',
                        'required' => false,
                    ],
                ],
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'slug' => 'campagnes-google-ads',
                'title' => 'Campagnes Google Ads (Search — intention d’achat)',
                'category' => 'acquisition',
                'badge_label' => 'Acquisition',
                'typical_duration' => 'Lancement 7 j + pilotage mensuel',
                'why_it_matters' => 'Sur Google Search, vous ne payez que lorsqu’une personne tape exactement le service ou produit que vous proposez. C’est l’un des leviers les plus rapides pour capter des demandes B2B ou locales à forte valeur.',
                'deliverables' => [
                    'Étude des mots-clés rentables et liste des mots-clés négatifs anti-gaspillage',
                    'Structuration des annonces par offre et zone géographique',
                    'Suivi des appels, clics WhatsApp et soumissions de formulaires',
                    'Optimisation continue du coût par prospect qualifié',
                ],
                'client_impact' => 'Des demandes entrantes de prospects qui ont déjà un besoin immédiat et cherchent un partenaire fiable.',
                'indicative_price_xaf' => 220000,
                'indicative_price_eur' => 350,
                'default_questions' => [
                    [
                        'id' => 'q-google-priority-offer',
                        'question' => 'Quels sont vos 2 ou 3 services/produits prioritaires à mettre en avant en premier ?',
                        'type' => 'text',
                        'helper_text' => 'Ceux qui vous rapportent la meilleure marge ou la plus forte demande.',
                        'required' => false,
                    ],
                ],
                'is_active' => true,
                'sort_order' => 5,
            ],
            [
                'slug' => 'tunnel-whatsapp-crm',
                'title' => 'Tunnel de conversion & structuration WhatsApp Business',
                'category' => 'automatisation',
                'badge_label' => 'Conversion',
                'typical_duration' => '1 à 2 semaines',
                'why_it_matters' => 'Recevoir des messages « Prix ? » puis perdre le fil des relances fait fuir une grande partie de vos ventes. Structurer WhatsApp Business et le suivi des prospects transforme vos conversations en chiffre d’affaires.',
                'deliverables' => [
                    'Mise en place propre de WhatsApp Business (catalogue, messages d’accueil, étiquettes)',
                    'Messages rapides prêts à l’emploi (tarifs, livraison, modalités, relance douce)',
                    'Connexion site / publicités vers un scénario de qualification fluide',
                    'Mini-tableau de suivi des prospects (nouveau, devis envoyé, relancé, gagné)',
                ],
                'client_impact' => 'Vous répondez deux fois plus vite, ne perdez plus aucun prospect chaud et savez exactement d’où viennent vos ventes.',
                'indicative_price_xaf' => 150000,
                'indicative_price_eur' => 240,
                'default_questions' => [
                    [
                        'id' => 'q-whatsapp-team',
                        'question' => 'Combien de personnes répondent aux messages WhatsApp / Facebook au quotidien ?',
                        'type' => 'text',
                        'helper_text' => 'Ex. : moi seul, ou une équipe commerciale de 2 personnes.',
                        'required' => false,
                    ],
                ],
                'is_active' => true,
                'sort_order' => 6,
            ],
            [
                'slug' => 'contenus-visuels-motion',
                'title' => 'Pack contenus visuels & capsules courtes orientées vente',
                'category' => 'contenu',
                'badge_label' => 'Contenu',
                'typical_duration' => '1 à 2 semaines',
                'why_it_matters' => 'En publicité comme sur les réseaux sociaux, la qualité visuelle inspire confiance en moins de deux secondes. Des visuels nets et des vidéos courtes bien rythmées augmentent fortement le taux de clic et la crédibilité perçue.',
                'deliverables' => [
                    'Pack de visuels produits/services adaptés aux formats mobile (9:16 et carré)',
                    'Capsules courtes (Reels / vidéos publicitaires) avec script orienté conversion',
                    'Déclinaison cohérente aux couleurs et au ton de votre marque',
                ],
                'client_impact' => 'Une image de marque nettement plus professionnelle qui vous différencie immédiatement des concurrents amateurs.',
                'indicative_price_xaf' => 180000,
                'indicative_price_eur' => 290,
                'default_questions' => [
                    [
                        'id' => 'q-brand-kit',
                        'question' => 'Disposez-vous déjà d’un logo propre (haute qualité) et d’une charte de couleurs ?',
                        'type' => 'yes_no_unsure',
                        'helper_text' => 'Sinon, nous pouvons intégrer une harmonisation visuelle rapide.',
                        'required' => false,
                    ],
                ],
                'is_active' => true,
                'sort_order' => 7,
            ],
        ];

        $brickIds = [];
        foreach ($bricksData as $data) {
            $brick = ProposalBrick::updateOrCreate(['slug' => $data['slug']], $data);
            $brickIds[$data['slug']] = $brick->id;
        }

        $resolveCaseStudyIds = static function (array $slugs): array {
            return CaseStudy::query()
                ->whereIn('slug', $slugs)
                ->pluck('id')
                ->all();
        };

        $templatesData = [
            [
                'slug' => 'btp-construction',
                'name' => 'BTP, Forage & Construction',
                'sector_label' => 'BTP & Construction',
                'description' => 'Pour entreprises de BTP, forage, génie civil, architecture ou rénovation qui veulent capter des marchés et demandes de devis sérieux.',
                'default_hero_title' => 'Inspirez confiance et captez des demandes de devis qualifiées',
                'default_hero_subtitle' => 'Poser une vitrine crédible, apparaître sur Google et structurer votre suivi commercial avant d’accélérer en publicité.',
                'default_intro_message' => 'Merci pour notre échange sur WhatsApp. Plutôt que de vous envoyer un long pavé ou un devis figé, j’ai préparé cette page claire pour vous montrer la feuille de route la plus solide pour développer vos chantiers et sécuriser vos demandes entrantes.',
                'default_context' => "Votre activité repose sur la **confiance** et la **preuve de savoir-faire**. Aujourd’hui, vos futurs clients (particuliers, promoteurs ou entreprises) vérifient systématiquement votre sérieux en ligne avant de vous confier un chantier.\n\nL’objectif n’est pas simplement d’avoir plus de likes, mais de transformer votre présence digitale en machine à demandes de devis sérieuses.",
                'default_goals' => [
                    'Présenter clairement vos réalisations, services et zones d’intervention',
                    'Apparaître dans les premiers résultats Google / Google Maps localement',
                    'Filtrer et suivre vos demandes de devis sans perdre de temps',
                ],
                'default_reframing' => [
                    'title' => 'Pourquoi une simple publicité Facebook ne suffit pas dans le BTP',
                    'before_title' => 'Lancer des boosts isolés',
                    'before_points' => [
                        'Beaucoup de demandes « Prix ? » hors cible et peu de vrais budgets',
                        'Aucun site crédible pour rassurer un client ou un décideur d’entreprise',
                        'Impossible d’être trouvé par ceux qui cherchent activement sur Google',
                        'Suivi des devis dispersé dans les messages WhatsApp',
                    ],
                    'after_title' => 'Système structuré (Fondations puis Acquisition)',
                    'after_points' => [
                        'Vitrine professionnelle mettant en valeur vos chantiers et garanties',
                        'Fiche Google Business & SEO local pour capter la demande chaude',
                        'Campagnes ciblées (Google / Meta Ads) reliées à un tunnel de devis clair',
                        'Suivi structuré des prospects et relances rapides sur WhatsApp',
                    ],
                    'takeaway' => 'Dans le BTP, un seul chantier qualifié amortit plusieurs mois d’investissement digital — à condition d’avoir une image irréprochable.',
                ],
                'default_brick_ids' => array_values(array_filter([
                    $brickIds['site-web-vitrine-catalogue'] ?? null,
                    $brickIds['seo-local-google-business-profile'] ?? null,
                    $brickIds['campagnes-google-ads'] ?? null,
                    $brickIds['tunnel-whatsapp-crm'] ?? null,
                ])),
                'default_roadmap' => [
                    [
                        'phase' => 'Phase 1 · Fondations',
                        'title' => 'Vitrine professionnelle & preuves chantiers',
                        'duration' => 'Semaines 1 à 3',
                        'description' => 'Conception du site, mise en avant de vos services clés, réalisations photo et formulaire de devis relié à WhatsApp.',
                    ],
                    [
                        'phase' => 'Phase 2 · Visibilité locale',
                        'title' => 'Google Business Profile & SEO',
                        'duration' => 'Semaines 3 à 4',
                        'description' => 'Optimisation locale pour remonter sur Google Maps et les recherches de devis dans vos villes cibles.',
                    ],
                    [
                        'phase' => 'Phase 3 · Acquisition',
                        'title' => 'Campagnes ciblées & suivi commercial',
                        'duration' => 'À partir du mois 2',
                        'description' => 'Activation des campagnes Google / Meta Ads et optimisation continue vers les demandes les plus rentables.',
                    ],
                ],
                'default_case_study_ids' => $resolveCaseStudyIds([
                    'drilcon-group-erp-metier-et-seo',
                    'ogti-safety-center-acquisition-seo',
                ]),
                'default_questions' => [
                    [
                        'id' => 'q-btp-photos',
                        'question' => 'Disposez-vous de photos ou vidéos récentes de vos chantiers réalisés ?',
                        'type' => 'yes_no_unsure',
                        'helper_text' => 'Des photos authentiques (même prises au smartphone) rassurent énormément.',
                        'required' => false,
                    ],
                    [
                        'id' => 'q-btp-zone',
                        'question' => 'Quelles villes ou régions souhaitez-vous cibler en priorité ?',
                        'type' => 'text',
                        'helper_text' => 'Ex. : Yaoundé, Douala, Kribi ou ensemble du Cameroun.',
                        'required' => false,
                    ],
                ],
                'default_budget_options' => [
                    [
                        'name' => 'Option 1 — Fondations Crédibilité',
                        'tagline' => 'Poser des bases solides et être visible localement',
                        'price_xaf' => 500000,
                        'price_eur' => 780,
                        'is_recommended' => false,
                        'features' => [
                            'Site vitrine professionnel & mobile-first',
                            'Optimisation Google Business Profile & SEO local',
                            'Structuration WhatsApp Business',
                        ],
                    ],
                    [
                        'name' => 'Option 2 — Croissance & Acquisition',
                        'tagline' => 'Fondations + génération active de demandes de devis',
                        'price_xaf' => 750000,
                        'price_eur' => 1150,
                        'is_recommended' => true,
                        'features' => [
                            'Tout ce qui est inclus dans l’Option 1',
                            'Lancement & paramétrage Google Ads / Meta Ads',
                            'Tracking des demandes & tableau de suivi simple',
                        ],
                    ],
                ],
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'commerce-pagnes-mode',
                'name' => 'Commerce, Pagnes & Mode',
                'sector_label' => 'Commerce & Mode',
                'description' => 'Pour boutiques de pagnes, prêt-à-porter, cosmétiques ou commerce local souhaitant vendre plus fluidement que via de simples boosts.',
                'default_hero_title' => 'Transformez vos visites sociales en vraies commandes fluides',
                'default_hero_subtitle' => 'Un catalogue clair, une page Facebook sécurisée et des campagnes qui ramènent des acheteurs — pas juste des likes.',
                'default_intro_message' => 'Merci pour votre message sur WhatsApp. Comme beaucoup d’entrepreneurs du commerce, votre premier réflexe a été de penser au boost Facebook. J’ai préparé cette mini-page pour vous expliquer simplement comment vendre mieux, plus vite, et ne plus dépendre du hasard de l’algorithme.',
                'default_context' => "Votre priorité est de **vendre régulièrement** sans passer vos journées à renvoyer les mêmes photos et prix en commentaire ou en message privé.\n\nEn combinant une **vitrine catalogue claire** avec une **page Facebook bien structurée** et un **parcours de commande WhatsApp**, chaque publicité devient beaucoup plus rentable.",
                'default_goals' => [
                    'Afficher vos collections, prix et disponibilités dans un lien unique facile à partager',
                    'Sécuriser votre page Facebook et professionnaliser votre image de marque',
                    'Simplifier la prise de commande sur WhatsApp et mieux rentabiliser vos pubs',
                ],
                'default_reframing' => [
                    'title' => 'Pourquoi commencer par structurer avant de booster votre page ?',
                    'before_title' => 'Booster directement la page Facebook',
                    'before_points' => [
                        'Les clients demandent sans cesse « C’est combien ? » puis disparaissent',
                        'Vous payez pour des vues et des likes qui ne se transforment pas en ventes',
                        'Risque de perdre la page ou le budget si les accès Meta ne sont pas sécurisés',
                        'Aucune autonomie pour présenter toute votre collection d’un seul coup',
                    ],
                    'after_title' => 'Catalogue clair + Page propre + Publicité maîtrisée',
                    'after_points' => [
                        'Un lien catalogue professionnel où vos clients choisissent et commandent en 2 clics',
                        'Une page Facebook sécurisée, claire et inspirant confiance immédiatement',
                        'Des campagnes Meta Ads ciblées vers de vraies conversations d’achat WhatsApp',
                        'Une base durable qui reste votre propriété (et apparaît sur Google)',
                    ],
                    'takeaway' => 'La publicité est un amplificateur : sur une page floue elle coûte cher ; sur un catalogue clair et un tunnel WhatsApp propre, elle devient un levier de ventes.',
                ],
                'default_brick_ids' => array_values(array_filter([
                    $brickIds['audit-structuration-page-facebook'] ?? null,
                    $brickIds['site-web-vitrine-catalogue'] ?? null,
                    $brickIds['tunnel-whatsapp-crm'] ?? null,
                    $brickIds['campagnes-meta-ads'] ?? null,
                ])),
                'default_roadmap' => [
                    [
                        'phase' => 'Phase 1 · Sécurisation & Vitrine',
                        'title' => 'Audit Facebook + Catalogue mobile-first',
                        'duration' => 'Semaines 1 à 2',
                        'description' => 'Vérification des accès Meta, refonte de la page et mise en ligne de votre catalogue simple à mettre à jour.',
                    ],
                    [
                        'phase' => 'Phase 2 · Conversion WhatsApp',
                        'title' => 'Parcours de commande sans friction',
                        'duration' => 'Semaine 3',
                        'description' => 'Connexion des boutons produits vers WhatsApp Business avec messages pré-remplis, étiquettes et réponses rapides.',
                    ],
                    [
                        'phase' => 'Phase 3 · Acquisition',
                        'title' => 'Campagnes Meta Ads ciblées',
                        'duration' => 'À partir de la semaine 4',
                        'description' => 'Lancement de vraies campagnes orientées messages/ventes sur vos articles phares, avec suivi des résultats.',
                    ],
                ],
                'default_case_study_ids' => $resolveCaseStudyIds([
                    'drilcon-aqua-distribution-commande-directe',
                    'kmertrade-plateforme-professionnels-afrique',
                ]),
                'default_questions' => [
                    [
                        'id' => 'q-shop-volume',
                        'question' => 'Combien de références / modèles proposez-vous environ aujourd’hui ?',
                        'type' => 'text',
                        'helper_text' => 'Ex. : 20 modèles de pagnes, renouvelés chaque mois.',
                        'required' => false,
                    ],
                    [
                        'id' => 'q-shop-delivery',
                        'question' => 'Proposez-vous la livraison (ville / autres villes / diaspora) ?',
                        'type' => 'text',
                        'helper_text' => 'Utile pour configurer les infos de commande sur le catalogue.',
                        'required' => false,
                    ],
                ],
                'default_budget_options' => [
                    [
                        'name' => 'Option 1 — Audit Page & Tunnel WhatsApp',
                        'tagline' => 'Démarrer proprement avant la refonte catalogue',
                        'price_xaf' => 250000,
                        'price_eur' => 390,
                        'is_recommended' => false,
                        'features' => [
                            'Audit & sécurisation de la page Facebook',
                            'Structuration WhatsApp Business & scripts de vente',
                            'Préparation de votre première campagne ciblée',
                        ],
                    ],
                    [
                        'name' => 'Option 2 — Boutique Catalogue Complète',
                        'tagline' => 'Le système durable recommandé pour vendre en continu',
                        'price_xaf' => 580000,
                        'price_eur' => 890,
                        'is_recommended' => true,
                        'features' => [
                            'Site catalogue évolutif connecté à WhatsApp',
                            'Audit & optimisation page Facebook / Instagram',
                            'Paramétrage Meta Ads & prise en main autonome',
                        ],
                    ],
                ],
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'cabinet-services-conseil',
                'name' => 'Cabinet, Services & Conseil',
                'sector_label' => 'Services & Cabinet',
                'description' => 'Pour cabinets juridiques, comptables, agences, consultants ou formateurs qui vendent de l’expertise et de la confiance.',
                'default_hero_title' => 'Affirmez votre autorité et attirez des clients qualifiés',
                'default_hero_subtitle' => 'Un positionnement limpide, une vitrine à la hauteur de votre expertise et une visibilité Google durable.',
                'default_intro_message' => 'Suite à notre échange, voici une proposition synthétique et structurée pour positionner votre cabinet comme la référence évidente auprès de votre clientèle cible.',
                'default_context' => "Dans les métiers de conseil et de services, vos clients achètent avant tout votre **crédibilité** et la **clarté de votre approche**. Un prospect convaincu avant même le premier rendez-vous négocie moins et signe plus vite.",
                'default_goals' => [
                    'Traduire votre expertise en une offre claire et rassurante',
                    'Capter des recherches qualifiées via Google et Google Maps',
                    'Automatiser la prise de rendez-vous et la qualification des demandes',
                ],
                'default_reframing' => [
                    'title' => 'Crédibilité d’abord, volume ensuite',
                    'before_title' => 'Dépendre uniquement du bouche-à-oreille',
                    'before_points' => [
                        'Un prospect recommandé vous cherche sur Google et trouve peu d’informations',
                        'Vos prestations techniques restent floues pour les décideurs',
                        'Vous perdez du temps à requalifier des demandes hors périmètre',
                    ],
                    'after_title' => 'Écosystème d’autorité complet',
                    'after_points' => [
                        'Site web épuré qui valorise votre positionnement et vos preuves',
                        'Présence locale Google (SEO + avis) qui inspire immédiatement confiance',
                        'Parcours de prise de contact filtrant les vraies opportunités',
                    ],
                    'takeaway' => 'Lorsque votre image digitale reflète votre vrai niveau d’expertise, chaque prise de contact démarre déjà sur une base de confiance.',
                ],
                'default_brick_ids' => array_values(array_filter([
                    $brickIds['site-web-vitrine-catalogue'] ?? null,
                    $brickIds['seo-local-google-business-profile'] ?? null,
                    $brickIds['campagnes-google-ads'] ?? null,
                ])),
                'default_roadmap' => [
                    [
                        'phase' => 'Phase 1 · Positionnement & Site',
                        'title' => 'Clarté de l’offre & vitrine d’autorité',
                        'duration' => 'Semaines 1 à 3',
                        'description' => 'Architecture éditoriale claire, design sobre et crédible, parcours de prise de rendez-vous ou contact direct.',
                    ],
                    [
                        'phase' => 'Phase 2 · Référencement Google',
                        'title' => 'SEO local & contenu pilier',
                        'duration' => 'Semaines 3 à 5',
                        'description' => 'Optimisation de la fiche Google Business et des pages clés pour capter les décideurs qui vous recherchent.',
                    ],
                    [
                        'phase' => 'Phase 3 · Accélération',
                        'title' => 'Google Ads ciblé (optionnel)',
                        'duration' => 'À partir du mois 2',
                        'description' => 'Activation sur vos requêtes à plus forte valeur ajoutée pour générer des rendez-vous qualifiés.',
                    ],
                ],
                'default_case_study_ids' => $resolveCaseStudyIds([
                    'marius-feudjio-ecosysteme-digital-complet',
                    'cugit-consulting-presence-b2b',
                ]),
                'default_questions' => [
                    [
                        'id' => 'q-service-target',
                        'question' => 'Quel profil de client souhaitez-vous attirer en priorité (entreprises, particuliers, diaspora) ?',
                        'type' => 'text',
                        'helper_text' => 'Permet d’adapter le ton et le parcours de prise de contact.',
                        'required' => false,
                    ],
                ],
                'default_budget_options' => [
                    [
                        'name' => 'Option 1 — Présence d’Autorité',
                        'tagline' => 'Site web + Google Business Profile',
                        'price_xaf' => 520000,
                        'price_eur' => 820,
                        'is_recommended' => true,
                        'features' => [
                            'Site web sur mesure & architecture claire de vos offres',
                            'Optimisation SEO on-page & Google Business Profile',
                            'Prise de contact structurée (WhatsApp / e-mail / rendez-vous)',
                        ],
                    ],
                ],
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'slug' => 'pme-locale-distribution',
                'name' => 'PME Locale & Distribution',
                'sector_label' => 'PME Locale',
                'description' => 'Pour PME locales, distributeurs, services de proximité ou enseignes multi-offres voulant structurer leur visibilité et fluidifier leurs ventes.',
                'default_hero_title' => 'Structurez votre présence digitale pour vendre plus sereinement',
                'default_hero_subtitle' => 'Des bases claires, une visibilité locale solide et un tunnel WhatsApp qui ne laisse passer aucune commande.',
                'default_intro_message' => 'Merci pour notre échange. J’ai résumé ici ce que je recommande concrètement pour votre entreprise : avancer étape par étape, sans gadgets inutiles, en priorité sur ce qui rapporte du business.',
                'default_context' => "Votre entreprise a déjà une offre qui fonctionne sur le terrain. L’enjeu maintenant est de rendre cette offre **facile à trouver**, **simple à comprendre** et **rapide à commander** depuis un smartphone.",
                'default_goals' => [
                    'Centraliser vos offres et tarifs dans un support propre et partageable',
                    'Augmenter votre visibilité sur Google Maps et les réseaux sociaux',
                    'Fluidifier le traitement des demandes clients sur WhatsApp',
                ],
                'default_reframing' => [
                    'title' => 'Arrêter de bricoler, bâtir un actif rentable',
                    'before_title' => 'Actions dispersées au fil de l’eau',
                    'before_points' => [
                        'Infos produits éparpillées entre statuts WhatsApp, posts et appels',
                        'Dépendance aux recommandations et au bouche-à-oreille uniquement',
                        'Publicités lancées sans suivi clair du retour sur investissement',
                    ],
                    'after_title' => 'Un système simple, clair et durable',
                    'after_points' => [
                        'Un socle web rapide qui présente clairement vos produits et preuves',
                        'Une présence locale Google qui vous ramène des clients prêts à acheter',
                        'Un parcours WhatsApp organisé pour conclure plus rapidement',
                    ],
                    'takeaway' => 'Pas besoin de tout faire d’un coup : on pose d’abord les 2 ou 3 briques les plus rentables, puis on accélère sur ce qui convertit.',
                ],
                'default_brick_ids' => array_values(array_filter([
                    $brickIds['site-web-vitrine-catalogue'] ?? null,
                    $brickIds['seo-local-google-business-profile'] ?? null,
                    $brickIds['tunnel-whatsapp-crm'] ?? null,
                ])),
                'default_roadmap' => [
                    [
                        'phase' => 'Phase 1 · Mise au propre',
                        'title' => 'Vitrine / Catalogue + WhatsApp Business',
                        'duration' => 'Semaines 1 à 2',
                        'description' => 'Mise en ligne de votre support principal et fluidification des prises de commandes.',
                    ],
                    [
                        'phase' => 'Phase 2 · Visibilité',
                        'title' => 'Google Business & référencement local',
                        'duration' => 'Semaine 3',
                        'description' => 'Optimisation pour remonter devant les clients qui vous cherchent dans votre zone.',
                    ],
                    [
                        'phase' => 'Phase 3 · Croissance',
                        'title' => 'Acquisition & contenus réguliers',
                        'duration' => 'À partir du mois 2',
                        'description' => 'Activation progressive des campagnes Meta/Google Ads sur vos meilleures offres.',
                    ],
                ],
                'default_case_study_ids' => $resolveCaseStudyIds([
                    'drilcon-aqua-distribution-commande-directe',
                    'hello-sem-sites-web-seo-campagnes-publicitaires',
                ]),
                'default_questions' => [
                    [
                        'id' => 'q-pme-priority',
                        'question' => 'Quel est votre objectif n°1 pour les 90 prochains jours ?',
                        'type' => 'text',
                        'helper_text' => 'Ex. : recevoir plus de demandes qualifiées, lancer un nouveau produit, mieux organiser les ventes.',
                        'required' => false,
                    ],
                ],
                'default_budget_options' => [
                    [
                        'name' => 'Option 1 — Essentiel Local',
                        'tagline' => 'Site clair + Google Maps + WhatsApp',
                        'price_xaf' => 450000,
                        'price_eur' => 700,
                        'is_recommended' => true,
                        'features' => [
                            'Vitrine / catalogue mobile-first',
                            'Optimisation Google Business Profile & SEO local',
                            'Structuration WhatsApp Business & messages rapides',
                        ],
                    ],
                ],
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($templatesData as $data) {
            ProposalTemplate::updateOrCreate(['slug' => $data['slug']], $data);
        }
    }
}
