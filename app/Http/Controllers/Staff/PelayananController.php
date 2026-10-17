<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\LetterRequest;
use App\Models\LetterRequestAttachment;
use App\Models\ServiceNotification;
use App\Services\AuditLogger;
use App\Services\ServiceSla;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Pelayanan Masyarakat (staff): daftar, detail, ubah status (Diajukan ->
 * Diverifikasi -> Diproses -> Perlu Perbaikan -> Disetujui -> Selesai / Ditolak),
 * log riwayat, notifikasi ke pemohon, dan unduh lampiran dengan audit.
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
                'submitted' => LetterRequest::where('status', 'submitted')->count(),
                'processing' => LetterRequest::whereIn('status', ['processing', 'verified', 'approved'])->count(),
                'needs_revision' => LetterRequest::where('status', 'needs_revision')->count(),
                'completed' => LetterRequest::where('status', 'completed')->count(),
                'rejected' => LetterRequest::where('status', 'rejected')->count(),
            ],
            'statuses' => self::STATUSES,
        ]);
    }

    public function show(LetterRequest $letterRequest)
    {
        AuditLogger::log('view_sensitive', 'pelayanan', $letterRequest, 'Lihat permohonan '.$letterRequest->request_number.' (memuat NIK pemohon)');

        return view('staff.pelayanan.show', [
            'letterRequest' => $letterRequest->load('letterType', 'attachments', 'logs.changedByUser'),
            'statuses' => self::STATUSES,
        ]);
    }

    public function updateStatus(Request $request, LetterRequest $letterRequest)
    {
        $validated = $request->validate([
            'status' => 'required|in:'.implode(',', self::STATUSES),
            'note' => 'nullable|string|max:500|required_if:status,needs_revision',
            'rejection_reason' => 'nullable|string|max:500|required_if:status,rejected',
        ], [
            'note.required_if' => 'Jelaskan bagian yang perlu diperbaiki pemohon.',
            'rejection_reason.required_if' => 'Alasan penolakan wajib diisi.',
        ]);

        $status = $validated['status'];

        $letterRequest->update([
            'status' => $status,
            'rejection_reason' => $status === 'rejected' ? $validated['rejection_reason'] : null,
            'processed_by' => Auth::id(),
            'processed_at' => in_array($status, ['verified', 'processing', 'approved'], true) ? now() : $letterRequest->processed_at,
            'completed_at' => $status === 'completed' ? now() : $letterRequest->completed_at,
        ]);

        $letterRequest->logs()->create([
            'status' => $status,
            'note' => $validated['note'] ?? 'Status diperbarui oleh petugas.',
            'changed_by' => Auth::id(),
        ]);

        $messages = [
            'verified' => 'Berkas Anda telah diverifikasi.',
            'processing' => 'Permohonan surat Anda sedang diproses.',
            'needs_revision' => 'Permohonan perlu diperbaiki: '.($validated['note'] ?? '-'),
            'approved' => 'Permohonan Anda disetujui. Surat sedang disiapkan.',
            'completed' => 'Surat Anda sudah selesai dan siap diambil di kantor desa.',
            'rejected' => 'Permohonan surat ditolak: '.($validated['rejection_reason'] ?? '-'),
        ];

        if (isset($messages[$status])) {
            ServiceNotification::create([
                'letter_request_id' => $letterRequest->id,
                'user_id' => $letterRequest->user_id,
                'recipient_contact' => $letterRequest->phone_number,
                'title' => 'Update Permohonan '.$letterRequest->request_number,
                'message' => $messages[$status],
                'channel' => 'app',
                'sent_at' => now(),
            ]);
        }

        AuditLogger::log('update', 'pelayanan', $letterRequest, 'Status '.$letterRequest->request_number.' menjadi '.$status);

        return back()->with('success', 'Status permohonan diperbarui dan notifikasi dicatat untuk pemohon.');
    }

    /** Lampiran (KTP/KK) bersifat sensitif: hanya lewat otorisasi + audit. */
    public function attachment(LetterRequestAttachment $attachment)
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($attachment->file_path), 404, 'Lampiran tidak ditemukan.');

        AuditLogger::log('view_sensitive', 'pelayanan', $attachment, 'Lampiran '.$attachment->document_name.' pada permohonan #'.$attachment->letter_request_id);

        return $disk->response($attachment->file_path, $attachment->document_name.'.'.($attachment->file_type ?: 'bin'), [], 'inline');
    }
}
