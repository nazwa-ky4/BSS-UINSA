<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    /**
     * Validasi kredensial dan status akun (dipakai bersama oleh Web & API).
     */
    public function verifyCredentials(string $email, string $password): User
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password_hash)) {
            throw new DomainException(
                'Email atau kata sandi tidak tepat.',
                'INVALID_CREDENTIALS',
                401
            );
        }

        if ($user->status_akun !== 'Aktif') {
            throw new DomainException(
                'Akun Anda berstatus Nonaktif. Hubungi Admin.',
                'ACCOUNT_INACTIVE',
                403
            );
        }

        return $user;
    }

    /**
     * @return array{token: string, token_type: string, user: User}
     */
    public function login(string $email, string $password, string $deviceName = 'api-token'): array
    {
        $user = $this->verifyCredentials($email, $password);

        return DB::transaction(function () use ($user, $deviceName) {
            $user->update(['last_activity_at' => now()]);

            $token = $user->createToken($deviceName, [$user->role])->plainTextToken;

            AuditLogger::log(
                $user->id,
                'Login API',
                'users',
                $user->id
            );

            return [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => $user->fresh(),
            ];
        });
    }

    public function loginForSession(string $email, string $password): User
    {
        $user = $this->verifyCredentials($email, $password);

        return DB::transaction(function () use ($user) {
            $user->update(['last_activity_at' => now()]);

            AuditLogger::log(
                $user->id,
                'Login',
                'users',
                $user->id
            );

            return $user->fresh();
        });
    }

    public function logout(User $user): void
    {
        DB::transaction(function () use ($user) {
            AuditLogger::log(
                $user->id,
                'Logout API',
                'users',
                $user->id
            );

            $token = $user->currentAccessToken();
            if ($token) {
                $token->delete();
            }
        });
    }

    public function logoutSession(?User $user): void
    {
        if (! $user) {
            return;
        }

        DB::transaction(function () use ($user) {
            AuditLogger::log(
                $user->id,
                'Logout',
                'users',
                $user->id
            );
        });
    }
}
