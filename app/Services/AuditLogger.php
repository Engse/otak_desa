<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Pencatat audit terpusat. Gagal mencatat TIDAK boleh menjatuhkan request
 * pengguna, jadi semua error hanya dilaporkan ke log Laravel.
 */
class AuditLogger
{
    public static function log(
        string $action,
        string $module,
        Model|string|null $record = null,
        ?string $description = null,
        array $metadata = [],
        ?User $user = null,
    ): void {
        try {
            $request = app()->bound('request') ? request() : null;
            $user ??= auth()->user();

            AuditLog::create([
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'action' => $action,
                'module' => $module,
                'record_type' => $record instanceof Model ? class_basename($record) : (is_string($record) ? $record : null),
                'record_id' => $record instanceof Model ? (string) $record->getKey() : null,
                'description' => $description,
                'ip_address' => $request?->ip(),
                'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
                'metadata' => $metadata ?: null,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
