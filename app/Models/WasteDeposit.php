<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WasteDeposit extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'organik' => ['label' => 'Organik (Sisa Dapur/Daun)', 'rate' => 800,  'points_per_kg' => 5],
        'plastik' => ['label' => 'Anorganik - Plastik',        'rate' => 2500, 'points_per_kg' => 15],
        'kertas'  => ['label' => 'Anorganik - Kertas/Kardus',  'rate' => 1800, 'points_per_kg' => 10],
        'logam'   => ['label' => 'Anorganik - Logam/Kaleng',   'rate' => 4500, 'points_per_kg' => 25],
        'kaca'    => ['label' => 'Anorganik - Kaca/Botol',     'rate' => 1200, 'points_per_kg' => 8],
    ];

    protected $fillable = [
        'waste_bank_account_id',
        'deposit_date',
        'waste_category',
        'weight_kg',
        'price_per_kg',
        'total_value',
        'points_earned',
        'recorded_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'deposit_date'  => 'date',
            'weight_kg'     => 'float',
            'price_per_kg'  => 'float',
            'total_value'   => 'float',
            'points_earned' => 'integer',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(WasteBankAccount::class, 'waste_bank_account_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->waste_category]['label'] ?? ucfirst((string) $this->waste_category);
    }
}