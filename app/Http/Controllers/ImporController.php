<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BukuTabungan;
use App\Models\LogImporKeanggotaan;
use App\Models\Nasabah;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ImporController extends Controller
{
    /**
     * UC-09 (FR-27): Pratinjau & validasi file CSV keanggotaan sebelum disimpan.
     */
    public function preview(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        try {
            $file = $request->file('file');
            $handle = fopen($file->getRealPath(), 'r');
            if (! $handle) {
                return response()->json(['message' => 'File tidak dapat dibaca.'], 422);
            }

            $header = fgetcsv($handle);
            $expected = ['nama_lengkap', 'email', 'no_hp', 'nim_nip_identitas', 'kategori', 'alamat'];

            if (! $header || count($header) < 3) {
                fclose($handle);
                return response()->json(['message' => 'Format kolom CSV tidak sesuai template impor.'], 422);
            }

            $normalizedHeader = array_map(fn ($h) => strtolower(trim((string) $h)), $header);
            if (array_slice($normalizedHeader, 0, 3) !== array_slice($expected, 0, 3)) {
                fclose($handle);
                return response()->json([
                    'message' => 'Susunan kolom wajib diawali: nama_lengkap, email, no_hp.',
                ], 422);
            }

            $existingEmails = User::pluck('email')->map(fn ($e) => strtolower($e))->all();
            $seenEmails = [];
            $validRows = [];
            $invalidRows = [];
            $rowNumber = 1;

            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;
                $nama = trim((string) ($row[0] ?? ''));
                $email = strtolower(trim((string) ($row[1] ?? '')));
                $noHp = trim((string) ($row[2] ?? ''));
                $nim = trim((string) ($row[3] ?? ''));
                $kategori = trim((string) ($row[4] ?? 'Mahasiswa')) ?: 'Mahasiswa';
                $alamat = trim((string) ($row[5] ?? ''));

                $errors = [];
                if ($nama === '') {
                    $errors[] = 'Nama lengkap kosong';
                }
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'Email tidak valid';
                }
                if ($noHp === '') {
                    $errors[] = 'No. HP kosong';
                }
                if (in_array($email, $existingEmails, true) || in_array($email, $seenEmails, true)) {
                    $errors[] = 'Email duplikat / sudah terdaftar';
                }

                if ($errors) {
                    $invalidRows[] = ['baris' => $rowNumber, 'email' => $email, 'alasan' => implode('; ', $errors)];
                } else {
                    $seenEmails[] = $email;
                    $validRows[] = [
                        'nama_lengkap'      => $nama,
                        'email'             => $email,
                        'no_hp'             => $noHp,
                        'nim_nip_identitas' => $nim !== '' ? $nim : null,
                        'kategori'          => $kategori,
                        'alamat'            => $alamat !== '' ? $alamat : null,
                    ];
                }
            }
            fclose($handle);

            return response()->json([
                'nama_file'     => $file->getClientOriginalName(),
                'total_baris'   => count($validRows) + count($invalidRows),
                'jumlah_valid'  => count($validRows),
                'jumlah_tolak'  => count($invalidRows),
                'valid_rows'    => $validRows,
                'invalid_rows'  => $invalidRows,
            ]);
        } catch (Throwable $e) {
            Log::error('Gagal memproses pratinjau impor keanggotaan', ['exception' => $e]);
            return response()->json(['message' => 'Terjadi kesalahan saat memeriksa file impor.'], 500);
        }
    }

    /**
     * UC-09 (FR-27): Konfirmasi & simpan data keanggotaan yang lolos validasi.
     */
    public function confirm(Request $request)
    {
        $data = $request->validate([
            'nama_file'              => ['required', 'string', 'max:255'],
            'total_baris'            => ['required', 'integer', 'min:0'],
            'invalid_rows'           => ['nullable', 'array'],
            'rows'                   => ['required', 'array', 'min:1'],
            'rows.*.nama_lengkap'    => ['required', 'string', 'max:120'],
            'rows.*.email'           => ['required', 'email', 'max:120'],
            'rows.*.no_hp'           => ['required', 'string', 'max:25'],
            'rows.*.nim_nip_identitas' => ['nullable', 'string', 'max:40'],
            'rows.*.kategori'        => ['nullable', 'string', 'max:30'],
            'rows.*.alamat'          => ['nullable', 'string'],
        ]);

        try {
            $result = DB::transaction(function () use ($data) {
                $berhasil = 0;
                $duplikat = 0;
                $ringkasanError = $data['invalid_rows'] ?? [];
                $defaultHash = Hash::make(Str::random(16));

                foreach ($data['rows'] as $row) {
                    if (User::where('email', $row['email'])->exists()) {
                        $duplikat++;
                        continue;
                    }

                    $user = User::create([
                        'nama_lengkap'  => $row['nama_lengkap'],
                        'email'         => $row['email'],
                        'password_hash' => $defaultHash,
                        'role'          => 'nasabah',
                        'status_akun'   => 'Aktif',
                    ]);

                    $nasabah = Nasabah::create([
                        'user_id'           => $user->id,
                        'no_rekening'       => Nasabah::generateNoRekening(),
                        'nim_nip_identitas' => $row['nim_nip_identitas'] ?? null,
                        'kategori'          => $row['kategori'] ?? 'Mahasiswa',
                        'no_hp'             => $row['no_hp'],
                        'alamat'            => $row['alamat'] ?? null,
                        'tanggal_bergabung' => now()->toDateString(),
                    ]);

                    BukuTabungan::create([
                        'nasabah_id'               => $nasabah->id,
                        'saldo_fix_total'          => 0,
                        'saldo_tertahan_pencairan' => 0,
                        'saldo_tersedia'           => 0,
                        'status'                   => 'Aktif',
                        'updated_at'               => now(),
                    ]);

                    $berhasil++;
                }

                $logImpor = LogImporKeanggotaan::create([
                    'nama_file'         => $data['nama_file'],
                    'total_baris'       => $data['total_baris'],
                    'berhasil_disimpan' => $berhasil,
                    'gagal_duplikat'    => $duplikat + count($ringkasanError),
                    'ringkasan_error'   => $ringkasanError,
                    'diimpor_oleh'      => auth()->id(),
                    'created_at'        => now(),
                ]);

                AuditLog::catat(
                    auth()->user(),
                    'Impor data keanggotaan',
                    'log_impor_keanggotaan',
                    $logImpor->id,
                    null,
                    ['berhasil' => $berhasil, 'gagal' => $logImpor->gagal_duplikat]
                );

                return $logImpor;
            });

            return response()->json([
                'message' => 'Impor keanggotaan selesai diproses.',
                'log'     => $result,
            ]);
        } catch (Throwable $e) {
            Log::error('Gagal menyimpan impor keanggotaan', ['exception' => $e]);
            return response()->json(['message' => 'Terjadi kesalahan saat menyimpan data impor.'], 500);
        }
    }
}
