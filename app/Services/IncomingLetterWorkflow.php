<?php

namespace App\Services;

use App\Models\IncomingLetter;
use App\Models\IncomingLetterLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur surat masuk. SEMUA perubahan status melewati kelas ini: transisi divalidasi di backend,
 * disimpan ke database (incoming_letters + incoming_letter_logs) dan dicatat di audit log.
 *
 *   Baru Diterima -> Menunggu Disposisi -> Diproses -> Selesai -> Diarsipkan
 *
 * "Selesai" ditolak selama masih ada disposisi yang belum selesai (Sekretariat/Kades meninjau dulu).
 */
class IncomingLetterWorkflow
{
    /** @throws ValidationException */
    public function transition(IncomingLetter $letter, string $to, User $user, ?string $note = null): IncomingLetter
    {
        if (! $letter->canTransitionTo($to)) {
            throw ValidationException::withMessages([
                'status' => 'Perubahan status dari "'.$letter->status_label.'" ke "'.(IncomingLetter::STATUSES[$to] ?? $to).'" tidak diizinkan.',
            ]);
        }

        if ($to === 'done' && $letter->dispositions()->whereIn('status', ['pending', 'in_progress'])->exists()) {
            throw ValidationException::withMessages([
                'status' => 'Surat belum dapat diselesaikan: masih ada disposisi yang belum selesai.',
            ]);
        }

        $from = $letter->status;

        DB::transaction(function () use ($letter, $to, $user, $note, $from) {
            $letter->update(['status' => $to]);
            IncomingLetterLog::create([
                'incoming_letter_id' => $letter->id, 'user_id' => $user->id, 'from_status' => $from, 'to_status' => $to, 'note' => $note,
            ]);
        });

        AuditLogger::log('update', 'surat-masuk', $letter, "Status surat {$letter->agenda_number}: {$from} -> {$to}", ['from' => $from, 'to' => $to, 'note' => $note], $user);

        return $letter;
    }

    /** Setelah disposisi untuk surat ini dibuat: Baru -> Menunggu Disposisi -> Diproses (tanpa menimpa status lanjut). */
    public function onDispositionCreated(IncomingLetter $letter, User $user): void
    {
        if ($letter->status === 'new') {
            $this->transition($letter, 'pending_disposition', $user, 'Otomatis: disposisi dibuat');
        }
        if ($letter->status === 'pending_disposition') {
            $this->transition($letter, 'in_progress', $user, 'Otomatis: disposisi dibuat');
        }
    }
}
