<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApbdesItem extends Model
{
    protected $fillable = ['year', 'component', 'category', 'name', 'budget', 'realized', 'village_program_id', 'notes'];

    protected function casts(): array
    {
        return ['budget' => 'float', 'realized' => 'float'];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(VillageProgram::class, 'village_program_id');
    }

    public function getPercentageAttribute(): float
    {
        return $this->budget > 0 ? round($this->realized / $this->budget * 100, 1) : 0.0;
    }
}
