<?php

namespace App\Filament\Resources\ProposalProofs\Schemas;

use App\Filament\Support\MediaPickerAction;
use App\Models\ProposalProof;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProposalProofForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identité de la preuve')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('title')
                                    ->label('Titre')
                                    ->placeholder('Ex. 1re position Google — Formation SST Douala')
                                    ->required()
                                    ->maxLength(180),

                                Select::make('category')
                                    ->label('Catégorie')
                                    ->options(ProposalProof::CATEGORIES)
                                    ->default('seo_serp')
                                    ->required(),
                            ]),

                        Grid::make(3)
                            ->schema([
                                TextInput::make('result_label')
                                    ->label('Résultat / badge clé')
                                    ->placeholder('Ex. #1 Google, 0,28 € / msg, Vidéo IA 30s')
                                    ->maxLength(140),

                                TextInput::make('sort_order')
                                    ->label('Ordre')
                                    ->numeric()
                                    ->default(0),

                                Toggle::make('is_active')
                                    ->label('Active dans la bibliothèque')
                                    ->default(true)
                                    ->inline(false),
                            ]),

                        Textarea::make('context')
                            ->label('Explication courte')
                            ->placeholder('Ce que montre cette capture, campagne, flyer ou vidéo IA…')
                            ->rows(2),
                    ]),

                Section::make('Médias (Capture SERP / Ads, Flyer ou Vidéo IA)')
                    ->columnSpanFull()
                    ->schema([
                        FileUpload::make('image')
                            ->label('Image / Capture d’écran / Flyer / Vignette vidéo')
                            ->image()
                            ->disk('public')
                            ->directory('proposals/proofs')
                            ->maxSize(10240)
                            ->hintAction(MediaPickerAction::forFileUpload('image')),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('video_url')
                                    ->label('Lien vidéo (YouTube, Shorts, Vimeo, Loom ou MP4)')
                                    ->placeholder('https://www.youtube.com/shorts/...')
                                    ->url()
                                    ->maxLength(500),

                                Select::make('media_aspect')
                                    ->label('Format d’affichage')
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
                                    ->label('Lien externe optionnel (site, post, PDF, vidéo…)')
                                    ->url()
                                    ->maxLength(500),

                                TextInput::make('caption')
                                    ->label('Légende courte')
                                    ->maxLength(255),
                            ]),
                    ]),
            ]);
    }
}
