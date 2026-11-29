<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\BukuTabungan;
use App\Models\Nasabah;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\CodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserManagementService
{
    public function create(array $data, User $admin): User
    {
        $roles = isset($data['roles']) && is_array($data['roles']) ? $data['roles'] : [$data['role']];
        $this->assertNoForbiddenRoleCombination($roles);

        return DB::transaction(function () use ($data, $admin) {
            $user = User::create([
                'nama_lengkap' => $data['nama_lengkap'],
                'email' => strtolower(trim($data['email'])),
                'no_hp' => $data['no_hp'] ?? null,
                'password_hash' => Hash::make($data['password']),
                'role' => $data['role'],
                'status_akun' => $data['status_akun'] ?? 'Aktif',
            ]);

            if ($user->role === 'nasabah') {
                $nasabah = Nasabah::create([
                    'user_id' => $user->id,
                    'no_rekening' => CodeGenerator::nextRekeningNumber(),
                    'nim_nip_identitas' => $data['nim_nip_identitas'] ?? null,
                    'kategori' => $data['kategori'] ?? 'Mahasiswa',
                    'no_hp' => $data['no_hp'] ?? null,
                    'alamat' => $data['alamat'] ?? null,
                    'tanggal_bergabung' => now()->toDateString(),
                ]);

                BukuTabungan::create([
                    'nasabah_id' => $nasabah->id,
                    'saldo_fix_total' => '0.00',
                    'saldo_tertahan_pencairan' => '0.00',
                    'saldo_tersedia' => '0.00',
                    'status' => 'Aktif',
                    'updated_at' => now(),
                ]);
            }

            AuditLogger::log(
                $admin->id,
                'Buat Pengguna',
                'users',
                $user->id,
                null,
                $user->only(['nama_lengkap', 'email', 'role', 'status_akun'])
            );

            return $user->load('nasabah');
        });
    }

    public function update(User $target, array $data, User $admin): User
    {
        if (isset($data['role']) && $target->id === $admin->id && $data['role'] !== $target->role) {
            throw new DomainException(
                'Admin tidak diperbolehkan mengubah perannya sendiri (pemisahan tugas).',
                'FORBIDDEN_SELF_ROLE_CHANGE',
                422
            );
        }

        if (isset($data['roles']) && is_array($data['roles'])) {
            $this->assertNoForbiddenRoleCombination($data['roles']);
        }

        return DB::transaction(function () use ($target, $data, $admin) {
            $sebelum = $target->only(['nama_lengkap', 'email', 'no_hp', 'role']);

            $updateData = array_filter([
                'nama_lengkap' => $data['nama_lengkap'] ?? null,
                'email' => isset($data['email']) ? strtolower(trim($data['email'])) : null,
                'no_hp' => $data['no_hp'] ?? null,
                'role' => $data['role'] ?? null,
            ], static fn ($v) => $v !== null);

            $target->update($updateData);

            AuditLogger::log(
                $admin->id,
                'Ubah Pengguna',
                'users',
                $target->id,
                $sebelum,
                $target->fresh()->only(['nama_lengkap', 'email', 'no_hp', 'role'])
            );

            return $target->fresh()->load('nasabah');
        });
    }

    public function updateStatus(User $target, string $status, ?string $alasan, User $admin): User
    {
        if ($target->id === $admin->id && $status === 'Nonaktif') {
            throw new DomainException(
                'Admin tidak diperbolehkan menonaktifkan akunnya sendiri.',
                'FORBIDDEN_SELF_DEACTIVATION',
                422
            );
        }

        return DB::transaction(function () use ($target, $status, $alasan, $admin) {
            $sebelum = ['status_akun' => $target->status_akun];

            $target->update(['status_akun' => $status]);

            if ($status === 'Nonaktif') {
                $target->tokens()->delete();
            }

            AuditLogger::log(
                $admin->id,
                $status === 'Nonaktif' ? 'Nonaktifkan Pengguna' : 'Aktifkan Pengguna',
                'users',
                $target->id,
                $sebelum,
                ['status_akun' => $status],
                $alasan
            );

            return $target->fresh();
        });
    }

    /**
     * Reset kata sandi cadangan oleh Admin (BR-17).
     * Mengembalikan kredensial sementara bila Admin tidak menentukan sandi khusus.
     */
    public function resetPassword(User $target, ?string $newPassword, ?string $alasan, User $admin): string
    {
        $temporaryPassword = $newPassword ?: Str::random(12);

        DB::transaction(function () use ($target, $temporaryPassword, $alasan, $admin) {
            $target->update([
                'password_hash' => Hash::make($temporaryPassword),
            ]);

            $target->tokens()->delete();

            AuditLogger::log(
                $admin->id,
                'Reset Kata Sandi Cadangan oleh Admin',
                'users',
                $target->id,
                null,
                ['reset_by_admin_id' => $admin->id],
                $alasan
            );
        });

        return $temporaryPassword;
    }

    private function assertNoForbiddenRoleCombination(array $roles): void
    {
        $forbidden = config('bss.forbidden_role_combinations', []);
        foreach ($forbidden as $combo) {
            if (count(array_intersect($combo, $roles)) === count($combo)) {
                throw new DomainException(
                    'Kombinasi peran tidak diizinkan oleh kebijakan pemisahan tugas: '.implode(' + ', $combo),
                    'FORBIDDEN_ROLE_COMBINATION',
                    422
                );
            }
        }
    }
}
