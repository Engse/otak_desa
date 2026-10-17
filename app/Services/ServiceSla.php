<?php

namespace App\Services;

use App\Models\LetterRequest;
use Illuminate\Support\Collection;

/**
 * SLA pelayanan surat: batas waktu = submitted_at + letter_types.processing_days (hari kalender; bawaan 3 hari
 * bila jenis surat tidak ditemukan). SATU-SATUNYA sumber angka "melewati SLA": dipakai dashboard Kades, dashboard
 * staf, filter daftar pelayanan, dan InsightService (yang mendelegasikan ke sini).
 *
 * Status "Perlu Perbaikan" tidak menjalankan jam SLA: waktu tunggu ada pada pemohon.
 * Volume desa kecil, jadi dihitung di PHP agar portabel (aritmetika tanggal SQL berbeda antar database).
 */
class ServiceSla
{
    /** Status "belum selesai" (untuk filter & kartu). */
    public const OPEN = ['submitted', 'verified', 'processing', 'needs_revision', 'approved'];

    /** Status yang jam SLA-nya berjalan (OPEN tanpa needs_revision). */
    public const SLA_RUNNING = ['submitted', 'verified', 'processing', 'approved'];

    public const DEFAULT_DAYS = 3;

    /** @return Collection<int, int> ID permohonan yang sudah melewati batas layanan. */
    public function overdueIds(): Collection
    {
        return LetterRequest::with('letterType:id,processing_days')
            ->whereIn('status', self::SLA_RUNNING)
            ->get(['id', 'letter_type_id', 'submitted_at'])
            ->filter(fn (LetterRequest $r) => $r->submitted_at
                && $r->submitted_at->copy()->addDays((int) ($r->letterType?->processing_days ?? self::DEFAULT_DAYS))->isPast())
            ->pluck('id')
            ->values();
    }

    public function overdueCount(): int
    {
        return $this->overdueIds()->count();
    }
}
