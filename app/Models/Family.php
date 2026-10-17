<?php

namespace App\Models;

use App\Support\Like;
use App\Support\ResidentOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Family extends Model
{
    protected $fillable = ['demo_id', 'no_kk', 'head_name', 'address', 'rt', 'rw', 'dusun'];

    public function residents(): HasMany
    {
        return $this->hasMany(Resident::class);
    }

    /** Kepala keluarga tercatat pada tabel penduduk (relasi anggota "Kepala Keluarga"). */
    public function head(): HasOne
    {
        return $this->hasOne(Resident::class)->where('family_relation', 'Kepala Keluarga');
    }

    /** Pengenal demo diturunkan dari ID baris (DEMO-KK-0001, dst.). */
    public static function demoIdFor(int $id): string
    {
        return sprintf('DEMO-KK-%04d', $id);
    }

    /** No. KK disamarkan untuk tampilan daftar. */
    public function getMaskedNoKkAttribute(): string
    {
        return ResidentOptions::mask($this->no_kk);
    }

    /** @param  array<string, mixed>  $f  q, dusun, rw, rt */
    public function scopeFilter(Builder $query, array $f): Builder
    {
        $str = fn (string $key): string => is_string($f[$key] ?? null) ? trim($f[$key]) : '';

        if (($q = $str('q')) !== '') {
            $like = Like::contains($q);
            $query->where(fn (Builder $w) => $w
                ->whereRaw('LOWER(families.head_name) LIKE ? '.Like::ESCAPE, [$like])
                ->orWhereRaw('LOWER(families.demo_id) LIKE ? '.Like::ESCAPE, [$like]));
        }
        foreach (['dusun', 'rw', 'rt'] as $field) {
            if (($v = $str($field)) !== '') {
                $query->where('families.'.$field, $v);
            }
        }

        return $query;
    }
}
