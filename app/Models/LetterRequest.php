<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class LetterRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_number',
        'user_id',
        'letter_type_id',
        'nik',
        'applicant_name',
        'phone_number',
        'address',
        'purpose',
        'status',
        'rejection_reason',
        'ai_check_result',
        'processed_by',
        'processed_at',
        'completed_at',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'processed_at' => 'datetime',
            'completed_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Email tujuan notifikasi: dari akun pemohon jika ada.
     * Return null jika warga tidak memiliki akun (pengajuan tanpa login).
     */
    public function getApplicantEmailAttribute(): ?string
    {
        return $this->applicant?->email;
    }

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(LetterRequestAttachment::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(LetterRequestLog::class)->latest('created_at');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(ServiceNotification::class);
    }

    public function archives(): HasMany
    {
        return $this->hasMany(ResidentArchive::class);
    }

    /** Disposisi yang merujuk ke pengajuan surat ini (polymorphic). */
    public function dispositions(): MorphMany
    {
        return $this->morphMany(Disposition::class, 'related');
    }

    /** Alert terkait pengajuan surat ini (mis. dokumen kurang lengkap). */
    public function alerts(): MorphMany
    {
        return $this->morphMany(DocumentAlert::class, 'alertable');
    }
}
