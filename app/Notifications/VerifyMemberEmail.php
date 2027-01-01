<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyMemberEmail extends VerifyEmail
{
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirmez votre adresse email — Zayn LONDJI')
            ->greeting('Bonjour,')
            ->line('Merci de vous être inscrit sur zaynlondji.com. Confirmez votre adresse email pour débloquer l’inscription aux formations gratuites, le téléchargement des supports, vos commandes et vos outils membres.')
            ->action('Confirmer mon adresse email', $url)
            ->line('Ce lien de confirmation expirera dans 60 minutes.')
            ->line('Si vous n’êtes pas à l’origine de cette inscription, vous pouvez ignorer cet email en toute sécurité.')
            ->salutation('À très vite, L’équipe Zayn LONDJI');
    }
}
