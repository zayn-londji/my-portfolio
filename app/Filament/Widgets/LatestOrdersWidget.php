<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LatestOrdersWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected static ?string $heading = 'Dernières commandes';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Order::query()->latest()->limit(5))
            ->paginated(false)
            ->columns([
                TextColumn::make('reference')
                    ->label('Référence')
                    ->weight('semibold'),

                TextColumn::make('customer_name')
                    ->label('Client')
                    ->description(fn (Order $record): string => $record->customer_email),

                TextColumn::make('orderable_id')
                    ->label('Produit')
                    ->formatStateUsing(fn (Order $record): string => $record->productTitle())
                    ->limit(40),

                TextColumn::make('amount')
                    ->label('Montant')
                    ->formatStateUsing(fn (Order $record): string => $record->formattedAmount()),

                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Order::STATUS_PAID => 'success',
                        Order::STATUS_PENDING => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('created_at')
                    ->label('Date')
                    ->since(),
            ]);
    }
}
