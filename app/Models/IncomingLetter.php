<?php

namespace App\Models;

use App\Support\Like;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class IncomingLetter extends Model
{
    public const STATUSES = [
        'new' => 'Baru Diterima',
        'pending_disposition' => 'Menunggu Disposisi',
        'in_progress' => 'Diproses',
        'done' => 'Selesai',
        'archived' => 'Diarsipkan',
    ];

    public const PRIORITIES = ['low' => 'Rendah', 'normal' => 'Normal', 'high' => 'Tinggi', 'urgent' => 'Mendesak'];

    /** Transisi status yang sah (divalidasi di backend, bukan hanya di tampilan). */
    public const TRANSITIONS = [
        'new' => ['pending_disposition'],
        'pending_disposition' => ['in_progress', 'done'],
        'in_progress' => ['done'],
        'done' => ['archived'],
        'archived' => [],
    ];

    /** Status "perlu ditindaklanjuti" (belum selesai). */
    public const OPEN = ['new', 'pending_disposition', 'in_progress'];

    protected $fillable = [
        'agenda_number', 'letter_number', 'sender', 'subject', 'letter_date', 'received_date', 'priority', 'required_action',
        'status', 'recipient_id', 'notes', 'attachment_path', 'attachment_name', 'created_by',
    ];

    protected function casts(): array
    {
        return ['letter_date' => 'date', 'received_date' => 'date'];
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(IncomingLetterLog::class)->latest('created_at')->latest('id');
    }

    /** Disposisi yang dibuat dari surat ini (tabel dispositions, relasi morph). */
    public function dispositions(): MorphMany
    {
        return $this->morphMany(Disposition::class, 'related');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function canTransitionTo(string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$this->status] ?? [], true);
    }

    /** Nomor agenda berikutnya per tahun: SM-2026-0001, dst. (indeks unik mencegah ganda). */
    public static function nextAgendaNumber(int $year): string
    {
        $prefix = "SM-{$year}-";
        $last = static::where('agenda_number', 'like', $prefix.'%')->orderByDesc('agenda_number')->value('agenda_number');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /** @param  array<string, mixed>  $f  q, status, priority, from, to (tanggal diterima) */
    public function scopeFilter(Builder $query, array $f): Builder
    {
        $str = fn (string $k): string => is_string($f[$k] ?? null) ? trim($f[$k]) : '';
        $date = fn (string $k): ?string => preg_match('/^\d{4}-\d{2}-\d{2}$/', $str($k)) ? $str($k) : null;

        if (($q = $str('q')) !== '') {
            $like = Like::contains($q);
            $esc = Like::ESCAPE;
            $query->where(fn (Builder $w) => $w
                ->whereRaw("LOWER(agenda_number) LIKE ? {$esc}", [$like])
                ->orWhereRaw("LOWER(letter_number) LIKE ? {$esc}", [$like])
                ->orWhereRaw("LOWER(sender) LIKE ? {$esc}", [$like])
                ->orWhereRaw("LOWER(subject) LIKE ? {$esc}", [$like]));
        }

        $status = $str('status');
        if ($status === 'open') {
            $query->whereIn('status', self::OPEN);
        } elseif (array_key_exists($status, self::STATUSES)) {
            $query->where('status', $status);
        }

        if (array_key_exists($str('priority'), self::PRIORITIES)) {
            $query->where('priority', $str('priority'));
        }
        if ($from = $date('from')) {
            $query->whereDate('received_date', '>=', $from);
        }
        if ($to = $date('to')) {
            $query->whereDate('received_date', '<=', $to);
        }

        return $query;
    }
}
