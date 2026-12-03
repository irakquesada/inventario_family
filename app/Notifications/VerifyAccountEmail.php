<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class VerifyAccountEmail extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute('verification.confirm', now()->addHour(), [
            'userId' => $notifiable->getKey(),
            'fingerprint' => $notifiable->emailVerificationFingerprint(),
        ]);

        return (new MailMessage)
            ->subject('Verifica tu correo · '.config('brand.name'))
            ->markdown('mail.verify-account-email', ['name' => $notifiable->name, 'url' => $url]);
    }
}
