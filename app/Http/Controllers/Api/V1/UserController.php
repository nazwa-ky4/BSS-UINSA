<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\User\AdminResetPasswordRequest;
use App\Http\Requests\Api\User\StoreUserRequest;
use App\Http\Requests\Api\User\UpdateUserRequest;
use App\Http\Requests\Api\User\UpdateUserStatusRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userService,
    ) {}

    public function index(Request $request)
    {
        $query = User::query()->with('nasabah')->orderByDesc('id');

        if ($request->filled('role')) {
            $query->where('role', $request->string('role'));
        }

        if ($request->filled('status_akun')) {
            $query->where('status_akun', $request->string('status_akun'));
        }

        if ($request->filled('q')) {
            $q = '%'.$request->string('q').'%';
            $query->where(function ($sub) use ($q) {
                $sub->where('nama_lengkap', 'like', $q)
                    ->orWhere('email', 'like', $q);
            });
        }

        return UserResource::collection($query->paginate(15));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->userService->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Pengguna berhasil dibuat.',
            'data' => new UserResource($user),
        ], 201);
    }

    public function update(UpdateUserRequest $request, int $id): JsonResponse
    {
        $target = User::findOrFail($id);
        $updated = $this->userService->update($target, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Data pengguna berhasil diperbarui.',
            'data' => new UserResource($updated),
        ]);
    }

    public function updateStatus(UpdateUserStatusRequest $request, int $id): JsonResponse
    {
        $target = User::findOrFail($id);
        $updated = $this->userService->updateStatus(
            $target,
            $request->validated('status_akun'),
            $request->validated('alasan'),
            $request->user()
        );

        return response()->json([
            'message' => 'Status akun berhasil diperbarui.',
            'data' => new UserResource($updated),
        ]);
    }

    public function resetPassword(AdminResetPasswordRequest $request, int $id): JsonResponse
    {
        $target = User::findOrFail($id);
        $tempPassword = $this->userService->resetPassword(
            $target,
            $request->validated('password'),
            $request->validated('alasan'),
            $request->user()
        );

        return response()->json([
            'message' => 'Kata sandi cadangan berhasil diatur ulang.',
            'data' => [
                'user_id' => $target->id,
                'temporary_password' => $tempPassword,
            ],
        ]);
    }
}
