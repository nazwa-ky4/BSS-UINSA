<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SetoranResource;
use App\Services\BukuTabunganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BukuTabunganController extends Controller
{
    public function __construct(
        private readonly BukuTabunganService $bukuTabunganService,
    ) {}

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->bukuTabunganService->summary($request->user()),
        ]);
    }

    public function menungguPengepulan(Request $request)
    {
        $paginator = $this->bukuTabunganService->menungguPengepulan($request->user());

        return SetoranResource::collection($paginator);
    }

    public function riwayat(Request $request): JsonResponse
    {
        $result = $this->bukuTabunganService->riwayat(
            $request->user(),
            $request->only(['q', 'jenis', 'kategori']),
            15,
            max(1, (int) $request->query('page', 1))
        );

        $paginator = $result['paginator'];

        $message = match ($result['empty_reason']) {
            'belum tersedia' => 'Riwayat transaksi belum tersedia.',
            'data tidak ditemukan' => 'Data tidak ditemukan.',
            default => 'Riwayat buku tabungan berhasil diambil.',
        };

        return response()->json([
            'message' => $message,
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }
}
