<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Commodity extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'Pangan Pokok' => 'Pangan Pokok',
        'Hortikultura' => 'Hortikultura',
        'Sayuran'      => 'Sayuran',
        'Palawija'     => 'Palawija',
    ];

    protected $fillable = [
        'name',
        'slug',
        'category',
        'unit',
        'current_price',
        'previous_price',
        'trend',
        'change_percent',
        'market_source',
        'last_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'current_price'   => 'float',
            'previous_price'  => 'float',
            'change_percent'  => 'float',
            'last_updated_at' => 'datetime',
        ];
    }

    public function histories(): HasMany
    {
        return $this->hasMany(CommodityPriceHistory::class)->orderBy('recorded_date');
    }

    public function getPriceDiffAttribute(): float
    {
        if ($this->previous_price === null) {
            return 0.0;
        }

        return $this->current_price - $this->previous_price;
    }

    public function getTrendLabelAttribute(): string
    {
        return match ($this->trend) {
            'up'   => 'Naik',
            'down' => 'Turun',
            default => 'Stabil',
        };
    }
}