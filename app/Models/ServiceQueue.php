<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel `service_queues` (antrean pelayanan). Diberi nama
 * ServiceQueue - bukan Queue - agar tidak rancu dengan facade
 * Illuminate\Support\Facades\Queue (job queue) bawaan Laravel.
 */
class ServiceQueue extends Model
{
    use HasFactory;

    protected $table = 'service_queues';

    protected $fillable = [
        'queue_number',
        'service_counter_id',
        'letter_type_id',
        'user_id',
        'resident_name',
        'phone_number',
        'status',
        'called_at',
        'served_at',
        'queue_date',
    ];

    protected function casts(): array
    {
        return [
            'called_at' => 'datetime',
            'served_at' => 'datetime',
            'queue_date' => 'date',
        ];
    }

    public function counter(): BelongsTo
    {
        return $this->belongsTo(ServiceCounter::class, 'service_counter_id');
    }

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
