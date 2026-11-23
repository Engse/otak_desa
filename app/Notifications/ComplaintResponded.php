<?php

namespace App\Notifications;

use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Balasan petugas atas pengaduan -> email + notifikasi di "Akun Saya" milik pemilik pengaduan.
 *
 * Tidak pernah menyebut nama petugas. Untuk pengaduan anonim, sapaan dibuat umum; email hanya
 * dikirim ke pemilik akun itu sendiri dan tidak pernah ditampilkan ke petugas.
 * Urutan channel: database dulu, sehingga kegagalan SMTP tidak menghilangkan notifikasi di akun.
 */
class ComplaintResponded extends Notification
{
    use Queueable;

    private const STATUS_LABELS = [
        'open' => 'Diterima',
        'in_progress' => 'Sedang Diproses',
        'resolved' => 'Terselesaikan',
        'closed' => 'Ditutup',
    ];

    public function __construct(
        public readonly Complaint $complaint,
        public readonly string $responseText,
        public readonly ?string $newStatus = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $c = $this->complaint;
        $greeting = $c->is_anonymous ? 'Yth. Pelapor,' : 'Yth. '.$c->reporter_name.',';

        $mail = (new MailMessage)
            ->subject('Tanggapan Pengaduan — '.$c->complaint_number)
            ->greeting($greeting)
            ->line('Petugas Desa Penambangan telah menanggapi pengaduan Anda.')
            ->line('**Nomor Pengaduan:** '.$c->complaint_number)
            ->line('**Judul:** '.$c->subject)
            ->line('**Status:** '.(self::STATUS_LABELS[$c->status] ?? $c->status))
            ->line('**Tanggapan Petugas:**')
            ->line(Str::limit($this->responseText, 1000))
            ->action('Lihat Pengaduan Saya', route('warga.pengaduan.show', $c))
            ->line('Anda perlu masuk ke akun warga untuk melihat riwayat tanggapan lengkap.')
            ->salutation('Salam, Perangkat Desa Penambangan');

        return $mail;
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Tanggapan pengaduan '.$this->complaint->complaint_number,
            'message' => Str::limit($this->responseText, 140),
            'url' => route('warga.pengaduan.show', $this->complaint),
            'kind' => 'complaint',
        ];
    }
}
