<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetMemberPassword extends ResetPassword
{
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Réinitialisation de votre mot de passe — Zayn LONDJI')
            ->greeting('Bonjour,')
            ->line('Vous recevez cet email car une demande de réinitialisation de mot de passe a été effectuée pour votre compte membre sur zaynlondji.com.')
            ->action('Définir un nouveau mot de passe', $url)
            ->line('Ce lien de réinitialisation expirera dans 60 minutes.')
            ->line('Si vous n’êtes pas à l’origine de cette demande, aucune action n’est requise : votre compte reste inchangé.')
            ->salutation('À très vite, L’équipe Zayn LONDJI');
    }
}
