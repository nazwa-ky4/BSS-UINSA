<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Setoran\StoreSetoranRequest;
use App\Http\Requests\Api\Setoran\VoidSetoranRequest;
use App\Http\Resources\SetoranResource;
use App\Models\Nasabah;
use App\Models\SetoranSampah;
use App\Services\SetoranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SetoranController extends Controller
{
    public function __construct(
        private readonly SetoranService $setoranService,
    ) {}

    public function searchNasabah(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $query = Nasabah::query()
            ->with('user')
            ->whereHas('user', fn ($u) => $u->where('status_akun', 'Aktif'));

        if ($q !== '') {
            $like = "%{$q}%";
            $query->where(function ($sub) use ($like) {
                $sub->where('no_rekening', 'like', $like)
                    ->orWhere('nim_nip_identitas', 'like', $like)
                    ->orWhereHas('user', fn ($u) => $u->where('nama_lengkap', 'like', $like));
            });
        }

        $nasabahs = $query->orderByDesc('id')->paginate(15);

        return response()->json([
            'data' => $nasabahs->getCollection()->map(fn (Nasabah $n) => [
                'id' => $n->id,
                'no_rekening' => $n->no_rekening,
                'nama_lengkap' => $n->user?->nama_lengkap,
                'nim_nip_identitas' => $n->nim_nip_identitas,
                'kategori' => $n->kategori,
            ]),
            'meta' => [
                'current_page' => $nasabahs->currentPage(),
                'last_page' => $nasabahs->lastPage(),
                'total' => $nasabahs->total(),
            ],
        ]);
    }

    public function index(Request $request)
    {
        $query = SetoranSampah::query()
            ->with(['nasabah.user', 'sandi'])
            ->where('petugas_id', $request->user()->id)
            ->orderByDesc('tanggal_setor')
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return SetoranResource::collection($query->paginate(15));
    }

    public function store(StoreSetoranRequest $request): JsonResponse
    {
        $setoran = $this->setoranService->record($request->validated(), $request->user());

        return response()->json([
            'message' => 'Setoran sampah berhasil dicatat.',
            'data' => new SetoranResource($setoran),
        ], 201);
    }

    public function void(VoidSetoranRequest $request, int $id): JsonResponse
    {
        $setoran = $this->setoranService->void(
            $id,
            $request->validated('alasan_void'),
            $request->user()
        );

        return response()->json([
            'message' => 'Setoran sampah berhasil di-void.',
            'data' => new SetoranResource($setoran),
        ]);
    }
}
