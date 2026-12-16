<?php

namespace Database\Seeders;

use App\Models\ChildGrowthRecord;
use App\Models\ElderlyHealthRecord;
use App\Models\MedicalRecord;
use App\Models\PosyanduService;
use App\Models\Resident;
use Illuminate\Database\Seeder;

class VillageHealthSeeder extends Seeder
{
    public function run(): void
    {
        $residentIds = Resident::pluck('id')->toArray();

        if (empty($residentIds)) {
            $this->command?->warn('Tabel residents masih kosong. Import data penduduk terlebih dahulu.');
            return;
        }

        $pickResident = fn (int $index) => $residentIds[$index % count($residentIds)];

        // 1. Data Pelayanan Posyandu
        $posyanduBalita = PosyanduService::create([
            'title' => 'Posyandu Balita & Imunisasi Rutin Melati I',
            'service_date' => now()->subDays(12)->toDateString(),
            'location' => 'Balai Dusun Krajan RT 02 / RW 01, Desa Penambangan',
            'service_type' => 'balita',
            'notes' => 'Penimbangan berat badan, pengukuran tinggi badan, pemberian Vitamin A, dan penyuluhan MP-ASI.',
        ]);

        $posyanduLansia = PosyanduService::create([
            'title' => 'Posyandu Lansia Sejahtera & Senam Bugar',
            'service_date' => now()->subDays(7)->toDateString(),
            'location' => 'Pendopo Balai Desa Penambangan',
            'service_type' => 'lansia',
            'notes' => 'Pemeriksaan tekanan darah, cek gula darah sewaktu, kolesterol, dan senam lansia pagi.',
        ]);

        PosyanduService::create([
            'title' => 'Kelas Ibu Hamil & Pencegahan Stunting',
            'service_date' => now()->addDays(5)->toDateString(),
            'location' => 'Poskesdes Dusun Karangploso RT 04 / RW 02',
            'service_type' => 'ibu_hamil',
            'notes' => 'Pemeriksaan kehamilan rutin, pembagian tablet tambah darah (TTD), dan edukasi gizi 1000 HPK.',
        ]);

        // 2. Data Pemantauan Tumbuh Kembang Anak (Stunting)
        $growthSamples = [
            [
                'resident_id' => $pickResident(0),
                'posyandu_service_id' => $posyanduBalita->id,
                'checkup_date' => now()->subDays(12)->toDateString(),
                'age_months' => 14,
                'weight_kg' => 9.80,
                'height_cm' => 77.50,
                'head_circumference_cm' => 46.20,
                'upper_arm_circumference_cm' => 14.50,
                'nutrition_status' => 'normal',
                'immunization_given' => 'Vitamin A Biru',
                'notes' => 'Pertumbuhan sesuai kurva KMS, nafsu makan baik.',
            ],
            [
                'resident_id' => $pickResident(1),
                'posyandu_service_id' => $posyanduBalita->id,
                'checkup_date' => now()->subDays(12)->toDateString(),
                'age_months' => 22,
                'weight_kg' => 9.40,
                'height_cm' => 78.00,
                'head_circumference_cm' => 46.80,
                'upper_arm_circumference_cm' => 13.10,
                'nutrition_status' => 'risiko_stunting',
                'immunization_given' => 'PMT Biskuit Balita',
                'notes' => 'Tinggi badan mendekati batas bawah standar usia. Dijadwalkan pemantauan intensif 2 minggu lagi.',
            ],
            [
                'resident_id' => $pickResident(2),
                'posyandu_service_id' => $posyanduBalita->id,
                'checkup_date' => now()->subDays(12)->toDateString(),
                'age_months' => 30,
                'weight_kg' => 10.10,
                'height_cm' => 81.20,
                'head_circumference_cm' => 47.00,
                'upper_arm_circumference_cm' => 12.80,
                'nutrition_status' => 'stunting',
                'immunization_given' => 'PMT Pemulihan + Konseling Gizi',
                'notes' => 'Perlu pendampingan kader gizi dan rujukan konsultasi ke Puskesmas Balongbendo.',
            ],
            [
                'resident_id' => $pickResident(3),
                'posyandu_service_id' => $posyanduBalita->id,
                'checkup_date' => now()->subDays(12)->toDateString(),
                'age_months' => 9,
                'weight_kg' => 7.20,
                'height_cm' => 69.50,
                'head_circumference_cm' => 44.00,
                'upper_arm_circumference_cm' => 13.40,
                'nutrition_status' => 'gizi_kurang',
                'immunization_given' => 'Campak Rubella (MR)',
                'notes' => 'Berat badan naik tipis dari bulan lalu, ibu diedukasi variasi protein hewani MP-ASI.',
            ],
        ];

        foreach ($growthSamples as $item) {
            ChildGrowthRecord::create($item);
        }

        // 3. Data Kesehatan Lansia
        $elderlySamples = [
            [
                'resident_id' => $pickResident(4),
                'posyandu_service_id' => $posyanduLansia->id,
                'checkup_date' => now()->subDays(7)->toDateString(),
                'blood_pressure' => '150/95',
                'weight_kg' => 58.50,
                'blood_sugar' => 132.00,
                'cholesterol' => 215.00,
                'uric_acid' => 6.80,
                'complaints' => 'Pusing ringan di tengkuk dan pegal pada persendian lutut.',
                'notes' => 'Edukasi diet rendah garam, lanjutkan obat antihipertensi rutin dari Puskesmas.',
            ],
            [
                'resident_id' => $pickResident(5),
                'posyandu_service_id' => $posyanduLansia->id,
                'checkup_date' => now()->subDays(7)->toDateString(),
                'blood_pressure' => '125/80',
                'weight_kg' => 52.00,
                'blood_sugar' => 185.00,
                'cholesterol' => 190.00,
                'uric_acid' => 5.40,
                'complaints' => 'Sering merasa haus dan kesemutan di ujung jari kaki.',
                'notes' => 'Gula darah sewaktu cukup tinggi, disarankan cek gula darah puasa minggu depan.',
            ],
            [
                'resident_id' => $pickResident(6),
                'posyandu_service_id' => $posyanduLansia->id,
                'checkup_date' => now()->subDays(7)->toDateString(),
                'blood_pressure' => '120/78',
                'weight_kg' => 55.20,
                'blood_sugar' => 104.00,
                'cholesterol' => 175.00,
                'uric_acid' => 5.10,
                'complaints' => 'Tidak ada keluhan berarti.',
                'notes' => 'Kondisi stabil dan aktif mengikuti senam lansia.',
            ],
        ];

        foreach ($elderlySamples as $item) {
            ElderlyHealthRecord::create($item);
        }

        // 4. Data Rekam Medis Dasar
        $medicalSamples = [
            [
                'resident_id' => $pickResident(7),
                'visit_date' => now()->subDays(5)->toDateString(),
                'chief_complaint' => 'Demam sejak 2 hari lalu disertai batuk berdahak dan pilek.',
                'vital_signs' => 'TD: 115/75 mmHg, Suhu: 38.2°C, Nadi: 88x/menit',
                'diagnosis' => 'ISPA (Infeksi Saluran Pernapasan Akut)',
                'treatment' => 'Kompres hangat, anjuran istirahat cukup dan perbanyak minum air putih.',
                'prescription' => 'Paracetamol 500mg (3x1), Ambroxol 30mg (3x1), Vitamin C (1x1)',
                'examiner_name' => 'Bidan Siti Aminah, A.Md.Keb',
                'notes' => 'Kontrol ulang jika demam tidak turun dalam 3 hari.',
            ],
            [
                'resident_id' => $pickResident(8),
                'visit_date' => now()->subDays(3)->toDateString(),
                'chief_complaint' => 'Nyeri ulu hati dan mual setelah terlambat makan.',
                'vital_signs' => 'TD: 120/80 mmHg, Suhu: 36.7°C, Nadi: 80x/menit',
                'diagnosis' => 'Dispepsia / Gastritis Akut',
                'treatment' => 'Edukasi pola makan teratur porsi kecil tapi sering, hindari makanan pedas/asam.',
                'prescription' => 'Antasida Doen (3x1 sebelum makan), Omeprazole 20mg (1x1)',
                'examiner_name' => 'dr. Hendra Wijaya',
                'notes' => 'Pasien membaik setelah observasi 30 menit di Polindes.',
            ],
            [
                'resident_id' => $pickResident(9),
                'visit_date' => now()->subDays(1)->toDateString(),
                'chief_complaint' => 'Luka lecet di betis kanan akibat terjatuh saat bekerja di sawah.',
                'vital_signs' => 'TD: 128/82 mmHg, Suhu: 36.8°C, Nadi: 82x/menit',
                'diagnosis' => 'Vulnus Excoriatum (Luka Lecet)',
                'treatment' => 'Pembersihan luka dengan NaCl 0.9%, pemberian antiseptik Povidone Iodine, dan balut kasa steril.',
                'prescription' => 'Asam Mefenamat 500mg (3x1 bila nyeri), Salep Antibiotik',
                'examiner_name' => 'Bidan Siti Aminah, A.Md.Keb',
                'notes' => 'Ganti perban setiap 2 hari di Polindes.',
            ],
        ];

        foreach ($medicalSamples as $item) {
            MedicalRecord::create($item);
        }
    }
}