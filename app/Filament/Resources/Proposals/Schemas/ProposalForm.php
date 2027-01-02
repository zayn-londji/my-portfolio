<?php

namespace App\Filament\Resources\Proposals\Schemas;

use App\Filament\Support\MediaPickerAction;
use App\Models\Proposal;
use App\Models\ProposalBrick;
use App\Models\ProposalProof;
use App\Models\ProposalTemplate;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class ProposalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Démarrage rapide depuis un modèle métier')
                    ->description('Choisissez un modèle sectoriel pour pré-remplir instantanément le recadrage, les briques recommandées, la roadmap, les études de cas, les questions de cadrage et les options budgétaires.')
                    ->columnSpanFull()
                    ->compact()
                    ->schema([
                        Select::make('template_id')
                            ->label('Modèle métier')
                            ->placeholder('Sélectionner un modèle (BTP, Commerce / Pagnes, Services, PME…)')
                            ->options(fn (): array => ProposalTemplate::active()->pluck('name', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->suffixAction(
                                Action::make('applyTemplate')
                                    ->label('Appliquer le modèle')
                                    ->icon(Heroicon::OutlinedSparkles)
                                    ->color('primary')
                                    ->action(function (Get $get, Set $set): void {
                                        $templateId = (int) $get('template_id');
                                        if ($templateId <= 0) {
                                            Notification::make()
                                                ->title('Sélectionnez d’abord un modèle métier')
                                                ->warning()
                                                ->send();

                                            return;
                                        }

                                        $template = ProposalTemplate::find($templateId);
                                        if (! $template) {
                                            return;
                                        }

                                        $payload = $template->buildFormPayload();
                                        foreach ($payload as $field => $value) {
                                            $set($field, $value);
                                        }

                                        Notification::make()
                                            ->title('Modèle « '.$template->name.' » appliqué')
                                            ->body('Ajustez maintenant le nom du client, le message d’accueil et les détails sur mesure.')
                                            ->success()
                                            ->send();
                                    })
                            ),
                    ]),

                Tabs::make('Studio Proposition')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([
                        /* =====================================================
                         * TAB 1 : CLIENT & ACCROCHE
                         * ===================================================== */
                        Tab::make('Client')
                            ->icon(Heroicon::OutlinedUserCircle)
                            ->schema([
                                Grid::make(4)
                                    ->schema([
                                        TextInput::make('client_name')
                                            ->label('Nom du contact')
                                            ->placeholder('Ex. Nadège Kamdem')
                                            ->required()
                                            ->maxLength(160),

                                        TextInput::make('company_name')
                                            ->label('Entreprise / Marque')
                                            ->placeholder('Ex. Maison Akoua')
                                            ->maxLength(160)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state): void {
                                                if (blank($get('slug')) && filled($state)) {
                                                    $set('slug', Proposal::generateUniqueSlug($state));
                                                }
                                            }),

                                        TextInput::make('sector')
                                            ->label('Secteur d’activité')
                                            ->placeholder('Ex. Commerce & Mode')
                                            ->maxLength(120),

                                        Select::make('status')
                                            ->label('Statut')
                                            ->options(Proposal::STATUSES)
                                            ->default('draft')
                                            ->required(),
                                    ]),

                                Grid::make(3)
                                    ->schema([
                                        TextInput::make('client_whatsapp')
                                            ->label('WhatsApp du prospect')
                                            ->placeholder('Ex. +237 6XX XX XX XX')
                                            ->tel()
                                            ->maxLength(40)
                                            ->helperText('Pour le bouton « Envoyer sur WhatsApp ».'),

                                        TextInput::make('client_email')
                                            ->label('E-mail du prospect (optionnel)')
                                            ->email()
                                            ->maxLength(160)
                                            ->helperText('Utile lors de la conversion en dossier CRM.'),

                                        TextInput::make('title')
                                            ->label('Titre principal (H1)')
                                            ->placeholder('Ex. Structurer vos ventes en ligne')
                                            ->required()
                                            ->maxLength(255),
                                    ]),

                                TextInput::make('hero_subtitle')
                                    ->label('Sous-titre d’accroche')
                                    ->placeholder('Une phrase courte qui résume la promesse.')
                                    ->maxLength(300),

                                Textarea::make('intro_message')
                                    ->label('Mot d’accueil personnalisé de Zayn')
                                    ->placeholder('Reprend le fil de votre échange WhatsApp en 2-3 phrases humaines et directes…')
                                    ->rows(3),

                                Section::make('Capsule vidéo ou note vocale d’intro (optionnel)')
                                    ->description('Ajoutez un lien YouTube, Vimeo, Loom, MP4/audio ou importez directement un court fichier (30–60 s) pour un accueil ultra-humain.')
                                    ->collapsible()
                                    ->collapsed()
                                    ->compact()
                                    ->schema([
                                        Grid::make(2)
                                            ->schema([
                                                TextInput::make('intro_media_label')
                                                    ->label('Libellé affiché')
                                                    ->placeholder('Ex. Mot d’accueil de Zayn · 45 sec')
                                                    ->maxLength(160),
                                                TextInput::make('intro_media_url')
                                                    ->label('URL vidéo / audio (YouTube, Vimeo, Loom, MP4, MP3)')
                                                    ->placeholder('https://www.loom.com/share/...')
                                                    ->url()
                                                    ->maxLength(500),
                                            ]),
                                        FileUpload::make('intro_media_path')
                                            ->label('Ou importer un fichier audio/vidéo (MP4, WebM, MP3, M4A, OGG, WAV)')
                                            ->disk('public')
                                            ->directory('proposals/intro-media')
                                            ->acceptedFileTypes(['video/mp4', 'video/webm', 'audio/mpeg', 'audio/mp4', 'audio/ogg', 'audio/wav', 'audio/x-m4a'])
                                            ->maxSize(51200),
                                    ]),

                                Repeater::make('key_highlights')
                                    ->label('3 repères clés affichés dans le Hero (optionnel)')
                                    ->schema([
                                        Grid::make(2)
                                            ->schema([
                                                TextInput::make('label')->label('Libellé')->placeholder('Ex. Objectif principal')->required(),
                                                TextInput::make('value')->label('Valeur')->placeholder('Ex. + de commandes fluides')->required(),
                                            ]),
                                    ])
                                    ->defaultItems(0)
                                    ->maxItems(4)
                                    ->addActionLabel('Ajouter un repère')
                                    ->collapsible()
                                    ->itemLabel(fn (array $state): ?string => trim(($state['label'] ?? '').' : '.($state['value'] ?? ''), ' :') ?: 'Repère'),

                                MarkdownEditor::make('understood_context')
                                    ->label('« Ce que j’ai compris de votre situation »')
                                    ->placeholder('Reformulez sa demande initiale et les vrais enjeux business derrière…')
                                    ->toolbarButtons([
                                        ['bold', 'italic', 'link'],
                                        ['bulletList', 'orderedList'],
                                    ]),

                                Repeater::make('understood_goals')
                                    ->label('Objectifs visés (puces courtes)')
                                    ->simple(
                                        TextInput::make('text')
                                            ->placeholder('Ex. Présenter clairement vos modèles et prix dans un lien unique')
                                            ->required()
                                    )
                                    ->defaultItems(0)
                                    ->addActionLabel('Ajouter un objectif')
                                    ->reorderable(),
                            ]),

                        /* =====================================================
                         * TAB 2 : RECADRAGE & BRIQUES
                         * ===================================================== */
                        Tab::make('Recadrage & Briques')
                            ->icon(Heroicon::OutlinedCube)
                            ->schema([
                                Section::make('Approche pédagogique — Bloc Avant / Après')
                                    ->collapsible()
                                    ->schema([
                                        Toggle::make('show_reframing')
                                            ->label('Afficher le bloc recadrage sur la page client')
                                            ->default(true),

                                        TextInput::make('reframing_title')
                                            ->label('Titre du recadrage')
                                            ->placeholder('Ex. Pourquoi commencer par structurer avant de booster votre page ?')
                                            ->maxLength(255),

                                        Grid::make(2)
                                            ->schema([
                                                Section::make('Avant (Approche réflexe)')
                                                    ->compact()
                                                    ->schema([
                                                        TextInput::make('reframing_before_title')
                                                            ->label('Titre Avant')
                                                            ->maxLength(180),
                                                        Repeater::make('reframing_before_points')
                                                            ->label('Points de friction')
                                                            ->simple(TextInput::make('text')->required())
                                                            ->defaultItems(0)
                                                            ->addActionLabel('Ajouter un point'),
                                                    ]),

                                                Section::make('Après (Approche structurée)')
                                                    ->compact()
                                                    ->schema([
                                                        TextInput::make('reframing_after_title')
                                                            ->label('Titre Après')
                                                            ->maxLength(180),
                                                        Repeater::make('reframing_after_points')
                                                            ->label('Avantages durables')
                                                            ->simple(TextInput::make('text')->required())
                                                            ->defaultItems(0)
                                                            ->addActionLabel('Ajouter un point'),
                                                    ]),
                                            ]),

                                        Textarea::make('reframing_takeaway')
                                            ->label('Phrase de synthèse encadrée')
                                            ->rows(2),

                                        FileUpload::make('reframing_image')
                                            ->label('Schéma ou visuel explicatif (optionnel)')
                                            ->image()
                                            ->disk('public')
                                            ->directory('proposals/reframing')
                                            ->maxSize(8192)
                                            ->hintAction(MediaPickerAction::forFileUpload('reframing_image')),
                                    ]),

                                Section::make('Briques d’offres combinables (snapshot client éditable)')
                                    ->description('Insérez une brique depuis votre bibliothèque : son contenu est copié ici pour que vous puissiez le personnaliser sans modifier le modèle global.')
                                    ->schema([
                                        Toggle::make('allow_brick_selection')
                                            ->label('Permettre au client de cocher / décocher les briques optionnelles')
                                            ->helperText('Marquez les briques facultatives ci-dessous comme « Optionnelle ». Les autres resteront dans le socle inclus.')
                                            ->default(false),

                                        Select::make('brick_picker')
                                            ->label('Insérer une brique depuis la bibliothèque')
                                            ->placeholder('Choisir une brique (Site catalogue, SEO local, Audit Facebook, Meta Ads…)')
                                            ->options(fn (): array => ProposalBrick::active()->pluck('title', 'id')->all())
                                            ->searchable()
                                            ->preload()
                                            ->dehydrated(false)
                                            ->suffixAction(
                                                Action::make('insertBrick')
                                                    ->label('Ajouter la brique')
                                                    ->icon(Heroicon::OutlinedPlus)
                                                    ->color('primary')
                                                    ->action(function (Get $get, Set $set): void {
                                                        $brickId = (int) $get('brick_picker');
                                                        if ($brickId <= 0) {
                                                            Notification::make()
                                                                ->title('Sélectionnez une brique à insérer')
                                                                ->warning()
                                                                ->send();

                                                            return;
                                                        }

                                                        $brick = ProposalBrick::find($brickId);
                                                        if (! $brick) {
                                                            return;
                                                        }

                                                        $currentBricks = array_values(is_array($get('bricks')) ? $get('bricks') : []);
                                                        $currentBricks[] = $brick->toProposalBrickArray();
                                                        $set('bricks', $currentBricks);

                                                        // Also append unique default questions from this brick
                                                        $currentQuestions = array_values(is_array($get('questions')) ? $get('questions') : []);
                                                        $existingFingerprints = [];
                                                        foreach ($currentQuestions as $q) {
                                                            if (is_array($q) && filled($q['question'] ?? null)) {
                                                                $fp = mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $q['question'])) ?? '');
                                                                $existingFingerprints[$fp] = true;
                                                            }
                                                        }

                                                        $addedQuestions = 0;
                                                        foreach ($brick->normalizedDefaultQuestions() as $q) {
                                                            $fp = mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $q['question'])) ?? '');
                                                            if (! isset($existingFingerprints[$fp])) {
                                                                $currentQuestions[] = $q;
                                                                $existingFingerprints[$fp] = true;
                                                                $addedQuestions++;
                                                            }
                                                        }

                                                        if ($addedQuestions > 0) {
                                                            $set('questions', $currentQuestions);
                                                            $set('show_questions', true);
                                                        }

                                                        $set('brick_picker', null);

                                                        Notification::make()
                                                            ->title('Brique ajoutée : '.$brick->title)
                                                            ->body($addedQuestions > 0
                                                                ? $addedQuestions.' question(s) de cadrage associée(s) ajoutée(s) automatiquement.'
                                                                : 'Vous pouvez personnaliser le texte librement ci-dessous.')
                                                            ->success()
                                                            ->send();
                                                    })
                                            ),

                                        Repeater::make('bricks')
                                            ->label('Briques sélectionnées pour ce client')
                                            ->schema([
                                                Hidden::make('source_brick_id'),
                                                Grid::make(3)
                                                    ->schema([
                                                        TextInput::make('title')
                                                            ->label('Titre')
                                                            ->required()
                                                            ->columnSpan(2),
                                                        TextInput::make('badge_label')
                                                            ->label('Rôle / Badge')
                                                            ->placeholder('Fondation, Visibilité…'),
                                                    ]),
                                                TextInput::make('typical_duration')
                                                    ->label('Durée indicative')
                                                    ->placeholder('Ex. 2 à 3 semaines'),
                                                Textarea::make('why_it_matters')
                                                    ->label('Pourquoi c’est important')
                                                    ->rows(2)
                                                    ->required(),
                                                Repeater::make('deliverables')
                                                    ->label('Ce qui sera mis en place')
                                                    ->simple(TextInput::make('text')->required())
                                                    ->defaultItems(0)
                                                    ->addActionLabel('Ajouter un livrable'),
                                                Textarea::make('client_impact')
                                                    ->label('Ce que ça change concrètement')
                                                    ->rows(2),

                                                Grid::make(4)
                                                    ->schema([
                                                        Toggle::make('is_optional')
                                                            ->label('Brique optionnelle')
                                                            ->default(false)
                                                            ->inline(false),
                                                        Toggle::make('selected_by_default')
                                                            ->label('Cochée par défaut')
                                                            ->default(true)
                                                            ->inline(false),
                                                        TextInput::make('price_xaf')
                                                            ->label('Repère FCFA')
                                                            ->numeric()
                                                            ->minValue(0),
                                                        TextInput::make('price_eur')
                                                            ->label('Repère EUR')
                                                            ->numeric()
                                                            ->minValue(0),
                                                    ]),
                                            ])
                                            ->defaultItems(0)
                                            ->addActionLabel('Ajouter une brique sur mesure')
                                            ->reorderable()
                                            ->collapsible()
                                            ->cloneable()
                                            ->itemLabel(fn (array $state): ?string => trim(($state['badge_label'] ?? '').' · '.($state['title'] ?? ''), ' ·') ?: 'Brique'),
                                    ]),
                            ]),

                        /* =====================================================
                         * TAB 3 : ROADMAP & PREUVES
                         * ===================================================== */
                        Tab::make('Roadmap & Preuves')
                            ->icon(Heroicon::OutlinedMap)
                            ->schema([
                                Section::make('Feuille de route (étapes du projet)')
                                    ->schema([
                                        Grid::make(2)
                                            ->schema([
                                                Toggle::make('show_roadmap')
                                                    ->label('Afficher la feuille de route')
                                                    ->default(true)
                                                    ->inline(false),
                                                TextInput::make('roadmap_title')
                                                    ->label('Titre de la section')
                                                    ->default('Feuille de route proposée')
                                                    ->maxLength(255),
                                            ]),

                                        Repeater::make('roadmap_phases')
                                            ->label('Phases')
                                            ->schema([
                                                Grid::make(3)
                                                    ->schema([
                                                        TextInput::make('phase')->label('Étape')->placeholder('Phase 1 · Fondations')->required(),
                                                        TextInput::make('title')->label('Titre')->required(),
                                                        TextInput::make('duration')->label('Délai indicatif')->placeholder('Semaines 1 à 2'),
                                                    ]),
                                                Textarea::make('description')->label('Ce qui se passe pendant cette phase')->rows(2),
                                                TextInput::make('linked_brick')
                                                    ->label('Liée à une brique optionnelle (optionnel)')
                                                    ->placeholder('Titre exact de la brique optionnelle (vide = toujours affichée)')
                                                    ->helperText('Si renseigné, cette phase apparaît ou disparaît automatiquement lorsque le client coche ou décoche l’option correspondante.'),
                                            ])
                                            ->defaultItems(0)
                                            ->addActionLabel('Ajouter une phase')
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => trim(($state['phase'] ?? '').' — '.($state['title'] ?? ''), ' —') ?: 'Phase'),
                                    ]),

                                Section::make('Études de cas existantes & preuves sur mesure')
                                    ->schema([
                                        Select::make('caseStudies')
                                            ->label('Études de cas du portfolio à lier (1 clic)')
                                            ->relationship('caseStudies', 'title')
                                            ->multiple()
                                            ->preload()
                                            ->searchable()
                                            ->helperText('Sélectionnez les projets les plus proches du secteur de ce client.'),

                                        Select::make('proof_picker')
                                            ->label('Insérer une preuve depuis votre bibliothèque (SERP, Ads, Flyer, Vidéo IA…)')
                                            ->placeholder('Choisir une preuve réutilisable…')
                                            ->options(fn (): array => ProposalProof::active()
                                                ->get()
                                                ->mapWithKeys(fn (ProposalProof $proof): array => [
                                                    $proof->id => '['.$proof->categoryLabel().'] '.$proof->title,
                                                ])
                                                ->all())
                                            ->searchable()
                                            ->preload()
                                            ->dehydrated(false)
                                            ->suffixAction(
                                                Action::make('insertProof')
                                                    ->label('Ajouter cette preuve')
                                                    ->icon(Heroicon::OutlinedPlus)
                                                    ->color('primary')
                                                    ->action(function (Get $get, Set $set): void {
                                                        $proofId = (int) $get('proof_picker');
                                                        if ($proofId <= 0) {
                                                            Notification::make()
                                                                ->title('Sélectionnez une preuve à insérer')
                                                                ->warning()
                                                                ->send();

                                                            return;
                                                        }

                                                        $proof = ProposalProof::find($proofId);
                                                        if (! $proof) {
                                                            return;
                                                        }

                                                        $current = array_values(is_array($get('custom_proofs')) ? $get('custom_proofs') : []);
                                                        $current[] = $proof->toProposalProofArray();
                                                        $set('custom_proofs', $current);
                                                        $set('proof_picker', null);

                                                        Notification::make()
                                                            ->title('Preuve ajoutée : '.$proof->title)
                                                            ->success()
                                                            ->send();
                                                    })
                                            ),

                                        Repeater::make('custom_proofs')
                                            ->label('Captures SERP / Ads, flyers, vidéos IA ou cas pratiques sur mesure')
                                            ->schema([
                                                Hidden::make('source_proof_id'),
                                                Grid::make(3)
                                                    ->schema([
                                                        Select::make('category')
                                                            ->label('Catégorie')
                                                            ->options(ProposalProof::CATEGORIES)
                                                            ->default('seo_serp'),
                                                        TextInput::make('title')
                                                            ->label('Titre')
                                                            ->required(),
                                                        TextInput::make('result_label')
                                                            ->label('Résultat / badge clé')
                                                            ->placeholder('Ex. #1 Google, 0,28 €/msg'),
                                                    ]),
                                                Textarea::make('context')->label('Explication courte')->rows(2),
                                                FileUpload::make('image')
                                                    ->label('Capture d’écran / Flyer / Vignette vidéo')
                                                    ->image()
                                                    ->disk('public')
                                                    ->directory('proposals/proofs')
                                                    ->maxSize(10240)
                                                    ->hintAction(MediaPickerAction::forFileUpload('image', actionName: 'pickMedia_proof_image')),
                                                Grid::make(2)
                                                    ->schema([
                                                        TextInput::make('video_url')
                                                            ->label('Lien vidéo IA (YouTube, Shorts, Vimeo, Loom, MP4)')
                                                            ->placeholder('https://www.youtube.com/shorts/...')
                                                            ->url()
                                                            ->maxLength(500),
                                                        Select::make('media_aspect')
                                                            ->label('Format vidéo / visuel')
                                                            ->options(ProposalProof::ASPECTS)
                                                            ->default('auto'),
                                                    ]),
                                                FileUpload::make('video_path')
                                                    ->label('Ou importer une vidéo MP4 / WebM')
                                                    ->disk('public')
                                                    ->directory('proposals/proof-videos')
                                                    ->acceptedFileTypes(['video/mp4', 'video/webm'])
                                                    ->maxSize(51200),
                                                Grid::make(2)
                                                    ->schema([
                                                        TextInput::make('external_url')
                                                            ->label('Lien externe optionnel')
                                                            ->url()
                                                            ->maxLength(500),
                                                        TextInput::make('caption')->label('Légende de la preuve'),
                                                    ]),
                                            ])
                                            ->defaultItems(0)
                                            ->addActionLabel('Ajouter une preuve / capture / vidéo')
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => trim(
                                                (isset($state['category']) ? '['.(ProposalProof::CATEGORIES[$state['category']] ?? $state['category']).'] ' : '')
                                                .($state['title'] ?? 'Preuve sur mesure')
                                            )),
                                    ]),
                            ]),

                        /* =====================================================
                         * TAB 4 : CADRAGE & BUDGET
                         * ===================================================== */
                        Tab::make('Cadrage & Budget')
                            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                            ->schema([
                                Section::make('Questions de cadrage & prérequis (interactif côté client)')
                                    ->schema([
                                        Grid::make(2)
                                            ->schema([
                                                Toggle::make('show_questions')
                                                    ->label('Afficher le bloc de cadrage')
                                                    ->default(true)
                                                    ->inline(false),
                                                TextInput::make('questions_title')
                                                    ->label('Titre de la section')
                                                    ->default('Quelques vérifications avant de démarrer')
                                                    ->maxLength(255),
                                            ]),

                                        Textarea::make('questions_intro')
                                            ->label('Phrase d’introduction')
                                            ->placeholder('Répondez en 30 secondes pour que je puisse affiner le plan exact et préparer le devis.')
                                            ->rows(2),

                                        Repeater::make('questions')
                                            ->label('Liste des questions')
                                            ->schema([
                                                Hidden::make('id')
                                                    ->default(fn (): string => (string) Str::uuid()),
                                                TextInput::make('question')
                                                    ->label('Question')
                                                    ->required()
                                                    ->columnSpanFull(),
                                                Grid::make(3)
                                                    ->schema([
                                                        Select::make('type')
                                                            ->label('Type de réponse')
                                                            ->options([
                                                                'yes_no_unsure' => 'Oui / Non / À vérifier',
                                                                'text' => 'Réponse texte libre',
                                                            ])
                                                            ->default('yes_no_unsure')
                                                            ->required(),
                                                        TextInput::make('helper_text')
                                                            ->label('Indice / précision'),
                                                        Toggle::make('required')
                                                            ->label('Obligatoire')
                                                            ->default(false)
                                                            ->inline(false),
                                                    ]),
                                            ])
                                            ->defaultItems(0)
                                            ->addActionLabel('Ajouter une question')
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['question'] ?? 'Question'),
                                    ]),

                                Section::make('Options & orientation budgétaire (optionnel)')
                                    ->collapsible()
                                    ->schema([
                                        Grid::make(3)
                                            ->schema([
                                                Toggle::make('show_budget')
                                                    ->label('Afficher les options budgétaires')
                                                    ->default(false)
                                                    ->inline(false),
                                                Select::make('currency')
                                                    ->label('Devise affichée')
                                                    ->options([
                                                        'XAF' => 'FCFA (XAF)',
                                                        'EUR' => 'Euro (EUR)',
                                                        'BOTH' => 'Les deux (FCFA · EUR)',
                                                    ])
                                                    ->default('XAF'),
                                                TextInput::make('budget_title')
                                                    ->label('Titre de la section')
                                                    ->default('Options & orientation budgétaire'),
                                            ]),

                                        Textarea::make('budget_disclaimer')
                                            ->label('Mention transparente')
                                            ->default('Fourchettes indicatives avant devis officiel. Le tarif définitif est confirmé après nos questions de cadrage.')
                                            ->rows(2),

                                        Repeater::make('budget_options')
                                            ->label('Paliers / Options')
                                            ->schema([
                                                Grid::make(2)
                                                    ->schema([
                                                        TextInput::make('name')->label('Nom de l’option')->required(),
                                                        TextInput::make('tagline')->label('Phrase courte'),
                                                    ]),
                                                Grid::make(3)
                                                    ->schema([
                                                        TextInput::make('price_xaf')->label('Montant indicatif (FCFA)')->numeric(),
                                                        TextInput::make('price_eur')->label('Montant indicatif (EUR)')->numeric(),
                                                        Toggle::make('is_recommended')->label('Option recommandée')->inline(false),
                                                    ]),
                                                Repeater::make('features')
                                                    ->label('Inclus dans cette option')
                                                    ->simple(TextInput::make('text')->required())
                                                    ->defaultItems(0)
                                                    ->addActionLabel('Ajouter un point'),
                                            ])
                                            ->defaultItems(0)
                                            ->addActionLabel('Ajouter une option')
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['name'] ?? 'Option'),
                                    ]),
                            ]),

                        /* =====================================================
                         * TAB 5 : PARTAGE, ACCÈS & WHATSAPP
                         * ===================================================== */
                        Tab::make('Partage & WhatsApp')
                            ->icon(Heroicon::OutlinedShare)
                            ->schema([
                                Placeholder::make('public_url_preview')
                                    ->label('Lien privé de la proposition (strictement noindex)')
                                    ->content(function (?Proposal $record): HtmlString {
                                        if (! $record) {
                                            return new HtmlString('<span class="text-sm text-gray-500">Enregistrez d’abord la proposition pour générer le lien partageable.</span>');
                                        }

                                        $url = e($record->publicUrl());

                                        return new HtmlString(
                                            '<div class="ztrack-url-box">'
                                            .'<code class="ztrack-code">'.$url.'</code>'
                                            .'<a href="'.$url.'" target="_blank" rel="noopener" class="ztrack-url-link">Ouvrir le lien client</a>'
                                            .'</div>'
                                        );
                                    }),

                                Grid::make(3)
                                    ->schema([
                                        TextInput::make('slug')
                                            ->label('Slug privé (non devinable)')
                                            ->prefix('/proposition/')
                                            ->maxLength(140)
                                            ->unique(ignoreRecord: true)
                                            ->helperText('Laissez vide à la création pour génération automatique.')
                                            ->suffixAction(
                                                Action::make('regenerateProposalSlug')
                                                    ->icon(Heroicon::OutlinedArrowPath)
                                                    ->tooltip('Générer un nouveau lien privé')
                                                    ->action(fn (Set $set, Get $get) => $set(
                                                        'slug',
                                                        Proposal::generateUniqueSlug($get('company_name') ?: $get('client_name') ?: $get('title'))
                                                    ))
                                            ),

                                        Toggle::make('is_active')
                                            ->label('Lien actif')
                                            ->default(true)
                                            ->inline(false),

                                        DateTimePicker::make('expires_at')
                                            ->label('Date d’expiration (optionnelle)')
                                            ->native(false),
                                    ]),

                                Grid::make(3)
                                    ->schema([
                                        Toggle::make('allow_pdf_download')
                                            ->label('Autoriser le PDF côté client')
                                            ->default(true)
                                            ->inline(false),

                                        Toggle::make('notify_on_open')
                                            ->label('Alerte e-mail à la 1re ouverture')
                                            ->default(true)
                                            ->inline(false),

                                        Toggle::make('notify_on_response')
                                            ->label('Alerte e-mail sur réponse cadrage')
                                            ->default(true)
                                            ->inline(false),
                                    ]),

                                Section::make('Protection optionnelle par code d’accès')
                                    ->description('Par défaut le lien s’ouvre directement sans code (zéro friction sur WhatsApp). Vous pouvez définir un code au cas par cas pour les dossiers sensibles.')
                                    ->compact()
                                    ->schema([
                                        Placeholder::make('access_code_status')
                                            ->label('État actuel')
                                            ->content(fn (?Proposal $record): string => $record?->requiresAccessCode()
                                                ? 'Protégée par un code d’accès.'
                                                : 'Accès direct sans code (recommandé pour WhatsApp).'),

                                        Grid::make(2)
                                            ->schema([
                                                TextInput::make('new_access_code')
                                                    ->label('Définir / remplacer le code d’accès')
                                                    ->placeholder('Laisser vide pour ne pas modifier')
                                                    ->maxLength(60)
                                                    ->dehydrated(false),

                                                Toggle::make('clear_access_code')
                                                    ->label('Retirer le code d’accès actuel')
                                                    ->default(false)
                                                    ->inline(false)
                                                    ->dehydrated(false)
                                                    ->visible(fn (?Proposal $record): bool => (bool) $record?->requiresAccessCode()),
                                            ]),
                                    ]),

                                Section::make('Pont WhatsApp & prise de rendez-vous')
                                    ->schema([
                                        Grid::make(2)
                                            ->schema([
                                                TextInput::make('whatsapp_number_override')
                                                    ->label('Numéro WhatsApp (surcharge optionnelle)')
                                                    ->placeholder('Vide = utilise le numéro global des Réglages du site')
                                                    ->tel()
                                                    ->maxLength(40),

                                                TextInput::make('whatsapp_cta_label')
                                                    ->label('Texte du bouton WhatsApp')
                                                    ->placeholder('Ex. Répondre sur WhatsApp')
                                                    ->maxLength(120),
                                            ]),

                                        Textarea::make('whatsapp_prefill_message')
                                            ->label('Message WhatsApp personnalisé (optionnel)')
                                            ->placeholder('Laissez vide pour un message automatique contextualisé au client et à l’option choisie.')
                                            ->rows(2),

                                        TextInput::make('booking_url_override')
                                            ->label('Lien de réservation d’appel (surcharge optionnelle)')
                                            ->placeholder('Vide = utilise le lien global des Réglages du site')
                                            ->url()
                                            ->maxLength(255),
                                    ]),
                            ]),

                        /* =====================================================
                         * TAB 6 : SUIVI & RÉPONSES
                         * ===================================================== */
                        Tab::make('Suivi & Réponses')
                            ->icon(Heroicon::OutlinedChartBar)
                            ->visible(fn (?Proposal $record): bool => $record !== null)
                            ->schema([
                                Placeholder::make('tracking_dashboard')
                                    ->hiddenLabel()
                                    ->content(function (?Proposal $record): HtmlString {
                                        if (! $record) {
                                            return new HtmlString('');
                                        }

                                        $record->loadMissing(['responses', 'events']);

                                        return new HtmlString(
                                            view('filament.partials.proposal-tracking', [
                                                'proposal' => $record,
                                            ])->render()
                                        );
                                    }),
                            ]),
                    ]),
            ]);
    }
}
