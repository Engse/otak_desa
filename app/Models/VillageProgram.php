<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class VillageProgram extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description',
        'category',
        'budget_planned',
        'funding_source',
        'start_date',
        'end_date',
        'status',
        'pic_user_id',
    ];

    protected function casts(): array
    {
        return [
            'budget_planned' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /** Penanggung jawab program. */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function budgetRealizations(): HasMany
    {
        return $this->hasMany(BudgetRealization::class);
    }

    public function developmentProgresses(): HasMany
    {
        return $this->hasMany(DevelopmentProgress::class)->latest('reported_at');
    }

    public function alerts(): MorphMany
    {
        return $this->morphMany(DocumentAlert::class, 'alertable');
    }

    /** Total realisasi anggaran (semua periode) untuk program ini. */
    public function getTotalRealizedAttribute(): float
    {
        return (float) $this->budgetRealizations()->sum('realized_amount');
    }

    /** Progress terakhir yang dilaporkan, dalam persen. */
    public function getLatestProgressAttribute(): int
    {
        return (int) ($this->developmentProgresses()->value('percentage') ?? 0);
    }
}
