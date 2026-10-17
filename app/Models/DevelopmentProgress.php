<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DevelopmentProgress extends Model
{
    use HasFactory;

    protected $fillable = [
        'village_program_id',
        'title',
        'percentage',
        'description',
        'photo',
        'location',
        'reported_by',
        'reported_at',
    ];

    protected function casts(): array
    {
        return [
            'percentage' => 'integer',
            'reported_at' => 'datetime',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(VillageProgram::class, 'village_program_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
