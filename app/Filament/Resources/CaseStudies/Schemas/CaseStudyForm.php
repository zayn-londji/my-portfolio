<?php

namespace App\Filament\Resources\CaseStudies\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CaseStudyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Projet & Client')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Titre')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug((string) $state))),

                        TextInput::make('slug')
                            ->label('Slug URL')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        TextInput::make('client_name')
                            ->label('Client')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('industry')
                            ->label('Secteur d’activité')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('category')
                            ->label('Catégorie')
                            ->required()
                            ->maxLength(120),

                        TextInput::make('timeline')
                            ->label('Format / Durée')
                            ->maxLength(120),

                        Textarea::make('summary')
                            ->label('Résumé')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),

                        Textarea::make('challenge')
                            ->label('Défi')
                            ->rows(3)
                            ->columnSpanFull(),

                        Textarea::make('solution')
                            ->label('Solution apportée')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('Livrables & Résultats clés')
                    ->schema([
                        TagsInput::make('deliverables')
                            ->label('Livrables'),

                        Repeater::make('metrics')
                            ->label('Métriques & Résultats')
                            ->schema([
                                TextInput::make('value')->label('Valeur')->required(),
                                TextInput::make('suffix')->label('Suffixe (%, x, +…)'),
                                TextInput::make('label')->label('Libellé')->required(),
                            ])
                            ->columns(3)
                            ->defaultItems(0),
                    ]),

                Section::make('Médias')
                    ->columns(2)
                    ->schema([
                        TextInput::make('cover_image')
                            ->label('Image de couverture')
                            ->helperText('Chemin local (ex. /images/mockups/drilcon-group.png) ou URL complète.'),
                        TextInput::make('website_url')->label('Site web')->url(),
                        TextInput::make('video_url')->label('Vidéo')->url()->columnSpanFull(),
                    ]),

                Section::make('Témoignage client (optionnel)')
                    ->columns(2)
                    ->schema([
                        Textarea::make('quote_text')
                            ->label('Citation client')
                            ->rows(3)
                            ->columnSpanFull(),
                        TextInput::make('quote_author')
                            ->label('Auteur du témoignage'),
                        TextInput::make('quote_role')
                            ->label('Fonction / Entreprise'),
                        TextInput::make('quote_avatar')
                            ->label('Avatar (optionnel)')
                            ->helperText('Laisser vide pour afficher un badge initiales sobre.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Affichage & Page d’accueil')
                    ->columns(2)
                    ->schema([
                        Toggle::make('show_on_home')
                            ->label('Afficher sur la page d’accueil')
                            ->default(false),
                        Toggle::make('is_featured')
                            ->label('Vedette grand Bento Accueil')
                            ->helperText('Une seule étude de cas est affichée dans le grand bloc Bento.')
                            ->default(false),
                        Toggle::make('is_hero_featured')
                            ->label('Carte flottante du Hero Accueil')
                            ->helperText('Une seule étude de cas apparaît dans le Hero.')
                            ->default(false),
                        TextInput::make('hero_badge')
                            ->label('Badge carte Hero')
                            ->placeholder('ex. Étude de cas, Nouveau projet…')
                            ->maxLength(80),
                        TextInput::make('sort_order')
                            ->label('Ordre d’affichage')
                            ->numeric()
                            ->default(0),
                        DateTimePicker::make('published_at')
                            ->label('Publié le')
                            ->default(now()),
                    ]),
            ]);
    }
}
