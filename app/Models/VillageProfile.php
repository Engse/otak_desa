<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Konfigurasi identitas & konten profil desa (single row, diakses lewat
 * VillageProfile::current()). Field source_* mencatat asal data publik
 * agar bisa ditelusuri (lihat catatan anti-fabrikasi di master prompt).
 */
class VillageProfile extends Model
{
    protected $fillable = [
        'village_name', 'district_name', 'regency_name', 'province_name',
        'vision', 'missions', 'history', 'welcome_message',
        'office_address', 'office_phone', 'office_email', 'service_hours',
        'dusun_count', 'boundaries',
        'source_url', 'source_type', 'source_note', 'scraped_at',
    ];

    protected function casts(): array
    {
        return [
            'missions' => 'array',
            'boundaries' => 'array',
            'scraped_at' => 'datetime',
        ];
    }

    /** Ambil baris profil aktif, atau buat default kosong bila belum di-seed. */
    public static function current(): self
    {
        return static::query()->latest('id')->first() ?? new static([
            'village_name' => 'Desa Penambangan',
            'district_name' => 'Kecamatan Balongbendo',
            'regency_name' => 'Kabupaten Sidoarjo',
            'province_name' => 'Jawa Timur',
        ]);
    }
}
