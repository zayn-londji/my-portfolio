<?php

namespace App\Filament\Resources\Inquiries\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InquiryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Contact & Qualification')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->label('Nom')->required(),
                        TextInput::make('email')->label('Email')->email()->required(),
                        TextInput::make('organization')->label('Entreprise / Organisation'),
                        TextInput::make('service_pillar')->label('Pilier / Besoin'),
                        TextInput::make('budget_range')->label('Budget estimé'),
                        Select::make('status')
                            ->label('Statut CRM')
                            ->options([
                                'new' => 'Nouveau',
                                'contacted' => 'Contacté',
                                'qualified' => 'Qualifié',
                                'closed' => 'Clôturé / Signé',
                            ])
                            ->default('new')
                            ->required(),
                        Textarea::make('message')
                            ->label('Message')
                            ->required()
                            ->rows(5)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
