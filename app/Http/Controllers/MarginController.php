<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Models\SandiSampah;
use App\Support\AuditLogger;
use App\Support\Money;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class MarginController extends Controller
{
    public function updateKategori(Request $request)
    {
        $data = $request->validate([
            'kategori' => ['required', 'in:Kertas,Plastik,Logam,Kaca,Lainnya'],
            'margin_per_kg' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $margin = Money::roundRupiah((string) $data['margin_per_kg']);
            $kategori = $data['kategori'];

            $updatedCount = DB::transaction(function () use ($kategori, $margin, $request) {
                $sandis = SandiSampah::where('kategori', $kategori)->lockForUpdate()->get();

                if ($sandis->isEmpty()) {
                    throw new DomainException("Belum ada data sandi pada kategori {$kategori}.", 'CATEGORY_EMPTY', 422);
                }

                foreach ($sandis as $sandi) {
                    if (Money::compare($margin, (string) $sandi->harga_acuan) > 0) {
                        throw new DomainException(
                            "Margin Rp {$margin}/kg melebihi harga acuan sandi {$sandi->kode} ({$sandi->jenis}) sebesar Rp {$sandi->harga_acuan}/kg.",
                            'MARGIN_EXCEEDS_ACUAN',
                            422
                        );
                    }
                }

                foreach ($sandis as $sandi) {
                    $sebelum = ['margin_per_kg' => (string) $sandi->margin_per_kg];
                    $sandi->update([
                        'margin_per_kg' => $margin,
                        'updated_by' => $request->user()->id,
                    ]);

                    AuditLogger::log(
                        $request->user()->id,
                        'Atur Margin Kategori Sampah',
                        'sandi_sampah',
                        $sandi->id,
                        $sebelum,
                        ['kategori' => $kategori, 'margin_per_kg' => $margin]
                    );
                }

                return $sandis->count();
            });

            return back()->with('success', "Margin kategori {$kategori} berhasil diperbarui menjadi Rp ".number_format((float) $margin, 0, ',', '.')."/kg untuk {$updatedCount} jenis sampah.");
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            Log::error('Gagal memperbarui margin kategori sampah', ['exception' => $e]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat menyimpan margin kategori.');
        }
    }

    public function updateSandi(Request $request, int $id)
    {
        $data = $request->validate([
            'margin_per_kg' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $margin = Money::roundRupiah((string) $data['margin_per_kg']);

            $sandi = DB::transaction(function () use ($id, $margin, $request) {
                $sandi = SandiSampah::lockForUpdate()->findOrFail($id);

                if (Money::compare($margin, (string) $sandi->harga_acuan) > 0) {
                    throw new DomainException(
                        "Margin tidak boleh melebihi harga acuan ({$sandi->kode}: Rp {$sandi->harga_acuan}/kg).",
                        'MARGIN_EXCEEDS_ACUAN',
                        422
                    );
                }

                $sebelum = ['margin_per_kg' => (string) $sandi->margin_per_kg];
                $sandi->update([
                    'margin_per_kg' => $margin,
                    'updated_by' => $request->user()->id,
                ]);

                AuditLogger::log(
                    $request->user()->id,
                    'Atur Margin Sandi Sampah',
                    'sandi_sampah',
                    $sandi->id,
                    $sebelum,
                    ['margin_per_kg' => $margin]
                );

                return $sandi->fresh();
            });

            return back()->with('success', "Margin {$sandi->kode} ({$sandi->jenis}) berhasil diperbarui menjadi Rp ".number_format((float) $margin, 0, ',', '.').'/kg.');
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data sandi sampah tidak ditemukan.');
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            Log::error('Gagal memperbarui margin sandi sampah', ['id' => $id, 'exception' => $e]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat menyimpan margin sandi.');
        }
    }
}
