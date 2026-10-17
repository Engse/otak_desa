<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\GeneralNotice;

/** Mengirim notifikasi database ke staff yang memegang izin tertentu (Kades selalu ikut). */
class StaffNotifier
{
    /** @param  array<int, string>  $permissions */
    public static function toPermission(array $permissions, string $title, string $message, ?string $url = null, string $kind = 'info', ?int $exceptUserId = null): void
    {
        try {
            $recipients = User::query()
                ->where('role', 'kades')
                ->orWhereHas('staffRole.permissions', fn ($q) => $q->whereIn('slug', $permissions))
                ->get()
                ->reject(fn (User $u) => $exceptUserId !== null && $u->id === $exceptUserId);

            foreach ($recipients as $user) {
                $user->notify(new GeneralNotice($title, $message, $url, $kind));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
