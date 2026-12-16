<?php

namespace App\Models;

use App\Support\Like;
use App\Support\ResidentOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Resident extends Model
{
    protected $fillable = [
        'demo_id', 'family_id', 'nik', 'name', 'gender', 'birth_place', 'birth_date', 'religion',
        'education', 'occupation', 'marital_status', 'family_relation', 'rt', 'rw', 'dusun', 'is_active',
        'data_status', 'verified_at', 'verified_by', 'archived_at', 'archive_reason',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'is_active' => 'boolean',
            'verified_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function childGrowthRecords(): HasMany
    {
        return $this->hasMany(ChildGrowthRecord::class);
    }

    public function elderlyHealthRecords(): HasMany
    {
        return $this->hasMany(ElderlyHealthRecord::class);
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** Pengenal demo diturunkan dari ID baris (DEMO-PEND-0001, dst.) agar tidak bisa bentrok. */
    public static function demoIdFor(int $id): string
    {
        return sprintf('DEMO-PEND-%04d', $id);
    }

    /** NIK disamarkan untuk tampilan daftar: 3515********1234 */
    public function getMaskedNikAttribute(): string
    {
        return ResidentOptions::mask($this->nik);
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birth_date?->age;
    }

    /** Label field wajib yang masih kosong; array kosong = data lengkap. */
    public function missingFields(): array
    {
        $missing = [];
        foreach (ResidentOptions::REQUIRED_FIELDS as $field => $label) {
            $value = $this->{$field};
            if ($value === null || (is_string($value) && trim($value) === '')) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    /** Data lengkap = semua field wajib terisi (dihitung dari isian, bukan status verifikasi). */
    public function scopeComplete(Builder $query): Builder
    {
        foreach (ResidentOptions::REQUIRED_FIELDS as $field => $label) {
            $query->whereNotNull($field);
            if (! in_array($field, ['birth_date', 'family_id'], true)) {
                $query->where($field, '<>', '');
            }
        }

        return $query;
    }

    /** Kebalikan scopeComplete: minimal satu field wajib kosong. */
    public function scopeIncomplete(Builder $query): Builder
    {
        return $query->where(function (Builder $w) {
            foreach (ResidentOptions::REQUIRED_FIELDS as $field => $label) {
                $w->orWhereNull($field);
                if (! in_array($field, ['birth_date', 'family_id'], true)) {
                    $w->orWhere($field, '');
                }
            }
        });
    }

    /** Penduduk aktif lain dengan nama (tanpa beda huruf besar/kecil) + tanggal lahir + jenis kelamin yang sama. */
    public function scopePotentialDuplicate(Builder $query): Builder
    {
        return $query->where('residents.is_active', true)->whereExists(function ($sub) {
            $sub->selectRaw('1')->from('residents as dup')
                ->whereColumn('dup.id', '<>', 'residents.id')
                ->where('dup.is_active', true)
                ->whereRaw('LOWER(dup.name) = LOWER(residents.name)')
                ->whereColumn('dup.birth_date', 'residents.birth_date')
                ->whereColumn('dup.gender', 'residents.gender');
        });
    }

    /**
     * Filter daftar penduduk. Dipakai BERSAMA oleh daftar, ekspor, dan kartu statistik,
     * sehingga "ekspor mengikuti filter" otomatis benar. Semua nilai disaring (daftar putih / regex).
     *
     * @param  array<string, mixed>  $f  q, dusun, rw, rt, gender, age_group, data_status, quality, status, updated_from, updated_to, family_id
     */
    public function scopeFilter(Builder $query, array $f): Builder
    {
        $str = fn (string $key): string => is_string($f[$key] ?? null) ? trim($f[$key]) : '';
        $date = fn (string $key): ?string => preg_match('/^\d{4}-\d{2}-\d{2}$/', $str($key)) ? $str($key) : null;

        // Status arsip: default hanya penduduk aktif.
        $status = $str('status');
        if ($status === 'archived') {
            $query->where('residents.is_active', false);
        } elseif ($status !== 'all') {
            $query->where('residents.is_active', true);
        }

        if (($q = $str('q')) !== '') {
            $like = Like::contains($q);
            $query->where(fn (Builder $w) => $w
                ->whereRaw('LOWER(residents.name) LIKE ? '.Like::ESCAPE, [$like])
                ->orWhereRaw('LOWER(residents.demo_id) LIKE ? '.Like::ESCAPE, [$like]));
        }

        if (($v = $str('dusun')) !== '') {
            $query->where('residents.dusun', $v);
        }
        if (($v = $str('rw')) !== '') {
            $query->where('residents.rw', $v);
        }
        if (($v = $str('rt')) !== '') {
            $query->where('residents.rt', $v);
        }
        if (in_array($str('gender'), ['L', 'P'], true)) {
            $query->where('residents.gender', $str('gender'));
        }
        if (array_key_exists($str('data_status'), ResidentOptions::DATA_STATUSES)) {
            $query->where('residents.data_status', $str('data_status'));
        }
        if (ctype_digit($str('family_id')) && $str('family_id') !== '') {
            $query->where('residents.family_id', (int) $str('family_id'));
        }

        if ($range = ResidentOptions::birthDateRange($str('age_group'))) {
            [$earliest, $latest] = $range;
            // whereDate (bukan where biasa): SQLite menyimpan kolom date dengan komponen jam.
            $query->whereNotNull('residents.birth_date')->whereDate('residents.birth_date', '<=', $latest);
            if ($earliest !== null) {
                $query->whereDate('residents.birth_date', '>=', $earliest);
            }
        }

        match ($str('quality')) {
            'complete' => $query->complete(),
            'incomplete' => $query->incomplete(),
            'duplicate' => $query->potentialDuplicate(),
            default => null,
        };

        if ($from = $date('updated_from')) {
            $query->whereDate('residents.updated_at', '>=', $from);
        }
        if ($to = $date('updated_to')) {
            $query->whereDate('residents.updated_at', '<=', $to);
        }

        return $query;
    }

    /** Urutkan memakai daftar putih kolom; arah selain "desc" dianggap "asc". Selalu ada pemecah seri id. */
    public function scopeSortBy(Builder $query, ?string $column, ?string $direction): Builder
    {
        $column = ResidentOptions::SORTABLE[$column ?? ''] ?? 'name';
        $direction = strtolower((string) $direction) === 'desc' ? 'desc' : 'asc';

        return $query->orderBy('residents.'.$column, $direction)->orderBy('residents.id');
    }
}