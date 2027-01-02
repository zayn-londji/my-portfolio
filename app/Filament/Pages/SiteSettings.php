<?php

namespace App\Filament\Pages;

use App\Filament\Support\MediaPickerAction;
use App\Models\SiteSetting;
use App\Services\CacheMaintenanceService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use UnitEnum;

class SiteSettings extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected string $view = 'filament.pages.site-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Configuration';

    protected static ?string $navigationLabel = 'Paramètres du site';

    protected static ?string $title = 'Paramètres globaux du site';

    protected static ?int $navigationSort = 1;

    public ?array $data = [];

    public function mount(): void
    {
        $settings = SiteSetting::allKeyed();

        $this->form->fill([
            'site_name' => $settings['site_name'],
            'author_bio' => $settings['author_bio'],
            'author_avatar' => $settings['author_avatar'],
            'author_avatar_upload' => null,
            'site_tagline' => $settings['site_tagline'],
            'contact_email' => $settings['contact_email'],
            'whatsapp_number' => $settings['whatsapp_number'],
            'booking_url' => $settings['booking_url'],
            'header_cta_label' => $settings['header_cta_label'],

            'home_hero_title' => $settings['home_hero_title'],
            'home_hero_subtitle' => $settings['home_hero_subtitle'],
            'home_hero_primary_cta' => $settings['home_hero_primary_cta'],
            'home_hero_secondary_cta' => $settings['home_hero_secondary_cta'],
            'home_problem_statement' => $settings['home_problem_statement'],
            'home_proof_label' => $settings['home_proof_label'],
            'home_client_logos' => $settings['home_client_logos'],
            'home_show_hero_card' => filter_var($settings['home_show_hero_card'], FILTER_VALIDATE_BOOLEAN),
            'home_hero_card_badge' => $settings['home_hero_card_badge'],
            'home_services_title' => $settings['home_services_title'],
            'home_services_lead' => $settings['home_services_lead'],
            'home_zayn_quote' => $settings['home_zayn_quote'],
            'home_cta_badge' => $settings['home_cta_badge'],
            'home_cta_title' => $settings['home_cta_title'],
            'home_cta_text' => $settings['home_cta_text'],
            'home_show_comparison' => filter_var($settings['home_show_comparison'], FILTER_VALIDATE_BOOLEAN),
            'home_show_formations' => filter_var($settings['home_show_formations'], FILTER_VALIDATE_BOOLEAN),
            'home_show_testimonials' => filter_var($settings['home_show_testimonials'], FILTER_VALIDATE_BOOLEAN),
            'home_show_case_studies' => filter_var($settings['home_show_case_studies'], FILTER_VALIDATE_BOOLEAN),
            'home_show_pricing' => filter_var($settings['home_show_pricing'], FILTER_VALIDATE_BOOLEAN),
            'home_show_faq' => filter_var($settings['home_show_faq'], FILTER_VALIDATE_BOOLEAN),
            'home_show_blog' => filter_var($settings['home_show_blog'], FILTER_VALIDATE_BOOLEAN),
            'home_show_video_service' => filter_var($settings['home_show_video_service'], FILTER_VALIDATE_BOOLEAN),

            'announcement_enabled' => filter_var($settings['announcement_enabled'], FILTER_VALIDATE_BOOLEAN),
            'announcement_text' => $settings['announcement_text'],
            'announcement_url' => $settings['announcement_url'],
            'footer_headline_muted' => $settings['footer_headline_muted'],
            'footer_headline_strong' => $settings['footer_headline_strong'],

            'whatsapp_group_url' => $settings['whatsapp_group_url'],
            'social_facebook' => $settings['social_facebook'],
            'social_linkedin' => $settings['social_linkedin'],
            'social_github' => $settings['social_github'],
            'social_instagram' => $settings['social_instagram'],
            'social_youtube' => $settings['social_youtube'],
            'social_x' => $settings['social_x'],

            'default_currency' => $settings['default_currency'],
            'eur_to_xaf_rate' => $settings['eur_to_xaf_rate'],
            'gateway_paypal_enabled' => filter_var($settings['gateway_paypal_enabled'], FILTER_VALIDATE_BOOLEAN),
            'gateway_stripe_enabled' => filter_var($settings['gateway_stripe_enabled'], FILTER_VALIDATE_BOOLEAN),
            'gateway_mobile_money_enabled' => filter_var($settings['gateway_mobile_money_enabled'], FILTER_VALIDATE_BOOLEAN),
            'gateway_manual_enabled' => filter_var($settings['gateway_manual_enabled'], FILTER_VALIDATE_BOOLEAN),
            'manual_payment_instructions' => $settings['manual_payment_instructions'],

            'tracking_enabled' => filter_var($settings['tracking_enabled'], FILTER_VALIDATE_BOOLEAN),
            'tracking_exclude_admins' => filter_var($settings['tracking_exclude_admins'], FILTER_VALIDATE_BOOLEAN),
            'tracking_only_production' => filter_var($settings['tracking_only_production'], FILTER_VALIDATE_BOOLEAN),
            'tracking_exclude_private_routes' => filter_var($settings['tracking_exclude_private_routes'], FILTER_VALIDATE_BOOLEAN),
            'tracking_clarity_id' => $settings['tracking_clarity_id'],
            'tracking_meta_pixel_id' => $settings['tracking_meta_pixel_id'],
            'tracking_ga4_id' => $settings['tracking_ga4_id'],
            'tracking_gtm_id' => $settings['tracking_gtm_id'],
            'tracking_google_ads_id' => $settings['tracking_google_ads_id'],
            'tracking_tiktok_pixel_id' => $settings['tracking_tiktok_pixel_id'],
            'tracking_linkedin_partner_id' => $settings['tracking_linkedin_partner_id'],
            'tracking_hotjar_id' => $settings['tracking_hotjar_id'],
            'tracking_plausible_domain' => $settings['tracking_plausible_domain'],
            'tracking_plausible_script_url' => $settings['tracking_plausible_script_url'],
            'tracking_umami_website_id' => $settings['tracking_umami_website_id'],
            'tracking_umami_script_url' => $settings['tracking_umami_script_url'],
            'seo_google_verification' => $settings['seo_google_verification'],
            'seo_bing_verification' => $settings['seo_bing_verification'],
            'seo_meta_verification' => $settings['seo_meta_verification'],
            'head_scripts' => $settings['head_scripts'],
            'body_start_scripts' => $settings['body_start_scripts'],
            'body_end_scripts' => $settings['body_end_scripts'],

            'default_meta_title' => $settings['default_meta_title'],
            'default_meta_description' => $settings['default_meta_description'],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Configuration du site')
                    ->tabs([
                        Tab::make('Identité & Contact')
                            ->icon(Heroicon::OutlinedIdentification)
                            ->schema([
                                Section::make('Informations publiques')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('site_name')
                                            ->label('Nom affiché')
                                            ->required(),

                                        TextInput::make('contact_email')
                                            ->label('Email de contact public')
                                            ->email()
                                            ->required(),

                                        TextInput::make('site_tagline')
                                            ->label('Signature / Bio courte (Footer)')
                                            ->columnSpanFull(),

                                        TextInput::make('header_cta_label')
                                            ->label('Texte du bouton CTA (Barre de navigation)'),

                                        TextInput::make('booking_url')
                                            ->label('Lien de prise de rendez-vous (Calendly / Cal.com)')
                                            ->placeholder('Laissez vide pour renvoyer vers /contact')
                                            ->url(),

                                        TextInput::make('whatsapp_number')
                                            ->label('Numéro WhatsApp (format international)')
                                            ->placeholder('ex. +2376XXXXXXXX'),
                                    ]),

                                Section::make('Profil auteur & Avatar (affiché partout sur le site)')
                                    ->description('Modifiez ici votre avatar et votre petite description : ils se mettent à jour automatiquement sur le blog, la page d’accueil, le pied de page et Schema.org. Laissez l’avatar vide pour afficher l’image placeholder.')
                                    ->columns(2)
                                    ->schema([
                                        Placeholder::make('author_profile_preview')
                                            ->label('Aperçu en direct')
                                            ->content(function (Get $get): HtmlString {
                                                $avatar = SiteSetting::authorAvatarUrl(['author_avatar' => (string) ($get('author_avatar') ?? '')]);
                                                $objectPos = SiteSetting::authorAvatarObjectClass(['author_avatar' => (string) ($get('author_avatar') ?? '')]);
                                                $name = e((string) ($get('site_name') ?: 'Zayn LONDJI'));
                                                $bio = e((string) ($get('author_bio') ?: 'Stratège Digital · Acquisition, Web & Systèmes'));
                                                $imgClass = $objectPos === 'object-[center_38%]' ? 'object-position: center 38%;' : 'object-position: center;';

                                                return new HtmlString(
                                                    '<div style="display:flex;align-items:center;gap:12px;background:#0d1118;border-radius:16px;padding:14px 18px;border:1px solid rgba(255,255,255,0.1);">'
                                                    .'<img src="'.e($avatar).'" alt="'.$name.'" style="width:44px;height:44px;border-radius:9999px;object-fit:cover;'.$imgClass.'border:1px solid rgba(255,255,255,0.2);flex-shrink:0;">'
                                                    .'<div>'
                                                    .'<p style="margin:0;color:#ffffff;font-size:13px;font-weight:600;line-height:1.3;">'.$name.'</p>'
                                                    .'<p style="margin:2px 0 0;color:rgba(255,255,255,0.65);font-size:11px;line-height:1.3;">'.$bio.'</p>'
                                                    .'</div>'
                                                    .'</div>'
                                                );
                                            })
                                            ->columnSpanFull(),

                                        TextInput::make('author_bio')
                                            ->label('Petite description / Sous-titre profil')
                                            ->placeholder('ex. Stratège Digital · Acquisition, Web & Systèmes')
                                            ->maxLength(160)
                                            ->live(onBlur: true)
                                            ->columnSpanFull(),

                                        FileUpload::make('author_avatar_upload')
                                            ->label('Téléverser un nouvel avatar')
                                            ->image()
                                            ->avatar()
                                            ->imageEditor()
                                            ->disk('public')
                                            ->directory('brand/avatars')
                                            ->visibility('public')
                                            ->maxSize(4096)
                                            ->helperText('PNG, JPG ou WebP (4 Mo max). Remplace l’avatar actuel à l’enregistrement.'),

                                        TextInput::make('author_avatar')
                                            ->label('Chemin ou URL de l’avatar')
                                            ->placeholder('Laissez vide pour afficher l’image placeholder')
                                            ->live(onBlur: true)
                                            ->helperText('Videz ce champ (ou cliquez sur la corbeille) pour afficher l’avatar placeholder.')
                                            ->hintAction(MediaPickerAction::forPathInput('author_avatar', includeSvg: true, clearField: 'author_avatar_upload'))
                                            ->suffixAction(
                                                Action::make('clearAvatar')
                                                    ->icon(Heroicon::OutlinedTrash)
                                                    ->tooltip('Supprimer l’avatar (utiliser le placeholder)')
                                                    ->action(function (Set $set): void {
                                                        $set('author_avatar', '');
                                                        $set('author_avatar_upload', null);
                                                    })
                                            ),
                                    ]),
                            ]),

                        Tab::make('Page d’accueil')
                            ->icon(Heroicon::OutlinedHome)
                            ->schema([
                                Section::make('Section Hero & Carte vedette')
                                    ->description('Modifiez librement les textes d’accroche, les boutons et le badge de la carte flottante sans toucher au code.')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('home_hero_title')
                                            ->label('Titre principal du Hero')
                                            ->required()
                                            ->columnSpanFull(),

                                        Textarea::make('home_hero_subtitle')
                                            ->label('Sous-titre du Hero')
                                            ->rows(3)
                                            ->columnSpanFull(),

                                        TextInput::make('home_hero_primary_cta')
                                            ->label('Bouton principal (bleu)'),

                                        TextInput::make('home_hero_secondary_cta')
                                            ->label('Lien secondaire'),

                                        Textarea::make('home_problem_statement')
                                            ->label('Phrase de transition au scroll')
                                            ->rows(2)
                                            ->columnSpanFull(),

                                        TextInput::make('home_proof_label')
                                            ->label('Libellé preuve sociale (bas gauche)'),

                                        TextInput::make('home_hero_card_badge')
                                            ->label('Badge par défaut de la carte Hero')
                                            ->placeholder('ex. Étude de cas'),

                                        TextInput::make('home_client_logos')
                                            ->label('Noms / marques affichés (séparés par des virgules)')
                                            ->columnSpanFull(),

                                        Toggle::make('home_show_hero_card')
                                            ->label('Afficher la carte flottante d’étude de cas dans le Hero')
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Affichage des blocs de l’accueil')
                                    ->description('Activez ou masquez chaque section selon vos priorités du moment.')
                                    ->columns(3)
                                    ->schema([
                                        Toggle::make('home_show_comparison')->label('Bloc Avant / Après'),
                                        Toggle::make('home_show_formations')->label('Bloc Formations'),
                                        Toggle::make('home_show_testimonials')->label('Retours clients'),
                                        Toggle::make('home_show_case_studies')->label('Études de cas'),
                                        Toggle::make('home_show_pricing')->label('Formats d’accompagnement'),
                                        Toggle::make('home_show_faq')->label('FAQ'),
                                        Toggle::make('home_show_blog')->label('Conseils & analyses (Blog)'),
                                        Toggle::make('home_show_video_service')->label('Pilier Vidéo / Motion (Accueil)'),
                                    ]),

                                Section::make('Textes clés de l’accueil')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('home_services_title')
                                            ->label('Titre section Services')
                                            ->columnSpanFull(),

                                        Textarea::make('home_services_lead')
                                            ->label('Introduction section Services')
                                            ->rows(3)
                                            ->columnSpanFull(),

                                        Textarea::make('home_zayn_quote')
                                            ->label('Citation bandeau Zayn LONDJI')
                                            ->rows(3)
                                            ->columnSpanFull(),

                                        TextInput::make('home_cta_badge')
                                            ->label('Badge CTA final')
                                            ->columnSpanFull(),

                                        TextInput::make('home_cta_title')
                                            ->label('Titre CTA final')
                                            ->columnSpanFull(),

                                        Textarea::make('home_cta_text')
                                            ->label('Texte encart droit CTA final')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Tab::make('Bannière & Footer')
                            ->icon(Heroicon::OutlinedMegaphone)
                            ->schema([
                                Section::make('Bannière d’annonce en haut du site')
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('announcement_enabled')
                                            ->label('Afficher la bannière d’annonce')
                                            ->columnSpanFull(),

                                        TextInput::make('announcement_text')
                                            ->label('Message de la bannière')
                                            ->placeholder('ex. Nouvelle formation SEO & IA disponible — Offre de lancement'),

                                        TextInput::make('announcement_url')
                                            ->label('Lien de redirection (optionnel)')
                                            ->placeholder('/formations'),
                                    ]),

                                Section::make('Textes du pied de page')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('footer_headline_muted')
                                            ->label('Accroche ligne 1 (ton doux)')
                                            ->columnSpanFull(),

                                        TextInput::make('footer_headline_strong')
                                            ->label('Accroche ligne 2 (ton fort)')
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Tab::make('Réseaux & Communauté')
                            ->icon(Heroicon::OutlinedGlobeAlt)
                            ->schema([
                                Section::make('Groupe WhatsApp & Communauté des membres')
                                    ->description('Ces liens sont rappelés automatiquement dans l’espace membre et à la fin de chaque formation.')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('whatsapp_group_url')
                                            ->label('Lien du groupe WhatsApp (Communauté)')
                                            ->placeholder('https://chat.whatsapp.com/...')
                                            ->url()
                                            ->columnSpanFull(),

                                        TextInput::make('social_facebook')->label('Page Facebook')->url(),
                                        TextInput::make('social_linkedin')->label('LinkedIn')->url(),
                                        TextInput::make('social_youtube')->label('Chaîne YouTube')->url(),
                                        TextInput::make('social_instagram')->label('Instagram')->url(),
                                        TextInput::make('social_github')->label('GitHub')->url(),
                                        TextInput::make('social_x')->label('X (Twitter)')->url(),
                                    ]),
                            ]),

                        Tab::make('Commerce & Paiements')
                            ->icon(Heroicon::OutlinedCreditCard)
                            ->schema([
                                Section::make('Devises & Passerelles actives')
                                    ->columns(2)
                                    ->schema([
                                        Select::make('default_currency')
                                            ->label('Devise affichée par défaut')
                                            ->options([
                                                'EUR' => 'Euro (EUR)',
                                                'XAF' => 'Franc CFA (XAF)',
                                            ])
                                            ->required(),

                                        TextInput::make('eur_to_xaf_rate')
                                            ->label('Taux indicatif 1 € → XAF')
                                            ->numeric()
                                            ->default(655),

                                        Toggle::make('gateway_paypal_enabled')->label('Activer PayPal (EUR)'),
                                        Toggle::make('gateway_stripe_enabled')->label('Activer Stripe (CB EUR)'),
                                        Toggle::make('gateway_mobile_money_enabled')->label('Activer Mobile Money (XAF)'),
                                        Toggle::make('gateway_manual_enabled')->label('Activer Paiement Manuel / Virement'),

                                        Textarea::make('manual_payment_instructions')
                                            ->label('Instructions de paiement manuel (virement / MoMo)')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Tab::make('Tracking, Pixels & Scripts')
                            ->icon(Heroicon::OutlinedChartBarSquare)
                            ->schema([
                                Section::make('Pilotage global du tracking')
                                    ->description('Activez ou suspendez l’ensemble des outils de mesure en un clic.')
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('tracking_enabled')
                                            ->label('Activer le tracking sur le site'),

                                        Toggle::make('tracking_exclude_admins')
                                            ->label('Exclure les administrateurs connectés'),

                                        Toggle::make('tracking_only_production')
                                            ->label('Activer uniquement en production'),

                                        Toggle::make('tracking_exclude_private_routes')
                                            ->label('Exclure les routes privées (/connexion, /inscription, /mon-espace/*)')
                                            ->helperText('Désactive aussi les scripts personnalisés sur les pages privées (le back-office est toujours exclu).'),
                                    ]),

                                Section::make('Outils natifs (collez simplement votre ID)')
                                    ->description('Chaque identifiant est validé automatiquement avant injection. Laissez vide pour désactiver un outil.')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('tracking_clarity_id')
                                            ->label('Microsoft Clarity — Project ID')
                                            ->placeholder('ex. k9x8a7b6c5')
                                            ->regex('/^[A-Za-z0-9]{6,20}$/')
                                            ->helperText('Récupérable dans Clarity → Settings → Overview.'),

                                        TextInput::make('tracking_meta_pixel_id')
                                            ->label('Meta / Facebook Pixel — ID')
                                            ->placeholder('ex. 123456789012345')
                                            ->regex('/^[0-9]{8,20}$/')
                                            ->helperText('Chiffres uniquement (Gestionnaire d’événements Meta).'),

                                        TextInput::make('tracking_ga4_id')
                                            ->label('Google Analytics 4 — Measurement ID')
                                            ->placeholder('G-XXXXXXXXXX')
                                            ->regex('/^G-[A-Z0-9]{6,16}$/i'),

                                        TextInput::make('tracking_gtm_id')
                                            ->label('Google Tag Manager — Container ID')
                                            ->placeholder('GTM-XXXXXXX')
                                            ->regex('/^GTM-[A-Z0-9]{5,12}$/i'),

                                        TextInput::make('tracking_google_ads_id')
                                            ->label('Google Ads — Tag ID')
                                            ->placeholder('AW-123456789')
                                            ->regex('/^AW-[0-9]{6,15}$/i'),

                                        TextInput::make('tracking_tiktok_pixel_id')
                                            ->label('TikTok Pixel — ID')
                                            ->placeholder('ex. C1234567890ABCDE')
                                            ->regex('/^[A-Za-z0-9]{10,30}$/'),

                                        TextInput::make('tracking_linkedin_partner_id')
                                            ->label('LinkedIn Insight Tag — Partner ID')
                                            ->placeholder('ex. 1234567')
                                            ->regex('/^[0-9]{4,15}$/'),

                                        TextInput::make('tracking_hotjar_id')
                                            ->label('Hotjar — Site ID')
                                            ->placeholder('ex. 1234567')
                                            ->regex('/^[0-9]{5,12}$/'),

                                        TextInput::make('tracking_plausible_domain')
                                            ->label('Plausible Analytics — Domaine')
                                            ->placeholder('zaynlondji.com')
                                            ->regex('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)+$/i'),

                                        TextInput::make('tracking_plausible_script_url')
                                            ->label('Plausible — URL du script HTTPS (optionnel)')
                                            ->placeholder('https://plausible.io/js/script.js')
                                            ->url()
                                            ->helperText('Laissez vide pour utiliser le script officiel Plausible.'),

                                        TextInput::make('tracking_umami_website_id')
                                            ->label('Umami Analytics — Website ID (UUID)')
                                            ->placeholder('ex. 123e4567-e89b-12d3-a456-426614174000')
                                            ->regex('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i')
                                            ->helperText('Compatible Umami Cloud ou instance auto-hébergée (ex. sur Coolify).'),

                                        TextInput::make('tracking_umami_script_url')
                                            ->label('Umami — URL du script HTTPS (optionnel)')
                                            ->placeholder('https://cloud.umami.is/script.js')
                                            ->url()
                                            ->helperText('URL HTTPS requise. Laissez vide pour Umami Cloud, ou indiquez votre instance (ex. https://analytics.zaynlondji.com/script.js).'),
                                    ]),

                                Section::make('Vérification de domaine (Search Console, Bing, Meta)')
                                    ->description('Toujours rendues dans <head>, même si le tracking est suspendu ou si vous êtes connecté en admin. Synchronisées avec le Centre SEO.')
                                    ->columns(3)
                                    ->schema([
                                        TextInput::make('seo_google_verification')
                                            ->label('Google Search Console')
                                            ->placeholder('ex. abcdef123456...')
                                            ->helperText('Valeur content de google-site-verification.'),

                                        TextInput::make('seo_bing_verification')
                                            ->label('Bing Webmaster Tools')
                                            ->placeholder('ex. 123456ABCDEF...')
                                            ->helperText('Valeur content de msvalidate.01.'),

                                        TextInput::make('seo_meta_verification')
                                            ->label('Meta Domain Verification')
                                            ->placeholder('ex. 9x8y7z6w5v4u3t...')
                                            ->helperText('Valeur content de facebook-domain-verification.'),
                                    ]),

                                Section::make('Scripts personnalisés (autres outils : Matomo, Crisp, Brevo, Pinterest…)')
                                    ->description('Ces scripts respectent l’interrupteur global, l’exclusion admin, l’exclusion des routes privées et le mode production (le back-office est toujours exclu).')
                                    ->schema([
                                        Textarea::make('head_scripts')
                                            ->label('Scripts dans <head>')
                                            ->rows(4)
                                            ->helperText('Balises <script>, <meta> ou <link> à charger dans l’en-tête.'),

                                        Textarea::make('body_start_scripts')
                                            ->label('Scripts juste après <body>')
                                            ->rows(3)
                                            ->helperText('Utile pour les balises <noscript> personnalisées.'),

                                        Textarea::make('body_end_scripts')
                                            ->label('Scripts avant </body>')
                                            ->rows(3)
                                            ->helperText('Utile pour les chats (Crisp, Tawk.to) ou widgets non bloquants.'),
                                    ]),

                                Section::make('Métadonnées SEO par défaut')
                                    ->description('Le pilotage SEO complet (sitemap, robots.txt, Schema.org, redirections) est disponible dans « Centre SEO ».')
                                    ->schema([
                                        TextInput::make('default_meta_title')
                                            ->label('Meta Title par défaut du site')
                                            ->maxLength(255),

                                        Textarea::make('default_meta_description')
                                            ->label('Meta Description par défaut')
                                            ->rows(3)
                                            ->maxLength(320),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Enregistrer les paramètres')
                ->icon(Heroicon::OutlinedCheck)
                ->action('save'),

            Action::make('clearAllCache')
                ->label('Purger le cache')
                ->icon(Heroicon::OutlinedTrash)
                ->color('warning')
                ->requiresConfirmation()
                ->action('clearAllCache'),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();

        if (! empty($state['author_avatar_upload'])) {
            $state['author_avatar'] = $state['author_avatar_upload'];
        }
        unset($state['author_avatar_upload']);

        SiteSetting::setMany($state, 'site');

        Notification::make()
            ->title('Paramètres du site enregistrés')
            ->body('Les modifications sont immédiatement actives sur le site.')
            ->success()
            ->send();
    }

    public function clearAllCache(): void
    {
        app(CacheMaintenanceService::class)->clearAll();

        Notification::make()
            ->title('Tous les caches ont été purgés')
            ->body('Les modifications de réglages, tracking et templates sont immédiatement visibles.')
            ->success()
            ->send();
    }
}
