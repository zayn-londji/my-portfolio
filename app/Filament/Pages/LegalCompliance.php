<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Services\TrackingService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\MarkdownEditor;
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
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use UnitEnum;

class LegalCompliance extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected string $view = 'filament.pages.legal-compliance';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Configuration';

    protected static ?string $navigationLabel = 'Confidentialité & conformité';

    protected static ?string $title = 'Confidentialité & conformité';

    protected static ?int $navigationSort = 2;

    public ?array $data = [];

    public array $overview = [];

    public function mount(): void
    {
        $settings = SiteSetting::allKeyed();
        $tools = app(TrackingService::class)->activeTools();
        $hostIsIncomplete = str_contains(mb_strtolower((string) $settings['legal_host_name']), 'renseigner')
            || str_contains(mb_strtolower((string) $settings['legal_host_address']), 'renseigner');

        $this->overview = [
            'banner' => $settings['legal_cookie_banner_mode'] === 'always' || $tools !== [] ? 'Actif' : 'Auto · en veille',
            'trackers' => count($tools),
            'host' => $hostIsIncomplete ? 'À compléter' : 'Renseigné',
            'documents' => '4 pages',
            'tools' => $tools,
        ];

        $this->form->fill([
            'legal_publisher_name' => $settings['legal_publisher_name'],
            'legal_publisher_status' => $settings['legal_publisher_status'],
            'legal_publication_director' => $settings['legal_publication_director'],
            'legal_address' => $settings['legal_address'],
            'legal_email' => $settings['legal_email'],
            'legal_phone' => $settings['legal_phone'],
            'legal_privacy_contact' => $settings['legal_privacy_contact'],
            'legal_host_name' => $settings['legal_host_name'],
            'legal_host_address' => $settings['legal_host_address'],
            'legal_host_url' => $settings['legal_host_url'],
            'legal_cookie_banner_title' => $settings['legal_cookie_banner_title'],
            'legal_cookie_banner_text' => $settings['legal_cookie_banner_text'],
            'legal_cookie_banner_mode' => $settings['legal_cookie_banner_mode'],
            'legal_cookie_validity_days' => (int) $settings['legal_cookie_validity_days'],
            'legal_consent_version' => $settings['legal_consent_version'],
            'legal_pages_noindex' => filter_var($settings['legal_pages_noindex'], FILTER_VALIDATE_BOOLEAN),
            'legal_notice_content' => $settings['legal_notice_content'],
            'legal_privacy_content' => $settings['legal_privacy_content'],
            'legal_cookies_content' => $settings['legal_cookies_content'],
            'legal_terms_content' => $settings['legal_terms_content'],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Centre conformité')
                    ->contained(false)
                    ->tabs([
                        Tab::make('Éditeur & hébergeur')
                            ->icon(Heroicon::OutlinedBuildingOffice2)
                            ->schema([
                                Section::make('Identité de l’éditeur, publication & contact')
                                    ->description('Ces informations sont reprises dans les mentions légales et les documents du site.')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('legal_publisher_name')->label('Nom de l’éditeur / organisation')->required(),
                                        TextInput::make('legal_publisher_status')->label('Statut juridique / nature')->required(),
                                        TextInput::make('legal_publication_director')->label('Directeur de publication')->required(),
                                        TextInput::make('legal_email')->label('E-mail public')->email()->required(),
                                        Textarea::make('legal_address')->label('Adresse postale')->rows(2)->columnSpanFull()->required(),
                                        TextInput::make('legal_phone')->label('Téléphone (optionnel)'),
                                        TextInput::make('legal_privacy_contact')->label('Contact données personnelles')->email()->required(),
                                    ]),
                                Section::make('Hébergeur du site')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('legal_host_name')->label('Nom de l’hébergeur')->required(),
                                        TextInput::make('legal_host_url')->label('Site web de l’hébergeur')->url(),
                                        Textarea::make('legal_host_address')->label('Adresse de l’hébergeur')->rows(2)->columnSpanFull()->required(),
                                    ]),
                            ]),
                        Tab::make('Cookies & consentement')
                            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                            ->schema([
                                Section::make('Gestion du bandeau cookies')
                                    ->description('Les outils de tracking restent inactifs tant que le visiteur n’a pas accepté. Le refus et l’acceptation sont proposés ensemble.')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('legal_cookie_banner_title')->label('Titre du bandeau')->required(),
                                        Select::make('legal_cookie_banner_mode')
                                            ->label('Mode d’affichage du bandeau')
                                            ->options([
                                                'auto' => 'Auto — afficher si un traceur soumis à accord est actif',
                                                'always' => 'Toujours afficher',
                                            ])
                                            ->required(),
                                        TextInput::make('legal_consent_version')->label('Version du consentement')->numeric()->required()
                                            ->helperText('Augmentez la version après une modification importante pour redemander le choix.'),
                                        TextInput::make('legal_cookie_validity_days')->label('Validité du choix (jours)')->numeric()->minValue(30)->maxValue(365)->required(),
                                        Textarea::make('legal_cookie_banner_text')->label('Texte du bandeau')->rows(3)->columnSpanFull()->required(),
                                        Placeholder::make('configured_trackers')
                                            ->label('Outils actuellement configurés')
                                            ->content(function (): HtmlString {
                                                $tools = app(TrackingService::class)->activeTools();
                                                $body = $tools === []
                                                    ? '<span>Aucun outil optionnel configuré.</span>'
                                                    : collect($tools)->map(fn (string $tool): string => '<span class="zl-compliance-chip">'.e($tool).'</span>')->implode(' ');

                                                return new HtmlString('<div class="zl-compliance-tools">'.$body.'</div>');
                                            })
                                            ->columnSpanFull(),
                                    ]),
                                Section::make('Enregistrement du choix')
                                    ->description('La préférence est conservée dans un cookie de première partie sur le navigateur. Le site ne journalise pas encore les consentements côté serveur.')
                                    ->schema([
                                        Placeholder::make('consent_storage_note')
                                            ->hiddenLabel()
                                            ->content('Aucun compteur de consentements n’est affiché : le choix n’est pas associé à une identité ni envoyé à la base de données.'),
                                    ]),
                            ]),
                        Tab::make('Pages légales')
                            ->icon(Heroicon::OutlinedDocumentText)
                            ->schema([
                                Section::make('Mentions légales')
                                    ->description('Préremplies avec les informations de l’éditeur et de l’hébergeur ci-dessus.')
                                    ->schema([
                                        MarkdownEditor::make('legal_notice_content')->label('Contenu')->required()->columnSpanFull(),
                                    ]),
                                Section::make('Indexation des pages légales')
                                    ->schema([
                                        Toggle::make('legal_pages_noindex')
                                            ->label('Mettre les pages légales en noindex, follow')
                                            ->helperText('Recommandé pour les pages de politique et conditions. Elles restent accessibles aux visiteurs et leurs liens restent suivis.'),
                                    ]),
                                Section::make('Conditions d’utilisation')
                                    ->description('Couvre les comptes, l’utilisation du site, les contenus et les commandes. Les règles de remboursement doivent être validées selon les offres et pays concernés.')
                                    ->schema([
                                        MarkdownEditor::make('legal_terms_content')->label('Contenu')->required()->columnSpanFull(),
                                    ]),
                                Section::make('Politique de cookies')
                                    ->schema([
                                        MarkdownEditor::make('legal_cookies_content')->label('Contenu')->required()->columnSpanFull(),
                                    ]),
                            ]),
                        Tab::make('Données & RGPD')
                            ->icon(Heroicon::OutlinedLockClosed)
                            ->schema([
                                Section::make('Politique de confidentialité')
                                    ->description('Le texte décrit les formulaires, comptes, commandes, paiements et outils de mesure présents dans le projet. Vérifiez les prestataires et les durées réelles avant publication.')
                                    ->schema([
                                        MarkdownEditor::make('legal_privacy_content')->label('Contenu')->required()->columnSpanFull(),
                                    ]),
                                Section::make('Contrôles à finaliser')
                                    ->description('Les informations d’hébergement, le statut juridique, les durées de conservation et les éventuelles obligations auprès des autorités compétentes doivent être vérifiés pour l’activité et les pays concernés.')
                                    ->schema([
                                        Placeholder::make('privacy_readiness')
                                            ->hiddenLabel()
                                            ->content('Les demandes de contact, comptes, commandes, journaux techniques et outils de mesure ont des finalités et durées différentes. La politique les décrit, mais aucune purge automatique des comptes ou commandes n’est configurée ici.'),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('restoreTemplates')
                ->label('Recharger les modèles')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Recharger les textes préremplis ?')
                ->modalDescription('Les quatre champs de documents dans le formulaire seront remplacés par les modèles du site. Enregistrez ensuite pour les publier.')
                ->action('restoreTemplates'),
        ];
    }

    public function restoreTemplates(): void
    {
        $defaults = SiteSetting::defaults();
        $this->form->fill(array_merge($this->data, [
            'legal_notice_content' => $defaults['legal_notice_content'],
            'legal_privacy_content' => $defaults['legal_privacy_content'],
            'legal_cookies_content' => $defaults['legal_cookies_content'],
            'legal_terms_content' => $defaults['legal_terms_content'],
        ]));

        Notification::make()->title('Modèles rechargés dans le formulaire')->body('Enregistrez pour les publier.')->success()->send();
    }

    public function save(): void
    {
        SiteSetting::setMany($this->form->getState(), 'legal');

        Notification::make()
            ->title('Paramètres de confidentialité enregistrés')
            ->body('Les informations et les pages publiques sont à jour.')
            ->success()
            ->send();
    }
}
