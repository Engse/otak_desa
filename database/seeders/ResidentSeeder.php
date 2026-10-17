<?php

namespace Database\Seeders;

use App\Models\Family;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * 120+ penduduk DUMMY. NIK & No. KK diawali "99" (kode provinsi yang tidak
 * ada) dan dibuat berurutan, jadi jelas bukan data pribadi nyata. Nama
 * disusun acak dari daftar nama umum. Generator bersifat deterministik
 * (mt_srand) agar hasil demo dan pengujian konsisten.
 */
class ResidentSeeder extends Seeder
{
    private const MALE = ['Budi', 'Andi', 'Agus', 'Slamet', 'Joko', 'Hendra', 'Rudi', 'Dedi', 'Eko', 'Bambang', 'Wahyu', 'Fajar', 'Imam', 'Yusuf', 'Rizky', 'Dimas', 'Hadi', 'Teguh', 'Arif', 'Bayu'];

    private const FEMALE = ['Siti', 'Dewi', 'Rina', 'Sri', 'Wati', 'Ani', 'Lina', 'Novi', 'Fitri', 'Yuni', 'Ratna', 'Maya', 'Indah', 'Nur', 'Putri', 'Lestari', 'Ayu', 'Rini', 'Devi', 'Sari'];

    private const LAST = ['Santoso', 'Pratama', 'Aminah', 'Lestari', 'Wijaya', 'Saputra', 'Hidayat', 'Kurniawan', 'Setiawan', 'Rahayu', 'Utami', 'Nugroho', 'Susanto', 'Purnomo', 'Firmansyah', 'Handayani', 'Permana', 'Wibowo'];

    private const ADULT_EDUCATION = ['SD/Sederajat', 'SMP/Sederajat', 'SMA/Sederajat', 'SMA/Sederajat', 'SMA/Sederajat', 'Diploma (D1-D3)', 'Sarjana (S1)', 'Sarjana (S1)', 'Pascasarjana (S2)', 'Tidak Tamat SD'];

    private const MALE_JOBS = ['Karyawan Swasta', 'Karyawan Swasta', 'Buruh Pabrik', 'Buruh Pabrik', 'Wiraswasta', 'Wiraswasta', 'Petani', 'Pedagang', 'PNS', 'Guru', 'Sopir', 'Buruh Harian Lepas'];

    private const FEMALE_JOBS = ['Mengurus Rumah Tangga', 'Mengurus Rumah Tangga', 'Mengurus Rumah Tangga', 'Karyawan Swasta', 'Pedagang', 'Wiraswasta', 'Guru', 'PNS', 'Buruh Pabrik'];

    public function run(): void
    {
        if (Resident::exists()) {
            return;
        }

        mt_srand(20260929);

        $dusunByRw = ['01' => 'Dusun A', '02' => 'Dusun B', '03' => 'Dusun C'];
        $residentCounter = 0;
        $familyCounter = 0;

        while ($residentCounter < 128) {
            $familyCounter++;
            $rw = array_rand($dusunByRw);
            $rt = sprintf('%02d', mt_rand(1, 4));
            $dusun = $dusunByRw[$rw];

            $headIsMale = mt_rand(1, 10) <= 8;
            $headAge = mt_rand(27, 68);
            $headName = $this->name($headIsMale ? 'L' : 'P');

            $family = Family::create([
                'no_kk' => '99'.sprintf('%014d', 20260000000000 + $familyCounter),
                'head_name' => $headName,
                'address' => "{$dusun}, RT {$rt} RW {$rw}, Desa Penambangan",
                'rt' => $rt,
                'rw' => $rw,
                'dusun' => $dusun,
            ]);

            $members = [['name' => $headName, 'gender' => $headIsMale ? 'L' : 'P', 'age' => $headAge, 'relation' => 'Kepala Keluarga']];

            $hasSpouse = $headAge >= 25 && mt_rand(1, 100) <= 85;
            if ($hasSpouse) {
                $spouseAge = max(20, $headAge + mt_rand(-6, 3));
                $members[] = ['name' => $this->name($headIsMale ? 'P' : 'L'), 'gender' => $headIsMale ? 'P' : 'L', 'age' => $spouseAge, 'relation' => 'Istri/Suami'];
            }

            if ($hasSpouse && $headAge >= 26) {
                $children = mt_rand(0, 3);
                for ($c = 0; $c < $children; $c++) {
                    $gender = mt_rand(0, 1) ? 'L' : 'P';
                    $members[] = ['name' => $this->name($gender), 'gender' => $gender, 'age' => mt_rand(0, max(1, min($headAge - 22, 30))), 'relation' => 'Anak'];
                }
            }

            if ($headAge <= 55 && mt_rand(1, 100) <= 15) {
                $gender = mt_rand(0, 1) ? 'L' : 'P';
                $members[] = ['name' => $this->name($gender), 'gender' => $gender, 'age' => min(88, $headAge + mt_rand(24, 32)), 'relation' => 'Orang Tua'];
            }

            foreach ($members as $member) {
                $residentCounter++;
                $age = $member['age'];

                Resident::create([
                    'family_id' => $family->id,
                    'nik' => '99'.sprintf('%014d', 30000000000000 + $residentCounter * 13),
                    'name' => $member['name'],
                    'gender' => $member['gender'],
                    'birth_place' => mt_rand(1, 10) <= 8 ? 'Sidoarjo' : 'Surabaya',
                    'birth_date' => now()->subYears($age)->subDays(mt_rand(0, 360))->toDateString(),
                    'education' => $this->education($age),
                    'occupation' => $this->occupation($age, $member['gender']),
                    'marital_status' => $this->marital($age, $member['relation']),
                    'family_relation' => $member['relation'],
                    'rt' => $rt,
                    'rw' => $rw,
                    'dusun' => $dusun,
                    'is_active' => true,
                ]);
            }
        }

        $this->enrich();
    }

    /**
     * Pengayaan DEMO (deterministik, berbasis ID, TANPA mt_rand supaya data lain tidak bergeser):
     * pengenal demo (DEMO-PEND-0001 / DEMO-KK-0001), agama, status verifikasi, tanggal ubah yang
     * tersebar, beberapa field sengaja kosong, dan 2 pasangan duplikat. Semua ini ADA agar fitur
     * Database Desa (kualitas data, verifikasi, riwayat) punya bahan nyata saat demo - bukan temuan palsu
     * tentang warga sungguhan.
     */
    private function enrich(): void
    {
        $verifierId = User::where('email', 'sekdes@penambangan.test')->value('id');

        foreach (Family::orderBy('id')->pluck('id') as $familyId) {
            DB::table('families')->where('id', $familyId)->update(['demo_id' => Family::demoIdFor($familyId)]);
        }

        foreach (Resident::orderBy('id')->get(['id', 'occupation', 'birth_place']) as $resident) {
            $id = $resident->id;
            $verified = ($id % 10) < 7;

            DB::table('residents')->where('id', $id)->update([
                'demo_id' => Resident::demoIdFor($id),
                'religion' => $this->religion($id),
                'data_status' => $verified ? 'verified' : 'needs_verification',
                'verified_at' => $verified ? now()->subDays($id % 30) : null,
                'verified_by' => $verified ? $verifierId : null,
                // Sebagian field sengaja kosong (data DEMO) agar pemeriksaan kualitas data punya temuan.
                'occupation' => $id % 16 === 5 ? null : $resident->occupation,
                'birth_place' => $id % 23 === 3 ? null : $resident->birth_place,
                'updated_at' => now()->subDays($id % 45)->subMinutes(($id * 7) % 600),
            ]);
        }

        // Dua pasangan duplikat DEMO (nama + tanggal lahir + jenis kelamin sama, KK berbeda).
        $host = Resident::find(80)?->family ?? Family::first();
        foreach ([10, 55] as $n => $sourceId) {
            $source = Resident::find($sourceId);
            if (! $source || ! $host) {
                continue;
            }

            $copy = Resident::create([
                'family_id' => $host->id,
                'nik' => '99'.sprintf('%014d', 30000000000000 + (900 + $n) * 13),
                'name' => $source->name,
                'gender' => $source->gender,
                'birth_place' => $source->birth_place ?? 'Sidoarjo',
                'birth_date' => $source->birth_date?->toDateString(),
                'religion' => $source->religion,
                'education' => $source->education,
                'occupation' => $source->occupation ?? 'Wiraswasta',
                'marital_status' => $source->marital_status,
                'family_relation' => 'Famili Lain',
                'rt' => $host->rt,
                'rw' => $host->rw,
                'dusun' => $host->dusun,
                'is_active' => true,
                'data_status' => 'needs_verification',
            ]);
            DB::table('residents')->where('id', $copy->id)->update(['demo_id' => Resident::demoIdFor($copy->id)]);
        }
    }

    private function religion(int $id): string
    {
        return match (true) {
            $id % 40 === 0 => 'Katolik',
            $id % 25 === 0 => 'Kristen',
            $id % 60 === 7 => 'Hindu',
            default => 'Islam',
        };
    }

    private function name(string $gender): string
    {
        $first = $gender === 'L' ? self::MALE : self::FEMALE;

        return $first[array_rand($first)].' '.self::LAST[array_rand(self::LAST)];
    }

    private function education(int $age): string
    {
        return match (true) {
            $age < 6 => 'Belum Sekolah',
            $age <= 12 => 'SD/Sederajat',
            $age <= 15 => 'SMP/Sederajat',
            $age <= 18 => 'SMA/Sederajat',
            default => self::ADULT_EDUCATION[array_rand(self::ADULT_EDUCATION)],
        };
    }

    private function occupation(int $age, string $gender): string
    {
        if ($age < 7) {
            return 'Belum/Tidak Bekerja';
        }
        if ($age <= 20) {
            return 'Pelajar/Mahasiswa';
        }
        if ($age >= 62) {
            return ['Pensiunan', 'Petani', 'Mengurus Rumah Tangga', 'Belum/Tidak Bekerja'][mt_rand(0, 3)];
        }

        $jobs = $gender === 'L' ? self::MALE_JOBS : self::FEMALE_JOBS;

        return $jobs[array_rand($jobs)];
    }

    private function marital(int $age, string $relation): string
    {
        if ($relation === 'Anak' || $age < 21) {
            return 'Belum Kawin';
        }
        if ($relation === 'Kepala Keluarga' || $relation === 'Istri/Suami') {
            return 'Kawin';
        }

        return $age >= 60 ? 'Cerai Mati' : 'Kawin';
    }
}
