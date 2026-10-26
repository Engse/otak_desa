<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ResidentArchive extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'letter_request_id',
        'letter_type_id',
        'nik',
        'resident_name',
        'user_id',
        'document_name',
        'file_path',
        'file_type',
        'file_size_kb',
        'description',
        'archived_by',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
        ];
    }

    public function letterRequest(): BelongsTo
    {
        return $this->belongsTo(LetterRequest::class);
    }

    /** Jenis layanan - dipakai untuk mengelompokkan arsip. */
    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    /**
     * Penduduk pemilik arsip ini (via NIK — bukan FK konvensional).
     * Arsip bisa ada meski penduduk belum terdaftar di database desa,
     * sehingga relasi nullable (return null jika NIK tidak ditemukan).
     *
     * BUG FIX: Relasi ini sebelumnya salah mengarah ke User::class.
     */
    public function resident(): HasOne
    {
        return $this->hasOne(Resident::class, 'nik', 'nik');
    }

    /**
     * Pengguna (staff) yang mengupload dokumen ini ke sistem.
     * Sebelumnya relasi ini bernama resident() dan mengarah ke User::class — sudah diperbaiki.
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Staff yang mengarsipkan dokumen ini (pencatat arsip). */
    public function archivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(ArchiveAccessLog::class);
    }
}
