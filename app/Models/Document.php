<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'title',
        'slug',
        'description',
        'file_path',
        'file_name',
        'file_type',
        'file_size',
        'period',
        'access_level',
        'status',
        'views_count',
        'uploaded_by',
        'published_at',
        'year',
        'tags',
        'version',
        'extraction_status',
        'page_count',
        'indexed_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'indexed_at' => 'datetime',
            'views_count' => 'integer',
            'tags' => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DocumentCategory::class, 'category_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** Ringkasan aktif (paling baru) dari dokumen ini. */
    public function summary(): HasOne
    {
        return $this->hasOne(DocumentSummary::class)->latestOfMany();
    }

    public function summaries(): HasMany
    {
        return $this->hasMany(DocumentSummary::class);
    }

    /** Semua kutipan jawaban AI yang merujuk ke dokumen ini. */
    public function aiMessageSources(): HasMany
    {
        return $this->hasMany(AiMessageSource::class);
    }

    public function scopePublic($query)
    {
        return $query->where('access_level', 'public')->where('status', 'published');
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(DocumentChunk::class);
    }

    /**
     * Dokumen yang boleh dilihat/diunduh sebuah role. Dipakai juga oleh RAG
     * supaya AI tidak pernah membaca dokumen di luar hak akses penanya.
     *
     * @param  string  $role  public | staff | kades
     */
    public function scopeVisibleToRole($query, string $role)
    {
        return match ($role) {
            'kades' => $query->where('status', 'published'),
            'staff' => $query->where('status', 'published')->whereIn('access_level', ['public', 'staff']),
            default => $query->where('status', 'published')->where('access_level', 'public'),
        };
    }

    /** Otorisasi per-dokumen untuk halaman detail/unduh (bukan sekadar URL). */
    public function canBeAccessedBy(?User $user): bool
    {
        if ($this->access_level === 'public' && $this->status === 'published') {
            return true;
        }

        if (! $user || ! $user->isStaff() || ! $user->hasPermission('document.view')) {
            return false;
        }

        return $this->access_level === 'kades' ? $user->isKades() : true;
    }

    public function getFileExistsAttribute(): bool
    {
        return \Illuminate\Support\Facades\Storage::disk('local')->exists($this->file_path);
    }
}
