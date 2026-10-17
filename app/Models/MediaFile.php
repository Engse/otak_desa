<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MediaFile extends Model
{
    protected $fillable = [
        'disk', 'path', 'original_name', 'mime_type', 'size', 'width', 'height',
        'alt_text', 'category', 'uploaded_by',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** URL relatif terhadap host yang sedang dipakai (aman untuk 127.0.0.1 maupun domain). */
    public function getUrlAttribute(): string
    {
        return asset('storage/'.ltrim($this->path, '/'));
    }

    public function deleteFileFromDisk(): void
    {
        Storage::disk($this->disk ?: 'public')->delete($this->path);
    }
}
