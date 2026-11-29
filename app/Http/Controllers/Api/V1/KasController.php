<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Kas\PenyesuaianKasRequest;
use App\Http\Requests\Api\Kas\StoreKasRequest;
use App\Http\Requests\Api\Kas\UpdateKasRequest;
use App\Http\Resources\KasResource;
use App\Models\KasBss;
use App\Services\KasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KasController extends Controller
{
    public function __construct(
        private readonly KasService $kasService,
    ) {}

    public function index(Request $request)
    {
        $query = KasBss::query()
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id');

        if ($request->filled('jenis_arus')) {
            $query->where('jenis_arus', $request->string('jenis_arus'));
        }

        if ($request->filled('kategori_kas')) {
            $query->where('kategori_kas', $request->string('kategori_kas'));
        }

        return KasResource::collection($query->paginate(15))->additional([
            'meta' => [
                'saldo_kas_saat_ini' => $this->kasService->currentSaldo(),
            ],
        ]);
    }

    public function store(StoreKasRequest $request): JsonResponse
    {
        $kas = $this->kasService->store($request->validated(), $request->user());

        return response()->json([
            'message' => 'Transaksi Kas BSS berhasil dicatat.',
            'data' => new KasResource($kas),
        ], 201);
    }

    public function update(UpdateKasRequest $request, int $id): JsonResponse
    {
        $kas = $this->kasService->update($id, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Transaksi Kas BSS berhasil diperbarui.',
            'data' => new KasResource($kas),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->kasService->delete($id, $request->user());

        return response()->json([
            'message' => 'Transaksi Kas BSS manual berhasil dihapus.',
        ]);
    }

    public function penyesuaian(PenyesuaianKasRequest $request): JsonResponse
    {
        $kas = $this->kasService->penyesuaian($request->validated(), $request->user());

        return response()->json([
            'message' => 'Transaksi penyesuaian Kas BSS berhasil dicatat.',
            'data' => new KasResource($kas),
        ], 201);
    }
}
