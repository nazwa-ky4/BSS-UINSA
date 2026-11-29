<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\BukuTabungan;
use App\Models\LogImporKeanggotaan;
use App\Models\Nasabah;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\CodeGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ImportKeanggotaanService
{
    public const REQUIRED_HEADERS = [
        'nama_lengkap',
        'email',
        'no_hp',
        'nim_nip_identitas',
        'alamat',
        'tanggal_bergabung',
    ];

    public function preview(UploadedFile $file, User $admin): array
    {
        $sheets = Excel::toArray(new \stdClass(), $file);
        $rows = $sheets[0] ?? [];

        if (count($rows) < 2) {
            throw new DomainException(
                'Berkas impor kosong atau tidak memiliki baris data.',
                'EMPTY_IMPORT_FILE',
                422
            );
        }

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[0]);
        if ($header !== self::REQUIRED_HEADERS) {
            throw new DomainException(
                'Susunan kolom tidak sesuai template: '.implode(', ', self::REQUIRED_HEADERS),
                'INVALID_IMPORT_HEADERS',
                422
            );
        }

        $existingEmails = User::pluck('email')->map(fn ($e) => strtolower($e))->flip()->all();
        $existingNims = Nasabah::whereNotNull('nim_nip_identitas')->pluck('nim_nip_identitas')->flip()->all();

        $seenEmails = [];
        $seenNims = [];
        $validRows = [];
        $invalidRows = [];

        foreach (array_slice($rows, 1) as $idx => $raw) {
            $barisKe = $idx + 2;
            $assoc = array_combine(self::REQUIRED_HEADERS, array_pad(array_slice($raw, 0, 6), 6, null));

            $nama = trim((string) ($assoc['nama_lengkap'] ?? ''));
            $email = strtolower(trim((string) ($assoc['email'] ?? '')));
            $noHp = trim((string) ($assoc['no_hp'] ?? ''));
            $nim = trim((string) ($assoc['nim_nip_identitas'] ?? ''));
            $alamat = trim((string) ($assoc['alamat'] ?? ''));
            $tgl = trim((string) ($assoc['tanggal_bergabung'] ?? ''));

            $errors = [];
            if ($nama === '' || $email === '' || $nim === '') {
                $errors[] = 'Kolom wajib (nama_lengkap, email, nim_nip_identitas) tidak lengkap.';
            }
            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Format email tidak valid.';
            }
            if ($email !== '' && (isset($existingEmails[$email]) || isset($seenEmails[$email]))) {
                $errors[] = 'Duplikat email.';
            }
            if ($nim !== '' && (isset($existingNims[$nim]) || isset($seenNims[$nim]))) {
                $errors[] = 'Duplikat NIM/NIP/identitas.';
            }

            if (! empty($errors)) {
                $invalidRows[] = [
                    'baris' => $barisKe,
                    'email' => $email,
                    'nim_nip_identitas' => $nim,
                    'alasan' => implode(' ', $errors),
                ];

                continue;
            }

            $seenEmails[$email] = true;
            $seenNims[$nim] = true;

            $validRows[] = [
                'baris' => $barisKe,
                'nama_lengkap' => $nama,
                'email' => $email,
                'no_hp' => $noHp,
                'nim_nip_identitas' => $nim,
                'alamat' => $alamat,
                'tanggal_bergabung' => $tgl !== '' ? $tgl : now()->toDateString(),
            ];
        }

        $token = (string) Str::uuid();
        Cache::put("bss:import-preview:{$admin->id}:{$token}", [
            'nama_file' => $file->getClientOriginalName(),
            'total_baris' => count($rows) - 1,
            'valid_rows' => $validRows,
            'invalid_rows' => $invalidRows,
        ], now()->addMinutes(30));

        return [
            'preview_token' => $token,
            'nama_file' => $file->getClientOriginalName(),
            'total_baris' => count($rows) - 1,
            'jumlah_valid' => count($validRows),
            'jumlah_ditolak' => count($invalidRows),
            'baris_valid' => $validRows,
            'baris_ditolak' => $invalidRows,
        ];
    }

    public function confirm(string $previewToken, User $admin): LogImporKeanggotaan
    {
        $cacheKey = "bss:import-preview:{$admin->id}:{$previewToken}";
        $payload = Cache::pull($cacheKey);

        if (! $payload) {
            throw new DomainException(
                'Token pratinjau impor tidak ditemukan atau sudah kedaluwarsa.',
                'IMPORT_PREVIEW_EXPIRED',
                422
            );
        }

        return DB::transaction(function () use ($payload, $admin) {
            $berhasil = 0;
            $errors = $payload['invalid_rows'] ?? [];

            foreach ($payload['valid_rows'] as $row) {
                $duplikat = User::where('email', $row['email'])->exists()
                    || Nasabah::where('nim_nip_identitas', $row['nim_nip_identitas'])->exists();

                if ($duplikat) {
                    $errors[] = [
                        'baris' => $row['baris'],
                        'email' => $row['email'],
                        'nim_nip_identitas' => $row['nim_nip_identitas'],
                        'alasan' => 'Duplikat terdeteksi saat konfirmasi.',
                    ];

                    continue;
                }

                $user = User::create([
                    'nama_lengkap' => $row['nama_lengkap'],
                    'email' => $row['email'],
                    'no_hp' => $row['no_hp'],
                    'password_hash' => Hash::make(Str::random(24)),
                    'role' => 'nasabah',
                    'status_akun' => 'Aktif',
                ]);

                $nasabah = Nasabah::create([
                    'user_id' => $user->id,
                    'no_rekening' => CodeGenerator::nextRekeningNumber(),
                    'nim_nip_identitas' => $row['nim_nip_identitas'],
                    'kategori' => 'Mahasiswa',
                    'no_hp' => $row['no_hp'],
                    'alamat' => $row['alamat'],
                    'tanggal_bergabung' => $row['tanggal_bergabung'],
                ]);

                BukuTabungan::create([
                    'nasabah_id' => $nasabah->id,
                    'saldo_fix_total' => '0.00',
                    'saldo_tertahan_pencairan' => '0.00',
                    'saldo_tersedia' => '0.00',
                    'status' => 'Aktif',
                    'updated_at' => now(),
                ]);

                $berhasil++;
            }

            $log = LogImporKeanggotaan::create([
                'nama_file' => $payload['nama_file'],
                'total_baris' => $payload['total_baris'],
                'berhasil_disimpan' => $berhasil,
                'gagal_duplikat' => count($errors),
                'ringkasan_error' => $errors,
                'diimpor_oleh' => $admin->id,
                'created_at' => now(),
            ]);

            AuditLogger::log(
                $admin->id,
                'Konfirmasi Impor Keanggotaan',
                'log_impor_keanggotaan',
                $log->id,
                null,
                [
                    'nama_file' => $log->nama_file,
                    'berhasil_disimpan' => $berhasil,
                    'gagal_duplikat' => count($errors),
                ]
            );

            return $log;
        });
    }
}
