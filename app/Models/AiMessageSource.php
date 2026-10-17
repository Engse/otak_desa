<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabel meta yang menghubungkan jawaban AI dengan dokumen sumber asli
 * di modul Knowledge Desa - menopang fitur "Menampilkan sumber dokumen
 * dari setiap jawaban".
 */
class AiMessageSource extends Model
{
    use HasFactory;

    protected $fillable = [
        'ai_message_id',
        'document_id',
        'excerpt',
        'relevance_score',
        'page_number',
    ];

    protected function casts(): array
    {
        return [
            'relevance_score' => 'float',
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(AiMessage::class, 'ai_message_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
