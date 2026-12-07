<?php

namespace App\Filament\Widgets;

use App\Models\Inquiry;
use App\Models\Order;
use App\Models\User;
use App\Models\UserAccess;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CommercialStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $revenueEurCents = (int) Order::query()
            ->where('status', Order::STATUS_PAID)
            ->where('currency', 'EUR')
            ->sum('amount');

        $revenueXaf = (int) Order::query()
            ->where('status', Order::STATUS_PAID)
            ->where('currency', 'XAF')
            ->sum('amount');

        $paidOrdersCount = Order::query()
            ->where('status', Order::STATUS_PAID)
            ->count();

        $newLeadsCount = Inquiry::query()
            ->where('status', 'new')
            ->count();

        $membersCount = User::query()
            ->where('is_admin', false)
            ->count();

        $activeAccesses = UserAccess::query()->count();

        return [
            Stat::make('CA encaissé (EUR)', number_format($revenueEurCents / 100, 0, ',', ' ').' €')
                ->description($paidOrdersCount.' commande(s) payée(s)')
                ->color('success'),

            Stat::make('CA encaissé (XAF)', number_format($revenueXaf, 0, ',', ' ').' FCFA')
                ->description('Paiements zone CFA')
                ->color('primary'),

            Stat::make('Nouveaux leads', (string) $newLeadsCount)
                ->description('Demandes en attente de réponse')
                ->color($newLeadsCount > 0 ? 'warning' : 'gray'),

            Stat::make('Membres & Accès', $membersCount.' / '.$activeAccesses)
                ->description('Membres inscrits / accès actifs')
                ->color('info'),
        ];
    }
}
