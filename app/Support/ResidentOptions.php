<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Daftar nilai referensi Database Desa. Dipakai bersama oleh validasi (FormRequest),
 * form, filter, import CSV, dan seeder agar tidak ada daftar ganda yang saling berbeda.
 */
class ResidentOptions
{
    public const GENDERS = ['L' => 'Laki-laki', 'P' => 'Perempuan'];

    public const RELIGIONS = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Kepercayaan'];

    public const MARITAL = ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'];

    public const RELATIONS = ['Kepala Keluarga', 'Istri/Suami', 'Anak', 'Orang Tua', 'Mertua', 'Menantu', 'Cucu', 'Famili Lain'];

    public const EDUCATIONS = [
        'Belum Sekolah', 'Tidak Tamat SD', 'SD/Sederajat', 'SMP/Sederajat', 'SMA/Sederajat',
        'Diploma (D1-D3)', 'Sarjana (S1)', 'Pascasarjana (S2)',
    ];

    /** Status alur verifikasi data (kolom residents.data_status). */
    public const DATA_STATUSES = [
        'verified' => 'Terverifikasi',
        'needs_verification' => 'Perlu Verifikasi',
    ];

    /** Kelompok umur untuk filter: kode => [label, umur minimum, umur maksimum|null]. */
    public const AGE_GROUPS = [
        'balita' => ['Balita (0–5)', 0, 5],
        'anak' => ['Anak (6–12)', 6, 12],
        'remaja' => ['Remaja (13–17)', 13, 17],
        'dewasa' => ['Dewasa (18–59)', 18, 59],
        'lansia' => ['Lansia (60+)', 60, null],
    ];

    /**
     * Field yang harus terisi agar data penduduk disebut LENGKAP.
     * (kelengkapan dihitung dari isian, bukan dari kolom status).
     */
    public const REQUIRED_FIELDS = [
        'birth_place' => 'Tempat lahir',
        'birth_date' => 'Tanggal lahir',
        'religion' => 'Agama',
        'education' => 'Pendidikan',
        'occupation' => 'Pekerjaan',
        'marital_status' => 'Status perkawinan',
        'family_relation' => 'Hubungan keluarga',
        'family_id' => 'Keluarga (KK)',
        'dusun' => 'Dusun',
    ];

    /** Kolom yang boleh dipakai untuk pengurutan (daftar putih; mencegah injeksi ORDER BY). */
    public const SORTABLE = [
        'demo_id' => 'demo_id',
        'name' => 'name',
        'gender' => 'gender',
        'birth_date' => 'birth_date',
        'dusun' => 'dusun',
        'rt' => 'rt',
        'data_status' => 'data_status',
        'updated_at' => 'updated_at',
    ];

    /** Batas [lahir paling awal, lahir paling akhir] untuk satu kelompok umur, atau null bila kode tidak dikenal. */
    public static function birthDateRange(string $group, ?CarbonInterface $today = null): ?array
    {
        if (! isset(self::AGE_GROUPS[$group])) {
            return null;
        }

        [, $min, $max] = self::AGE_GROUPS[$group];
        $today = ($today ?? now())->copy()->startOfDay();

        // Berumur >= $min  <=>  lahir pada atau sebelum (hari ini - $min tahun).
        $latest = $today->copy()->subYears($min)->toDateString();
        // Berumur <= $max  <=>  lahir setelah (hari ini - ($max+1) tahun).
        $earliest = $max === null ? null : $today->copy()->subYears($max + 1)->addDay()->toDateString();

        return [$earliest, $latest];
    }

    /** NIK/No. KK disamarkan: 3515********1234. Nilai pendek dikembalikan apa adanya. */
    public static function mask(?string $value): string
    {
        $value = (string) $value;
        $length = strlen($value);

        return $length >= 8 ? substr($value, 0, 4).str_repeat('*', $length - 8).substr($value, -4) : $value;
    }
}
