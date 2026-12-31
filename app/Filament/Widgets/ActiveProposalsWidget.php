<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Proposals\ProposalResource;
use App\Models\Proposal;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class ActiveProposalsWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected static ?string $heading = 'Propositions stratégiques — Activité & Relances';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                fn (): Builder => Proposal::query()
                    ->withCount('responses')
                    ->whereNotIn('status', ['archived'])
                    ->orderByRaw("CASE status WHEN 'responded' THEN 1 WHEN 'viewed' THEN 2 WHEN 'sent' THEN 3 WHEN 'ready' THEN 4 WHEN 'draft' THEN 5 ELSE 6 END")
                    ->orderByDesc('last_opened_at')
                    ->orderByDesc('updated_at')
                    ->limit(8)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('client_name')
                    ->label('Client')
                    ->formatStateUsing(fn (Proposal $record): string => $record->displayClientLabel())
                    ->description(fn (Proposal $record): string => (string) str($record->title)->limit(48)),

                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Proposal::STATUSES[$state] ?? $state)
                    ->color(fn (Proposal $record): string => $record->statusColor()),

                TextColumn::make('follow_up')
                    ->label('Suivi / Relance')
                    ->badge()
                    ->state(fn (Proposal $record): string => $record->followUpStatus()['label'])
                    ->color(fn (Proposal $record): string => $record->followUpStatus()['color']),

                TextColumn::make('activity_summary')
                    ->label('Activité')
                    ->state(fn (Proposal $record): string => $record->views_count.' vue(s) · '.$record->pdf_downloads_count.' PDF · '.$record->whatsapp_clicks_count.' WA'),

                TextColumn::make('last_opened_at')
                    ->label('Dernière ouverture')
                    ->since()
                    ->placeholder('Jamais'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Ouvrir')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->url(fn (Proposal $record): string => ProposalResource::getUrl('edit', ['record' => $record])),

                Action::make('whatsapp')
                    ->label('Relancer WA')
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->color('success')
                    ->url(fn (Proposal $record): string => $record->buildSendToClientWhatsappUrl(), shouldOpenInNewTab: true),

                Action::make('pdf')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('gray')
                    ->url(fn (Proposal $record): string => $record->adminPdfUrl(), shouldOpenInNewTab: true),
            ]);
    }
}
