<?php

namespace Database\Seeders;

use App\Models\ApbdesItem;
use App\Models\BudgetRealization;
use App\Models\DevelopmentProgress;
use App\Models\DocumentAlert;
use App\Models\User;
use App\Models\VillageProgram;
use Illuminate\Database\Seeder;

/**
 * 11 program desa + progres + realisasi bulanan + APBDes (pendapatan, belanja,
 * pembiayaan). Angka belanja disusun agar TOTAL = Rp 2.500.000.000 dengan
 * realisasi Rp 1.750.000.000 (70%) dan Jalan Dusun A = Rp 350 jt / 72%.
 * Seluruhnya data dummy.
 */
class ProgramBudgetSeeder extends Seeder
{
    public function run(): void
    {
        if (VillageProgram::exists()) {
            return;
        }

        $pic = User::where('email', 'pembangunan@penambangan.test')->value('id');
        $sekdes = User::where('email', 'sekdes@penambangan.test')->value('id');
        $pelayanan = User::where('email', 'staff@penambangan.test')->value('id');
        $recorder = User::where('email', 'administrasi@penambangan.test')->value('id') ?? $pic;
        $year = (int) now()->year;

        // [nama, kode, kategori, anggaran, sumber, mulai(hari), selesai(hari), status, progres, realisasi, pic, lokasi, laporan (hari lalu)]
        $programs = [
            ['Pembangunan Jalan Dusun A', 'PRG-01', 'fisik', 350_000_000, 'Dana Desa', -150, 50, 'ongoing', 72, 252_000_000, $pic, 'Dusun A', [60, 30, 3]],
            ['Pembangunan Drainase RT 03 RW 02', 'PRG-02', 'fisik', 120_000_000, 'Dana Desa', -120, 60, 'ongoing', 55, 66_000_000, $pic, 'RT 03 RW 02', [55, 25, 4]],
            ['Rehabilitasi Balai Dusun B', 'PRG-03', 'fisik', 180_000_000, 'ADD', -240, -10, 'delayed', 30, 84_000_000, $pic, 'Dusun B', [90, 45, 12]],
            ['Pemasangan Penerangan Jalan Umum', 'PRG-04', 'fisik', 95_000_000, 'Dana Desa', -200, -40, 'completed', 100, 95_000_000, $pic, 'Jalan utama & gang', [120, 70, 40]],
            ['Pelatihan UMKM Digital', 'PRG-05', 'non_fisik', 45_000_000, 'ADD', -100, 30, 'ongoing', 60, 27_000_000, $sekdes, 'Balai Desa', [70, 35, 6]],
            ['Posyandu dan Gizi Balita', 'PRG-06', 'non_fisik', 60_000_000, 'ADD', -200, 100, 'ongoing', 65, 39_000_000, $pelayanan, 'Seluruh dusun', [80, 40, 8]],
            ['Bank Sampah Desa', 'PRG-07', 'fisik', 75_000_000, 'Dana Desa', 15, 120, 'planned', 0, 0, $sekdes, 'Dusun C', []],
            ['Pembangunan Gapura Batas Desa', 'PRG-08', 'fisik', 55_000_000, 'PAD', -60, 60, 'ongoing', 20, 33_000_000, $pic, 'Batas desa', [40, 14, 5]],
            ['Pengembangan Sistem Informasi Desa (Otak Desa)', 'PRG-09', 'non_fisik', 40_000_000, 'ADD', -180, 20, 'ongoing', 80, 30_000_000, $sekdes, 'Kantor Desa', [90, 45, 7]],
            ['Pengerasan Jalan Usaha Tani', 'PRG-10', 'fisik', 210_000_000, 'Dana Desa', -150, 63, 'ongoing', 40, 84_000_000, $pic, 'Area persawahan', [75, 50, 38]],
            ['Bantuan Langsung Tunai Dana Desa', 'PRG-11', 'non_fisik', 180_000_000, 'Dana Desa', -200, 80, 'ongoing', 75, 150_000_000, $pelayanan, 'Seluruh dusun', [90, 45, 10]],
        ];

        $created = [];

        foreach ($programs as [$name, $code, $category, $budget, $source, $startOffset, $endOffset, $status, $progress, $realized, $picId, $location, $reports]) {
            $program = VillageProgram::create([
                'name' => $name,
                'code' => $code,
                'description' => 'Program contoh (data demo) bidang '.($category === 'fisik' ? 'pembangunan fisik' : 'pemberdayaan/non-fisik').' Desa Penambangan.',
                'category' => $category,
                'budget_planned' => $budget,
                'funding_source' => $source,
                'start_date' => now()->addDays($startOffset)->toDateString(),
                'end_date' => now()->addDays($endOffset)->toDateString(),
                'status' => $status,
                'pic_user_id' => $picId,
            ]);
            $created[$name] = $program;

            // Laporan progres bertahap menuju nilai akhir.
            foreach ($reports as $i => $daysAgo) {
                $fraction = [0.4, 0.75, 1.0][$i] ?? 1.0;
                DevelopmentProgress::create([
                    'village_program_id' => $program->id,
                    'title' => 'Laporan progres '.($i + 1),
                    'percentage' => (int) round($progress * $fraction),
                    'description' => 'Laporan contoh (data demo).',
                    'location' => $location,
                    'reported_by' => $picId,
                    'reported_at' => now()->subDays($daysAgo),
                ]);
            }

            // Realisasi belanja dibagi ke bulan-bulan sebelum bulan ini.
            if ($realized > 0) {
                $month = (int) now()->month;
                $months = array_values(array_unique(array_filter([$month - 3, $month - 2, $month - 1], fn ($m) => $m >= 1)));
                $months = $months ?: [max(1, $month)];
                $part = intdiv($realized, count($months));
                $plannedPart = intdiv($budget, count($months));

                foreach ($months as $index => $m) {
                    $isLast = $index === count($months) - 1;
                    BudgetRealization::create([
                        'village_program_id' => $program->id,
                        'period_year' => $year,
                        'period_month' => $m,
                        'type' => 'expense',
                        'planned_amount' => $plannedPart,
                        'realized_amount' => $isLast ? $realized - $part * (count($months) - 1) : $part,
                        'notes' => 'Realisasi contoh (data demo).',
                        'recorded_by' => $recorder,
                    ]);
                }
            }
        }

        $this->seedApbdes($year, $created);

        foreach (['Rehabilitasi Balai Dusun B' => 'Dokumen RAB revisi belum diunggah', 'Pembangunan Gapura Batas Desa' => 'Foto dokumentasi progres belum tersedia'] as $name => $message) {
            DocumentAlert::create([
                'alertable_type' => VillageProgram::class,
                'alertable_id' => $created[$name]->id,
                'alert_type' => 'dokumen_program_belum_tersedia',
                'title' => 'Dokumen program belum lengkap: '.$name,
                'message' => $message.'.',
                'severity' => 'warning',
                'status' => 'active',
            ]);
        }
    }

    /** @param  array<string, VillageProgram>  $programs */
    private function seedApbdes(int $year, array $programs): void
    {
        $item = fn (string $component, string $category, string $name, int $budget, int $realized, ?string $program = null) => ApbdesItem::create([
            'year' => $year, 'component' => $component, 'category' => $category, 'name' => $name,
            'budget' => $budget, 'realized' => $realized, 'village_program_id' => $program ? ($programs[$program]->id ?? null) : null,
        ]);

        // PENDAPATAN (total Rp 2,5 M)
        $item('pendapatan', 'Transfer', 'Dana Desa', 1_300_000_000, 975_000_000);
        $item('pendapatan', 'Transfer', 'Alokasi Dana Desa (ADD)', 680_000_000, 510_000_000);
        $item('pendapatan', 'Transfer', 'Bagi Hasil Pajak & Retribusi Daerah', 210_000_000, 150_000_000);
        $item('pendapatan', 'Pendapatan Asli Desa', 'Sewa Aset & Retribusi Pasar', 180_000_000, 132_000_000);
        $item('pendapatan', 'Transfer', 'Bantuan Keuangan Provinsi', 130_000_000, 90_000_000);

        // BELANJA (total Rp 2,5 M, realisasi Rp 1,75 M = 70%)
        $item('belanja', 'Bidang Penyelenggaraan Pemerintahan', 'Penghasilan tetap & tunjangan perangkat', 620_000_000, 540_000_000);
        $item('belanja', 'Bidang Penyelenggaraan Pemerintahan', 'Operasional kantor & pelayanan', 95_000_000, 85_000_000);
        $item('belanja', 'Bidang Pembangunan', 'Pembangunan Jalan Dusun A', 350_000_000, 252_000_000, 'Pembangunan Jalan Dusun A');
        $item('belanja', 'Bidang Pembangunan', 'Pembangunan Drainase RT 03 RW 02', 120_000_000, 66_000_000, 'Pembangunan Drainase RT 03 RW 02');
        $item('belanja', 'Bidang Pembangunan', 'Rehabilitasi Balai Dusun B', 180_000_000, 84_000_000, 'Rehabilitasi Balai Dusun B');
        $item('belanja', 'Bidang Pembangunan', 'Pemasangan Penerangan Jalan Umum', 95_000_000, 95_000_000, 'Pemasangan Penerangan Jalan Umum');
        $item('belanja', 'Bidang Pembangunan', 'Pembangunan Gapura Batas Desa', 55_000_000, 33_000_000, 'Pembangunan Gapura Batas Desa');
        $item('belanja', 'Bidang Pembangunan', 'Pengerasan Jalan Usaha Tani', 210_000_000, 84_000_000, 'Pengerasan Jalan Usaha Tani');
        $item('belanja', 'Bidang Pembinaan Kemasyarakatan', 'Kegiatan keagamaan & budaya', 60_000_000, 38_000_000);
        $item('belanja', 'Bidang Pembinaan Kemasyarakatan', 'Karang Taruna & olahraga', 45_000_000, 28_000_000);
        $item('belanja', 'Bidang Pemberdayaan Masyarakat', 'Pelatihan UMKM Digital', 45_000_000, 27_000_000, 'Pelatihan UMKM Digital');
        $item('belanja', 'Bidang Pemberdayaan Masyarakat', 'Bank Sampah Desa', 75_000_000, 0, 'Bank Sampah Desa');
        $item('belanja', 'Bidang Kesehatan', 'Posyandu dan Gizi Balita', 60_000_000, 39_000_000, 'Posyandu dan Gizi Balita');
        $item('belanja', 'Bidang Penanggulangan Kemiskinan', 'Bantuan Langsung Tunai Dana Desa', 180_000_000, 150_000_000, 'Bantuan Langsung Tunai Dana Desa');
        $item('belanja', 'Bidang Penyelenggaraan Pemerintahan', 'Pengembangan Sistem Informasi Desa', 40_000_000, 30_000_000, 'Pengembangan Sistem Informasi Desa (Otak Desa)');

        $budgetSum = (int) ApbdesItem::where('year', $year)->where('component', 'belanja')->sum('budget');
        $realizedSum = (int) ApbdesItem::where('year', $year)->where('component', 'belanja')->sum('realized');
        $item('belanja', 'Belanja Tidak Terduga', 'Belanja tidak terduga & cadangan', 2_500_000_000 - $budgetSum, 1_750_000_000 - $realizedSum);

        // PEMBIAYAAN
        $item('pembiayaan', 'Penerimaan Pembiayaan', 'SiLPA tahun sebelumnya', 150_000_000, 150_000_000);
        $item('pembiayaan', 'Pengeluaran Pembiayaan', 'Penyertaan modal BUMDes', 100_000_000, 60_000_000);
    }
}
