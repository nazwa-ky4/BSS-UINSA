<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Pencairan\LookupKodePencairanRequest;
use App\Http\Requests\Api\Pencairan\RejectPencairanRequest;
use App\Http\Requests\Api\Pencairan\StorePencairanRequest;
use App\Http\Resources\PencairanResource;
use App\Models\Nasabah;
use App\Models\PengajuanPencairan;
use App\Services\PencairanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PencairanController extends Controller
{
    public function __construct(
        private readonly PencairanService $pencairanService,
    ) {}

    public function store(StorePencairanRequest $request): JsonResponse
    {
        $pengajuan = $this->pencairanService->ajukan(
            $request->user(),
            $request->validated('nominal'),
            $request->validated('metode_pencairan') ?? 'Tunai',
            $request->validated('tujuan_transfer')
        );

        return response()->json([
            'message' => 'Pengajuan pencairan berhasil dikirim.',
            'data' => new PencairanResource($pengajuan),
        ], 201);
    }

    public function myIndex(Request $request)
    {
        $nasabah = Nasabah::where('user_id', $request->user()->id)->firstOrFail();

        $query = PengajuanPencairan::where('nasabah_id', $nasabah->id)
            ->orderByDesc('id');

        return PencairanResource::collection($query->paginate(15));
    }

    public function index(Request $request)
    {
        $query = PengajuanPencairan::with('nasabah.user')
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return PencairanResource::collection($query->paginate(15));
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        $pengajuan = $this->pencairanService->approve($id, $request->user());

        return response()->json([
            'message' => 'Pengajuan pencairan disetujui dan kode verifikasi telah diterbitkan.',
            'data' => new PencairanResource($pengajuan),
        ]);
    }

    public function reject(RejectPencairanRequest $request, int $id): JsonResponse
    {
        $pengajuan = $this->pencairanService->reject(
            $id,
            $request->validated('alasan_penolakan'),
            $request->user()
        );

        return response()->json([
            'message' => 'Pengajuan pencairan ditolak.',
            'data' => new PencairanResource($pengajuan),
        ]);
    }

    public function lookup(LookupKodePencairanRequest $request): JsonResponse
    {
        $pengajuan = $this->pencairanService->lookupByKode($request->validated('kode_verifikasi'));

        return response()->json([
            'data' => new PencairanResource($pengajuan),
        ]);
    }

    public function confirmSerahTerima(LookupKodePencairanRequest $request, int $id): JsonResponse
    {
        $pengajuan = $this->pencairanService->confirmSerahTerima(
            $id,
            $request->validated('kode_verifikasi'),
            $request->user()
        );

        return response()->json([
            'message' => 'Serah terima pencairan selesai.',
            'data' => new PencairanResource($pengajuan),
        ]);
    }
}
