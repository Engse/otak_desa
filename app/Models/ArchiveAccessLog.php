<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArchiveAccessLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'resident_archive_id',
        'user_id',
        'action',
        'ip_address',
        'accessed_at',
    ];

    protected function casts(): array
    {
        return [
            'accessed_at' => 'datetime',
        ];
    }

    public function archive(): BelongsTo
    {
        return $this->belongsTo(ResidentArchive::class, 'resident_archive_id');
    }

    /** Petugas yang mengakses arsip ini. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
