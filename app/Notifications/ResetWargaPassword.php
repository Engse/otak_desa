<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email atur ulang kata sandi akun warga (Bahasa Indonesia). Hanya dikirim untuk role warga. */
class ResetWargaPassword extends Notification
{
    use Queueable;

    public function __construct(public readonly string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('warga.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject('Atur Ulang Kata Sandi — '.config('portal.village'))
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun warga Anda.')
            ->action('Atur Ulang Kata Sandi', $url)
            ->line('Tautan berlaku 60 menit. Jika Anda tidak meminta ini, abaikan email ini — kata sandi Anda tidak berubah.')
            ->salutation('Salam, Perangkat Desa Penambangan');
    }
}
