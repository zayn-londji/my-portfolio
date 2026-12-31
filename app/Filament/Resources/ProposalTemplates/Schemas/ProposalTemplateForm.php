<?php

namespace App\Filament\Resources\ProposalTemplates\Schemas;

use App\Models\CaseStudy;
use App\Models\ProposalBrick;
use Filament\Actions\Action;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class ProposalTemplateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Template métier')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Identité & Introduction')
                            ->icon(Heroicon::OutlinedIdentification)
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('name')
                                            ->label('Nom du modèle')
                                            ->placeholder('Ex. Commerce, Pagnes & Mode')
                                            ->required()
                                            ->maxLength(180)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state): void {
                                                if (blank($get('slug'))) {
                                                    $set('slug', Str::slug((string) $state));
                                                }
                                            }),
                                        TextInput::make('slug')
                                            ->label('Slug')
                                            ->required()
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(120)
                                            ->suffixAction(
                                                Action::make('regenTplSlug')
                                                    ->icon(Heroicon::OutlinedArrowPath)
                                                    ->action(fn (Set $set, Get $get) => $set('slug', Str::slug((string) $get('name'))))
                                            ),
                                    ]),

                                Grid::make(3)
                                    ->schema([
                                        TextInput::make('sector_label')
                                            ->label('Libellé secteur')
                                            ->required()
                                            ->maxLength(120),
                                        TextInput::make('sort_order')
                                            ->label('Ordre')
                                            ->numeric()
                                            ->default(0),
                                        Toggle::make('is_active')
                                            ->label('Modèle actif')
                                            ->default(true)
                                            ->inline(false),
                                    ]),

                                Textarea::make('description')
                                    ->label('Description interne (quand l’utiliser)')
                                    ->rows(2),

                                TextInput::make('default_hero_title')
                                    ->label('Titre Hero par défaut')
                                    ->maxLength(255),

                                TextInput::make('default_hero_subtitle')
                                    ->label('Sous-titre Hero par défaut')
                                    ->maxLength(255),

                                Textarea::make('default_intro_message')
                                    ->label('Message d’accueil par défaut')
                                    ->rows(3),

                                MarkdownEditor::make('default_context')
                                    ->label('Reformulation « Ce que j’ai compris » par défaut')
                                    ->toolbarButtons([
                                        ['bold', 'italic', 'link'],
                                        ['bulletList', 'orderedList'],
                                    ]),

                                Repeater::make('default_goals')
                                    ->label('Objectifs clés par défaut')
                                    ->simple(TextInput::make('text')->required())
                                    ->defaultItems(0)
                                    ->addActionLabel('Ajouter un objectif'),
                            ]),

                        Tab::make('Recadrage Avant / Après')
                            ->icon(Heroicon::OutlinedScale)
                            ->schema([
                                TextInput::make('default_reframing.title')
                                    ->label('Titre du bloc recadrage')
                                    ->maxLength(255),

                                Grid::make(2)
                                    ->schema([
                                        Section::make('Avant (Approche réflexe)')
                                            ->schema([
                                                TextInput::make('default_reframing.before_title')
                                                    ->label('Titre colonne Avant'),
                                                Repeater::make('default_reframing.before_points')
                                                    ->label('Points de friction')
                                                    ->simple(TextInput::make('text')->required())
                                                    ->defaultItems(0)
                                                    ->addActionLabel('Ajouter un point'),
                                            ]),
                                        Section::make('Après (Approche structurée)')
                                            ->schema([
                                                TextInput::make('default_reframing.after_title')
                                                    ->label('Titre colonne Après'),
                                                Repeater::make('default_reframing.after_points')
                                                    ->label('Bénéfices structurants')
                                                    ->simple(TextInput::make('text')->required())
                                                    ->defaultItems(0)
                                                    ->addActionLabel('Ajouter un point'),
                                            ]),
                                    ]),

                                Textarea::make('default_reframing.takeaway')
                                    ->label('Phrase de synthèse')
                                    ->rows(2),
                            ]),

                        Tab::make('Briques, Roadmap & Preuves')
                            ->icon(Heroicon::OutlinedCube)
                            ->schema([
                                Select::make('default_brick_ids')
                                    ->label('Briques d’offres incluses par défaut')
                                    ->multiple()
                                    ->preload()
                                    ->searchable()
                                    ->options(fn (): array => ProposalBrick::query()->orderBy('sort_order')->pluck('title', 'id')->all()),

                                Select::make('default_case_study_ids')
                                    ->label('Études de cas suggérées')
                                    ->multiple()
                                    ->preload()
                                    ->searchable()
                                    ->options(fn (): array => CaseStudy::query()->orderBy('sort_order')->pluck('title', 'id')->all()),

                                Repeater::make('default_roadmap')
                                    ->label('Feuille de route par défaut')
                                    ->schema([
                                        Grid::make(3)
                                            ->schema([
                                                TextInput::make('phase')->label('Phase')->placeholder('Phase 1 · Fondations')->required(),
                                                TextInput::make('title')->label('Titre')->required(),
                                                TextInput::make('duration')->label('Durée')->placeholder('Semaines 1 à 2'),
                                            ]),
                                        Textarea::make('description')->label('Description')->rows(2),
                                    ])
                                    ->defaultItems(0)
                                    ->addActionLabel('Ajouter une phase')
                                    ->collapsible()
                                    ->itemLabel(fn (array $state): ?string => trim(($state['phase'] ?? '').' — '.($state['title'] ?? ''), ' —') ?: 'Nouvelle phase'),
                            ]),

                        Tab::make('Questions & Options budget')
                            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                            ->schema([
                                Repeater::make('default_questions')
                                    ->label('Questions de cadrage spécifiques au secteur')
                                    ->schema([
                                        TextInput::make('question')->label('Question')->required()->columnSpanFull(),
                                        Grid::make(3)
                                            ->schema([
                                                Select::make('type')
                                                    ->label('Type')
                                                    ->options([
                                                        'yes_no_unsure' => 'Oui / Non / À vérifier',
                                                        'text' => 'Texte libre',
                                                    ])
                                                    ->default('yes_no_unsure'),
                                                TextInput::make('helper_text')->label('Aide / exemple'),
                                                Toggle::make('required')->label('Obligatoire')->inline(false),
                                            ]),
                                    ])
                                    ->defaultItems(0)
                                    ->addActionLabel('Ajouter une question')
                                    ->collapsible()
                                    ->itemLabel(fn (array $state): ?string => $state['question'] ?? 'Question'),

                                Repeater::make('default_budget_options')
                                    ->label('Options / paliers budgétaires par défaut')
                                    ->schema([
                                        Grid::make(2)
                                            ->schema([
                                                TextInput::make('name')->label('Nom de l’option')->required(),
                                                TextInput::make('tagline')->label('Sous-titre court'),
                                            ]),
                                        Grid::make(3)
                                            ->schema([
                                                TextInput::make('price_xaf')->label('Montant indicatif (FCFA)')->numeric(),
                                                TextInput::make('price_eur')->label('Montant indicatif (EUR)')->numeric(),
                                                Toggle::make('is_recommended')->label('Option recommandée')->inline(false),
                                            ]),
                                        Repeater::make('features')
                                            ->label('Points inclus')
                                            ->simple(TextInput::make('text')->required())
                                            ->defaultItems(0)
                                            ->addActionLabel('Ajouter un élément'),
                                    ])
                                    ->defaultItems(0)
                                    ->addActionLabel('Ajouter un palier')
                                    ->collapsible()
                                    ->itemLabel(fn (array $state): ?string => $state['name'] ?? 'Option'),
                            ]),
                    ]),
            ]);
    }
}
