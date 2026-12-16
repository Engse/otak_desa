<?php

namespace Database\Seeders;

use App\Models\AgriculturalLand;
use App\Models\AgriculturalLog;
use App\Models\Commodity;
use App\Models\CommodityPriceHistory;
use App\Models\EnvironmentalReport;
use App\Models\Family;
use App\Models\FarmerGroup;
use App\Models\HarvestRecord;
use App\Models\User;
use App\Models\WasteBankAccount;
use App\Models\WasteDeposit;
use App\Models\WasteSchedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SmartVillageSeeder extends Seeder
{
    public function run(): void
    {
        $staffId = User::where('role', 'staff')->value('id') ?? User::first()?->id;

        // 1. KELOMPOK TANI (POKTAN)
        $poktan1 = FarmerGroup::firstOrCreate(
            ['name' => 'Poktan Sri Rejeki I'],
            ['leader_name' => 'H. Abdul Ghofur', 'dusun' => 'Dusun Penambangan', 'member_count' => 42, 'phone' => '081234561001', 'notes' => 'Fokus komoditas padi sawah irigasi teknis blok utara.']
        );
        $poktan2 = FarmerGroup::firstOrCreate(
            ['name' => 'Poktan Tani Makmur II'],
            ['leader_name' => 'Sutrisno', 'dusun' => 'Dusun Kasian', 'member_count' => 35, 'phone' => '081234561002', 'notes' => 'Budidaya jagung hibrida dan palawija.']
        );
        $poktan3 = FarmerGroup::firstOrCreate(
            ['name' => 'Poktan Subur Jaya'],
            ['leader_name' => 'Bambang Hermanto', 'dusun' => 'Dusun Bogem', 'member_count' => 28, 'phone' => '081234561003', 'notes' => 'Hortikultura cabai rawit, bawang merah, dan sayuran segar.']
        );

        // 2. DATA LAHAN PERTANIAN
        $landsData = [
            ['LHN-001', $poktan1->id, 'H. Abdul Ghofur', 'Dusun Penambangan', 2.50, 'Padi', 'Ciherang', now()->subDays(75), now()->addDays(25), 'sehat', 'Irigasi Teknis', 'Fase pengisian bulir padi berjalan optimal.'],
            ['LHN-002', $poktan1->id, 'Slamet Riyadi', 'Dusun Penambangan', 1.80, 'Padi', 'Inpari 32', now()->subDays(92), now()->addDays(8), 'siap_panen', 'Irigasi Teknis', 'Bulir sudah menguning 90%, siap dipanen minggu depan.'],
            ['LHN-003', $poktan2->id, 'Sutrisno', 'Dusun Kasian', 3.20, 'Jagung', 'Bisi-18', now()->subDays(55), now()->addDays(45), 'sehat', 'Irigasi Teknis', 'Pertumbuhan batang seragam, pemupukan susulan selesai.'],
            ['LHN-004', $poktan3->id, 'Bambang Hermanto', 'Dusun Bogem', 0.85, 'Cabai Rawit', 'Ori 212', now()->subDays(60), now()->addDays(20), 'terserang_hama', 'Sumur Bor / Pompa', 'Terdeteksi gejala keriting daun ringan akibat kutu kebul, sedang ditangani.'],
            ['LHN-005', $poktan3->id, 'Siti Aminah', 'Dusun Bogem', 0.60, 'Bawang Merah', 'Bauji', now()->subDays(40), now()->addDays(25), 'perlu_perhatian', 'Irigasi Teknis', 'Perlu pengaturan drainase karena curah hujan sore hari meningkat.'],
            ['LHN-006', $poktan2->id, 'Moch. Sholeh', 'Dusun Kasian', 0.45, 'Kangkung & Sawi', 'Bangkok LP-1', now()->subDays(18), now()->addDays(10), 'sehat', 'Irigasi Teknis', 'Panen rutin tiap siklus 28 hari untuk pasokan pasar desa.'],
        ];

        foreach ($landsData as [$code, $fgId, $owner, $dusun, $area, $comm, $var, $plant, $harvest, $status, $irrig, $note]) {
            $land = AgriculturalLand::firstOrCreate(
                ['land_code' => $code],
                [
                    'farmer_group_id'        => $fgId,
                    'owner_name'             => $owner,
                    'dusun'                  => $dusun,
                    'area_hectares'          => $area,
                    'commodity_name'         => $comm,
                    'seed_variety'           => $var,
                    'planting_date'          => $plant->toDateString(),
                    'estimated_harvest_date' => $harvest->toDateString(),
                    'plant_status'           => $status,
                    'irrigation_type'        => $irrig,
                    'notes'                  => $note,
                ]
            );

            if ($land->logs()->count() === 0) {
                AgriculturalLog::create([
                    'agricultural_land_id' => $land->id,
                    'recorded_by'          => $staffId,
                    'activity_type'        => 'pemupukan',
                    'activity_date'        => now()->subDays(12)->toDateString(),
                    'material_used'        => 'Pupuk NPK Phonska 100 kg + Urea 50 kg',
                    'cost'                 => 450000,
                    'notes'                => 'Pemupukan tahap kedua sesuai dosis penyuluh pertanian.',
                ]);
                AgriculturalLog::create([
                    'agricultural_land_id' => $land->id,
                    'recorded_by'          => $staffId,
                    'activity_type'        => $status === 'terserang_hama' ? 'pengendalian_hama' : 'penyiraman',
                    'activity_date'        => now()->subDays(3)->toDateString(),
                    'material_used'        => $status === 'terserang_hama' ? 'Insektisida Abamektin & Perangkap Likat Kuning' : 'Pengairan saluran sekunder',
                    'cost'                 => $status === 'terserang_hama' ? 185000 : 0,
                    'notes'                => $status === 'terserang_hama' ? 'Penyemprotan pagi hari untuk menekan populasi kutu kebul.' : 'Debit air mencukupi seluruh petak.',
                ]);
            }
        }

        // 3. RIWAYAT PANEN HISTORIS (Basis Perhitungan Prediksi Panen)
        if (HarvestRecord::count() === 0) {
            $firstLandId = AgriculturalLand::value('id');
            $historyRows = [
                [$firstLandId, 'Padi', 'Ciherang', now()->subMonths(8), 2.50, 16.25, 6.50, 'Normal', 'Panen raya musim tanam I'],
                [$firstLandId, 'Padi', 'Inpari 32', now()->subMonths(4), 1.80, 12.24, 6.80, 'Normal', 'Produktivitas meningkat berkat benih bersertifikat'],
                [null, 'Jagung', 'Bisi-18', now()->subMonths(5), 3.20, 24.00, 7.50, 'Normal', 'Kadar air pipilan 15%'],
                [null, 'Cabai Rawit', 'Ori 212', now()->subMonths(4), 0.85, 7.65, 9.00, 'Curah Hujan Tinggi', 'Total petik akumulasi 1 musim'],
                [null, 'Bawang Merah', 'Bauji', now()->subMonths(3), 0.60, 6.30, 10.50, 'Kemarau', 'Kualitas umbi besar dan kering'],
                [null, 'Kangkung & Sawi', 'Bangkok LP-1', now()->subMonths(2), 0.45, 5.40, 12.00, 'Normal', 'Panen sayur daun segar'],
            ];

            foreach ($historyRows as [$lId, $comm, $var, $hDate, $area, $yield, $prod, $weather, $note]) {
                HarvestRecord::create([
                    'agricultural_land_id'    => $lId,
                    'commodity_name'          => $comm,
                    'seed_variety'            => $var,
                    'harvest_date'            => $hDate->toDateString(),
                    'area_hectares'           => $area,
                    'yield_ton'               => $yield,
                    'productivity_ton_per_ha' => $prod,
                    'weather_condition'       => $weather,
                    'notes'                   => $note,
                ]);
            }
        }

        // 4. HARGA KOMODITAS & RIWAYAT 10 HARI TERAKHIR
        $commoditiesData = [
            ['Beras Medium (IR-64)', 'Pangan Pokok', 'kg', 13200, 13000, 'up', [12800, 12800, 12900, 12900, 13000, 13000, 13100, 13000, 13200]],
            ['Beras Premium Desa', 'Pangan Pokok', 'kg', 14800, 14800, 'stable', [14800, 14800, 14800, 14700, 14800, 14800, 14800, 14800, 14800]],
            ['Gabah Kering Panen (GKP)', 'Pangan Pokok', 'kg', 6400, 6200, 'up', [6000, 6050, 6100, 6100, 6150, 6200, 6200, 6300, 6400]],
            ['Jagung Pipilan Kering', 'Palawija', 'kg', 5400, 5600, 'down', [5800, 5800, 5750, 5700, 5650, 5600, 5600, 5500, 5400]],
            ['Cabai Rawit Merah', 'Hortikultura', 'kg', 44000, 39000, 'up', [35000, 36000, 36000, 37500, 38000, 39000, 41000, 42500, 44000]],
            ['Bawang Merah', 'Hortikultura', 'kg', 29000, 31000, 'down', [33000, 32500, 32000, 32000, 31500, 31000, 30500, 30000, 29000]],
            ['Kangkung & Sawi Segar', 'Sayuran', 'ikat', 2500, 2500, 'stable', [2500, 2500, 2500, 2500, 2500, 2500, 2500, 2500, 2500]],
        ];

        foreach ($commoditiesData as [$name, $cat, $unit, $curr, $prev, $trend, $series]) {
            $pct = $prev > 0 ? round((($curr - $prev) / $prev) * 100, 2) : 0;
            $commodity = Commodity::firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name'            => $name,
                    'category'        => $cat,
                    'unit'            => $unit,
                    'current_price'   => $curr,
                    'previous_price'  => $prev,
                    'trend'           => $trend,
                    'change_percent'  => $pct,
                    'market_source'   => 'Pasar Desa Penambangan & Pengepul Poktan',
                    'last_updated_at' => now(),
                ]
            );

            if ($commodity->histories()->count() === 0) {
                $days = count($series);
                foreach ($series as $idx => $priceVal) {
                    CommodityPriceHistory::create([
                        'commodity_id'  => $commodity->id,
                        'price'         => $priceVal,
                        'recorded_date' => now()->subDays($days - 1 - $idx)->toDateString(),
                        'updated_by'    => $staffId,
                        'notes'         => 'Pantauan harga harian pasar desa',
                    ]);
                }
            }
        }

        // 5. BANK SAMPAH DESA (NASABAH & TRANSAKSI SETORAN)
        $familyId = Family::value('id');
        $accountsData = [
            ['BS-2026-001', $familyId, 'Ibu Sri Wahyuni', 'Dusun Penambangan', '02', '01', '081234562001'],
            ['BS-2026-002', null, 'Ibu Nurul Hidayah', 'Dusun Kasian', '04', '02', '081234562002'],
            ['BS-2026-003', null, 'Bapak Ahmad Fauzi', 'Dusun Bogem', '01', '03', '081234562003'],
            ['BS-2026-004', null, 'Ibu Endang Lestari', 'Dusun Penambangan', '03', '01', '081234562004'],
        ];

        foreach ($accountsData as [$accNo, $famId, $holder, $dusun, $rt, $rw, $phone]) {
            $acc = WasteBankAccount::firstOrCreate(
                ['account_number' => $accNo],
                [
                    'family_id'   => $famId,
                    'holder_name' => $holder,
                    'dusun'       => $dusun,
                    'rt'          => $rt,
                    'rw'          => $rw,
                    'phone'       => $phone,
                    'is_active'   => true,
                ]
            );

            if ($acc->deposits()->count() === 0) {
                $sampleDeposits = [
                    ['plastik', 8.5, now()->subDays(14), 'Botol PET bersih dan gelas plastik'],
                    ['kertas', 12.0, now()->subDays(7), 'Kardus bekas kemasan dan koran lama'],
                    ['organik', 15.0, now()->subDays(3), 'Sampah daun pekarangan untuk kompos desa'],
                    ['logam', 3.2, now()->subDays(1), 'Kaleng minuman & besi tua'],
                ];

                $totKg = 0;
                $totPts = 0;
                $totCash = 0;

                foreach ($sampleDeposits as [$wCat, $kg, $dDate, $note]) {
                    $rate = WasteDeposit::CATEGORIES[$wCat]['rate'];
                    $ptsRate = WasteDeposit::CATEGORIES[$wCat]['points_per_kg'];
                    $val = $kg * $rate;
                    $pts = (int) round($kg * $ptsRate);

                    WasteDeposit::create([
                        'waste_bank_account_id' => $acc->id,
                        'deposit_date'          => $dDate->toDateString(),
                        'waste_category'        => $wCat,
                        'weight_kg'             => $kg,
                        'price_per_kg'          => $rate,
                        'total_value'           => $val,
                        'points_earned'         => $pts,
                        'recorded_by'           => $staffId,
                        'notes'                 => $note,
                    ]);

                    $totKg += $kg;
                    $totPts += $pts;
                    $totCash += $val;
                }

                $acc->update([
                    'total_weight_kg' => $totKg,
                    'points_balance'  => $totPts,
                    'cash_balance'    => $totCash,
                ]);
            }
        }

        // 6. JADWAL PENGANGKUTAN SAMPAH RUTIN
        if (WasteSchedule::count() === 0) {
            $schedules = [
                ['Dusun Penambangan (RT 01 – RT 05)', 'Senin & Kamis', '06.30 – 09.00 WIB', 'Sampah Rumah Tangga & Organik', 'Pak Suparman & Tim Kebersihan', 'Motor Roda Tiga Tossa 01'],
                ['Dusun Kasian (RT 01 – RT 04)', 'Selasa & Jumat', '06.30 – 09.00 WIB', 'Sampah Rumah Tangga & Organik', 'Pak Suparman & Tim Kebersihan', 'Motor Roda Tiga Tossa 01'],
                ['Dusun Bogem (RT 01 – RT 04)', 'Rabu & Sabtu', '06.30 – 09.00 WIB', 'Sampah Rumah Tangga & Organik', 'Pak Dedi Kurniawan', 'Motor Roda Tiga Tossa 02'],
                ['Seluruh Dusun (Penjemputan Bank Sampah)', 'Sabtu Minggu ke-2 & ke-4', '08.00 – 11.30 WIB', 'Anorganik Terpilah (Plastik, Kertas, Logam)', 'Kader Bank Sampah Desa', 'Pick-up Operasional Desa'],
            ];

            foreach ($schedules as [$area, $day, $slot, $type, $officer, $vehicle]) {
                WasteSchedule::create([
                    'area_name'    => $area,
                    'day_of_week'  => $day,
                    'time_slot'    => $slot,
                    'waste_type'   => $type,
                    'officer_name' => $officer,
                    'vehicle_info' => $vehicle,
                    'is_active'    => true,
                ]);
            }
        }

        // 7. LAPORAN TITIK TUMPUKAN SAMPAH / MASALAH LINGKUNGAN
        if (EnvironmentalReport::count() === 0) {
            EnvironmentalReport::create([
                'report_number'   => 'LPR-2026-0001',
                'reporter_name'   => 'Rudi Hartono',
                'reporter_phone'  => '081234563001',
                'dusun'           => 'Dusun Penambangan',
                'location_detail' => 'Pinggir Jalan Usaha Tani Blok Selatan (Dekat Jembatan Irigasi)',
                'issue_type'      => 'tumpukan_sampah',
                'description'     => 'Terdapat tumpukan karung sampah plastik rumah tangga yang dibuang orang tidak dikenal di bahu jalan.',
                'status'          => 'diproses',
                'staff_notes'     => 'Tim kebersihan sudah dijadwalkan mengangkut sampah sore ini dan memasang papan larangan.',
                'handled_by'      => $staffId,
            ]);

            EnvironmentalReport::create([
                'report_number'   => 'LPR-2026-0002',
                'reporter_name'   => 'Dewi Kartika',
                'reporter_phone'  => '081234563002',
                'dusun'           => 'Dusun Kasian',
                'location_detail' => 'Saluran Drainase RT 03 RW 02',
                'issue_type'      => 'saluran_tersumbat',
                'description'     => 'Ranting pohon dan sampah plastik menyumbat gorong-gorong sehingga air meluap saat hujan.',
                'status'          => 'selesai',
                'staff_notes'     => 'Sudah dibersihkan bersama warga kerja bakti RT 03.',
                'handled_by'      => $staffId,
                'resolved_at'     => now()->subDays(2),
            ]);

            EnvironmentalReport::create([
                'report_number'   => 'LPR-2026-0003',
                'reporter_name'   => 'Hendro Siswanto',
                'reporter_phone'  => '081234563003',
                'dusun'           => 'Dusun Bogem',
                'location_detail' => 'Lahan Kosong Sebelah Lapangan Voli RT 02',
                'issue_type'      => 'pembakaran_liar',
                'description'     => 'Asap pembakaran sampah plastik di sore hari mengganggu warga sekitar.',
                'status'          => 'dilaporkan',
            ]);
        }
    }
}