<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\SandiSampah;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class SandiController extends Controller
{
    public function index()
    {
        try {
            $sandis = SandiSampah::orderBy('kode')->paginate(30);
            return view('portal.admin.harga-acuan', compact('sandis'));
        } catch (Throwable $e) {
            Log::error('Gagal memuat daftar sandi sampah', ['exception' => $e]);
            return back()->with('error', 'Gagal memuat data sandi sampah.');
        }
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode'        => ['required', 'string', 'unique:sandi_sampah,kode', 'max:10'],
            'jenis'       => ['required', 'string', 'max:50'],
            'kategori'    => ['required', 'in:Kertas,Plastik,Logam,Kaca,Lainnya'],
            'harga_acuan' => ['required', 'numeric', 'min:1'],
        ]);

        try {
            $sandi = SandiSampah::create([
                'kode'        => $data['kode'],
                'jenis'       => $data['jenis'],
                'kategori'    => $data['kategori'],
                'harga_acuan' => $data['harga_acuan'],
                'is_active'   => true,
                'updated_by'  => auth()->id(),
            ]);

            AuditLog::catat(auth()->user(), 'Tambah sandi', 'sandi_sampah', $sandi->id, null, $sandi->toArray());

            return back()->with('success', "Sandi {$sandi->kode} berhasil ditambahkan.");
        } catch (Throwable $e) {
            Log::error('Gagal menambah sandi sampah', ['exception' => $e]);
            return back()->withInput()->with('error', 'Terjadi kesalahan saat menyimpan sandi sampah.');
        }
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'jenis'       => ['required', 'string', 'max:50'],
            'kategori'    => ['required', 'in:Kertas,Plastik,Logam,Kaca,Lainnya'],
            'harga_acuan' => ['required', 'numeric', 'min:1'],
            'is_active'   => ['nullable', 'boolean'],
        ]);

        try {
            $sandi = SandiSampah::findOrFail($id);
            $before = $sandi->toArray();

            $sandi->update([
                'jenis'       => $data['jenis'],
                'kategori'    => $data['kategori'],
                'harga_acuan' => $data['harga_acuan'],
                'is_active'   => $data['is_active'] ?? $sandi->is_active,
                'updated_by'  => auth()->id(),
            ]);

            AuditLog::catat(auth()->user(), 'Ubah harga acuan', 'sandi_sampah', $sandi->id, $before, $sandi->fresh()->toArray());

            return back()->with('success', "Sandi {$sandi->kode} berhasil diperbarui. Harga lama pada transaksi historis tidak berubah.");
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data sandi sampah tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal memperbarui sandi sampah', ['id' => $id, 'exception' => $e]);
            return back()->withInput()->with('error', 'Terjadi kesalahan saat memperbarui sandi sampah.');
        }
    }

    public function destroy(int $id)
    {
        try {
            $sandi = SandiSampah::findOrFail($id);
            $digunakan = $sandi->setorans()->exists() || $sandi->tarifPeriodes()->exists();

            if ($digunakan) {
                $before = $sandi->toArray();
                $sandi->update([
                    'is_active'  => false,
                    'updated_by' => auth()->id(),
                ]);
                AuditLog::catat(auth()->user(), 'Nonaktifkan sandi', 'sandi_sampah', $sandi->id, $before, $sandi->fresh()->toArray());
                return back()->with('success', "Sandi {$sandi->kode} dinonaktifkan (tidak dapat dihapus karena memiliki riwayat transaksi).");
            }

            $before = $sandi->toArray();
            AuditLog::catat(auth()->user(), 'Hapus sandi', 'sandi_sampah', $sandi->id, $before, null);
            $sandi->delete();

            return back()->with('success', "Sandi {$sandi->kode} berhasil dihapus.");
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data sandi sampah tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal menghapus sandi sampah', ['id' => $id, 'exception' => $e]);
            return back()->with('error', 'Terjadi kesalahan saat menghapus sandi sampah.');
        }
    }
}
