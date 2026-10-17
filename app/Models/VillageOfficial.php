<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VillageOfficial extends Model
{
    protected $fillable = [
        'name', 'position', 'photo_path', 'order_number', 'is_active',
        'source_url', 'source_type', 'scraped_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'scraped_at' => 'datetime',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('order_number');
    }
}
