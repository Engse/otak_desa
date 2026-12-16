<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AgriculturalLand extends Model
{
    use HasFactory;

    public const STATUSES = [
        'sehat'           => 'Sehat / Tumbuh Baik',
        'perlu_perhatian' => 'Perlu Perhatian',
        'terserang_hama'  => 'Terserang Hama / Penyakit',
        'siap_panen'      => 'Siap Panen',
        'panen_selesai'   => 'Panen Selesai',
    ];

    protected $fillable = [
        'land_code',
        'farmer_group_id',
        'owner_name',
        'dusun',
        'area_hectares',
        'commodity_name',
        'seed_variety',
        'planting_date',
        'estimated_harvest_date',
        'plant_status',
        'irrigation_type',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'area_hectares'          => 'float',
            'planting_date'          => 'date',
            'estimated_harvest_date' => 'date',
        ];
    }

    public function farmerGroup(): BelongsTo
    {
        return $this->belongsTo(FarmerGroup::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AgriculturalLog::class)->latest('activity_date')->latest('id');
    }

    public function harvestRecords(): HasMany
    {
        return $this->hasMany(HarvestRecord::class)->latest('harvest_date');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->plant_status] ?? ucfirst((string) $this->plant_status);
    }

    public static function nextLandCode(): string
    {
        $last = static::orderByDesc('id')->value('land_code');
        $num = $last && preg_match('/(\d+)$/', $last, $m) ? ((int) $m[1]) + 1 : 1;

        return sprintf('LHN-%03d', $num);
    }
}