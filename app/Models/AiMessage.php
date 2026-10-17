<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiMessage extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'ai_conversation_id',
        'role',
        'message',
        'tokens_used',
        'response_time_ms',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'ai_conversation_id');
    }

    /** Dokumen-dokumen sumber yang dirujuk jawaban ini (jika role=assistant). */
    public function sources(): HasMany
    {
        return $this->hasMany(AiMessageSource::class);
    }
}
