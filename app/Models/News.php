<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Berita desa. Workflow: draft -> review -> published -> archived.
 * Kolom `category` (enum) adalah warisan versi lama; kategori aktif kini
 * berasal dari relasi newsCategory() (tabel news_categories).
 */
class News extends Model
{
    use SoftDeletes;

    public const STATUSES = [
        'draft' => 'Draft',
        'review' => 'Menunggu Review',
        'published' => 'Terbit',
        'archived' => 'Arsip',
    ];

    protected $fillable = [
        'title', 'slug', 'excerpt', 'content', 'category', 'image_path',
        'published_at', 'views_count', 'source_type', 'source_url',
        'village_relevance', 'scraped_at', 'created_by',
        'status', 'category_id', 'author_name', 'seo_title', 'meta_description',
        'read_time', 'image_alt', 'image_caption', 'thumbnail_path', 'gallery',
        'ai_generated', 'reviewed_by', 'published_by',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'scraped_at' => 'datetime',
            'village_relevance' => 'boolean',
            'views_count' => 'integer',
            'read_time' => 'integer',
            'gallery' => 'array',
            'ai_generated' => 'boolean',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function newsCategory(): BelongsTo
    {
        return $this->belongsTo(NewsCategory::class, 'category_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(NewsTag::class, 'news_news_tag', 'news_id', 'news_tag_id');
    }

    /** Hanya berita berstatus terbit DAN tanggal terbitnya sudah tiba. */
    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /** Hanya berita yang relevan langsung untuk Desa Penambangan (bukan info umum kecamatan). */
    public function scopeVillageOnly($query)
    {
        return $query->where('village_relevance', true);
    }

    public function scopeSearch($query, ?string $term)
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], mb_strtolower($term)).'%';

        return $query->where(function ($q) use ($like) {
            $q->whereRaw('LOWER(title) LIKE ?', [$like])
                ->orWhereRaw('LOWER(excerpt) LIKE ?', [$like]);
        });
    }

    public function isPublished(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getCategoryLabelAttribute(): string
    {
        return $this->newsCategory?->name ?? ($this->attributes['category'] ?? 'Umum');
    }

    public function getAuthorLabelAttribute(): string
    {
        return $this->author_name ?: ($this->author?->name ?? 'Admin Desa');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? asset('storage/'.ltrim($this->image_path, '/')) : null;
    }

    public function getThumbUrlAttribute(): ?string
    {
        $path = $this->thumbnail_path ?: $this->image_path;

        return $path ? asset('storage/'.ltrim($path, '/')) : null;
    }

    /** Label atribusi sumber yang ditampilkan di UI (anti-fabrikasi). */
    public function getSourceLabelAttribute(): string
    {
        return match ($this->source_type) {
            'kecamatan' => 'Sumber: Website Kecamatan Balongbendo',
            'kabupaten' => 'Sumber: Website Pemerintah Kabupaten Sidoarjo',
            'dummy' => 'Contoh/dummy - belum dari sumber resmi',
            default => 'Berita internal Desa Penambangan',
        };
    }
}
