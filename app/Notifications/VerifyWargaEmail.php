<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Email verifikasi akun warga (Bahasa Indonesia). Tautan bertanda tangan (signed) dan berlaku 60 menit.
 * Tanpa verifikasi, balasan/notifikasi desa tidak dikirim ke email tersebut.
 */
class VerifyWargaEmail extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function verificationUrl(object $notifiable): string
    {
        return URL::temporarySignedRoute('warga.verify', now()->addMinutes(60), [
            'id' => $notifiable->getKey(),
            'hash' => sha1($notifiable->getEmailForVerification()),
        ]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Verifikasi Email Akun Warga — '.config('portal.village'))
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line('Terima kasih telah mendaftar di portal '.config('portal.name').'.')
            ->line('Klik tombol di bawah untuk memverifikasi alamat email Anda. Setelah terverifikasi, balasan dan pembaruan layanan dari desa akan dikirim ke email ini.')
            ->action('Verifikasi Email', $this->verificationUrl($notifiable))
            ->line('Tautan berlaku 60 menit. Jika Anda tidak merasa mendaftar, abaikan email ini.')
            ->salutation('Salam, Perangkat Desa Penambangan');
    }
}
