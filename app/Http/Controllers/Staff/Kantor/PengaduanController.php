<?php

namespace App\Http\Controllers\Staff\Kantor;

use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Notifications\ComplaintResponded;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Manajemen pengaduan (staff): terima, tanggapi, ubah status, unduh lampiran (audit).
 * Setiap tanggapan juga dikirim ke email pemilik akun warga (bila pengaduan tertaut ke akun
 * dan emailnya terverifikasi). Identitas pelapor anonim tidak pernah ditampilkan di sini.
 */
class PengaduanController extends Controller
{
    public function index(Request $request)
    {
        $term = is_string($request->query('q')) ? trim($request->query('q')) : '';

        return view('staff.kantor.pengaduan.index', [
            'complaints' => Complaint::query()
                // status=unresolved -> belum selesai (open + in_progress)
                ->when(is_string($request->query('status')) && $request->query('status') !== '', fn ($q) => $request->query('status') === 'unresolved'
                    ? $q->whereIn('status', ['open', 'in_progress'])
                    : $q->where('status', $request->query('status')))
                ->when(is_string($request->query('category')) && $request->query('category') !== '', fn ($q) => $q->where('category', $request->query('category')))
                ->when($term !== '', function ($q) use ($term) {
                    $like = '%'.mb_strtolower($term).'%';
                    $q->where(fn ($w) => $w->whereRaw('LOWER(subject) LIKE ?', [$like])->orWhereRaw('LOWER(complaint_number) LIKE ?', [$like]));
                })
                ->latest('submitted_at')->paginate(12)->withQueryString(),
            'stats' => [
                'open' => Complaint::where('status', 'open')->count(),
                'in_progress' => Complaint::where('status', 'in_progress')->count(),
                'resolved' => Complaint::where('status', 'resolved')->count(),
                'high_priority' => Complaint::where('priority', 'high')->whereNotIn('status', ['resolved', 'closed'])->count(),
            ],
            'categories' => ComplaintController::CATEGORIES,
        ]);
    }

    public function show(Complaint $complaint)
    {
        AuditLogger::log('view_sensitive', 'pengaduan', $complaint, 'Lihat pengaduan '.$complaint->complaint_number);

        return view('staff.kantor.pengaduan.show', [
            'complaint' => $complaint->load('responses.user', 'reporter'),
            'categories' => ComplaintController::CATEGORIES,
        ]);
    }

    public function respond(Request $request, Complaint $complaint)
    {
        $validated = $request->validate([
            'response' => ['required', 'string', 'max:1000'],
            'status' => ['nullable', 'in:open,in_progress,resolved,closed'],
            'priority' => ['nullable', 'in:low,medium,high'],
        ]);

        $complaint->responses()->create([
            'user_id' => Auth::id(),
            'response' => $validated['response'],
        ]);

        $changes = array_filter([
            'status' => $validated['status'] ?? null,
            'priority' => $validated['priority'] ?? null,
        ]);

        if (($validated['status'] ?? null) === 'resolved') {
            $changes['resolved_at'] = now();
        }

        if ($changes) {
            $complaint->update($changes);
        }

        AuditLogger::log('update', 'pengaduan', $complaint, 'Tanggapan untuk '.$complaint->complaint_number, ['status' => $complaint->status]);

        $emailed = $this->notifyReporter($complaint, $validated['response'], $validated['status'] ?? null);

        $message = 'Tanggapan terkirim'.(! empty($validated['status']) ? ' dan status diperbarui.' : '.');
        // Untuk pengaduan anonim, jangan menyiratkan ada/tidaknya akun di balik pelapor.
        if ($emailed && ! $complaint->is_anonymous) {
            $message .= ' Pemberitahuan juga dikirim ke email pelapor.';
        }

        return back()->with('success', $message);
    }

    /**
     * Kirim tanggapan ke pemilik akun (email + notifikasi di Akun Saya).
     * Kegagalan SMTP TIDAK boleh menggagalkan penyimpanan tanggapan.
     */
    private function notifyReporter(Complaint $complaint, string $responseText, ?string $status): bool
    {
        $reporter = $complaint->reporter;

        if (! $reporter || ! $reporter->canReceiveEmail()) {
            return false;
        }

        try {
            $reporter->notify(new ComplaintResponded($complaint, $responseText, $status));

            return true;
        } catch (\Throwable $e) {
            Log::warning('Gagal kirim notifikasi tanggapan pengaduan: '.$e->getMessage(), ['complaint_id' => $complaint->id]);

            return false;
        }
    }

    public function attachment(Complaint $complaint)
    {
        $disk = Storage::disk('local');
        abort_unless($complaint->attachment && $disk->exists($complaint->attachment), 404, 'Lampiran tidak ditemukan.');

        AuditLogger::log('view_sensitive', 'pengaduan', $complaint, 'Lampiran pengaduan '.$complaint->complaint_number);

        return $disk->response($complaint->attachment, basename($complaint->attachment), [], 'inline');
    }
}
