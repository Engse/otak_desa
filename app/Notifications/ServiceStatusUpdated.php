<?php

namespace App\Notifications;

use App\Models\LetterRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi email ke warga saat status pengajuan surat berubah.
 *
 * Dikirim dari PelayananController::updateStatus() setiap kali petugas
 * mengubah status. Menggunakan Laravel Mail channel (SMTP), sehingga
 * tidak membutuhkan layanan pihak ketiga — cukup konfigurasi SMTP di .env.
 */
class ServiceStatusUpdated extends Notification
{
    use Queueable;

    /** Label status yang ditampilkan ke warga (bahasa Indonesia). */
    private const STATUS_LABELS = [
        'submitted'      => 'Permohonan Diterima',
        'verified'       => 'Berkas Diverifikasi',
        'processing'     => 'Sedang Diproses',
        'needs_revision' => 'Perlu Perbaikan',
        'approved'       => 'Disetujui',
        'completed'      => 'Selesai — Siap Diambil',
        'rejected'       => 'Ditolak',
    ];

    /** Warna badge status untuk tampilan email. */
    private const STATUS_COLORS = [
        'submitted'      => '#3b82f6', // biru
        'verified'       => '#8b5cf6', // ungu
        'processing'     => '#f59e0b', // kuning
        'needs_revision' => '#ef4444', // merah
        'approved'       => '#10b981', // hijau
        'completed'      => '#059669', // hijau tua
        'rejected'       => '#dc2626', // merah tua
    ];

    public function __construct(
        public readonly LetterRequest $letterRequest,
        public readonly string $newStatus,
        public readonly ?string $note = null,
    ) {}

    /** Channel yang digunakan: hanya email. */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $status = $this->newStatus;
        $label  = self::STATUS_LABELS[$status] ?? ucfirst($status);
        $color  = self::STATUS_COLORS[$status] ?? '#6b7280';
        $lr     = $this->letterRequest;

        $mail = (new MailMessage)
            ->subject('Update Permohonan Surat — ' . $lr->request_number)
            ->greeting('Yth. ' . $lr->applicant_name . ',')
            ->line($status === 'submitted'
                ? 'Permohonan surat Anda telah kami terima dan akan segera diproses oleh petugas Desa Penambangan.'
                : 'Status permohonan surat Anda telah diperbarui oleh petugas Desa Penambangan.')
            ->line('**Nomor Permohonan:** ' . $lr->request_number)
            ->line('**Jenis Surat:** ' . ($lr->letterType?->name ?? '-'))
            ->line('**Status Terbaru:** ' . $label);

        // Tampilkan catatan petugas bila ada (misal: alasan perlu perbaikan / penolakan)
        if ($this->note) {
            $mail->line('**Catatan Petugas:** ' . $this->note);
        }

        // Pesan kontekstual sesuai status
        match ($status) {
            'completed' => $mail->line('Surat Anda sudah selesai dan dapat diambil di Kantor Desa Penambangan pada jam kerja.'),
            'needs_revision' => $mail->line('Mohon segera melengkapi dokumen/data yang diperlukan sesuai catatan petugas di atas.'),
            'rejected' => $mail->line('Apabila ada pertanyaan mengenai penolakan ini, silakan datang langsung ke Kantor Desa atau hubungi kami.'),
            'approved' => $mail->line('Surat Anda sedang disiapkan dan akan segera selesai.'),
            default => null,
        };

        // Pemilik akun warga: buka lewat Akun Saya (tanpa nomor HP di URL). Selain itu: cek status publik.
        $statusUrl = ($notifiable instanceof \App\Models\User && $notifiable->isWarga() && $lr->user_id === $notifiable->id)
            ? route('warga.surat.show', $lr)
            : route('public.layanan.status', ['nomor' => $lr->request_number, 'hp' => $lr->phone_number]);

        $mail
            ->action('Cek Status Permohonan', $statusUrl)
            ->line('Terima kasih telah menggunakan layanan online Desa Penambangan.')
            ->salutation('Salam, Perangkat Desa Penambangan');

        return $mail;
    }
}
