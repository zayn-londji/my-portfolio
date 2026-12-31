<?php

namespace App\Mail;

use App\Filament\Resources\Proposals\ProposalResource;
use App\Models\Proposal;
use App\Models\ProposalEvent;
use App\Models\ProposalResponse;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProposalActivityAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Proposal $proposal,
        public string $alertType,
        public ?ProposalEvent $event = null,
        public ?ProposalResponse $response = null,
    ) {}

    public function envelope(): Envelope
    {
        $client = $this->proposal->displayClientLabel();

        $subject = match ($this->alertType) {
            'response_submitted' => '[Propositions] Réponse cadrage — '.$client,
            default => '[Propositions] 1re ouverture — '.$client,
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.proposal-activity-alert',
            with: [
                'adminUrl' => ProposalResource::getUrl('edit', ['record' => $this->proposal]),
                'clientLabel' => $this->proposal->displayClientLabel(),
            ],
        );
    }
}
