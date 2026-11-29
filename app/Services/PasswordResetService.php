<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Mail\PasswordResetOtpMail;
use App\Models\PasswordResetOtp;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\CodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class PasswordResetService
{
    public function requestOtp(string $email): void
    {
        $user = User::where('email', $email)->first();

        if (! $user || $user->status_akun !== 'Aktif') {
            // Tidak membocorkan apakah email terdaftar atau tidak (BR-17).
            return;
        }

        $ttl = (int) config('bss.otp_ttl_minutes', 10);
        $otp = CodeGenerator::otpSixDigits();

        DB::transaction(function () use ($user, $otp, $ttl) {
            PasswordResetOtp::where('user_id', $user->id)
                ->where('is_used', false)
                ->update(['is_used' => true]);

            $record = PasswordResetOtp::create([
                'user_id' => $user->id,
                'otp_code_hash' => Hash::make($otp),
                'expires_at' => now()->addMinutes($ttl),
                'is_used' => false,
                'created_at' => now(),
            ]);

            AuditLogger::log(
                $user->id,
                'Permintaan OTP Reset Kata Sandi',
                'password_reset_otps',
                $record->id
            );
        });

        Mail::to($user->email)->queue(new PasswordResetOtpMail($user->nama_lengkap, $otp, $ttl));
    }

    public function verifyOtp(string $email, string $otp): bool
    {
        $user = User::where('email', $email)->first();
        if (! $user || $user->status_akun !== 'Aktif') {
            throw new DomainException('Kode OTP tidak valid atau sudah kedaluwarsa.', 'INVALID_OTP', 422);
        }

        $record = $this->findValidOtp($user->id, $otp);
        if (! $record) {
            throw new DomainException('Kode OTP tidak valid atau sudah kedaluwarsa.', 'INVALID_OTP', 422);
        }

        return true;
    }

    public function resetPassword(string $email, string $otp, string $newPassword): void
    {
        $user = User::where('email', $email)->first();
        if (! $user || $user->status_akun !== 'Aktif') {
            throw new DomainException('Kode OTP tidak valid atau sudah kedaluwarsa.', 'INVALID_OTP', 422);
        }

        DB::transaction(function () use ($user, $otp, $newPassword) {
            $record = PasswordResetOtp::where('user_id', $user->id)
                ->where('is_used', false)
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            if (! $record || ! Hash::check($otp, $record->otp_code_hash)) {
                throw new DomainException('Kode OTP tidak valid atau sudah kedaluwarsa.', 'INVALID_OTP', 422);
            }

            $record->update(['is_used' => true]);

            $user->update([
                'password_hash' => Hash::make($newPassword),
            ]);

            $user->tokens()->delete();

            AuditLogger::log(
                $user->id,
                'Reset Kata Sandi Mandiri',
                'users',
                $user->id,
                null,
                ['reset_via' => 'otp']
            );
        });
    }

    private function findValidOtp(int $userId, string $otp): ?PasswordResetOtp
    {
        $record = PasswordResetOtp::where('user_id', $userId)
            ->where('is_used', false)
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->first();

        if (! $record || ! Hash::check($otp, $record->otp_code_hash)) {
            return null;
        }

        return $record;
    }
}
