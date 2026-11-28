<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Sandi;
use Illuminate\Http\Request;

class SandiController extends Controller
{
    public function index()
    {
        $sandis = Sandi::orderBy('kode')->paginate(30);
        return view('portal.admin.harga-acuan', compact('sandis'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode'        => ['required', 'string', 'unique:sandis,kode', 'max:10'],
            'jenis'       => ['required', 'string'],
            'kategori'    => ['required', 'in:Kertas,Plastik,Logam,Kaca,Lainnya'],
            'harga_acuan' => ['required', 'numeric', 'min:1'],
        ]);

        $sandi = Sandi::create($data + ['berlaku_mulai' => now()]);
        AuditLog::catat(auth()->user(), 'Tambah sandi', 'Sandi', $sandi->id, null, $sandi->toArray());

        return back()->with('success', "Sandi {$sandi->kode} berhasil ditambahkan.");
    }

    public function update(Request $request, int $id)
    {
        $sandi = Sandi::findOrFail($id);
        $data = $request->validate([
            'jenis'       => ['required', 'string'],
            'kategori'    => ['required', 'in:Kertas,Plastik,Logam,Kaca,Lainnya'],
            'harga_acuan' => ['required', 'numeric', 'min:1'],
        ]);

        $before = $sandi->toArray();
        $sandi->update($data);
        AuditLog::catat(auth()->user(), 'Ubah harga acuan', 'Sandi', $sandi->id, $before, $sandi->fresh()->toArray());

        return back()->with('success', "Sandi {$sandi->kode} berhasil diperbarui. Harga lama pada transaksi historis tidak berubah.");
    }

    public function destroy(int $id)
    {
        $sandi = Sandi::findOrFail($id);

        if ($sandi->digunakanDiTransaksi()) {
            // Nonaktifkan saja, tidak hapus permanen
            $sandi->update(['aktif' => false]);
            AuditLog::catat(auth()->user(), 'Nonaktifkan sandi', 'Sandi', $sandi->id);
            return back()->with('success', "Sandi {$sandi->kode} dinonaktifkan (tidak dapat dihapus karena memiliki riwayat transaksi).");
        }

        AuditLog::catat(auth()->user(), 'Hapus sandi', 'Sandi', $sandi->id);
        $sandi->delete();

        return back()->with('success', "Sandi {$sandi->kode} berhasil dihapus.");
    }
}
