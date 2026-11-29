<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MutasiDanaTabungan;
use App\Models\Nasabah;
use App\Services\DanaTabunganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DanaTabunganController extends Controller
{
    public function __construct(
        private readonly DanaTabunganService $danaTabunganService,
    ) {}

    public function summary(): JsonResponse
    {
        return response()->json([
            'data' => $this->danaTabunganService->summary(),
        ]);
    }

    public function nasabah(Request $request): JsonResponse
    {
        $paginator = $this->danaTabunganService->listNasabah($request->query('q'));

        return response()->json([
            'data' => $paginator->getCollection()->map(fn (Nasabah $n) => [
                'nasabah_id' => $n->id,
                'no_rekening' => $n->no_rekening,
                'nama_lengkap' => $n->user?->nama_lengkap,
                'status_akun' => $n->user?->status_akun,
                'saldo_fix_total' => (string) ($n->bukuTabungan?->saldo_fix_total ?? '0.00'),
                'saldo_tertahan_pencairan' => (string) ($n->bukuTabungan?->saldo_tertahan_pencairan ?? '0.00'),
                'saldo_tersedia' => (string) ($n->bukuTabungan?->saldo_tersedia ?? '0.00'),
            ]),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function showNasabah(int $id): JsonResponse
    {
        $detail = $this->danaTabunganService->detailNasabah($id);
        $mutasi = $detail['mutasi'];

        return response()->json([
            'data' => [
                'nasabah' => $detail['nasabah'],
                'buku_tabungan' => $detail['buku_tabungan'],
                'mutasi' => $mutasi->getCollection()->map(fn (MutasiDanaTabungan $m) => [
                    'id' => $m->id,
                    'jenis' => $m->jenis,
                    'nominal' => (string) $m->nominal,
                    'saldo_dana_setelah' => (string) $m->saldo_dana_setelah,
                    'referensi_tipe' => $m->referensi_tipe,
                    'referensi_id' => $m->referensi_id,
                    'created_at' => $m->created_at?->toIso8601String(),
                ]),
            ],
        ]);
    }

    public function mutasi(Request $request): JsonResponse
    {
        $paginator = $this->danaTabunganService->listMutasi(
            $request->filled('nasabah_id') ? (int) $request->query('nasabah_id') : null,
            $request->query('jenis')
        );

        return response()->json([
            'data' => $paginator->getCollection()->map(fn (MutasiDanaTabungan $m) => [
                'id' => $m->id,
                'nasabah_id' => $m->nasabah_id,
                'nama_nasabah' => $m->nasabah?->user?->nama_lengkap,
                'no_rekening' => $m->nasabah?->no_rekening,
                'jenis' => $m->jenis,
                'nominal' => (string) $m->nominal,
                'saldo_dana_setelah' => (string) $m->saldo_dana_setelah,
                'referensi_tipe' => $m->referensi_tipe,
                'referensi_id' => $m->referensi_id,
                'created_at' => $m->created_at?->toIso8601String(),
            ]),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }
}
