<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Import\ConfirmImportRequest;
use App\Http\Requests\Api\Import\PreviewImportRequest;
use App\Models\LogImporKeanggotaan;
use App\Services\ImportKeanggotaanService;
use Illuminate\Http\JsonResponse;

class ImportController extends Controller
{
    public function __construct(
        private readonly ImportKeanggotaanService $importService,
    ) {}

    public function preview(PreviewImportRequest $request): JsonResponse
    {
        $result = $this->importService->preview($request->file('file'), $request->user());

        return response()->json([
            'message' => 'Pratinjau impor keanggotaan berhasil diproses. Belum ada data yang disimpan.',
            'data' => $result,
        ]);
    }

    public function confirm(ConfirmImportRequest $request): JsonResponse
    {
        $log = $this->importService->confirm($request->validated('preview_token'), $request->user());

        return response()->json([
            'message' => 'Impor keanggotaan berhasil dikonfirmasi dan disimpan.',
            'data' => $log,
        ], 201);
    }

    public function logs(): JsonResponse
    {
        $paginator = LogImporKeanggotaan::with('diimporOleh:id,nama_lengkap')
            ->orderByDesc('id')
            ->paginate(15);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }
}
