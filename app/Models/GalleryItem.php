<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GalleryItem extends Model
{
    public const CATEGORIES = [
        'kegiatan-desa' => 'Kegiatan Desa',
        'pembangunan' => 'Pembangunan',
        'pelayanan' => 'Pelayanan',
        'sosial' => 'Sosial',
        'budaya' => 'Budaya',
    ];

    protected $fillable = ['title', 'category', 'caption', 'media_id', 'taken_at', 'is_published', 'sort_order', 'created_by'];

    protected function casts(): array
    {
        return [
            'taken_at' => 'date',
            'is_published' => 'boolean',
        ];
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'media_id');
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }
}
