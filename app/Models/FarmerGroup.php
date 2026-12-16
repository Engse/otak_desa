<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FarmerGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'leader_name',
        'dusun',
        'member_count',
        'phone',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'member_count' => 'integer',
        ];
    }

    public function lands(): HasMany
    {
        return $this->hasMany(AgriculturalLand::class);
    }

    public function getTotalAreaAttribute(): float
    {
        return (float) $this->lands()->sum('area_hectares');
    }
}