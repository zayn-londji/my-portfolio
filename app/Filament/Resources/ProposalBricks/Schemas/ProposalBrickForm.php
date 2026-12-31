<?php

namespace App\Filament\Resources\ProposalBricks\Schemas;

use App\Models\ProposalBrick;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class ProposalBrickForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identité de la brique')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('title')
                                    ->label('Titre de la brique')
                                    ->placeholder('Ex. Site web vitrine & catalogue évolutif')
                                    ->required()
                                    ->maxLength(180)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, Get $get, ?string $state): void {
                                        if (blank($get('slug'))) {
                                            $set('slug', Str::slug((string) $state));
                                        }
                                    }),

                                TextInput::make('slug')
                                    ->label('Identifiant (slug)')
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(120)
                                    ->suffixAction(
                                        Action::make('regenerateBrickSlug')
                                            ->icon(Heroicon::OutlinedArrowPath)
                                            ->tooltip('Régénérer depuis le titre')
                                            ->action(fn (Set $set, Get $get) => $set('slug', Str::slug((string) $get('title'))))
                                    ),
                            ]),

                        Grid::make(4)
                            ->schema([
                                Select::make('category')
                                    ->label('Catégorie')
                                    ->options(ProposalBrick::CATEGORIES)
                                    ->required()
                                    ->default('fondations'),

                                TextInput::make('badge_label')
                                    ->label('Badge court')
                                    ->placeholder('Ex. Fondation, Visibilité…')
                                    ->maxLength(60),

                                TextInput::make('typical_duration')
                                    ->label('Durée indicative')
                                    ->placeholder('Ex. 2 à 3 semaines')
                                    ->maxLength(80),

                                TextInput::make('sort_order')
                                    ->label('Ordre')
                                    ->numeric()
                                    ->default(0),
                            ]),

                        Grid::make(3)
                            ->schema([
                                TextInput::make('indicative_price_xaf')
                                    ->label('Repère tarifaire (FCFA)')
                                    ->numeric()
                                    ->minValue(0),

                                TextInput::make('indicative_price_eur')
                                    ->label('Repère tarifaire (EUR)')
                                    ->numeric()
                                    ->minValue(0),

                                Toggle::make('is_active')
                                    ->label('Active dans la bibliothèque')
                                    ->default(true)
                                    ->inline(false),
                            ]),
                    ]),

                Section::make('Contenu pédagogique & livrables')
                    ->columnSpanFull()
                    ->schema([
                        Textarea::make('why_it_matters')
                            ->label('Pourquoi c’est important (sans jargon)')
                            ->required()
                            ->rows(3),

                        Repeater::make('deliverables')
                            ->label('Ce qui sera mis en place (livrables)')
                            ->simple(
                                TextInput::make('text')
                                    ->placeholder('Ex. Design mobile-first fluide sur smartphone')
                                    ->required()
                            )
                            ->defaultItems(0)
                            ->addActionLabel('Ajouter un livrable')
                            ->reorderable(),

                        Textarea::make('client_impact')
                            ->label('Ce que ça change concrètement pour le client')
                            ->rows(3),
                    ]),

                Section::make('Questions de cadrage auto-suggérées')
                    ->description('Lorsque vous insérez cette brique dans une proposition, ces questions peuvent être ajoutées automatiquement.')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('default_questions')
                            ->label('Questions par défaut liées à cette brique')
                            ->schema([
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
                                            ->label('Indice / précision (optionnel)')
                                            ->placeholder('Ex. Vérifier dans Meta Business Suite'),
                                        Toggle::make('required')
                                            ->label('Obligatoire')
                                            ->default(false)
                                            ->inline(false),
                                    ]),
                            ])
                            ->defaultItems(0)
                            ->addActionLabel('Ajouter une question')
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['question'] ?? 'Nouvelle question'),
                    ]),
            ]);
    }
}
