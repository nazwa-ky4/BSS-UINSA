<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Services\KasService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class KasController extends Controller
{
    public function __construct(
        private readonly KasService $kasService,
    ) {}

    public function index()
    {
        return redirect('/portal/bendahara/kas');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', 'in:Pemasukan,Pengeluaran'],
            'kategori_kas' => ['nullable', 'string', 'max:30'],
            'referensi' => ['nullable', 'string', 'max:40'],
            'keterangan' => ['required', 'string'],
            'nominal' => ['required', 'numeric', 'min:1'],
        ]);

        try {
            $this->kasService->store([
                'tanggal_transaksi' => $data['tanggal'],
                'jenis_arus' => $data['jenis'],
                'kategori_kas' => $data['kategori_kas'] ?? 'Operasional',
                'kode_referensi' => $data['referensi'] ?? null,
                'keterangan' => $data['keterangan'],
                'nominal' => $data['nominal'],
            ], $request->user());

            return back()->with('success', 'Transaksi kas berhasil dicatat.');
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            Log::error('Gagal mencatat transaksi kas', ['exception' => $e]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat mencatat transaksi kas.');
        }
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', 'in:Pemasukan,Pengeluaran'],
            'kategori_kas' => ['nullable', 'string', 'max:30'],
            'referensi' => ['nullable', 'string', 'max:40'],
            'keterangan' => ['required', 'string'],
            'nominal' => ['required', 'numeric', 'min:1'],
        ]);

        try {
            $this->kasService->update($id, [
                'tanggal_transaksi' => $data['tanggal'],
                'jenis_arus' => $data['jenis'],
                'kategori_kas' => $data['kategori_kas'] ?? 'Operasional',
                'kode_referensi' => $data['referensi'] ?? null,
                'keterangan' => $data['keterangan'],
                'nominal' => $data['nominal'],
            ], $request->user());

            return back()->with('success', 'Transaksi kas berhasil diperbarui.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data transaksi kas tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal memperbarui transaksi kas', ['id' => $id, 'exception' => $e]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat memperbarui transaksi kas.');
        }
    }

    public function destroy(Request $request, int $id)
    {
        try {
            $this->kasService->delete($id, $request->user());

            return back()->with('success', 'Transaksi kas berhasil dihapus.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data transaksi kas tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal menghapus transaksi kas', ['id' => $id, 'exception' => $e]);

            return back()->with('error', 'Terjadi kesalahan saat menghapus transaksi kas.');
        }
    }
}
