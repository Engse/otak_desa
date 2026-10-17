<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SakipReport extends Model
{
    protected $fillable = [
        'year', 'title', 'doc_type', 'target_value', 'realized_value',
        'performance_score', 'summary', 'document_id',
    ];

    protected function casts(): array
    {
        return [
            'target_value' => 'float',
            'realized_value' => 'float',
            'performance_score' => 'float',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
