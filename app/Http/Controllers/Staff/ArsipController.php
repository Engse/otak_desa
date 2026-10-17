<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ArchiveAccessLog;
use App\Models\LetterType;
use App\Models\ResidentArchive;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Modul 3: Arsip Masyarakat. Audit Fase 1 menemukan akses arsip TIDAK
 * pernah tercatat ke ArchiveAccessLog walau tabelnya sudah ada sejak awal
 * (master prompt bagian M & W eksplisit mewajibkan audit trail ini demi
 * privasi data warga). Sekarang setiap view & download benar-benar dicatat.
 */
class ArsipController extends Controller
{
    public function index(Request $request)
    {
        $residents = ResidentArchive::selectRaw('nik, resident_name, count(*) as documents_count, max(archived_at) as last_archived_at')
            ->groupBy('nik', 'resident_name')
            ->when(trim((string) $request->q) !== '', fn ($q) => $q->where(fn ($w) => $w->whereRaw('LOWER(resident_name) LIKE ?', ['%'.mb_strtolower(trim((string) $request->q)).'%'])->orWhere('nik', 'like', '%'.trim((string) $request->q).'%')))
            ->orderByDesc('last_archived_at')
            ->paginate(10);

        return view('staff.arsip.index', ['residents' => $residents, 'letterTypes' => LetterType::all()]);
    }

    public function show(string $nik)
    {
        $archives = ResidentArchive::where('nik', $nik)->with('letterType', 'archivedBy')->latest('archived_at')->get();

        // Audit trail wajib: setiap kali arsip seorang warga dibuka staff.
        if ($archives->isNotEmpty()) {
            ArchiveAccessLog::create([
                'resident_archive_id' => $archives->first()->id,
                'user_id' => Auth::id(),
                'action' => 'view',
                'ip_address' => request()->ip(),
                'accessed_at' => now(),
            ]);
        }

        \App\Services\AuditLogger::log('view_sensitive', 'arsip', 'arsip-warga', 'Membuka arsip warga NIK '.substr($nik, 0, 4).'********'.substr($nik, -4));

        return view('staff.arsip.show', [
            'nik' => $nik,
            'residentName' => $archives->first()->resident_name ?? null,
            'archives' => $archives,
        ]);
    }

    public function download(ResidentArchive $archive)
    {
        ArchiveAccessLog::create([
            'resident_archive_id' => $archive->id,
            'user_id' => Auth::id(),
            'action' => 'download',
            'ip_address' => request()->ip(),
            'accessed_at' => now(),
        ]);

        \App\Services\AuditLogger::log('download', 'arsip', $archive, 'Unduh arsip: '.$archive->document_name);

        if (! Storage::disk('local')->exists($archive->file_path)) {
            return back()->with('error', 'File arsip tidak ditemukan di penyimpanan.');
        }

        return Storage::disk('local')->download($archive->file_path, $archive->document_name);
    }
}
