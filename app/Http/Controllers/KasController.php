<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\KasBss;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KasController extends Controller
{
    public function index()
    {
        $transaksis = KasBss::with('dibuatOleh')->orderByDesc('tanggal')->paginate(20);
        $saldo = KasBss::hitungSaldo();
        return view('portal.bendahara.kas', compact('transaksis', 'saldo'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tanggal'      => ['required', 'date'],
            'jenis'        => ['required', 'in:Pemasukan,Pengeluaran'],
            'kategori_kas' => ['nullable', 'string'],
            'keterangan'   => ['required', 'string'],
            'nominal'      => ['required', 'numeric', 'min:1'],
        ]);

        $kas = KasBss::create([
            'referensi'    => KasBss::generateReferensi(),
            'tanggal'      => $data['tanggal'],
            'jenis'        => $data['jenis'],
            'kategori_kas' => $data['kategori_kas'] ?? null,
            'keterangan'   => $data['keterangan'],
            'nominal'      => $data['nominal'],
            'status'       => 'Tercatat',
            'otomatis'     => false,
            'dibuat_oleh'  => auth()->id(),
        ]);

        AuditLog::catat(auth()->user(), 'Tambah transaksi kas', 'KasBss', $kas->id, null, $kas->toArray());

        return back()->with('success', 'Transaksi kas berhasil dicatat.');
    }

    public function update(Request $request, int $id)
    {
        $kas = KasBss::findOrFail($id);

        if ($kas->status === 'Terkunci' || $kas->otomatis) {
            return back()->with('error', 'Transaksi ini tidak dapat diubah langsung.');
        }

        $data = $request->validate([
            'tanggal'      => ['required', 'date'],
            'jenis'        => ['required', 'in:Pemasukan,Pengeluaran'],
            'keterangan'   => ['required', 'string'],
            'nominal'      => ['required', 'numeric', 'min:1'],
        ]);

        $before = $kas->toArray();
        $kas->update($data);

        AuditLog::catat(auth()->user(), 'Ubah transaksi kas', 'KasBss', $kas->id, $before, $kas->fresh()->toArray());

        return back()->with('success', 'Transaksi kas berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $kas = KasBss::findOrFail($id);

        if ($kas->status === 'Terkunci' || $kas->otomatis) {
            return back()->with('error', 'Transaksi ini tidak dapat dihapus. Gunakan transaksi penyesuaian.');
        }

        $before = $kas->toArray();
        AuditLog::catat(auth()->user(), 'Hapus transaksi kas', 'KasBss', $kas->id, $before, null);
        $kas->delete();

        return back()->with('success', 'Transaksi kas berhasil dihapus.');
    }
}
