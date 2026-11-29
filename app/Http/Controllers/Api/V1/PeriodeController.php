<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Periode\UpdateTarifMarginRequest;
use App\Http\Resources\PeriodeResource;
use App\Http\Resources\PeriodeTarifResource;
use App\Models\PeriodePengepulan;
use App\Services\PeriodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PeriodeController extends Controller
{
    public function __construct(
        private readonly PeriodeService $periodeService,
    ) {}

    public function index(Request $request)
    {
        $query = PeriodePengepulan::query()
            ->with('tarifSandis.sandi')
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return PeriodeResource::collection($query->paginate(15));
    }

    public function show(int $id): JsonResponse
    {
        $periode = PeriodePengepulan::with('tarifSandis.sandi')->findOrFail($id);

        return response()->json([
            'data' => new PeriodeResource($periode),
        ]);
    }

    public function currentAccumulation(): JsonResponse
    {
        return response()->json([
            'data' => $this->periodeService->currentAccumulation(),
        ]);
    }

    public function updateTarif(UpdateTarifMarginRequest $request, int $id, int $sandiId): JsonResponse
    {
        $tarif = $this->periodeService->updateTarifMargin(
            $id,
            $sandiId,
            $request->validated('tarif_margin_per_kg'),
            $request->user()
        );

        return response()->json([
            'message' => 'Tarif margin berhasil diperbarui.',
            'data' => new PeriodeTarifResource($tarif),
        ]);
    }

    public function finalize(Request $request, int $id): JsonResponse
    {
        $periode = $this->periodeService->finalize($id, $request->user());

        return response()->json([
            'message' => 'Periode pengepulan berhasil difinalisasi.',
            'data' => new PeriodeResource($periode),
        ]);
    }
}
