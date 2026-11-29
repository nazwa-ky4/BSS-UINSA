<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\KasBss;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class KasController extends Controller
{
    public function index()
    {
        try {
            $transaksis = KasBss::with('dicatatOleh')->orderByDesc('tanggal_transaksi')->paginate(20);
            $saldo = KasBss::hitungSaldo();
            return view('portal.bendahara.kas', compact('transaksis', 'saldo'));
        } catch (Throwable $e) {
            Log::error('Gagal memuat data kas BSS', ['exception' => $e]);
            return back()->with('error', 'Gagal memuat data kas BSS.');
        }
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tanggal'      => ['required', 'date'],
            'jenis'        => ['required', 'in:Pemasukan,Pengeluaran'],
            'kategori_kas' => ['nullable', 'string', 'max:30'],
            'referensi'    => ['nullable', 'string', 'max:40'],
            'keterangan'   => ['required', 'string'],
            'nominal'      => ['required', 'numeric', 'min:1'],
        ]);

        try {
            $saldoSebelum = KasBss::hitungSaldo();
            $saldoSesudah = $data['jenis'] === 'Pemasukan'
                ? $saldoSebelum + (float) $data['nominal']
                : $saldoSebelum - (float) $data['nominal'];

            $kas = KasBss::create([
                'kode_referensi'    => $data['referensi'] ?: KasBss::generateReferensi(),
                'tanggal_transaksi' => $data['tanggal'],
                'jenis_arus'        => $data['jenis'],
                'kategori_kas'      => $data['kategori_kas'] ?? 'Operasional',
                'keterangan'        => $data['keterangan'],
                'nominal'           => $data['nominal'],
                'saldo_berjalan'    => $saldoSesudah,
                'status'            => 'Tercatat',
                'is_locked'         => false,
                'dicatat_oleh'      => auth()->id(),
                'created_at'        => now(),
            ]);

            AuditLog::catat(auth()->user(), 'Tambah transaksi kas', 'kas_bss', $kas->id, null, $kas->toArray());

            return back()->with('success', 'Transaksi kas berhasil dicatat.');
        } catch (Throwable $e) {
            Log::error('Gagal mencatat transaksi kas', ['exception' => $e]);
            return back()->withInput()->with('error', 'Terjadi kesalahan saat mencatat transaksi kas.');
        }
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'tanggal'    => ['required', 'date'],
            'jenis'      => ['required', 'in:Pemasukan,Pengeluaran'],
            'referensi'  => ['nullable', 'string', 'max:40'],
            'keterangan' => ['required', 'string'],
            'nominal'    => ['required', 'numeric', 'min:1'],
        ]);

        try {
            $kas = KasBss::findOrFail($id);

            if ($kas->status === 'Terkunci' || $kas->is_locked) {
                return back()->with('error', 'Transaksi ini tidak dapat diubah langsung.');
            }

            $before = $kas->toArray();
            $kas->update([
                'kode_referensi'    => $data['referensi'] ?? $kas->kode_referensi,
                'tanggal_transaksi' => $data['tanggal'],
                'jenis_arus'        => $data['jenis'],
                'keterangan'        => $data['keterangan'],
                'nominal'           => $data['nominal'],
            ]);

            AuditLog::catat(auth()->user(), 'Ubah transaksi kas', 'kas_bss', $kas->id, $before, $kas->fresh()->toArray());

            return back()->with('success', 'Transaksi kas berhasil diperbarui.');
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Transaksi kas tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal memperbarui transaksi kas', ['id' => $id, 'exception' => $e]);
            return back()->withInput()->with('error', 'Terjadi kesalahan saat memperbarui transaksi kas.');
        }
    }

    public function destroy(int $id)
    {
        try {
            $kas = KasBss::findOrFail($id);

            if ($kas->status === 'Terkunci' || $kas->is_locked) {
                return back()->with('error', 'Transaksi ini tidak dapat dihapus. Gunakan transaksi penyesuaian.');
            }

            $before = $kas->toArray();
            AuditLog::catat(auth()->user(), 'Hapus transaksi kas', 'kas_bss', $kas->id, $before, null);
            $kas->delete();

            return back()->with('success', 'Transaksi kas berhasil dihapus.');
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Transaksi kas tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal menghapus transaksi kas', ['id' => $id, 'exception' => $e]);
            return back()->with('error', 'Terjadi kesalahan saat menghapus transaksi kas.');
        }
    }
}
