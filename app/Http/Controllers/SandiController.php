<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Models\SandiSampah;
use App\Services\SandiService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class SandiController extends Controller
{
    public function __construct(
        private readonly SandiService $sandiService,
    ) {}

    public function index(Request $request)
    {
        return redirect("/portal/{$request->user()->role}/harga-acuan");
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'unique:sandi_sampah,kode', 'max:10'],
            'jenis' => ['required', 'string', 'max:50'],
            'kategori' => ['required', 'in:Kertas,Plastik,Logam,Kaca,Lainnya'],
            'harga_acuan' => ['required', 'numeric', 'min:1'],
        ]);

        try {
            $sandi = $this->sandiService->create($data, $request->user());

            return back()->with('success', "Sandi {$sandi->kode} berhasil ditambahkan.");
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            Log::error('Gagal menambah sandi sampah', ['exception' => $e]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat menyimpan sandi sampah.');
        }
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'jenis' => ['required', 'string', 'max:50'],
            'kategori' => ['required', 'in:Kertas,Plastik,Logam,Kaca,Lainnya'],
            'harga_acuan' => ['required', 'numeric', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $sandi = SandiSampah::findOrFail($id);
            $updated = $this->sandiService->update($sandi, $data, $request->user());
            if (array_key_exists('is_active', $data)) {
                $this->sandiService->updateStatus($updated, (bool) $data['is_active'], $request->user());
            }

            return back()->with('success', "Sandi {$updated->kode} berhasil diperbarui. Harga lama pada transaksi historis tidak berubah.");
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data sandi sampah tidak ditemukan.');
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            Log::error('Gagal memperbarui sandi sampah', ['id' => $id, 'exception' => $e]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat memperbarui sandi sampah.');
        }
    }

    public function destroy(Request $request, int $id)
    {
        try {
            $sandi = SandiSampah::findOrFail($id);
            $this->sandiService->updateStatus($sandi, false, $request->user());

            return back()->with('success', "Sandi {$sandi->kode} berhasil dinonaktifkan.");
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data sandi sampah tidak ditemukan.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            Log::error('Gagal menonaktifkan sandi sampah', ['id' => $id, 'exception' => $e]);

            return back()->with('error', 'Terjadi kesalahan saat menonaktifkan sandi sampah.');
        }
    }
}
