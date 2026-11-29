<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Generator kode unik aman race-condition untuk nomor rekening, nota setoran, periode, dan kode verifikasi.
 */
class CodeGenerator
{
    public static function nextRekeningNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "REK-{$year}-";

        $last = DB::table('nasabah')
            ->where('no_rekening', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('no_rekening');

        $seq = $last ? ((int) substr($last, -5)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }

    public static function nextNotaCode(): string
    {
        $date = now()->format('Ymd');
        $prefix = "NOTA-{$date}-";

        $last = DB::table('setoran_sampah')
            ->where('kode_nota', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('kode_nota');

        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public static function nextPeriodeCode(): string
    {
        $year = now()->format('Y');
        $prefix = "PRD-{$year}-";

        $last = DB::table('periode_pengepulan')
            ->where('kode_periode', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('kode_periode');

        $seq = $last ? ((int) substr($last, -3)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Kode verifikasi pencairan acak kriptografis 12 karakter (alfanumerik kapital).
     */
    public static function verificationCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < 12; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $code;
    }

    public static function otpSixDigits(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}
