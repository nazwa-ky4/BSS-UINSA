<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BukuTabungan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PenggunaController extends Controller
{
    public function index()
    {
        $pengguna = User::orderBy('name')->paginate(25);
        return view('portal.admin.pengguna', compact('pengguna'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'unique:users,email'],
            'peran'    => ['required', 'in:nasabah,petugas,bendahara,ketua'],
            'password' => ['required', 'min:8'],
        ]);

        // Aturan pemisahan tugas: Admin tidak bisa merangkap peran lain melalui form ini
        $user = User::create([
            'name'       => $data['name'],
            'email'      => $data['email'],
            'password'   => Hash::make($data['password']),
            'peran'      => $data['peran'],
            'status_akun'=> 'Aktif',
            'no_rekening'=> $data['peran'] === 'nasabah' ? User::generateNoRekening() : null,
        ]);

        if ($data['peran'] === 'nasabah') {
            BukuTabungan::create(['nasabah_id' => $user->id, 'saldo_fix' => 0, 'saldo_tertahan' => 0]);
        }

        AuditLog::catat(auth()->user(), 'Buat pengguna', 'User', $user->id, null, ['name' => $user->name, 'peran' => $user->peran]);

        return back()->with('success', "Akun {$user->name} berhasil dibuat.");
    }

    public function update(Request $request, int $id)
    {
        $user = User::findOrFail($id);
        $data = $request->validate([
            'name'       => ['required', 'string'],
            'peran'      => ['required', 'in:nasabah,petugas,bendahara,ketua'],
            'status_akun'=> ['required', 'in:Aktif,Nonaktif'],
        ]);

        $before = $user->only(['name', 'peran', 'status_akun']);
        $user->update($data);
        AuditLog::catat(auth()->user(), 'Ubah pengguna', 'User', $user->id, $before, $data);

        return back()->with('success', "Data {$user->name} berhasil diperbarui.");
    }

    /** Nonaktifkan akun nasabah (tidak dihapus) */
    public function deactivate(int $id)
    {
        $user = User::findOrFail($id);
        $before = ['status_akun' => $user->status_akun];
        $user->update(['status_akun' => 'Nonaktif']);
        AuditLog::catat(auth()->user(), 'Nonaktifkan akun', 'User', $user->id, $before, ['status_akun' => 'Nonaktif']);

        return back()->with('success', "Akun {$user->name} dinonaktifkan. Riwayat transaksi tetap tersimpan.");
    }

    /** Reset kata sandi (Admin) */
    public function resetPassword(Request $request, int $id)
    {
        $request->validate(['password' => ['required', 'min:8']]);
        $user = User::findOrFail($id);
        $user->update(['password' => Hash::make($request->password)]);
        AuditLog::catat(auth()->user(), 'Reset kata sandi', 'User', $user->id);

        return back()->with('success', "Kata sandi {$user->name} berhasil direset.");
    }
}
