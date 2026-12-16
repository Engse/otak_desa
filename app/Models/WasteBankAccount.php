<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WasteBankAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'account_number',
        'family_id',
        'holder_name',
        'dusun',
        'rt',
        'rw',
        'phone',
        'total_weight_kg',
        'points_balance',
        'cash_balance',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'total_weight_kg' => 'float',
            'points_balance'  => 'integer',
            'cash_balance'    => 'float',
            'is_active'       => 'boolean',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(WasteDeposit::class)->latest('deposit_date')->latest('id');
    }

    public static function nextAccountNumber(): string
    {
        $year = now()->year;
        $prefix = "BS-{$year}-";
        $last = static::where('account_number', 'like', $prefix.'%')->orderByDesc('account_number')->value('account_number');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return sprintf('BS-%d-%03d', $year, $next);
    }
}