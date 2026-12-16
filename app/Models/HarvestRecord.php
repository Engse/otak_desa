<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HarvestRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'agricultural_land_id',
        'commodity_name',
        'seed_variety',
        'harvest_date',
        'area_hectares',
        'yield_ton',
        'productivity_ton_per_ha',
        'weather_condition',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'harvest_date'            => 'date',
            'area_hectares'           => 'float',
            'yield_ton'               => 'float',
            'productivity_ton_per_ha' => 'float',
        ];
    }

    public function land(): BelongsTo
    {
        return $this->belongsTo(AgriculturalLand::class, 'agricultural_land_id');
    }
}