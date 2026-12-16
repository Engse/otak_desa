<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnvironmentalReport extends Model
{
    use HasFactory;

    public const ISSUE_TYPES = [
        'tumpukan_sampah'   => 'Titik Tumpukan Sampah Liar',
        'saluran_tersumbat' => 'Saluran Air / Got Tersumbat Sampah',
        'pembakaran_liar'   => 'Pembakaran Sampah Terbuka',
        'pencemaran_air'    => 'Pencemaran Limbah / Sungai',
        'lainnya'           => 'Masalah Lingkungan Lainnya',
    ];

    public const STATUSES = [
        'dilaporkan' => 'Dilaporkan',
        'diproses'   => 'Diproses',
        'selesai'    => 'Selesai',
    ];

    protected $fillable = [
        'report_number',
        'reporter_name',
        'reporter_phone',
        'dusun',
        'location_detail',
        'issue_type',
        'description',
        'photo_path',
        'status',
        'staff_notes',
        'handled_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function getIssueLabelAttribute(): string
    {
        return self::ISSUE_TYPES[$this->issue_type] ?? ucfirst((string) $this->issue_type);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public static function nextReportNumber(): string
    {
        $year = now()->year;
        $prefix = "LPR-{$year}-";
        $last = static::where('report_number', 'like', $prefix.'%')->orderByDesc('report_number')->value('report_number');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return sprintf('LPR-%d-%04d', $year, $next);
    }
}