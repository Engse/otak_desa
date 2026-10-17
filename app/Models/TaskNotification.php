<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class TaskNotification extends Model
{
    protected $fillable = [
        'user_id',
        'notifiable_type',
        'notifiable_id',
        'title',
        'message',
        'is_completed',
        'due_date',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_completed' => 'boolean',
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    /** Staff yang ditugaskan / perlu menindaklanjuti. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Bisa merujuk ke Disposition, Complaint, atau LetterRequest. */
    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }
}
