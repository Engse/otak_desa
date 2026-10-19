<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\LetterRequest;
use App\Models\LetterRequestAttachment;
use App\Models\ResidentArchive;
use App\Models\ServiceNotification;
use App\Notifications\ServiceStatusUpdated;
use App\Services\AuditLogger;
use App\Services\ServiceSla;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * Pelayanan Masyarakat (staff): daftar, detail, ubah status (Diajukan ->
 * Diverifikasi -> Diproses -> Perlu Perbaikan -> Disetujui -> Selesai / Ditolak),
 * log riwayat, notifikasi ke pemohon (email nyata via SMTP + record ServiceNotification),
 * arsip otomatis saat completed, dan unduh lampiran dengan audit.
 */
class PelayananController extends Controller
{
    public const STATUSES = ['submitted', 'verified', 'processing', 'needs_revision', 'approved', 'completed', 'rejected'];

    public function index(Request $request)
    {
        $term = is_string($request->query('q')) ? trim($request->query('q')) : '';

        return view('staff.pelayanan.index', [
            'letterRequests' => LetterRequest::with('letterType')
                // status=open -> semua yang belum selesai; sla=overdue -> melewati batas layanan (ServiceSla)
                ->when(is_string($request->query('status')) && $request->query('status') !== '', fn ($q) => $request->query('status') === 'open'
                    ? $q->whereIn('status', ServiceSla::OPEN)
                    : $q->where('status', $request->query('status')))
                ->when($request->query('sla') === 'overdue', fn ($q) => $q->whereIn('id', app(ServiceSla::class)->overdueIds()))
                ->when($term !== '', function ($q) use ($term) {
                    $like = '%'.mb_strtolower($term).'%';
                    $q->where(fn ($w) => $w->whereRaw('LOWER(applicant_name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(request_number) LIKE ?', [$like])
                        ->orWhere('nik', 'like', $like));
                })
                ->latest('submitted_at')->paginate(12)->withQueryString(),
            'stats' => [
                'submitted'      => LetterRequest::where('status', 'submitted')->count(),
                'processing'     => LetterRequest::whereIn('status', ['processing', 'verified', 'approved'])->count(),
                'needs_revision' => LetterRequest::where('status', 'needs_revision')->count(),
                'completed'      => LetterRequest::where('status', 'completed')->count(),
                'rejected'       => LetterRequest::where('status', 'rejected')->count(),
            ],
            'statuses' => self::STATUSES,
        ]);
    }

    public function show(LetterRequest $letterRequest)
    {
        AuditLogger::log('view_sensitive', 'pelayanan', $letterRequest, 'Lihat permohonan '.$letterRequest->request_number.' (memuat NIK pemohon)');

        return view('staff.pelayanan.show', [
            'letterRequest' => $letterRequest->load('letterType', 'attachments', 'logs.changedByUser'),
            'statuses'      => self::STATUSES,
        ]);
    }

    public function updateStatus(Request $request, LetterRequest $letterRequest)
    {
        $validated = $request->validate([
            'status'           => 'required|in:'.implode(',', self::STATUSES),
            'note'             => 'nullable|string|max:500|required_if:status,needs_revision',
            'rejection_reason' => 'nullable|string|max:500|required_if:status,rejected',
        ], [
            'note.required_if'             => 'Jelaskan bagian yang perlu diperbaiki pemohon.',
            'rejection_reason.required_if' => 'Alasan penolakan wajib diisi.',
        ]);

        $status = $validated['status'];
        $note   = $validated['note'] ?? null;

        $letterRequest->update([
            'status'           => $status,
            'rejection_reason' => $status === 'rejected' ? $validated['rejection_reason'] : null,
            'processed_by'     => Auth::id(),
            'processed_at'     => in_array($status, ['verified', 'processing', 'approved'], true) ? now() : $letterRequest->processed_at,
            'completed_at'     => $status === 'completed' ? now() : $letterRequest->completed_at,
        ]);

        $letterRequest->logs()->create([
            'status'     => $status,
            'note'       => $note ?? ($status === 'rejected' ? ($validated['rejection_reason'] ?? 'Permohonan ditolak.') : 'Status diperbarui oleh petugas.'),
            'changed_by' => Auth::id(),
        ]);

        // ── Arsip Otomatis saat Selesai ──────────────────────────────────────────────
        // Saat status menjadi "completed", seluruh lampiran pemohon (KTP, KK, dll.)
        // otomatis diarsipkan ke tabel resident_archives agar mudah ditemukan kembali.
        // Petugas tetap bisa menambah/ubah/hapus arsip secara manual melalui menu Arsip.
        if ($status === 'completed') {
            $this->autoArchiveAttachments($letterRequest);
        }

        // ── Notifikasi ke Pemohon ────────────────────────────────────────────────────
        $messages = [
            'verified'       => 'Berkas Anda telah diverifikasi.',
            'processing'     => 'Permohonan surat Anda sedang diproses.',
            'needs_revision' => 'Permohonan perlu diperbaiki: '.($note ?? '-'),
            'approved'       => 'Permohonan Anda disetujui. Surat sedang disiapkan.',
            'completed'      => 'Surat Anda sudah selesai dan siap diambil di kantor desa.',
            'rejected'       => 'Permohonan surat ditolak: '.($validated['rejection_reason'] ?? '-'),
        ];

        if (isset($messages[$status])) {
            // Simpan record notifikasi (untuk riwayat + in-app)
            ServiceNotification::create([
                'letter_request_id' => $letterRequest->id,
                'user_id'           => $letterRequest->user_id,
                'recipient_contact' => $letterRequest->phone_number,
                'title'             => 'Update Permohonan '.$letterRequest->request_number,
                'message'           => $messages[$status],
                'channel'           => 'app',
                'sent_at'           => now(),
            ]);

            // Kirim email nyata ke pemohon (membutuhkan MAIL_MAILER dikonfigurasi di .env)
            $this->sendEmailNotification($letterRequest, $status, $note ?? ($validated['rejection_reason'] ?? null));
        }

        AuditLogger::log('update', 'pelayanan', $letterRequest, 'Status '.$letterRequest->request_number.' menjadi '.$status);

        return back()->with('success', 'Status permohonan diperbarui dan notifikasi dikirim ke pemohon.');
    }

    /** Lampiran (KTP/KK) bersifat sensitif: hanya lewat otorisasi + audit. */
    public function attachment(LetterRequestAttachment $attachment)
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($attachment->file_path), 404, 'Lampiran tidak ditemukan.');

        AuditLogger::log('view_sensitive', 'pelayanan', $attachment, 'Lampiran '.$attachment->document_name.' pada permohonan #'.$attachment->letter_request_id);

        return $disk->response($attachment->file_path, $attachment->document_name.'.'.($attachment->file_type ?: 'bin'), [], 'inline');
    }

    /**
     * Arsip otomatis: saat pelayanan selesai, seluruh lampiran diarsipkan ke
     * resident_archives. Data arsip bisa diedit/dihapus/ditambah manual oleh petugas
     * melalui menu Arsip Masyarakat.
     */
    private function autoArchiveAttachments(LetterRequest $letterRequest): void
    {
        $letterRequest->load('attachments', 'letterType');
        $staffId = Auth::id();

        foreach ($letterRequest->attachments as $attachment) {
            // Hindari duplikasi: lewati jika sudah pernah diarsipkan dari request ini
            $alreadyArchived = ResidentArchive::where('letter_request_id', $letterRequest->id)
                ->where('file_path', $attachment->file_path)
                ->exists();

            if ($alreadyArchived) {
                continue;
            }

            // Hitung ukuran file (KB)
            $fileSizeKb = null;
            try {
                $size = Storage::disk('local')->size($attachment->file_path);
                $fileSizeKb = (int) ceil($size / 1024);
            } catch (\Throwable) {
                // File mungkin tidak ada di storage — tetap buat record arsip
            }

            ResidentArchive::create([
                'letter_request_id' => $letterRequest->id,
                'letter_type_id'    => $letterRequest->letter_type_id,
                'nik'               => $letterRequest->nik,
                'resident_name'     => $letterRequest->applicant_name,
                'user_id'           => $letterRequest->user_id,
                'document_name'     => $attachment->document_name,
                'file_path'         => $attachment->file_path,
                'file_type'         => $attachment->file_type,
                'file_size_kb'      => $fileSizeKb,
                'description'       => 'Diarsipkan otomatis dari permohonan '.$letterRequest->request_number
                    .' ('.$letterRequest->letterType?->name.')',
                'archived_by'  => $staffId,
                'archived_at'  => now(),
            ]);
        }

        AuditLogger::log('archive', 'arsip', $letterRequest, 'Auto-archive lampiran permohonan '.$letterRequest->request_number.' ('.$letterRequest->attachments->count().' berkas)');
    }

    /**
     * Kirim email notifikasi ke pemohon.
     * Jika email tidak ada (warga tanpa akun) atau MAIL_MAILER=log, tidak ada error.
     */
    private function sendEmailNotification(LetterRequest $letterRequest, string $status, ?string $note): void
    {
        // Cari email: dari akun pemohon (jika ada) atau tidak kirim
        $recipientEmail = $letterRequest->applicant?->email ?? null;

        if (! $recipientEmail) {
            // Warga tanpa akun tidak punya email terdaftar — tidak bisa kirim
            return;
        }

        try {
            Notification::route('mail', $recipientEmail)
                ->notify(new ServiceStatusUpdated($letterRequest, $status, $note));
        } catch (\Throwable $e) {
            // Kegagalan pengiriman email TIDAK boleh menggagalkan update status
            Log::warning('Gagal kirim email notifikasi pelayanan: '.$e->getMessage(), [
                'letter_request_id' => $letterRequest->id,
                'status'            => $status,
                'email'             => $recipientEmail,
            ]);
        }
    }
}
