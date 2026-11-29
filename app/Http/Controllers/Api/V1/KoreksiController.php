<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Koreksi\StoreKoreksiRequest;
use App\Models\KoreksiTabungan;
use App\Services\KoreksiTabunganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KoreksiController extends Controller
{
    public function __construct(
        private readonly KoreksiTabunganService $koreksiService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = KoreksiTabungan::with(['nasabah.user:id,nama_lengkap', 'dibuatOleh:id,nama_lengkap'])
            ->orderByDesc('id');

        if ($request->filled('nasabah_id')) {
            $query->where('nasabah_id', (int) $request->query('nasabah_id'));
        }

        $paginator = $query->paginate(15);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(StoreKoreksiRequest $request): JsonResponse
    {
        $koreksi = $this->koreksiService->store(
            $request->validated(),
            $request->file('bukti_pendukung'),
            $request->user()
        );

        return response()->json([
            'message' => 'Koreksi buku tabungan berhasil diterapkan.',
            'data' => $koreksi,
        ], 201);
    }
}
