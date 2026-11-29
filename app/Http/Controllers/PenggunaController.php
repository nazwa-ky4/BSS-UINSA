<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BukuTabungan;
use App\Models\Nasabah;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;

class PenggunaController extends Controller
{
    public function index()
    {
        try {
            $pengguna = User::with('nasabah')->orderBy('nama_lengkap')->paginate(25);
            return view('portal.admin.pengguna', compact('pengguna'));
        } catch (Throwable $e) {
            Log::error('Gagal memuat daftar pengguna', ['exception' => $e]);
            return back()->with('error', 'Gagal memuat data pengguna.');
        }
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'email'        => ['required', 'email', 'max:120', 'unique:users,email'],
            'role'         => ['required', 'in:nasabah,petugas,bendahara,ketua'],
            'kategori'     => ['nullable', 'in:Mahasiswa,Dosen,Tenaga Kependidikan,Tendik'],
            'password'     => ['required', 'min:8'],
        ]);

        try {
            $user = DB::transaction(function () use ($data) {
                $user = User::create([
                    'nama_lengkap'  => $data['nama_lengkap'],
                    'email'         => $data['email'],
                    'password_hash' => Hash::make($data['password']),
                    'role'          => $data['role'],
                    'status_akun'   => 'Aktif',
                ]);

                if ($data['role'] === 'nasabah') {
                    $nasabah = Nasabah::create([
                        'user_id'           => $user->id,
                        'no_rekening'       => Nasabah::generateNoRekening(),
                        'kategori'          => $data['kategori'] ?? 'Mahasiswa',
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
                }

                AuditLog::catat(
                    auth()->user(),
                    'Buat pengguna',
                    'users',
                    $user->id,
                    null,
                    ['nama_lengkap' => $user->nama_lengkap, 'role' => $user->role]
                );

                return $user;
            });

            return back()->with('success', "Akun {$user->nama_lengkap} berhasil dibuat.");
        } catch (Throwable $e) {
            Log::error('Gagal membuat pengguna baru', ['exception' => $e]);
            return back()->withInput()->with('error', 'Terjadi kesalahan saat membuat akun pengguna.');
        }
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'role'         => ['required', 'in:nasabah,petugas,bendahara,ketua'],
            'status_akun'  => ['required', 'in:Aktif,Nonaktif'],
        ]);

        try {
            $user = User::findOrFail($id);
            $before = $user->only(['nama_lengkap', 'role', 'status_akun']);
            $user->update($data);

            AuditLog::catat(auth()->user(), 'Ubah pengguna', 'users', $user->id, $before, $data);

            return back()->with('success', "Data {$user->nama_lengkap} berhasil diperbarui.");
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Pengguna tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal memperbarui pengguna', ['id' => $id, 'exception' => $e]);
            return back()->withInput()->with('error', 'Terjadi kesalahan saat memperbarui data pengguna.');
        }
    }

    /** Nonaktifkan akun nasabah (tidak dihapus) */
    public function deactivate(int $id)
    {
        try {
            $user = User::findOrFail($id);
            $before = ['status_akun' => $user->status_akun];
            $user->update(['status_akun' => 'Nonaktif']);

            AuditLog::catat(auth()->user(), 'Nonaktifkan akun', 'users', $user->id, $before, ['status_akun' => 'Nonaktif']);

            return back()->with('success', "Akun {$user->nama_lengkap} dinonaktifkan. Riwayat transaksi tetap tersimpan.");
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Pengguna tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal menonaktifkan pengguna', ['id' => $id, 'exception' => $e]);
            return back()->with('error', 'Terjadi kesalahan saat menonaktifkan akun pengguna.');
        }
    }

    /** Reset kata sandi (Admin) */
    public function resetPassword(Request $request, int $id)
    {
        $request->validate(['password' => ['required', 'min:8']]);

        try {
            $user = User::findOrFail($id);
            $user->update(['password_hash' => Hash::make($request->password)]);

            AuditLog::catat(auth()->user(), 'Reset kata sandi', 'users', $user->id);

            return back()->with('success', "Kata sandi {$user->nama_lengkap} berhasil direset.");
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Pengguna tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal mereset kata sandi pengguna', ['id' => $id, 'exception' => $e]);
            return back()->with('error', 'Terjadi kesalahan saat mereset kata sandi.');
        }
    }
}
