<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PenggunaController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userManagementService,
    ) {}

    public function index()
    {
        return redirect('/portal/admin/pengguna');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'role' => ['required', 'in:nasabah,petugas_piket,bendahara,ketua,admin'],
            'kategori' => ['nullable', 'in:Mahasiswa,Dosen,Tenaga Kependidikan,Tendik'],
            'password' => ['required', 'min:8'],
        ]);

        try {
            $user = $this->userManagementService->create($data, $request->user());

            return back()->with('success', "Akun {$user->nama_lengkap} berhasil dibuat.");
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            Log::error('Gagal membuat pengguna baru', ['exception' => $e]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat membuat akun pengguna.');
        }
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'role' => ['required', 'in:nasabah,petugas_piket,bendahara,ketua,admin'],
        ]);

        try {
            $target = User::findOrFail($id);
            $updated = $this->userManagementService->update($target, $data, $request->user());

            return back()->with('success', "Data pengguna {$updated->nama_lengkap} berhasil diperbarui.");
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data pengguna tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal memperbarui pengguna', ['id' => $id, 'exception' => $e]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat memperbarui data pengguna.');
        }
    }

    public function deactivate(Request $request, int $id)
    {
        try {
            $target = User::findOrFail($id);
            $updated = $this->userManagementService->updateStatus(
                $target,
                'Nonaktif',
                $request->input('alasan', 'Dinonaktifkan oleh Admin'),
                $request->user()
            );

            return back()->with('success', "Akun {$updated->nama_lengkap} berhasil dinonaktifkan. Riwayat transaksi tetap terjaga.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data pengguna tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal menonaktifkan pengguna', ['id' => $id, 'exception' => $e]);

            return back()->with('error', 'Terjadi kesalahan saat menonaktifkan akun pengguna.');
        }
    }

    public function resetPassword(Request $request, int $id)
    {
        $data = $request->validate([
            'password' => ['nullable', 'string', 'min:8'],
            'alasan' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $target = User::findOrFail($id);
            $newPass = $this->userManagementService->resetPassword(
                $target,
                $data['password'] ?? null,
                $data['alasan'] ?? 'Reset cadangan oleh Admin',
                $request->user()
            );

            return back()->with('success', "Kata sandi {$target->nama_lengkap} berhasil direset. Kata sandi baru: {$newPass}");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data pengguna tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal mereset password pengguna', ['id' => $id, 'exception' => $e]);

            return back()->with('error', 'Terjadi kesalahan saat mereset kata sandi pengguna.');
        }
    }
}
