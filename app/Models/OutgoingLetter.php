<?php

namespace App\Models;

use App\Support\Like;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutgoingLetter extends Model
{
    public const APPROVAL = ['draft' => 'Draft', 'submitted' => 'Menunggu Persetujuan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];

    public const DELIVERY = ['not_sent' => 'Belum Dikirim', 'sent' => 'Terkirim'];

    protected $fillable = [
        'letter_number', 'destination', 'subject', 'letter_date', 'created_by', 'approval_status', 'approved_by', 'approved_at',
        'rejection_reason', 'delivery_status', 'sent_at', 'notes', 'attachment_path', 'attachment_name',
    ];

    protected function casts(): array
    {
        return ['letter_date' => 'date', 'approved_at' => 'datetime', 'sent_at' => 'datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Hanya draft/ditolak yang boleh diubah; surat yang sudah diajukan atau disetujui dikunci. */
    public function isEditable(): bool
    {
        return in_array($this->approval_status, ['draft', 'rejected'], true);
    }

    /** Nomor surat keluar per tahun: SK-2026-0001, dst. (diberikan saat disetujui). */
    public static function nextLetterNumber(int $year): string
    {
        $prefix = "SK-{$year}-";
        $last = static::where('letter_number', 'like', $prefix.'%')->orderByDesc('letter_number')->value('letter_number');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /** @param  array<string, mixed>  $f  q, approval, delivery, from, to (tanggal surat) */
    public function scopeFilter(Builder $query, array $f): Builder
    {
        $str = fn (string $k): string => is_string($f[$k] ?? null) ? trim($f[$k]) : '';
        $date = fn (string $k): ?string => preg_match('/^\d{4}-\d{2}-\d{2}$/', $str($k)) ? $str($k) : null;

        if (($q = $str('q')) !== '') {
            $like = Like::contains($q);
            $esc = Like::ESCAPE;
            $query->where(fn (Builder $w) => $w
                ->whereRaw("LOWER(COALESCE(letter_number, '')) LIKE ? {$esc}", [$like])
                ->orWhereRaw("LOWER(destination) LIKE ? {$esc}", [$like])
                ->orWhereRaw("LOWER(subject) LIKE ? {$esc}", [$like]));
        }
        if (array_key_exists($str('approval'), self::APPROVAL)) {
            $query->where('approval_status', $str('approval'));
        }
        if (array_key_exists($str('delivery'), self::DELIVERY)) {
            $query->where('delivery_status', $str('delivery'));
        }
        if ($from = $date('from')) {
            $query->whereDate('letter_date', '>=', $from);
        }
        if ($to = $date('to')) {
            $query->whereDate('letter_date', '<=', $to);
        }

        return $query;
    }
}
