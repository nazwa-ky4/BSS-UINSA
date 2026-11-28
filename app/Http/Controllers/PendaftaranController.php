<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BukuTabungan;
use App\Models\Nasabah;
use App\Models\PendaftaranNasabah;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PendaftaranController extends Controller
{
    public function showForm()
    {
        return view('bss');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_lengkap'      => ['required', 'string', 'max:120'],
            'email'             => ['required', 'email', 'max:120'],
            'no_hp'             => ['required', 'string', 'max:25'],
            'nim_nip_identitas' => ['nullable', 'string', 'max:40'],
            'alamat'            => ['nullable', 'string'],
            'password'          => ['required', 'min:8', 'confirmed'],
            'bukti_pembayaran'  => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $buktiBayarPath = null;
        if ($request->hasFile('bukti_pembayaran')) {
            $buktiBayarPath = $request->file('bukti_pembayaran')->store('bukti-bayar', 'public');
        }

        PendaftaranNasabah::create([
            'nama_lengkap'       => $data['nama_lengkap'],
            'email'              => $data['email'],
            'no_hp'              => $data['no_hp'],
            'nim_nip_identitas'  => $data['nim_nip_identitas'] ?? null,
            'alamat'             => $data['alamat'] ?? null,
            'password_hash'      => Hash::make($data['password']),
            'bukti_bayar_path'   => $buktiBayarPath,
            'status_pendaftaran' => 'Menunggu Verifikasi',
            'created_at'         => now(),
        ]);

        return redirect('/daftar')->with('success', 'Pendaftaran berhasil dikirim. Menunggu verifikasi dari Bendahara.');
    }

    public function verify(int $id)
    {
        $pendaftaran = PendaftaranNasabah::findOrFail($id);

        if ($pendaftaran->status_pendaftaran !== 'Menunggu Verifikasi') {
            return back()->with('error', 'Status pendaftaran bukan Menunggu Verifikasi.');
        }

        DB::transaction(function () use ($pendaftaran) {
            // 1. Buat user
            $user = User::create([
                'nama_lengkap'  => $pendaftaran->nama_lengkap,
                'email'         => $pendaftaran->email,
                'password_hash' => $pendaftaran->password_hash,
                'role'          => 'nasabah',
                'status_akun'   => 'Aktif',
            ]);

            // 2. Buat nasabah
            $nasabah = Nasabah::create([
                'user_id'           => $user->id,
                'no_rekening'       => Nasabah::generateNoRekening(),
                'nim_nip_identitas' => $pendaftaran->nim_nip_identitas,
                'no_hp'             => $pendaftaran->no_hp,
                'alamat'            => $pendaftaran->alamat,
                'tanggal_bergabung' => now()->toDateString(),
            ]);

            // 3. Buat buku tabungan
            BukuTabungan::create([
                'nasabah_id'               => $nasabah->id,
                'saldo_fix_total'          => 0,
                'saldo_tertahan_pencairan' => 0,
                'saldo_tersedia'           => 0,
                'updated_at'               => now(),
            ]);

            // 4. Update pendaftaran
            $pendaftaran->update([
                'status_pendaftaran' => 'Aktif',
                'diverifikasi_oleh'  => auth()->id(),
                'diverifikasi_at'    => now(),
            ]);

            AuditLog::catat(
                auth()->user(),
                'Verifikasi pendaftaran nasabah',
                'pendaftaran_nasabah',
                $pendaftaran->id,
                ['status' => 'Menunggu Verifikasi'],
                ['status' => 'Aktif', 'no_rekening' => $nasabah->no_rekening]
            );
        });

        return back()->with('success', 'Pendaftaran berhasil diverifikasi. Akun nasabah aktif!');
    }

    public function reject(Request $request, int $id)
    {
        $request->validate(['alasan' => ['nullable', 'string']]);

        $pendaftaran = PendaftaranNasabah::findOrFail($id);

        $pendaftaran->update([
            'status_pendaftaran' => 'Ditolak',
            'alasan_penolakan'   => $request->alasan,
            'diverifikasi_oleh'  => auth()->id(),
            'diverifikasi_at'    => now(),
        ]);

        AuditLog::catat(
            auth()->user(),
            'Tolak pendaftaran nasabah',
            'pendaftaran_nasabah',
            $pendaftaran->id,
            null,
            ['status' => 'Ditolak', 'alasan' => $request->alasan]
        );

        return back()->with('success', 'Pendaftaran ditolak.');
    }
}
