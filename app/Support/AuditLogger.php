<?php

namespace App\Support;

use App\Models\AuditLog;

/**
 * Service AuditLog (NFR-03): wajib dipanggil di dalam DB::transaction yang sama dengan perubahan data.
 */
class AuditLogger
{
    public static function log(
        ?int $userId,
        string $aksi,
        string $namaTabel,
        ?int $recordId = null,
        mixed $sebelum = null,
        mixed $sesudah = null,
        ?string $alasan = null
    ): AuditLog {
        return AuditLog::create([
            'user_id'      => $userId,
            'aksi'         => $aksi,
            'nama_tabel'   => $namaTabel,
            'record_id'    => $recordId,
            'data_sebelum' => $sebelum,
            'data_sesudah' => $sesudah,
            'alasan'       => $alasan,
            'created_at'   => now(),
        ]);
    }
}
