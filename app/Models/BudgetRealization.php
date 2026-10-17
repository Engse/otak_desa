<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetRealization extends Model
{
    use HasFactory;

    protected $fillable = [
        'village_program_id',
        'period_year',
        'period_month',
        'type',
        'planned_amount',
        'realized_amount',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'planned_amount' => 'decimal:2',
            'realized_amount' => 'decimal:2',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(VillageProgram::class, 'village_program_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** Persentase realisasi terhadap rencana. */
    public function getAchievementPercentAttribute(): float
    {
        if ((float) $this->planned_amount <= 0) {
            return 0;
        }

        return round(((float) $this->realized_amount / (float) $this->planned_amount) * 100, 2);
    }
}
