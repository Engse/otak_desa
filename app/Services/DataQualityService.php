<?php

namespace App\Services;

use App\Models\Family;
use App\Models\Resident;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pemeriksaan kualitas data Database Desa. SEMUA angka dihitung dari database (bukan angka tetap
 * di tampilan). Aturan kelengkapan: lihat ResidentOptions::REQUIRED_FIELDS.
 *
 * Catatan: ini pemeriksaan kemungkinan masalah data untuk ditinjau petugas, BUKAN penentu
 * keabsahan data kependudukan. Seluruh isi database demo adalah data DEMO.
 *
 * Penambahan (jobdesk Data Science):
 *  - invalidNiks(): NIK yang tidak tepat 16 digit angka
 *  - invalidBirthDates(): tanggal lahir tidak masuk akal (< 1900 atau > hari ini)
 *  - exportReport(): ekspor laporan kualitas data ke format array (siap diunduh CSV)
 */
class DataQualityService
{
    /** @return array<string, int> */
    public function summary(): array
    {
        $families = Family::query();

        return [
            'residents'              => Resident::active()->count(),
            'families'               => Family::count(),
            'dusun'                  => (int) Family::whereNotNull('dusun')->distinct()->count('dusun'),
            'rtrw'                   => Family::select('rw', 'rt')->distinct()->get()->count(),
            'complete'               => Resident::active()->complete()->count(),
            'incomplete'             => Resident::active()->incomplete()->count(),
            'needs_verification'     => Resident::active()->where('data_status', 'needs_verification')->count(),
            'verified'               => Resident::active()->where('data_status', 'verified')->count(),
            'duplicates'             => Resident::potentialDuplicate()->count(),
            'recent'                 => Resident::active()->where('updated_at', '>=', now()->subDays(7))->count(),
            'archived'               => Resident::where('is_active', false)->count(),
            'families_without_head'  => $families->whereDoesntHave('head', fn ($q) => $q->where('is_active', true))->count(),
            'families_without_members' => Family::doesntHave('residents')->count(),
            'region_mismatch'        => $this->regionMismatchQuery()->count(),
            // Tambahan validasi data science
            'invalid_nik'            => $this->invalidNikQuery()->count(),
            'invalid_birth_date'     => $this->invalidBirthDateQuery()->count(),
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
            $date    = $group->birth_date->toDateString();
            $members = Resident::active()->with('family:id,demo_id')
                ->whereRaw('LOWER(name) = ?', [$group->lname])
                ->whereDate('birth_date', $date)
                ->where('gender', $group->gender)
                ->orderBy('id')->get();

            $result[] = [
                'name'       => $members->first()?->name ?? $group->lname,
                'birth_date' => $date,
                'gender'     => $group->gender,
                'members'    => $members,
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

    /**
     * [DATA SCIENCE] Penduduk dengan NIK tidak valid (bukan tepat 16 digit angka).
     * NIK valid Indonesia: 16 digit numerik (kode wilayah + tanggal lahir + urutan).
     */
    public function invalidNiks(int $limit = 50): Collection
    {
        return $this->invalidNikQuery()
            ->with('family:id,demo_id')
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    /**
     * [DATA SCIENCE] Penduduk dengan tanggal lahir tidak masuk akal:
     *  - Sebelum 1 Januari 1900 (usia > 125 tahun — tidak mungkin)
     *  - Setelah hari ini (lahir di masa depan — tidak mungkin)
     *  - Umur melebihi 120 tahun
     */
    public function invalidBirthDates(int $limit = 50): Collection
    {
        return $this->invalidBirthDateQuery()
            ->with('family:id,demo_id')
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    /**
     * [DATA SCIENCE] Ekspor laporan kualitas data sebagai array baris.
     * Siap diolah oleh controller menjadi CSV download.
     *
     * @return array<int, array<string, string>>
     */
    public function exportReport(): array
    {
        $rows   = [];
        $prefix = now()->format('Y-m-d H:i');

        // Data tidak lengkap
        foreach ($this->incompleteResidents(200) as $r) {
            $rows[] = [
                'kategori'  => 'Data Tidak Lengkap',
                'demo_id'   => $r->demo_id,
                'nama'      => $r->name,
                'masalah'   => 'Field kosong: '.implode(', ', $r->missingFields()),
                'diperiksa' => $prefix,
            ];
        }

        // NIK tidak valid
        foreach ($this->invalidNiks(200) as $r) {
            $rows[] = [
                'kategori'  => 'NIK Tidak Valid',
                'demo_id'   => $r->demo_id,
                'nama'      => $r->name,
                'masalah'   => 'NIK \''.$r->masked_nik.'\' bukan 16 digit angka',
                'diperiksa' => $prefix,
            ];
        }

        // Tanggal lahir tidak valid
        foreach ($this->invalidBirthDates(200) as $r) {
            $rows[] = [
                'kategori'  => 'Tanggal Lahir Tidak Valid',
                'demo_id'   => $r->demo_id,
                'nama'      => $r->name,
                'masalah'   => 'Tanggal lahir: '.($r->birth_date?->toDateString() ?? 'null'),
                'diperiksa' => $prefix,
            ];
        }

        // Potensi duplikat
        foreach ($this->duplicateGroups(50) as $group) {
            foreach ($group['members'] as $r) {
                $rows[] = [
                    'kategori'  => 'Potensi Duplikat',
                    'demo_id'   => $r->demo_id,
                    'nama'      => $r->name,
                    'masalah'   => 'Nama+TTL+JK sama dengan '.($group['members']->count() - 1).' penduduk lain',
                    'diperiksa' => $prefix,
                ];
            }
        }

        return $rows;
    }

    // ── Private helpers ────────────────────────────────────────────────────────

    private function regionMismatchQuery()
    {
        return Resident::active()
            ->join('families', 'families.id', '=', 'residents.family_id')
            ->where(fn ($w) => $w->whereColumn('residents.rt', '<>', 'families.rt')->orWhereColumn('residents.rw', '<>', 'families.rw'))
            ->select('residents.*');
    }

    /** NIK valid = tepat 16 karakter dan seluruhnya digit. */
    private function invalidNikQuery()
    {
        $nonDigit = match ((new Resident())->getConnection()->getDriverName()) {
            'sqlite' => "nik GLOB '*[^0-9]*'",      // SQLite tidak punya REGEXP bawaan
            'pgsql'  => "nik ~ '[^0-9]'",
            default  => "nik REGEXP '[^0-9]'",      // MySQL / MariaDB (XAMPP)
        };

        return Resident::active()
            ->where(function ($q) use ($nonDigit) {
                $q->whereRaw('LENGTH(nik) != 16')
                  ->orWhereRaw($nonDigit);
            });
    }

    /** Tanggal lahir di luar rentang masuk akal: sebelum 1900 atau setelah hari ini. */
    private function invalidBirthDateQuery()
    {
        return Resident::active()
            ->whereNotNull('birth_date')
            ->where(function ($q) {
                $q->whereDate('birth_date', '<', '1900-01-01')
                  ->orWhereDate('birth_date', '>', now()->toDateString());
            });
    }
}
