<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\FamilyRequest;
use App\Models\AuditLog;
use App\Models\Family;
use App\Models\Resident;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Manajemen keluarga (KK DEMO): daftar, detail + anggota, tambah, ubah. */
class FamilyController extends Controller
{
    private const FILTER_KEYS = ['q', 'dusun', 'rw', 'rt'];

    private const SORTABLE = ['demo_id', 'head_name', 'dusun', 'rt', 'members_count', 'updated_at'];

    public function index(Request $request)
    {
        $filters = $request->only(self::FILTER_KEYS);
        $sort = is_string($request->query('sort')) && in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'demo_id';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $families = Family::query()
            ->withCount(['residents as members_count' => fn ($q) => $q->where('is_active', true)])
            ->filter($filters)
            ->orderBy($sort, $dir)->orderBy('families.id')
            ->paginate(15)->withQueryString();

        return view('staff.database.keluarga.index', [
            'families' => $families,
            'filters' => $filters,
            'sort' => $sort,
            'dir' => $dir,
            'dusunOptions' => Family::whereNotNull('dusun')->distinct()->orderBy('dusun')->pluck('dusun'),
            'rwOptions' => Family::distinct()->orderBy('rw')->pluck('rw'),
            'rtOptions' => Family::distinct()->orderBy('rt')->pluck('rt'),
        ]);
    }

    public function create()
    {
        return view('staff.database.keluarga.form', ['family' => new Family(), 'canSensitive' => true]);
    }

    public function store(FamilyRequest $request): RedirectResponse
    {
        $family = DB::transaction(function () use ($request) {
            $family = Family::create($request->validated());
            $family->update(['demo_id' => Family::demoIdFor($family->id)]);

            return $family;
        });

        AuditLogger::log('create', 'penduduk', $family, 'Menambah keluarga '.$family->demo_id, ['head_name' => $family->head_name]);

        return redirect()->route('staff.database.keluarga.show', $family)
            ->with('success', 'Keluarga '.$family->demo_id.' ditambahkan. Lanjutkan dengan menambahkan kepala keluarga.');
    }

    public function show(Request $request, Family $family)
    {
        return view('staff.database.keluarga.show', [
            'family' => $family,
            'canSensitive' => (bool) $request->user()?->hasPermission('resident.sensitive'),
            'members' => $family->residents()->orderByRaw("CASE WHEN family_relation = 'Kepala Keluarga' THEN 0 ELSE 1 END")->orderBy('id')->get(),
            'history' => AuditLog::where('record_type', 'Family')->where('record_id', (string) $family->id)->latest('created_at')->limit(30)->get(),
        ]);
    }

    public function edit(Request $request, Family $family)
    {
        return view('staff.database.keluarga.form', [
            'family' => $family,
            'canSensitive' => (bool) $request->user()?->hasPermission('resident.sensitive'),
        ]);
    }

    /**
     * Nama kepala keluarga TIDAK diubah di sini: identitas diubah lewat data penduduknya, lalu disinkronkan.
     * Bila wilayah KK berubah, wilayah seluruh anggotanya ikut diperbarui dalam SATU transaksi.
     */
    public function update(FamilyRequest $request, Family $family): RedirectResponse
    {
        $data = $request->safe()->except(['head_name']);
        $regionChanged = $family->rt !== $data['rt'] || $family->rw !== $data['rw'] || $family->dusun !== $data['dusun'];

        $before = $family->only(['rt', 'rw', 'dusun', 'address']);

        DB::transaction(function () use ($family, $data, $regionChanged) {
            $family->update($data);

            if ($regionChanged) {
                Resident::where('family_id', $family->id)->update([
                    'rt' => $family->rt, 'rw' => $family->rw, 'dusun' => $family->dusun, 'updated_at' => now(),
                ]);
            }
        });

        $after = $family->only(['rt', 'rw', 'dusun', 'address']);
        $changes = [];
        foreach ($after as $key => $value) {
            if ((string) $before[$key] !== (string) $value) {
                $changes[$key] = ['dari' => $before[$key], 'menjadi' => $value];
            }
        }

        AuditLogger::log('update', 'penduduk', $family, 'Mengubah keluarga '.$family->demo_id, [
            'changes' => $changes,
            'members_region_updated' => $regionChanged,
        ]);

        return redirect()->route('staff.database.keluarga.show', $family)
            ->with('success', 'Data keluarga diperbarui'.($regionChanged ? ' (wilayah anggota ikut disesuaikan).' : '.'));
    }
}
