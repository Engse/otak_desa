<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'nik',
        'email',
        'phone_number',
        'password',
        'pin',
        'role',
        'staff_role_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'pin',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            // FIX AUDIT FASE 1: PIN sebelumnya disimpan & dibandingkan plaintext.
            // Cast 'hashed' otomatis meng-hash nilai baru dengan Hash::make()
            // saat disimpan (sama seperti password), dan StaffAuthController
            // memverifikasinya lewat Hash::check(), bukan perbandingan '=='.
            'pin' => 'hashed',
        ];
    }

    public function isKades(): bool
    {
        return $this->role === 'kades';
    }

    /**
     * Arahkan notifikasi mail ke email user ini.
     * Digunakan oleh ServiceStatusUpdated dan notifikasi lain.
     */
    public function routeNotificationForMail(): string
    {
        return $this->email;
    }

    public function isStaff(): bool
    {
        return in_array($this->role, ['staff', 'kades'], true);
    }

    /** Cache slug permission per-instance supaya tidak query berulang dalam satu request. */
    protected ?Collection $permissionSlugCache = null;

    /**
     * RBAC: Kepala Desa memegang semua izin; staff lain mengikuti izin pada
     * jabatannya (staff_roles -> permissions). Warga tidak punya izin apa pun.
     */
    public function hasPermission(string $slug): bool
    {
        if (! $this->isStaff()) {
            return false;
        }

        if ($this->isKades()) {
            return true;
        }

        return $this->permissionSlugs()->contains($slug);
    }

    /** @param  array<int, string>  $slugs  true bila punya SALAH SATU izin. */
    public function hasAnyPermission(array $slugs): bool
    {
        foreach ($slugs as $slug) {
            if ($this->hasPermission($slug)) {
                return true;
            }
        }

        return false;
    }

    public function permissionSlugs(): Collection
    {
        if ($this->permissionSlugCache === null) {
            $this->permissionSlugCache = $this->staff_role_id
                ? $this->staffRole()->with('permissions')->first()?->permissions->pluck('slug') ?? collect()
                : collect();
        }

        return $this->permissionSlugCache;
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /** Jabatan/posisi perangkat desa (untuk akun staff/kades). */
    public function staffRole(): BelongsTo
    {
        return $this->belongsTo(StaffRole::class);
    }

    // --- Modul 1: Knowledge Desa ---
    public function uploadedDocuments(): HasMany
    {
        return $this->hasMany(Document::class, 'uploaded_by');
    }

    // --- Modul 2: Pelayanan Masyarakat ---
    public function letterRequests(): HasMany
    {
        return $this->hasMany(LetterRequest::class);
    }

    public function processedLetterRequests(): HasMany
    {
        return $this->hasMany(LetterRequest::class, 'processed_by');
    }

    // --- Modul 3: Arsip Masyarakat ---
    public function residentArchives(): HasMany
    {
        return $this->hasMany(ResidentArchive::class);
    }

    // --- Modul 4: Manajemen Kantor Desa ---
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function dispositionsSent(): HasMany
    {
        return $this->hasMany(Disposition::class, 'from_user_id');
    }

    public function dispositionsReceived(): HasMany
    {
        return $this->hasMany(Disposition::class, 'to_user_id');
    }

    public function taskNotifications(): HasMany
    {
        return $this->hasMany(TaskNotification::class);
    }

    // --- Modul 5: Dashboard & Monitoring ---
    public function villagePrograms(): HasMany
    {
        return $this->hasMany(VillageProgram::class, 'pic_user_id');
    }

    // --- Modul 6: AI Desa ---
    public function aiConversations(): HasMany
    {
        return $this->hasMany(AiConversation::class);
    }
}
