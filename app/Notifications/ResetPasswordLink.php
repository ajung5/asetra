<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class ResetPasswordLink extends Notification
{
    public function __construct(public readonly string $url, public readonly int $minutes) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Asetra — Reset kata sandi')
            ->view(['emails.reset-password', 'emails.reset-password-text'], [
                'resetUrl' => $this->url,
                'minutes' => $this->minutes,
            ]);
    }
}
