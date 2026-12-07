<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use App\Services\FulfillOrderService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference')
                    ->label('Référence')
                    ->searchable()
                    ->copyable()
                    ->weight('semibold'),

                TextColumn::make('customer_name')
                    ->label('Client')
                    ->searchable()
                    ->description(fn (Order $record): string => $record->customer_email),

                TextColumn::make('orderable_id')
                    ->label('Produit')
                    ->formatStateUsing(fn (Order $record): string => $record->productTitle())
                    ->description(fn (Order $record): string => $record->orderable_type === 'course' ? 'Formation' : 'Dossier Premium')
                    ->limit(40),

                TextColumn::make('amount')
                    ->label('Montant')
                    ->formatStateUsing(fn (Order $record): string => $record->formattedAmount())
                    ->sortable(),

                TextColumn::make('gateway')
                    ->label('Passerelle')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        Order::GATEWAY_PAYPAL => 'PayPal',
                        Order::GATEWAY_STRIPE => 'Stripe',
                        Order::GATEWAY_MOBILE_MONEY => 'Mobile Money',
                        default => 'Manuel',
                    }),

                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Order::STATUS_PAID => 'success',
                        Order::STATUS_PENDING => 'warning',
                        Order::STATUS_FAILED, Order::STATUS_CANCELLED => 'danger',
                        Order::STATUS_REFUNDED => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        Order::STATUS_PAID => 'Payée',
                        Order::STATUS_PENDING => 'En attente',
                        Order::STATUS_FAILED => 'Échouée',
                        Order::STATUS_REFUNDED => 'Remboursée',
                        Order::STATUS_CANCELLED => 'Annulée',
                        default => $state,
                    }),

                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        Order::STATUS_PENDING => 'En attente',
                        Order::STATUS_PAID => 'Payée',
                        Order::STATUS_FAILED => 'Échouée',
                        Order::STATUS_REFUNDED => 'Remboursée',
                    ]),
                SelectFilter::make('gateway')
                    ->label('Passerelle')
                    ->options([
                        Order::GATEWAY_PAYPAL => 'PayPal',
                        Order::GATEWAY_STRIPE => 'Stripe',
                        Order::GATEWAY_MOBILE_MONEY => 'Mobile Money',
                        Order::GATEWAY_MANUAL => 'Manuel',
                    ]),
                SelectFilter::make('currency')
                    ->label('Devise')
                    ->options([
                        'EUR' => 'EUR',
                        'XAF' => 'XAF',
                    ]),
            ])
            ->recordActions([
                Action::make('fulfill')
                    ->label('Valider & Débloquer')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Order $record): bool => ! $record->isPaid())
                    ->requiresConfirmation()
                    ->modalHeading('Confirmer le paiement et débloquer l’accès ?')
                    ->modalDescription('La commande sera marquée comme payée et l’accès au produit sera immédiatement attribué au compte client.')
                    ->action(function (Order $record, FulfillOrderService $service): void {
                        $service->fulfill($record);

                        Notification::make()
                            ->title('Paiement validé et accès débloqué')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
