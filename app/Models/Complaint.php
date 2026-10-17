<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Complaint extends Model
{
    use HasFactory;

    protected $fillable = [
        'complaint_number',
        'user_id',
        'reporter_name',
        'reporter_contact',
        'reporter_nik',
        'tracking_code',
        'category',
        'subject',
        'description',
        'attachment',
        'location',
        'status',
        'priority',
        'submitted_at',
        'resolved_at',
    ];

    protected $hidden = ['tracking_code', 'reporter_nik'];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(ComplaintResponse::class)->oldest('created_at');
    }

    /** Disposisi yang merujuk ke pengaduan ini (polymorphic). */
    public function dispositions(): MorphMany
    {
        return $this->morphMany(Disposition::class, 'related');
    }

    public function taskNotifications(): MorphMany
    {
        return $this->morphMany(TaskNotification::class, 'notifiable');
    }
}
