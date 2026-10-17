<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Disposition extends Model
{
    use HasFactory;

    protected $fillable = [
        'disposition_number',
        'from_user_id',
        'to_user_id',
        'related_type',
        'related_id',
        'subject',
        'instruction',
        'status',
        'due_date',
        'completed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    /** Bisa merujuk ke Complaint atau LetterRequest. */
    public function related(): MorphTo
    {
        return $this->morphTo();
    }

    public function taskNotifications(): MorphMany
    {
        return $this->morphMany(TaskNotification::class, 'notifiable');
    }
}
