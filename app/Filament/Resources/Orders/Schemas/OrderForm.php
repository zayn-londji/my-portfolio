<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Course;
use App\Models\Order;
use App\Models\Post;
use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Client & Produit')
                    ->columns(2)
                    ->schema([
                        TextInput::make('reference')
                            ->label('Référence')
                            ->default(fn (): string => Order::generateReference())
                            ->required()
                            ->unique(ignoreRecord: true),

                        Select::make('user_id')
                            ->label('Compte membre associé')
                            ->relationship('user', 'email')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function (Set $set, ?int $state): void {
                                if (! $state) {
                                    return;
                                }
                                $user = User::find($state);
                                if ($user) {
                                    $set('customer_name', $user->name);
                                    $set('customer_email', $user->email);
                                }
                            }),

                        TextInput::make('customer_name')
                            ->label('Nom du client')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('customer_email')
                            ->label('Email du client')
                            ->email()
                            ->required()
                            ->maxLength(255),

                        Select::make('orderable_type')
                            ->label('Type de produit')
                            ->options([
                                'course' => 'Formation',
                                'post' => 'Dossier Premium',
                            ])
                            ->default('course')
                            ->live()
                            ->required(),

                        Select::make('orderable_id')
                            ->label('Produit')
                            ->options(function (Get $get): array {
                                return match ($get('orderable_type')) {
                                    'post' => Post::query()->where('is_premium', true)->pluck('title', 'id')->all(),
                                    default => Course::query()->pluck('title', 'id')->all(),
                                };
                            })
                            ->searchable()
                            ->required(),
                    ]),

                Section::make('Paiement & Statut')
                    ->columns(2)
                    ->schema([
                        Select::make('currency')
                            ->label('Devise')
                            ->options([
                                'EUR' => 'Euro (EUR)',
                                'XAF' => 'Franc CFA (XAF)',
                            ])
                            ->default('EUR')
                            ->live()
                            ->required(),

                        TextInput::make('amount')
                            ->label(fn (Get $get): string => $get('currency') === 'XAF' ? 'Montant (FCFA)' : 'Montant (en centimes EUR, ex. 14900 = 149 €)')
                            ->numeric()
                            ->required()
                            ->default(0),

                        Select::make('gateway')
                            ->label('Passerelle de paiement')
                            ->options([
                                Order::GATEWAY_PAYPAL => 'PayPal',
                                Order::GATEWAY_STRIPE => 'Stripe',
                                Order::GATEWAY_MOBILE_MONEY => 'Mobile Money',
                                Order::GATEWAY_MANUAL => 'Manuel / Virement / Espèces',
                            ])
                            ->default(Order::GATEWAY_MANUAL)
                            ->required(),

                        TextInput::make('gateway_reference')
                            ->label('Référence transaction (PayPal / Stripe / MoMo)')
                            ->maxLength(255),

                        Select::make('status')
                            ->label('Statut')
                            ->options([
                                Order::STATUS_PENDING => 'En attente',
                                Order::STATUS_PAID => 'Payée',
                                Order::STATUS_FAILED => 'Échouée',
                                Order::STATUS_REFUNDED => 'Remboursée',
                                Order::STATUS_CANCELLED => 'Annulée',
                            ])
                            ->default(Order::STATUS_PENDING)
                            ->required(),

                        DateTimePicker::make('paid_at')
                            ->label('Payée le'),

                        Textarea::make('notes')
                            ->label('Notes internes')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
