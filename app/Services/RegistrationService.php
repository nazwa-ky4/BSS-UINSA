<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Mail\RegistrationStatusMail;
use App\Models\BukuTabungan;
use App\Models\Nasabah;
use App\Models\PendaftaranNasabah;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\CodeGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class RegistrationService
{
    public function submit(array $data, UploadedFile $buktiBayar): PendaftaranNasabah
    {
        $email = strtolower(trim($data['email']));

        if (User::where('email', $email)->exists()) {
            throw new DomainException(
                'Email sudah terdaftar sebagai akun aktif.',
                'EMAIL_ALREADY_REGISTERED',
                422
            );
        }

        $existing = PendaftaranNasabah::where('email', $email)->first();

        if ($existing && $existing->status_pendaftaran !== 'Ditolak') {
            throw new DomainException(
                'Email sudah memiliki pengajuan pendaftaran yang sedang diproses atau aktif.',
                'REGISTRATION_EXISTS',
                422
            );
        }

        $disk = config('bss.upload.disk', 'local');
        $storedPath = $buktiBayar->store('bukti-bayar-pendaftaran', $disk);

        try {
            return DB::transaction(function () use ($data, $email, $storedPath, $existing, $disk) {
                $payload = [
                    'nama_lengkap' => $data['nama_lengkap'],
                    'email' => $email,
                    'no_hp' => $data['no_hp'],
                    'nim_nip_identitas' => $data['nim_nip_identitas'],
                    'kategori' => $data['kategori'] ?? 'Mahasiswa',
                    'alamat' => $data['alamat'],
                    'password_hash' => Hash::make($data['password']),
                    'metode_pembayaran' => $data['metode_pembayaran'] ?? 'Transfer',
                    'bukti_bayar_path' => $storedPath,
                    'status_pendaftaran' => 'Menunggu Verifikasi',
                    'alasan_penolakan' => null,
                    'diverifikasi_oleh' => null,
                    'diverifikasi_at' => null,
                ];

                if ($existing) {
                    $oldPath = $existing->bukti_bayar_path;
                    $existing->update($payload);
                    if ($oldPath && $oldPath !== $storedPath) {
                        Storage::disk($disk)->delete($oldPath);
                    }

                    return $existing->fresh();
                }

                $payload['created_at'] = now();

                return PendaftaranNasabah::create($payload);
            });
        } catch (\Throwable $e) {
            Storage::disk($disk)->delete($storedPath);
            throw $e;
        }
    }

    public function verify(int $id, User $bendahara): array
    {
        $result = DB::transaction(function () use ($id, $bendahara) {
            $pendaftaran = PendaftaranNasabah::lockForUpdate()->findOrFail($id);

            if ($pendaftaran->status_pendaftaran !== 'Menunggu Verifikasi') {
                throw new DomainException(
                    'Pendaftaran ini sudah diverifikasi atau ditolak sebelumnya.',
                    'INVALID_REGISTRATION_STATUS',
                    422
                );
            }

            if (User::where('email', $pendaftaran->email)->exists()) {
                throw new DomainException(
                    'Email sudah terdaftar sebagai pengguna.',
                    'EMAIL_ALREADY_REGISTERED',
                    422
                );
            }

            $sebelum = $pendaftaran->only(['status_pendaftaran', 'diverifikasi_oleh', 'diverifikasi_at']);

            $pendaftaran->update([
                'status_pendaftaran' => 'Aktif',
                'diverifikasi_oleh' => $bendahara->id,
                'diverifikasi_at' => now(),
                'alasan_penolakan' => null,
            ]);

            $user = User::create([
                'nama_lengkap' => $pendaftaran->nama_lengkap,
                'email' => $pendaftaran->email,
                'password_hash' => $pendaftaran->password_hash,
                'no_hp' => $pendaftaran->no_hp,
                'role' => 'nasabah',
                'status_akun' => 'Aktif',
            ]);

            $nasabah = Nasabah::create([
                'user_id' => $user->id,
                'no_rekening' => CodeGenerator::nextRekeningNumber(),
                'nim_nip_identitas' => $pendaftaran->nim_nip_identitas,
                'kategori' => $pendaftaran->kategori ?? 'Mahasiswa',
                'no_hp' => $pendaftaran->no_hp,
                'alamat' => $pendaftaran->alamat,
                'tanggal_bergabung' => now()->toDateString(),
            ]);

            $bukuTabungan = BukuTabungan::create([
                'nasabah_id' => $nasabah->id,
                'saldo_fix_total' => '0.00',
                'saldo_tertahan_pencairan' => '0.00',
                'saldo_tersedia' => '0.00',
                'status' => 'Aktif',
                'updated_at' => now(),
            ]);

            AuditLogger::log(
                $bendahara->id,
                'Verifikasi Pendaftaran Nasabah',
                'pendaftaran_nasabah',
                $pendaftaran->id,
                $sebelum,
                [
                    'status_pendaftaran' => 'Aktif',
                    'user_id' => $user->id,
                    'nasabah_id' => $nasabah->id,
                    'no_rekening' => $nasabah->no_rekening,
                ]
            );

            return [
                'pendaftaran' => $pendaftaran->fresh(),
                'user' => $user,
                'nasabah' => $nasabah,
                'buku_tabungan' => $bukuTabungan,
            ];
        });

        $this->sendRegistrationNotification(
            $result['pendaftaran']->email,
            new RegistrationStatusMail(
                namaLengkap: $result['pendaftaran']->nama_lengkap,
                status: 'Aktif',
                noRekening: $result['nasabah']->no_rekening,
            )
        );

        return $result;
    }

    public function reject(int $id, User $bendahara, string $alasan): PendaftaranNasabah
    {
        $pendaftaran = DB::transaction(function () use ($id, $bendahara, $alasan) {
            $pendaftaran = PendaftaranNasabah::lockForUpdate()->findOrFail($id);

            if ($pendaftaran->status_pendaftaran !== 'Menunggu Verifikasi') {
                throw new DomainException(
                    'Pendaftaran ini sudah diverifikasi atau ditolak sebelumnya.',
                    'INVALID_REGISTRATION_STATUS',
                    422
                );
            }

            $sebelum = $pendaftaran->only(['status_pendaftaran', 'alasan_penolakan']);

            $pendaftaran->update([
                'status_pendaftaran' => 'Ditolak',
                'alasan_penolakan' => $alasan,
                'diverifikasi_oleh' => $bendahara->id,
                'diverifikasi_at' => now(),
            ]);

            AuditLogger::log(
                $bendahara->id,
                'Tolak Pendaftaran Nasabah',
                'pendaftaran_nasabah',
                $pendaftaran->id,
                $sebelum,
                [
                    'status_pendaftaran' => 'Ditolak',
                    'alasan_penolakan' => $alasan,
                ],
                $alasan
            );

            return $pendaftaran->fresh();
        });

        $this->sendRegistrationNotification(
            $pendaftaran->email,
            new RegistrationStatusMail(
                namaLengkap: $pendaftaran->nama_lengkap,
                status: 'Ditolak',
                alasanPenolakan: $alasan,
            )
        );

        return $pendaftaran;
    }

    private function sendRegistrationNotification(string $email, RegistrationStatusMail $mail): void
    {
        try {
            Mail::to($email)->send($mail);
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email notifikasi pendaftaran nasabah.', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
