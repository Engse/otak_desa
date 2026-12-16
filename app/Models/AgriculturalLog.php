<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgriculturalLog extends Model
{
    use HasFactory;

    public const ACTIVITY_TYPES = [
        'pemupukan'         => 'Pemupukan',
        'penyiraman'        => 'Penyiraman / Irigasi',
        'pengendalian_hama' => 'Pengendalian Hama & Penyakit',
        'penyiangan'        => 'Penyiangan Gulma',
        'lainnya'           => 'Aktivitas Lainnya',
    ];

    protected $fillable = [
        'agricultural_land_id',
        'recorded_by',
        'activity_type',
        'activity_date',
        'material_used',
        'cost',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'cost'          => 'float',
        ];
    }

    public function land(): BelongsTo
    {
        return $this->belongsTo(AgriculturalLand::class, 'agricultural_land_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function getActivityLabelAttribute(): string
    {
        return self::ACTIVITY_TYPES[$this->activity_type] ?? ucfirst((string) $this->activity_type);
    }
}