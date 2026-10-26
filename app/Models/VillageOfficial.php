<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class VillageOfficial extends Model
{
    protected $fillable = [
        'user_id',
        'name', 'title', 'position', 'period',
        'photo_path',
        'phone', 'email_official', 'office_hours',
        'vision', 'mission', 'bio',
        'order_number', 'is_active',
        'source_url', 'source_type', 'scraped_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active'  => 'boolean',
            'scraped_at' => 'datetime',
        ];
    }

    /** Relasi ke akun user yang mengelola profil ini. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Nama lengkap dengan gelar (mis. "Helmy Firmansyah, S.H."). */
    public function getFullNameAttribute(): string
    {
        return $this->title
            ? $this->name.', '.$this->title
            : $this->name;
    }

    /** URL foto profil (fallback ke null jika belum ada). */
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? Storage::url($this->photo_path) : null;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('order_number');
    }
}
