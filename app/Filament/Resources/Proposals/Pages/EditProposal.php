<?php

namespace App\Filament\Resources\Proposals\Pages;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Resources\Proposals\ProposalResource;
use App\Models\Proposal;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Hash;

class EditProposal extends EditRecord
{
    protected static string $resource = ProposalResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $rawState = $this->form->getRawState();
        $newCode = trim((string) ($rawState['new_access_code'] ?? ''));
        $clearCode = filter_var($rawState['clear_access_code'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($clearCode) {
            $data['access_code_hash'] = null;
        } elseif ($newCode !== '') {
            $data['access_code_hash'] = Hash::make($newCode);
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('previewProposal')
                ->label('Prévisualiser')
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->url(fn (): string => $this->record->previewUrl(), shouldOpenInNewTab: true),

            Action::make('downloadPdf')
                ->label('PDF')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('gray')
                ->url(fn (): string => $this->record->adminPdfUrl(), shouldOpenInNewTab: true),

            Action::make('sendWhatsapp')
                ->label('Envoyer sur WhatsApp')
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color('success')
                ->action(function (): void {
                    /** @var Proposal $proposal */
                    $proposal = $this->record;
                    $updates = [];
                    if ($proposal->sent_at === null) {
                        $updates['sent_at'] = now();
                    }
                    if (in_array($proposal->status, ['draft', 'ready'], true)) {
                        $updates['status'] = 'sent';
                    }
                    if ($updates !== []) {
                        $proposal->update($updates);
                    }

                    $waUrl = $proposal->buildSendToClientWhatsappUrl();

                    Notification::make()
                        ->title('Proposition marquée comme envoyée')
                        ->body('Ouverture de WhatsApp avec le lien privé pré-rempli.')
                        ->success()
                        ->send();

                    $this->js('window.open('.json_encode($waUrl).', "_blank", "noopener");');
                }),

            Action::make('convertToInquiry')
                ->label('Convertir en dossier CRM')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Convertir cette proposition en dossier CRM ?')
                ->modalDescription('Une fiche qualifiée sera créée dans Demandes & Leads avec le récapitulatif des briques et des réponses de cadrage, et la proposition passera en statut « Validée ».')
                ->visible(fn (): bool => $this->record->converted_inquiry_id === null)
                ->action(function (): void {
                    /** @var Proposal $proposal */
                    $proposal = $this->record;
                    $inquiry = $proposal->convertToInquiry();

                    Notification::make()
                        ->title('Proposition convertie en dossier CRM')
                        ->success()
                        ->send();

                    $this->redirect(InquiryResource::getUrl('edit', ['record' => $inquiry]));
                }),

            Action::make('openConvertedInquiry')
                ->label('Voir le dossier CRM')
                ->icon(Heroicon::OutlinedFolderOpen)
                ->color('success')
                ->visible(fn (): bool => $this->record->converted_inquiry_id !== null)
                ->url(fn (): string => InquiryResource::getUrl('edit', ['record' => $this->record->converted_inquiry_id])),

            Action::make('duplicateProposal')
                ->label('Dupliquer')
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('info')
                ->action(function (): void {
                    /** @var Proposal $copy */
                    $copy = $this->record->cloneForNewClient();

                    Notification::make()
                        ->title('Proposition dupliquée')
                        ->success()
                        ->send();

                    $this->redirect(ProposalResource::getUrl('edit', ['record' => $copy]));
                }),

            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }
}
