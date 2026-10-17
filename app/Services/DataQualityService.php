<?php

namespace App\Services;

use App\Models\Family;
use App\Models\Resident;
use Illuminate\Support\Collection;

/**
 * Pemeriksaan kualitas data Database Desa. SEMUA angka dihitung dari database (bukan angka tetap
 * di tampilan). Aturan kelengkapan: lihat ResidentOptions::REQUIRED_FIELDS.
 *
 * Catatan: ini pemeriksaan kemungkinan masalah data untuk ditinjau petugas, BUKAN penentu
 * keabsahan data kependudukan. Seluruh isi database demo adalah data DEMO.
 */
class DataQualityService
{
    /** @return array<string, int> */
    public function summary(): array
    {
        $families = Family::query();

        return [
            'residents' => Resident::active()->count(),
            'families' => Family::count(),
            'dusun' => (int) Family::whereNotNull('dusun')->distinct()->count('dusun'),
            'rtrw' => Family::select('rw', 'rt')->distinct()->get()->count(),
            'complete' => Resident::active()->complete()->count(),
            'incomplete' => Resident::active()->incomplete()->count(),
            'needs_verification' => Resident::active()->where('data_status', 'needs_verification')->count(),
            'verified' => Resident::active()->where('data_status', 'verified')->count(),
            'duplicates' => Resident::potentialDuplicate()->count(),
            'recent' => Resident::active()->where('updated_at', '>=', now()->subDays(7))->count(),
            'archived' => Resident::where('is_active', false)->count(),
            'families_without_head' => $families->whereDoesntHave('head', fn ($q) => $q->where('is_active', true))->count(),
            'families_without_members' => Family::doesntHave('residents')->count(),
            'region_mismatch' => $this->regionMismatchQuery()->count(),
        ];
    }

    /** Penduduk aktif dengan minimal satu field wajib kosong. */
    public function incompleteResidents(int $limit = 50): Collection
    {
        return Resident::active()->incomplete()->with('family:id,demo_id')->orderBy('name')->limit($limit)->get();
    }

    /**
     * Kelompok potensi duplikat: [['name' =>, 'birth_date' =>, 'gender' =>, 'members' => Collection<Resident>]].
     *
     * @return array<int, array<string, mixed>>
     */
    public function duplicateGroups(int $limit = 25): array
    {
        $groups = Resident::active()->whereNotNull('birth_date')
            ->selectRaw('LOWER(name) as lname, birth_date, gender, count(*) as total')
            ->groupByRaw('LOWER(name), birth_date, gender')
            ->havingRaw('count(*) > 1')
            ->orderByDesc('total')->orderBy('lname')
            ->limit($limit)->get();

        $result = [];
        foreach ($groups as $group) {
            $date = $group->birth_date->toDateString();
            $members = Resident::active()->with('family:id,demo_id')
                ->whereRaw('LOWER(name) = ?', [$group->lname])
                ->whereDate('birth_date', $date)
                ->where('gender', $group->gender)
                ->orderBy('id')->get();

            $result[] = [
                'name' => $members->first()?->name ?? $group->lname,
                'birth_date' => $date,
                'gender' => $group->gender,
                'members' => $members,
            ];
        }

        return $result;
    }

    /** Penduduk yang RT/RW-nya berbeda dari keluarganya. */
    public function regionMismatches(int $limit = 50): Collection
    {
        return $this->regionMismatchQuery()->with('family:id,demo_id,rt,rw')->orderBy('residents.name')->limit($limit)->get();
    }

    /** Keluarga tanpa kepala keluarga aktif. */
    public function familiesWithoutHead(int $limit = 50): Collection
    {
        return Family::whereDoesntHave('head', fn ($q) => $q->where('is_active', true))->withCount('residents')->orderBy('demo_id')->limit($limit)->get();
    }

    /** Keluarga tanpa anggota sama sekali. */
    public function familiesWithoutMembers(int $limit = 50): Collection
    {
        return Family::doesntHave('residents')->orderBy('demo_id')->limit($limit)->get();
    }

    private function regionMismatchQuery()
    {
        return Resident::active()
            ->join('families', 'families.id', '=', 'residents.family_id')
            ->where(fn ($w) => $w->whereColumn('residents.rt', '<>', 'families.rt')->orWhereColumn('residents.rw', '<>', 'families.rw'))
            ->select('residents.*');
    }
}
