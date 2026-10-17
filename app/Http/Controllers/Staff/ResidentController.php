<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResidentRequest;
use App\Models\AuditLog;
use App\Models\Family;
use App\Models\LetterRequest;
use App\Models\Resident;
use App\Models\ResidentArchive;
use App\Services\AuditLogger;
use App\Support\Csv;
use App\Support\ResidentOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CRUD & pencarian penduduk (Database Desa). Pencarian/filter/urutan/halaman dijalankan di DATABASE
 * (Resident::filter/sortBy), bukan menyaring baris di browser. Penghapusan permanen sengaja TIDAK
 * disediakan: penduduk diarsipkan (is_active=false) dan dapat dipulihkan.
 */
class ResidentController extends Controller
{
    private const FILTER_KEYS = ['q', 'dusun', 'rw', 'rt', 'gender', 'age_group', 'data_status', 'quality', 'status', 'updated_from', 'updated_to', 'family_id'];

    private const EXPORT_HEADER = [
        'ID Penduduk', 'Nama', 'Jenis Kelamin', 'Tanggal Lahir', 'Umur', 'Agama', 'Pendidikan', 'Pekerjaan',
        'Status Perkawinan', 'Hubungan Keluarga', 'ID Keluarga', 'Dusun', 'RW', 'RT', 'Status Data', 'Status', 'Diperbarui',
    ];

    public function index(Request $request)
    {
        $filters = $this->filters($request);
        [$sort, $dir] = $this->sorting($request);

        $residents = Resident::query()
            ->with('family:id,demo_id,head_name')
            ->filter($filters)
            ->sortBy($sort, $dir)
            ->paginate(15)
            ->withQueryString();

        return view('staff.database.penduduk.index', [
            'residents' => $residents,
            'filters' => $filters,
            'sort' => $sort ?? 'name',
            'dir' => $dir === 'desc' ? 'desc' : 'asc',
            'dusunOptions' => Resident::whereNotNull('dusun')->distinct()->orderBy('dusun')->pluck('dusun'),
            'rwOptions' => Resident::distinct()->orderBy('rw')->pluck('rw'),
            'rtOptions' => Resident::distinct()->orderBy('rt')->pluck('rt'),
            'activeFilters' => count(array_filter($filters, fn ($v) => is_string($v) && $v !== '' && $v !== 'active')),
        ]);
    }

    public function create(Request $request)
    {
        $familyId = $request->query('family_id');
        $family = is_string($familyId) && ctype_digit($familyId) ? Family::find((int) $familyId) : null;
        $relation = $request->query('relation');

        return view('staff.database.penduduk.form', [
            'resident' => new Resident([
                'family_id' => $family?->id,
                'rt' => $family?->rt,
                'rw' => $family?->rw,
                'dusun' => $family?->dusun,
                'family_relation' => is_string($relation) && in_array($relation, ResidentOptions::RELATIONS, true) ? $relation : null,
            ]),
            'families' => $this->familyOptions(),
            'canSensitive' => true,
        ]);
    }

    public function store(ResidentRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['confirm_duplicate']);

        $resident = DB::transaction(function () use ($data) {
            $resident = Resident::create($data + ['is_active' => true, 'data_status' => 'needs_verification']);
            $resident->update(['demo_id' => Resident::demoIdFor($resident->id)]);
            $this->syncFamilyHead($resident);

            return $resident;
        });

        AuditLogger::log('create', 'penduduk', $resident, 'Menambah penduduk '.$resident->demo_id, [
            'name' => $resident->name,
            'family_id' => $resident->family_id,
        ]);

        return redirect()->route('staff.database.penduduk.show', $resident)
            ->with('success', 'Penduduk '.$resident->demo_id.' berhasil ditambahkan. Status data: perlu verifikasi.');
    }

    public function show(Request $request, Resident $resident)
    {
        $canSensitive = (bool) $request->user()?->hasPermission('resident.sensitive');
        $resident->load('family', 'verifier');

        if ($canSensitive) {
            AuditLogger::log('view_sensitive', 'penduduk', $resident, 'Membuka detail penduduk '.$resident->demo_id.' (NIK utuh ditampilkan)');
        }

        return view('staff.database.penduduk.show', [
            'resident' => $resident,
            'canSensitive' => $canSensitive,
            'familyMembers' => $resident->family?->residents()->active()->orderBy('id')->get() ?? collect(),
            'history' => AuditLog::where('record_type', 'Resident')->where('record_id', (string) $resident->id)->latest('created_at')->limit(50)->get(),
            'services' => LetterRequest::with('letterType')->where('nik', $resident->nik)->latest('submitted_at')->limit(20)->get(),
            'archiveCount' => ResidentArchive::where('nik', $resident->nik)->count(),
        ]);
    }

    public function edit(Request $request, Resident $resident)
    {
        return view('staff.database.penduduk.form', [
            'resident' => $resident,
            'families' => $this->familyOptions(),
            'canSensitive' => (bool) $request->user()?->hasPermission('resident.sensitive'),
        ]);
    }

    public function update(ResidentRequest $request, Resident $resident): RedirectResponse
    {
        $data = $request->safe()->except(['confirm_duplicate']);

        $changes = [];
        foreach ($data as $key => $value) {
            $old = $this->normalize($key, $resident->getRawOriginal($key));
            $new = $this->normalize($key, $value);
            if ($old !== $new) {
                $changes[$key] = $key === 'nik'
                    ? ['dari' => ResidentOptions::mask($old), 'menjadi' => ResidentOptions::mask($new)]
                    : ['dari' => $old, 'menjadi' => $new];
            }
        }

        if (! $changes) {
            return redirect()->route('staff.database.penduduk.show', $resident)->with('info', 'Tidak ada perubahan yang disimpan.');
        }

        DB::transaction(function () use ($resident, $data) {
            // Data yang berubah perlu ditinjau ulang: verifikasi sebelumnya tidak lagi berlaku.
            $resident->update($data + ['data_status' => 'needs_verification', 'verified_at' => null, 'verified_by' => null]);
            $this->syncFamilyHead($resident);
        });

        AuditLogger::log('update', 'penduduk', $resident, 'Mengubah penduduk '.$resident->demo_id, ['changes' => $changes]);

        return redirect()->route('staff.database.penduduk.show', $resident)
            ->with('success', 'Data penduduk diperbarui ('.count($changes).' field). Status data kembali ke "perlu verifikasi".');
    }

    public function verify(Request $request, Resident $resident): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:verified,needs_verification']]);

        $resident->update($data['status'] === 'verified'
            ? ['data_status' => 'verified', 'verified_at' => now(), 'verified_by' => $request->user()->id]
            : ['data_status' => 'needs_verification', 'verified_at' => null, 'verified_by' => null]);

        AuditLogger::log('verify', 'penduduk', $resident, ($data['status'] === 'verified' ? 'Memverifikasi ' : 'Membatalkan verifikasi ').$resident->demo_id, ['status' => $data['status']]);

        return back()->with('success', $data['status'] === 'verified' ? 'Data ditandai terverifikasi.' : 'Verifikasi dibatalkan.');
    }

    public function archive(Request $request, Resident $resident): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);

        if (! $resident->is_active) {
            return back()->with('info', 'Penduduk ini sudah diarsipkan.');
        }

        $resident->update(['is_active' => false, 'archived_at' => now(), 'archive_reason' => $data['reason'] ?? null]);

        AuditLogger::log('archive', 'penduduk', $resident, 'Mengarsipkan penduduk '.$resident->demo_id, ['reason' => $data['reason'] ?? null]);

        return redirect()->route('staff.database.penduduk.index')
            ->with('success', 'Penduduk '.$resident->demo_id.' diarsipkan. Data tetap tersimpan dan dapat dipulihkan.');
    }

    public function restore(Resident $resident): RedirectResponse
    {
        if ($resident->is_active) {
            return back()->with('info', 'Penduduk ini sudah aktif.');
        }

        $resident->update(['is_active' => true, 'archived_at' => null, 'archive_reason' => null]);

        AuditLogger::log('restore', 'penduduk', $resident, 'Memulihkan penduduk '.$resident->demo_id);

        return redirect()->route('staff.database.penduduk.show', $resident)->with('success', 'Penduduk dipulihkan dari arsip.');
    }

    /**
     * Ekspor CSV hasil filter yang sedang aktif. TIDAK pernah menyertakan NIK/No. KK. Dicatat di audit log.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        [$sort, $dir] = $this->sorting($request);

        // Hitung SEBELUM urutan dipasang: COUNT + ORDER BY ditolak PostgreSQL.
        $base = Resident::query()->filter($filters);
        $rows = (clone $base)->count();
        $query = $base->with('family:id,demo_id')->sortBy($sort, $dir);

        AuditLogger::log('export', 'penduduk', 'residents', 'Ekspor data penduduk ('.$rows.' baris)', [
            'filters' => array_filter($filters, fn ($v) => is_string($v) && $v !== ''),
            'rows' => $rows,
        ]);

        $filename = 'penduduk-demo-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, self::EXPORT_HEADER, ',', '"', '\\');

            $query->chunk(500, function ($chunk) use ($out) {
                foreach ($chunk as $r) {
                    fputcsv($out, Csv::row([
                        $r->demo_id, $r->name, $r->gender, $r->birth_date?->toDateString(), $r->age, $r->religion,
                        $r->education, $r->occupation, $r->marital_status, $r->family_relation, $r->family?->demo_id,
                        $r->dusun, $r->rw, $r->rt,
                        ResidentOptions::DATA_STATUSES[$r->data_status] ?? $r->data_status,
                        $r->is_active ? 'Aktif' : 'Diarsipkan',
                        $r->updated_at?->format('Y-m-d H:i'),
                    ]), ',', '"', '\\');
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array<string, mixed> */
    private function filters(Request $request): array
    {
        return $request->only(self::FILTER_KEYS);
    }

    /** @return array{0: ?string, 1: ?string} */
    private function sorting(Request $request): array
    {
        $sort = $request->query('sort');
        $dir = $request->query('dir');

        return [is_string($sort) ? $sort : null, is_string($dir) ? $dir : null];
    }

    private function familyOptions()
    {
        return Family::orderBy('demo_id')->get(['id', 'demo_id', 'head_name', 'rt', 'rw', 'dusun']);
    }

    /** Bila penduduk ditetapkan sebagai kepala keluarga, nama kepala pada KK disamakan (dalam transaksi pemanggil). */
    private function syncFamilyHead(Resident $resident): void
    {
        if ($resident->family_id && $resident->family_relation === 'Kepala Keluarga') {
            Family::whereKey($resident->family_id)->update(['head_name' => $resident->name]);
        }
    }

    private function normalize(string $key, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        $text = (string) $value;

        return $key === 'birth_date' ? substr($text, 0, 10) : $text;
    }
}
