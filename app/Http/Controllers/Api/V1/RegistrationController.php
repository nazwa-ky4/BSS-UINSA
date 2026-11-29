<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Registration\RejectRegistrationRequest;
use App\Http\Requests\Api\Registration\StoreRegistrationRequest;
use App\Http\Resources\RegistrationResource;
use App\Http\Resources\UserResource;
use App\Models\PendaftaranNasabah;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrationController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registrationService,
    ) {}

    public function store(StoreRegistrationRequest $request): JsonResponse
    {
        $pendaftaran = $this->registrationService->submit(
            $request->validated(),
            $request->file('bukti_bayar')
        );

        return response()->json([
            'message' => 'Pendaftaran berhasil dikirim dan menunggu verifikasi Bendahara.',
            'data' => new RegistrationResource($pendaftaran),
        ], 201);
    }

    public function index(Request $request)
    {
        $query = PendaftaranNasabah::query()->orderByDesc('id');

        if ($request->filled('status_pendaftaran')) {
            $query->where('status_pendaftaran', $request->string('status_pendaftaran'));
        }

        if ($request->filled('q')) {
            $q = '%'.$request->string('q').'%';
            $query->where(function ($sub) use ($q) {
                $sub->where('nama_lengkap', 'like', $q)
                    ->orWhere('email', 'like', $q)
                    ->orWhere('nim_nip_identitas', 'like', $q);
            });
        }

        return RegistrationResource::collection($query->paginate(15));
    }

    public function show(int $id): JsonResponse
    {
        $pendaftaran = PendaftaranNasabah::findOrFail($id);

        return response()->json([
            'data' => new RegistrationResource($pendaftaran),
        ]);
    }

    public function buktiBayar(int $id): StreamedResponse
    {
        $pendaftaran = PendaftaranNasabah::findOrFail($id);
        $disk = config('bss.upload.disk', 'local');

        if (! $pendaftaran->bukti_bayar_path || ! Storage::disk($disk)->exists($pendaftaran->bukti_bayar_path)) {
            throw new DomainException('Berkas bukti bayar tidak ditemukan.', 'FILE_NOT_FOUND', 404);
        }

        return Storage::disk($disk)->response($pendaftaran->bukti_bayar_path);
    }

    public function verify(Request $request, int $id): JsonResponse
    {
        $result = $this->registrationService->verify($id, $request->user());

        return response()->json([
            'message' => 'Pendaftaran berhasil diverifikasi dan akun nasabah telah aktif.',
            'data' => [
                'registration' => new RegistrationResource($result['pendaftaran']),
                'user' => new UserResource($result['user']),
                'no_rekening' => $result['nasabah']->no_rekening,
            ],
        ]);
    }

    public function reject(RejectRegistrationRequest $request, int $id): JsonResponse
    {
        $pendaftaran = $this->registrationService->reject(
            $id,
            $request->user(),
            $request->validated('alasan_penolakan')
        );

        return response()->json([
            'message' => 'Pendaftaran nasabah ditolak.',
            'data' => new RegistrationResource($pendaftaran),
        ]);
    }
}
