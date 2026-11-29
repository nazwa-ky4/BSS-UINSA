<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PasswordResetController extends Controller
{
    /**
     * UC-12 (FR-32, NFR-12, BR-17): Meminta OTP reset kata sandi mandiri.
     */
    public function requestOtp(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        try {
            $user = User::where('email', $data['email'])->first();

            if (! $user || $user->status_akun !== 'Aktif') {
                return back()->withErrors([
                    'email' => 'Email tidak terdaftar atau akun berstatus nonaktif.',
                ])->withInput();
            }

            $otpPlain = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            PasswordResetOtp::where('user_id', $user->id)
                ->where('is_used', false)
                ->update(['is_used' => true]);

            PasswordResetOtp::create([
                'user_id'       => $user->id,
                'otp_code_hash' => Hash::make($otpPlain),
                'expires_at'    => now()->addMinutes(15),
                'is_used'       => false,
                'created_at'    => now(),
            ]);

            try {
                Mail::raw(
                    "Kode OTP reset kata sandi BSS UINSA Anda adalah: {$otpPlain}\nBerlaku selama 15 menit.",
                    function ($message) use ($user) {
                        $message->to($user->email)->subject('Kode OTP Reset Kata Sandi - BSS UINSA');
                    }
                );
            } catch (Throwable $mailException) {
                Log::warning('Pengiriman email OTP gagal, OTP dicatat untuk lingkungan lokal', [
                    'email'     => $user->email,
                    'exception' => $mailException->getMessage(),
                ]);
            }

            AuditLog::catat($user, 'Permintaan OTP reset kata sandi', 'password_reset_otps', $user->id);

            return back()->with('success', 'Kode OTP telah dikirim ke email terdaftar Anda (berlaku 15 menit).');
        } catch (Throwable $e) {
            Log::error('Gagal membuat OTP reset kata sandi', ['email' => $data['email'], 'exception' => $e]);
            return back()->with('error', 'Terjadi kesalahan saat memproses permintaan OTP.');
        }
    }

    /**
     * UC-12 (FR-32): Verifikasi OTP dan simpan kata sandi baru.
     */
    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'otp'      => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        try {
            $user = User::where('email', $data['email'])->first();

            if (! $user || $user->status_akun !== 'Aktif') {
                return back()->withErrors(['email' => 'Akun tidak ditemukan atau tidak aktif.']);
            }

            $otpRecord = PasswordResetOtp::where('user_id', $user->id)
                ->where('is_used', false)
                ->where('expires_at', '>', now())
                ->orderByDesc('id')
                ->first();

            if (! $otpRecord || ! Hash::check($data['otp'], $otpRecord->otp_code_hash)) {
                return back()->withErrors(['otp' => 'Kode OTP salah atau sudah kedaluwarsa.']);
            }

            DB::transaction(function () use ($user, $otpRecord, $data) {
                $user->update(['password_hash' => Hash::make($data['password'])]);
                $otpRecord->update(['is_used' => true]);

                AuditLog::catat($user, 'Reset kata sandi mandiri (OTP)', 'users', $user->id);
            });

            return redirect('/masuk')->with('success', 'Kata sandi berhasil diperbarui. Silakan masuk.');
        } catch (Throwable $e) {
            Log::error('Gagal mereset kata sandi via OTP', ['email' => $data['email'], 'exception' => $e]);
            return back()->with('error', 'Terjadi kesalahan saat memperbarui kata sandi.');
        }
    }
}
