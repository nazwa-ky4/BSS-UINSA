<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Services\BukuTabunganService;
use App\Services\DanaTabunganService;
use App\Services\PencairanService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class BukuTabunganController extends Controller
{
    public function __construct(
        private readonly BukuTabunganService $bukuTabunganService,
        private readonly DanaTabunganService $danaTabunganService,
        private readonly PencairanService $pencairanService,
    ) {}

    /**
     * UC-03 (FR-09, FR-10, BR-15): Buku Tabungan Digital milik Nasabah yang sedang login.
     */
    public function nasabahIndex(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        try {
            $user = $request->user();
            $nasabah = $this->bukuTabunganService->resolveNasabah($user);
            $summary = $this->bukuTabunganService->summary($user);
            $menunggu = $this->bukuTabunganService->menungguPengepulan($user, (int) ($validated['per_page'] ?? 50));
            $riwayat = $this->bukuTabunganService->riwayat(
                $user,
                array_filter([
                    'search' => $validated['search'] ?? null,
                    'kategori' => $validated['kategori'] ?? null,
                ], fn ($v) => $v !== null && $v !== ''),
                (int) ($validated['per_page'] ?? 50),
                (int) ($validated['page'] ?? 1)
            );
            $riwayatPencairan = $this->pencairanService->listForNasabah($user, 50);

            return response()->json([
                'nasabah' => $nasabah,
                'buku_tabungan' => $nasabah->bukuTabungan,
                'summary' => $summary,
                'setoran_menunggu' => $menunggu->items(),
                'riwayat_setoran' => $riwayat['paginator']->items(),
                'riwayat_pencairan' => $riwayatPencairan->items(),
            ]);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status());
        } catch (Throwable $e) {
            Log::error('Gagal memuat buku tabungan nasabah', ['user_id' => $request->user()?->id, 'exception' => $e]);

            return response()->json(['message' => 'Gagal memuat buku tabungan.'], 500);
        }
    }

    /**
     * UC-14 (FR-36, FR-37): Pemantauan Dana Tabungan Nasabah (terpisah dari Kas BSS).
     */
    public function danaTabunganIndex(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        try {
            $summary = $this->danaTabunganService->summary();
            $daftarNasabah = $this->danaTabunganService->listNasabah(
                $validated['search'] ?? null,
                (int) ($validated['per_page'] ?? 25)
            );

            return response()->json([
                'ringkasan' => [
                    'total_dana_tabungan_nasabah' => $summary['total_dana'],
                    'total_saldo_tertahan' => $summary['total_saldo_tertahan'],
                    'total_saldo_tersedia' => $summary['total_saldo_tersedia'],
                ],
                'nasabah' => $daftarNasabah,
            ]);
        } catch (Throwable $e) {
            Log::error('Gagal memuat pemantauan dana tabungan nasabah', ['exception' => $e]);

            return response()->json(['message' => 'Gagal memuat data dana tabungan nasabah.'], 500);
        }
    }

    /**
     * UC-14 (FR-37): Rincian saldo & mutasi seorang nasabah untuk Bendahara/Admin/Ketua.
     */
    public function danaTabunganShow(int $nasabahId)
    {
        try {
            return response()->json($this->danaTabunganService->detailNasabah($nasabahId));
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Data nasabah tidak ditemukan.'], 404);
        } catch (Throwable $e) {
            Log::error('Gagal memuat rincian buku tabungan nasabah', ['nasabah_id' => $nasabahId, 'exception' => $e]);

            return response()->json(['message' => 'Gagal memuat rincian tabungan nasabah.'], 500);
        }
    }
}
