<?php

namespace App\Filament\Widgets;

use App\Models\Inquiry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LatestInquiriesWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected static ?string $heading = 'Dernières demandes de contact';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Inquiry::query()->latest()->limit(5))
            ->paginated(false)
            ->columns([
                TextColumn::make('name')
                    ->label('Prospect')
                    ->description(fn (Inquiry $record): string => $record->email),

                TextColumn::make('organization')
                    ->label('Organisation')
                    ->placeholder('—'),

                TextColumn::make('service_pillar')
                    ->label('Besoin')
                    ->badge()
                    ->placeholder('—'),

                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'new' => 'warning',
                        'qualified', 'closed' => 'success',
                        default => 'info',
                    }),

                TextColumn::make('created_at')
                    ->label('Reçu')
                    ->since(),
            ]);
    }
}
