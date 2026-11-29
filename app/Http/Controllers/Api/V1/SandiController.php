<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Sandi\StoreSandiRequest;
use App\Http\Requests\Api\Sandi\UpdateSandiRequest;
use App\Http\Requests\Api\Sandi\UpdateSandiStatusRequest;
use App\Http\Resources\SandiResource;
use App\Models\SandiSampah;
use App\Services\SandiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SandiController extends Controller
{
    public function __construct(
        private readonly SandiService $sandiService,
    ) {}

    public function index(Request $request)
    {
        $query = SandiSampah::query()->orderBy('kode');

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->string('kategori'));
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('q')) {
            $q = '%'.$request->string('q').'%';
            $query->where(function ($sub) use ($q) {
                $sub->where('kode', 'like', $q)
                    ->orWhere('jenis', 'like', $q)
                    ->orWhere('kategori', 'like', $q);
            });
        }

        return SandiResource::collection($query->paginate(20));
    }

    public function store(StoreSandiRequest $request): JsonResponse
    {
        $sandi = $this->sandiService->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Sandi sampah berhasil ditambahkan.',
            'data' => new SandiResource($sandi),
        ], 201);
    }

    public function update(UpdateSandiRequest $request, int $id): JsonResponse
    {
        $sandi = SandiSampah::findOrFail($id);
        $updated = $this->sandiService->update($sandi, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Data sandi sampah berhasil diperbarui.',
            'data' => new SandiResource($updated),
        ]);
    }

    public function updateStatus(UpdateSandiStatusRequest $request, int $id): JsonResponse
    {
        $sandi = SandiSampah::findOrFail($id);
        $updated = $this->sandiService->updateStatus(
            $sandi,
            $request->boolean('is_active'),
            $request->user()
        );

        return response()->json([
            'message' => 'Status sandi sampah berhasil diperbarui.',
            'data' => new SandiResource($updated),
        ]);
    }
}
