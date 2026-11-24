<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class VillageOfficial extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'title',
        'position',
        'period',
        'photo_path',
        'phone',
        'phone_number',
        'email',
        'email_official',
        'office_hours',
        'office_address',
        'vision',
        'mission',
        'missions',
        'bio',
        'order_number',
        'is_active',
        'source_url',
        'source_type',
        'scraped_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'scraped_at' => 'datetime',
            // 'missions' sengaja TANPA cast array: kolomnya text dan accessor
            // getMissionsAttribute() sudah menangani teks biasa maupun JSON lama.
            // Cast array akan meng-json_encode string dari "Profil Saya" sehingga
            // halaman publik menampilkan tanda kutip dan \n mentah.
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
        return ! empty($this->title)
            ? $this->name.', '.$this->title
            : ($this->name ?? '');
    }

    /** URL foto profil (fallback ke user atau asset). */
    public function getPhotoUrlAttribute(): ?string
    {
        $path = $this->photo_path ?: $this->user?->photo_path;
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http')) {
            return $path;
        }

        return Storage::disk('public')->exists($path)
            ? Storage::url($path)
            : asset('storage/'.$path);
    }

    public function getPhoneAttribute(): ?string
    {
        return $this->attributes['phone'] ?? $this->attributes['phone_number'] ?? null;
    }

    public function getPhoneNumberAttribute(): ?string
    {
        return $this->attributes['phone_number'] ?? $this->attributes['phone'] ?? null;
    }

    public function getEmailAttribute(): ?string
    {
        return $this->attributes['email'] ?? $this->attributes['email_official'] ?? null;
    }

    public function getEmailOfficialAttribute(): ?string
    {
        return $this->attributes['email_official'] ?? $this->attributes['email'] ?? null;
    }

    public function getMissionAttribute(): ?string
    {
        if (! empty($this->attributes['mission'])) {
            return $this->attributes['mission'];
        }
        if (! empty($this->attributes['missions'])) {
            $m = $this->attributes['missions'];
            if (is_string($m)) {
                $decoded = json_decode($m, true);
                if (is_array($decoded)) {
                    return implode("\n", $decoded);
                }
                return $m;
            }
            if (is_array($m)) {
                return implode("\n", $m);
            }
        }
        return null;
    }

    public function getMissionsAttribute(): ?string
    {
        return $this->getMissionAttribute();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('order_number');
    }
}
