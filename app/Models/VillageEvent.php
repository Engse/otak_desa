<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VillageEvent extends Model
{
    use HasFactory;

    /** Saran kategori pada form (teks bebas; kategori yang sudah ada di database ikut disarankan). */
    public const CATEGORY_SUGGESTIONS = [
        'Rapat', 'Musyawarah', 'Posyandu', 'Gotong Royong', 'Pelatihan', 'Kegiatan Desa', 'Budaya', 'Keagamaan', 'Pembangunan',
    ];

    protected $fillable = [
        'title',
        'slug',
        'description',
        'location',
        'category',
        'start_at',
        'end_at',
        'is_public',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'is_public' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Pengguna yang terakhir mengubah jadwal (null bila belum pernah diubah). */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** Sudah berlalu: berakhir (atau, tanpa jam selesai, dimulai) sebelum sekarang. */
    public function getHasPassedAttribute(): bool
    {
        return ($this->end_at ?? $this->start_at)?->isPast() ?? false;
    }
}
