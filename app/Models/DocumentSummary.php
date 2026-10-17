<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentSummary extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_id',
        'summary',
        'key_points',
        'generated_by',
        'generated_by_user_id',
        'model_used',
    ];

    protected function casts(): array
    {
        return [
            'key_points' => 'array',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function generatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by_user_id');
    }
}
