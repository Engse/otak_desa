<?php

namespace App\Services;

use App\Models\Resident;
use Illuminate\Support\Collection;

/**
 * [DATA SCIENCE — JOBDESK] Klasifikasi dan clustering sederhana warga berdasarkan
 * data yang tersedia di database desa (usia, pekerjaan, pendidikan, wilayah).
 *
 * PENDEKATAN: Rule-based classification (tanpa ML) — cocok untuk data ratusan warga
 * dan tidak memerlukan library eksternal. Semua logika transparan dan bisa diaudit.
 *
 * KATEGORI KELOMPOK (berdasarkan standar umum BPS / program sosial pemerintah):
 *  - balita        : usia 0–5 tahun
 *  - usia_sekolah  : usia 6–17 tahun
 *  - remaja        : usia 18–24 tahun
 *  - dewasa        : usia 25–59 tahun
 *  - lansia        : usia ≥ 60 tahun
 *  - kelompok_rentan : lansia ATAU tidak bekerja + pendidikan rendah (khusus 15+)
 *
 * PRIVASI: Hanya data agregat yang dikirim ke view/AI — tidak ada NIK/nama individu
 * di output segmentasi. Data individu hanya untuk tabel detail yang dilindungi izin.
 */
class ResidentClassificationService
{
    /** Pekerjaan yang dianggap "tidak produktif/rentan" untuk deteksi kelompok rentan. */
    private const VULNERABLE_JOBS = [
        'Tidak Bekerja', 'Pensiunan', 'Pelajar/Mahasiswa', 'Mengurus Rumah Tangga',
        'Belum Bekerja', 'Pekerja Lepas', '', null,
    ];

    /** Pendidikan rendah (di bawah SMA) untuk deteksi kelompok rentan. */
    private const LOW_EDUCATION = [
        'Tidak Sekolah', 'Belum Sekolah', 'Tamat SD/Sederajat', 'Tidak Tamat SD',
        'Tamat SMP/Sederajat', '', null,
    ];

    /**
     * Klasifikasi seluruh penduduk aktif ke dalam kelompok usia.
     * Return: ringkasan jumlah per kelompok (tidak ada data individu).
     *
     * @return array<string, mixed>
     */
    public function ageSummary(): array
    {
        $residents = Resident::active()
            ->whereNotNull('birth_date')
            ->get(['id', 'birth_date', 'gender', 'occupation', 'education', 'dusun', 'rw', 'rt']);

        $groups = [
            'balita'      => 0,
            'usia_sekolah' => 0,
            'remaja'      => 0,
            'dewasa'      => 0,
            'lansia'      => 0,
        ];
        $byGender = ['L' => array_fill_keys(array_keys($groups), 0), 'P' => array_fill_keys(array_keys($groups), 0)];

        foreach ($residents as $r) {
            $age   = $r->birth_date->age;
            $group = $this->classifyByAge($age);
            $groups[$group]++;
            $byGender[$r->gender ?? 'L'][$group]++;
        }

        return [
            'groups'    => $groups,
            'by_gender' => $byGender,
            'total'     => $residents->count(),
            'no_birthdate' => Resident::active()->whereNull('birth_date')->count(),
        ];
    }

    /**
     * Deteksi kelompok rentan: penduduk usia produktif (15+) yang tidak bekerja
     * DAN berpendidikan rendah, atau penduduk lansia.
     * Return: jumlah saja (tanpa data identitas).
     *
     * @return array<string, mixed>
     */
    public function vulnerableSummary(): array
    {
        $residents = Resident::active()
            ->whereNotNull('birth_date')
            ->get(['id', 'birth_date', 'gender', 'occupation', 'education', 'dusun']);

        $lansia     = 0;
        $rentan     = 0; // bukan lansia, tapi tidak bekerja + pendidikan rendah
        $total      = $residents->count();
        $byDusun    = [];

        foreach ($residents as $r) {
            $age       = $r->birth_date->age;
            $isLansia  = $age >= 60;
            $isVulnerable = ! $isLansia
                && $age >= 15
                && in_array($r->occupation, self::VULNERABLE_JOBS, true)
                && in_array($r->education, self::LOW_EDUCATION, true);

            $dusun = $r->dusun ?? 'Tidak diketahui';
            if (! isset($byDusun[$dusun])) {
                $byDusun[$dusun] = ['lansia' => 0, 'rentan' => 0, 'total' => 0];
            }
            $byDusun[$dusun]['total']++;

            if ($isLansia) {
                $lansia++;
                $byDusun[$dusun]['lansia']++;
            } elseif ($isVulnerable) {
                $rentan++;
                $byDusun[$dusun]['rentan']++;
            }
        }

        ksort($byDusun);

        return [
            'lansia'      => $lansia,
            'rentan'      => $rentan,
            'total_rentan' => $lansia + $rentan,
            'pct_lansia'  => $total > 0 ? round($lansia / $total * 100, 1) : 0,
            'pct_rentan'  => $total > 0 ? round(($lansia + $rentan) / $total * 100, 1) : 0,
            'by_dusun'    => $byDusun,
            'total'       => $total,
        ];
    }

    /**
     * Segmentasi per wilayah (RT/RW/Dusun): jumlah warga, breakdown gender,
     * dan rata-rata usia. Tidak ada data individu — hanya agregat.
     *
     * @return array<string, mixed>
     */
    public function regionalSegmentation(): array
    {
        $residents = Resident::active()
            ->get(['id', 'birth_date', 'gender', 'dusun', 'rw', 'rt', 'occupation', 'education']);

        // Segmentasi per Dusun
        $byDusun = [];
        // Segmentasi per RW
        $byRw = [];

        foreach ($residents as $r) {
            $dusun = $r->dusun ?? 'Tidak diketahui';
            $rw    = 'RW '.$r->rw;
            $age   = $r->birth_date?->age;

            // Dusun
            if (! isset($byDusun[$dusun])) {
                $byDusun[$dusun] = ['total' => 0, 'L' => 0, 'P' => 0, 'ages' => [], 'lansia' => 0];
            }
            $byDusun[$dusun]['total']++;
            $byDusun[$dusun][$r->gender ?? 'L']++;
            if ($age !== null) {
                $byDusun[$dusun]['ages'][] = $age;
                if ($age >= 60) {
                    $byDusun[$dusun]['lansia']++;
                }
            }

            // RW
            if (! isset($byRw[$rw])) {
                $byRw[$rw] = ['total' => 0, 'L' => 0, 'P' => 0, 'ages' => [], 'families' => []];
            }
            $byRw[$rw]['total']++;
            $byRw[$rw][$r->gender ?? 'L']++;
            if ($age !== null) {
                $byRw[$rw]['ages'][] = $age;
            }
        }

        // Hitung rata-rata usia per dusun
        foreach ($byDusun as $key => $data) {
            $byDusun[$key]['avg_age'] = count($data['ages']) > 0
                ? round(array_sum($data['ages']) / count($data['ages']), 1)
                : null;
            unset($byDusun[$key]['ages']);
        }

        // Hitung rata-rata usia per RW
        foreach ($byRw as $key => $data) {
            $byRw[$key]['avg_age'] = count($data['ages']) > 0
                ? round(array_sum($data['ages']) / count($data['ages']), 1)
                : null;
            unset($byRw[$key]['ages'], $byRw[$key]['families']);
        }

        arsort($byDusun); // urutkan dari terbanyak
        ksort($byRw);

        return [
            'by_dusun' => $byDusun,
            'by_rw'    => $byRw,
            'total'    => $residents->count(),
        ];
    }

    /**
     * Distribusi pekerjaan (top 10) untuk insight angkatan kerja.
     * Data agregat — tidak ada identitas individu.
     *
     * @return array<string, int>
     */
    public function occupationDistribution(): array
    {
        return Resident::active()
            ->whereNotNull('occupation')
            ->where('occupation', '<>', '')
            ->selectRaw('occupation, count(*) as total')
            ->groupBy('occupation')
            ->orderByDesc('total')
            ->limit(10)
            ->pluck('total', 'occupation')
            ->all();
    }

    /**
     * Distribusi pendidikan untuk insight kualitas SDM desa.
     *
     * @return array<string, int>
     */
    public function educationDistribution(): array
    {
        return Resident::active()
            ->whereNotNull('education')
            ->where('education', '<>', '')
            ->selectRaw('education, count(*) as total')
            ->groupBy('education')
            ->orderByDesc('total')
            ->pluck('total', 'education')
            ->all();
    }

    /** Tentukan kelompok usia berdasarkan umur dalam tahun. */
    private function classifyByAge(int $age): string
    {
        return match (true) {
            $age <= 5  => 'balita',
            $age <= 17 => 'usia_sekolah',
            $age <= 24 => 'remaja',
            $age <= 59 => 'dewasa',
            default    => 'lansia',
        };
    }
}
