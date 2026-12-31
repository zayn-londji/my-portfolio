<?php

namespace Database\Seeders;

use App\Models\CaseStudy;
use App\Models\Proposal;
use App\Models\ProposalTemplate;
use App\Models\User;
use Illuminate\Database\Seeder;

class AminaProposalSeeder extends Seeder
{
    public const SLUG = 'amina-tissus-ehdpss';

    public function run(): void
    {
        $adminId = User::query()->where('is_admin', true)->value('id');
        $templateId = ProposalTemplate::query()->where('slug', 'commerce-pagnes-mode')->value('id');

        $existing = Proposal::withTrashed()->where('slug', self::SLUG)->first();

        $data = [
            'user_id' => $existing?->user_id ?? $adminId,
            'template_id' => $templateId,
            'status' => $existing && in_array($existing->status, ['viewed', 'responded', 'accepted'], true)
                ? $existing->status
                : 'ready',
            'is_active' => true,
            'allow_pdf_download' => true,
            'notify_on_open' => true,
            'notify_on_response' => true,
            'allow_brick_selection' => true,

            'client_name' => 'Amina',
            'company_name' => null,
            'sector' => 'Vente de tissus & Mode en ligne',
            // Never commit personal phone numbers / emails in the repo: fill them in Filament admin.
            'client_whatsapp' => $existing?->client_whatsapp,
            'client_email' => $existing?->client_email,
            'whatsapp_number_override' => $existing?->whatsapp_number_override,

            'title' => 'Écouler votre stock de tissus et bâtir un vrai tunnel de vente en 2 mois',
            'hero_subtitle' => 'Un accompagnement structuré sur 60 jours : poser des fondations propres, relancer vos ventes en ligne et décider ensuite ensemble entre autonomie (formation) ou continuité.',
            'intro_message' => "Bonjour Amina,\n\nMerci encore pour votre confiance suite à la mise en relation du Dr Abdoulaye. Comme promis, j’ai visité votre page Facebook et j’ai préparé cette présentation claire pour répondre directement à vos questions (ce qu’il faut mettre en place, comment nous avançons sur 2 mois, et les tarifs).\n\nPrenez 2 minutes pour la parcourir, puis répondez aux quelques questions rapides tout en bas pour que nous puissions démarrer sereinement.",
            'intro_media_url' => 'https://www.youtube.com/watch?v=BFEIH45izhs',
            'intro_media_label' => 'Mot d’accueil de Zayn',

            'key_highlights' => [
                ['label' => 'Objectif immédiat', 'value' => 'Écouler votre stock actuel'],
                ['label' => 'Durée d’accompagnement', 'value' => '2 mois (60 jours)'],
                ['label' => 'Après les 2 mois', 'value' => 'Formation autonomie ou continuité'],
            ],

            'understood_context' => "Vous disposez déjà d’un **stock de tissus** prêt à être vendu et vous avez déjà fait vos premiers essais en ligne sur votre page Facebook. Cependant, les résultats n’ont pas été à la hauteur de vos efforts.\n\nVotre priorité aujourd’hui n’est pas de faire du bruit sur les réseaux sociaux, mais de **mieux présenter vos tissus, structurer un vrai tunnel de vente et transformer les personnes intéressées en clientes régulières**, sans gaspiller votre budget publicitaire.",

            'understood_goals' => [
                'Mettre en valeur vos tissus (photos, prix, disponibilité) pour déclencher l’envie d’acheter',
                'Professionnaliser et sécuriser votre page Facebook actuelle',
                'Fluidifier la prise de commande et le suivi des clientes sur WhatsApp Business',
                'Lancer des campagnes publicitaires ciblées pendant 2 mois pour faire tourner votre stock',
            ],

            'show_reframing' => true,
            'reframing_title' => 'Pourquoi vos premiers essais en ligne n’ont pas encore suffi',
            'reframing_before_title' => 'Publier & booster sans tunnel',
            'reframing_before_points' => [
                'Page Facebook peu structurée (lien brut profile.php?id=…, peu de repères qui rassurent une nouvelle cliente)',
                'Publications isolées sans catalogue clair ni parcours de commande rapide',
                'Budget publicitaire dépensé sur des curieux qui demandent « Prix ? » sans acheter',
                'Messages dispersés et relances oubliées dans WhatsApp',
            ],
            'reframing_after_title' => 'Un vrai tunnel de vente sur 2 mois',
            'reframing_after_points' => [
                'Page Facebook sécurisée, claire et inspirant confiance dès le premier coup d’œil',
                'Catalogue structuré et WhatsApp Business organisé pour conclure vite',
                'Campagnes Meta Ads ciblées vers des acheteuses prêtes à commander vos tissus',
                'Un bilan chiffré après 60 jours pour choisir librement entre autonomie (formation) ou continuité',
            ],
            'reframing_takeaway' => 'Vous avez déjà le plus important : la marchandise. Il manque uniquement le système qui présente bien vos tissus, attire les bonnes acheteuses et rend la commande évidente.',

            'bricks' => [
                [
                    'title' => 'Audit, sécurisation & refonte de votre page Facebook',
                    'badge_label' => 'Fondation',
                    'typical_duration' => 'Semaine 1',
                    'why_it_matters' => 'Votre lien actuel (profile.php?id=61556130372821) manque encore des repères de confiance qui donnent envie à une cliente inconnue de commander. Avant toute publicité, la page doit être propre, sécurisée et orientée vente.',
                    'deliverables' => [
                        'Vérification complète des accès et sécurisation Meta Business Suite',
                        'Création d’un nom d’utilisateur propre et lisible',
                        'Optimisation bio, visuels de profil/couverture, coordonnées et bouton WhatsApp',
                        'Publications épinglées claires : vos tissus phares, comment commander, livraison',
                    ],
                    'client_impact' => 'Dès la première seconde, une nouvelle visiteuse comprend ce que vous vendez, vous fait confiance et sait exactement comment commander.',
                    'is_optional' => false,
                    'selected_by_default' => true,
                    'price_xaf' => 0,
                    'price_eur' => 0,
                ],
                [
                    'title' => 'Tunnel de vente & organisation WhatsApp Business',
                    'badge_label' => 'Conversion',
                    'typical_duration' => 'Semaines 1 à 2',
                    'why_it_matters' => 'Répéter les mêmes prix et perdre le fil des clientes intéressées fait chuter les ventes. Un WhatsApp Business structuré transforme chaque message entrant en vraie opportunité de commande.',
                    'deliverables' => [
                        'Catalogue WhatsApp Business classé par gammes de tissus et tarifs',
                        'Message d’accueil et réponses rapides (prix, métrage, livraison, paiement)',
                        'Étiquettes de suivi clientes (Intéressée, À relancer, Commande validée)',
                        'Scripts de relance simple et professionnelle pour conclure plus de ventes',
                    ],
                    'client_impact' => 'Vous gagnez du temps chaque jour, répondez vite et ne laissez plus filer les clientes prêtes à acheter.',
                    'is_optional' => false,
                    'selected_by_default' => true,
                    'price_xaf' => 0,
                    'price_eur' => 0,
                ],
                [
                    'title' => 'Campagnes publicitaires Meta Ads pilotées (2 mois)',
                    'badge_label' => 'Acquisition',
                    'typical_duration' => 'Mois 1 & Mois 2',
                    'why_it_matters' => 'Au lieu de cliquer sur « Booster », nous pilotons de vraies campagnes Meta Ads orientées conversations d’achat WhatsApp vers des profils réellement susceptibles d’acheter vos tissus.',
                    'deliverables' => [
                        'Configuration propre du compte publicitaire Meta',
                        'Ciblage géographique et centres d’intérêt adaptés à vos tissus',
                        'Création et tests des annonces orientées messages WhatsApp',
                        'Suivi hebdomadaire des résultats et bilan complet fin du 2e mois (autonomie ou continuité)',
                    ],
                    'client_impact' => 'Votre budget publicitaire est orienté vers de vraies ventes mesurables, avec une visibilité claire sur ce qui fonctionne.',
                    'is_optional' => false,
                    'selected_by_default' => true,
                    'price_xaf' => 0,
                    'price_eur' => 0,
                ],
                [
                    'title' => 'Mini-site catalogue en ligne (votre boutique 24h/24)',
                    'badge_label' => 'Fondation durable',
                    'typical_duration' => 'Semaines 2 à 3',
                    'why_it_matters' => 'Sur Facebook, vos anciens tissus disparaissent dans le fil d’actualité. Un mini-site catalogue devient votre lien unique officiel : consultable 24h/24, trouvable sur Google et indépendant de l’algorithme.',
                    'deliverables' => [
                        'Design mobile-first rapide sur connexions 3G/4G',
                        'Fiches tissus claires (photos, description, prix, disponibilité)',
                        'Bouton de commande directe vers votre WhatsApp pré-rempli',
                        'Prise en main simple pour ajouter ou retirer vos tissus vous-même',
                    ],
                    'client_impact' => 'Vos clientes parcourent toute votre collection en un seul lien et commandent en 2 clics.',
                    'is_optional' => true,
                    'selected_by_default' => false,
                    'price_xaf' => 100000,
                    'price_eur' => 155,
                ],
                [
                    'title' => 'Pack mise en valeur visuelle & courtes vidéos produits',
                    'badge_label' => 'Contenu',
                    'typical_duration' => 'Semaine 2',
                    'why_it_matters' => 'Dans la vente de tissus, la qualité des visuels et du rendu matière déclenche l’achat en quelques secondes, surtout sur mobile.',
                    'deliverables' => [
                        'Mise en valeur graphique de vos photos de tissus prioritaires',
                        '3 à 4 courtes capsules vidéo rythmées pour vos publicités et statuts',
                        'Cohérence visuelle professionnelle à votre image',
                    ],
                    'client_impact' => 'Vos annonces arrêtent le scroll plus facilement et justifient la qualité de vos tissus.',
                    'is_optional' => true,
                    'selected_by_default' => false,
                    'price_xaf' => 40000,
                    'price_eur' => 60,
                ],
            ],

            'show_roadmap' => true,
            'roadmap_title' => 'Votre feuille de route sur 2 mois',
            'roadmap_phases' => [
                [
                    'phase' => 'Semaines 1 à 2 · Fondations',
                    'title' => 'Mise au propre Facebook & tunnel WhatsApp',
                    'duration' => 'Semaines 1 à 2',
                    'description' => 'Audit des accès Meta, refonte complète de la page Facebook, mise en place du catalogue et des réponses rapides WhatsApp Business.',
                ],
                [
                    'phase' => 'Semaine 2 · Option Contenu',
                    'title' => 'Mise en valeur visuelle & courtes vidéos produits',
                    'duration' => 'Semaine 2',
                    'description' => 'Retouche graphique de vos photos de tissus prioritaires et montage de 3 à 4 courtes vidéos orientées publicité et statuts WhatsApp.',
                    'linked_brick' => 'Pack mise en valeur visuelle & courtes vidéos produits',
                ],
                [
                    'phase' => 'Semaines 2 à 3 · Option Boutique Web',
                    'title' => 'Conception & mise en ligne du mini-site catalogue',
                    'duration' => 'Semaines 2 à 3',
                    'description' => 'Création de votre boutique mobile-first (photos, prix, disponibilité), connexion WhatsApp directe et prise en main rapide.',
                    'linked_brick' => 'Mini-site catalogue en ligne (votre boutique 24h/24)',
                ],
                [
                    'phase' => 'Semaines 3 à 4 · Mois 1',
                    'title' => 'Lancement des campagnes & premières ventes',
                    'duration' => 'Semaines 3 à 4',
                    'description' => 'Activation des premières campagnes Meta Ads sur vos tissus phares et suivi rapproché des conversations entrantes.',
                ],
                [
                    'phase' => 'Semaines 5 à 8 · Mois 2',
                    'title' => 'Optimisation & accélération sur vos tissus phares',
                    'duration' => 'Semaines 5 à 8',
                    'description' => 'Renforcement des annonces les plus rentables, ajustement du ciblage et aide à l’écoulement prioritaire de votre stock.',
                ],
                [
                    'phase' => 'Fin du Mois 2 · Bilan & Choix',
                    'title' => 'Analyse des résultats : autonomie ou continuité',
                    'duration' => 'Fin du Mois 2',
                    'description' => 'Nous faisons un bilan transparent ensemble. Selon votre rythme d’activité, vous choisissez d’être formée pour gérer votre tunnel seule ou que je continue de le piloter pour vous.',
                ],
            ],

            'show_budget' => true,
            'currency' => 'XAF',
            'budget_title' => 'Formules & tarifs d’accompagnement (2 mois)',
            'budget_disclaimer' => 'Tarifs adaptés pour démarrer sereinement, payables en 2 échéances (début Mois 1 et début Mois 2). Le budget publicitaire payé directement à Facebook/Instagram reste libre et ajusté selon vos ventes.',
            'budget_options' => [
                [
                    'name' => 'Formule 1 — Accompagnement 2 Mois (Essentiel Tunnel & Pubs)',
                    'tagline' => '60 000 FCFA / mois · Idéale pour démarrer et écouler votre stock',
                    'price_xaf' => 120000,
                    'price_eur' => 185,
                    'is_recommended' => true,
                    'features' => [
                        'Audit & refonte complète de votre page Facebook',
                        'Tunnel WhatsApp Business complet (catalogue, scripts, étiquettes)',
                        'Pilotage des campagnes Meta Ads pendant 2 mois',
                        'Bilan chiffré & orientation autonomie (formation) ou continuité',
                    ],
                ],
                [
                    'name' => 'Formule 2 — Accompagnement 2 Mois + Boutique Catalogue Web',
                    'tagline' => 'Payable en 2 échéances · Facebook, WhatsApp et Google',
                    'price_xaf' => 220000,
                    'price_eur' => 340,
                    'is_recommended' => false,
                    'features' => [
                        'Tout ce qui est inclus dans la Formule 1',
                        'Mini-site catalogue évolutif relié à WhatsApp',
                        'Prise en main pour mettre à jour vos tissus vous-même',
                        'Fiche Google Maps / visibilité locale',
                    ],
                ],
            ],

            'show_questions' => true,
            'questions_title' => 'Ce qu’il faut vérifier pour démarrer dès cette semaine',
            'questions_intro' => 'Répondez rapidement à ces 6 points pour que je vérifie les prérequis techniques de votre page et que nous lancions la première étape ensemble.',
            'questions' => [
                [
                    'id' => 'q-amina-fb-access',
                    'question' => 'Avez-vous les accès administrateur complets à votre page Facebook actuelle (profile.php?id=61556130372821) ?',
                    'type' => 'yes_no_unsure',
                    'helper_text' => 'Indispensable pour sécuriser la page, ajuster sa structure et lancer des campagnes propres.',
                    'required' => true,
                ],
                [
                    'id' => 'q-amina-fb-history',
                    'question' => 'Qui a créé votre page Facebook et à peu près quand ? Avez-vous déjà fait des boosts dessus ?',
                    'type' => 'text',
                    'helper_text' => 'Ex. : créée par moi-même en 2024, 2 boosts déjà testés.',
                    'required' => false,
                ],
                [
                    'id' => 'q-amina-photos',
                    'question' => 'Avez-vous déjà de belles photos de vos tissus prioritaires avec leurs prix ?',
                    'type' => 'yes_no_unsure',
                    'helper_text' => 'Même prises au smartphone avec une bonne lumière naturelle, c’est un excellent départ.',
                    'required' => false,
                ],
                [
                    'id' => 'q-amina-ad-budget',
                    'question' => 'Quel budget publicitaire mensuel pouvez-vous prévoir pour Facebook/Instagram (hors accompagnement) ?',
                    'type' => 'text',
                    'helper_text' => 'Ex. : 20 000 à 50 000 FCFA/mois pour tester sereinement et augmenter selon les ventes.',
                    'required' => false,
                ],
                [
                    'id' => 'q-amina-delivery',
                    'question' => 'Dans quelle(s) ville(s) livrez-vous actuellement vos tissus ?',
                    'type' => 'text',
                    'helper_text' => 'Utile pour cibler les bonnes clientes dans vos publicités.',
                    'required' => false,
                ],
                [
                    'id' => 'q-amina-wa-business',
                    'question' => 'Utilisez-vous déjà l’application WhatsApp Business pour répondre à vos clientes ?',
                    'type' => 'yes_no_unsure',
                    'helper_text' => 'Si non, nous l’installerons ensemble en quelques minutes.',
                    'required' => false,
                ],
            ],
        ];

        $proposal = Proposal::withTrashed()->updateOrCreate(
            ['slug' => self::SLUG],
            $data
        );

        if ($proposal->trashed()) {
            $proposal->restore();
        }

        $caseMap = [
            'drilcon-aqua-distribution-commande-directe' => [
                'sort_order' => 1,
                'relevance_note' => 'Exemple concret d’un catalogue mobile simple relié en 2 clics à WhatsApp pour vendre localement sans friction.',
            ],
            'kmertrade-plateforme-professionnels-afrique' => [
                'sort_order' => 2,
                'relevance_note' => 'Expérience terrain sur la mise en valeur de commerçants et les ventes mobile-first en Afrique francophone.',
            ],
            'hello-sem-sites-web-seo-campagnes-publicitaires' => [
                'sort_order' => 3,
                'relevance_note' => 'Conception et pilotage de campagnes Meta Ads & Google Ads orientées résultats commerciaux.',
            ],
        ];

        $sync = [];
        foreach ($caseMap as $slug => $pivot) {
            $id = CaseStudy::query()->where('slug', $slug)->value('id');
            if ($id) {
                $sync[$id] = $pivot;
            }
        }
        if ($sync !== []) {
            $proposal->caseStudies()->sync($sync);
        }
    }
}
