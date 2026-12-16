<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommodityPriceHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'commodity_id',
        'price',
        'recorded_date',
        'updated_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'price'         => 'float',
            'recorded_date' => 'date',
        ];
    }

    public function commodity(): BelongsTo
    {
        return $this->belongsTo(Commodity::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}