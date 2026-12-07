<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LessonsRelationManager extends RelationManager
{
    protected static string $relationship = 'lessons';

    protected static ?string $title = 'Programme & Leçons (LMS)';

    protected static ?string $modelLabel = 'Leçon';

    protected static ?string $pluralModelLabel = 'Leçons';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('module_title')
                    ->label('Module')
                    ->required()
                    ->placeholder('ex. Module 1 — Fondations')
                    ->maxLength(255),

                TextInput::make('title')
                    ->label('Titre de la leçon')
                    ->required()
                    ->maxLength(255),

                TextInput::make('video_url')
                    ->label('URL Vidéo (Vimeo, Bunny Stream, YouTube non répertorié)')
                    ->url()
                    ->maxLength(500)
                    ->columnSpanFull(),

                TextInput::make('duration_minutes')
                    ->label('Durée (minutes)')
                    ->numeric()
                    ->default(10)
                    ->minValue(0),

                TextInput::make('sort_order')
                    ->label('Ordre')
                    ->numeric()
                    ->default(1),

                Toggle::make('is_free_preview')
                    ->label('Aperçu gratuit accessible sans achat')
                    ->default(false)
                    ->columnSpanFull(),

                MarkdownEditor::make('content_markdown')
                    ->label('Notes de cours & contenu (Markdown)')
                    ->columnSpanFull(),

                Repeater::make('resources')
                    ->label('Ressources téléchargeables (PDF, templates, liens)')
                    ->schema([
                        TextInput::make('label')
                            ->label('Nom de la ressource')
                            ->required(),
                        TextInput::make('url')
                            ->label('Lien externe (optionnel)')
                            ->url(),
                        FileUpload::make('file_path')
                            ->label('Fichier joint (PDF, ZIP…)')
                            ->disk('local')
                            ->directory('course-resources')
                            ->acceptedFileTypes([
                                'application/pdf',
                                'application/msword',
                                'application/vnd.ms-excel',
                                'application/vnd.ms-powerpoint',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/zip',
                                'application/x-zip-compressed',
                            ])
                            ->maxSize(20480)
                            ->visibility('private'),
                    ])
                    ->columns(3)
                    ->collapsible()
                    ->defaultItems(0)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('module_title')
                    ->label('Module')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('title')
                    ->label('Leçon')
                    ->searchable(),

                TextColumn::make('duration_minutes')
                    ->label('Durée')
                    ->suffix(' min'),

                IconColumn::make('is_free_preview')
                    ->label('Aperçu')
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make()->label('Ajouter une leçon'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
