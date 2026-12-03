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
            ->greeting('Permintaan reset kata sandi Asetra')
            ->line('Anda atau administrator mengajukan reset kata sandi untuk akun ini.')
            ->action('Atur kata sandi baru', $this->url)
            ->line('Link berlaku selama '.$this->minutes.' menit dan hanya dapat digunakan satu kali.')
            ->line('Jangan teruskan link ini. Jika tidak meminta reset, abaikan pesan ini. Kata sandi lama tetap berlaku sampai reset berhasil.');
    }
}
