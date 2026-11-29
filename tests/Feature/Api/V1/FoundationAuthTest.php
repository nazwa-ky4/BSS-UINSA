<?php

namespace Tests\Feature\Api\V1;

use App\Mail\PasswordResetOtpMail;
use App\Models\AuditLog;
use App\Models\Nasabah;
use App\Models\PasswordResetOtp;
use App\Models\PeriodePengepulan;
use App\Models\PeriodeTarifSandi;
use App\Models\SandiSampah;
use App\Models\SetoranSampah;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FoundationAuthTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveUser(string $role = 'nasabah', string $email = 'user@bss.uinsa.ac.id'): User
    {
        return User::create([
            'nama_lengkap' => 'Pengguna Uji',
            'email' => $email,
            'password_hash' => Hash::make('rahasia123'),
            'no_hp' => '081234567890',
            'role' => $role,
            'status_akun' => 'Aktif',
        ]);
    }

    public function test_uses_dedicated_mysql_test_database(): void
    {
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame('bss_uinsa_test', DB::connection()->getDatabaseName());
    }

    public function test_login_returns_sanctum_token_and_writes_audit_log(): void
    {
        $user = $this->createActiveUser('petugas_piket', 'petugas_uji@bss.uinsa.ac.id');

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'petugas_uji@bss.uinsa.ac.id',
            'password' => 'rahasia123',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.role', 'petugas_piket')
            ->assertJsonPath('data.user.email', 'petugas_uji@bss.uinsa.ac.id');

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertDatabaseHas('audit_log', [
            'user_id' => $user->id,
            'aksi' => 'Login API',
            'nama_tabel' => 'users',
            'record_id' => $user->id,
        ]);
    }

    public function test_login_fails_for_wrong_credentials_and_inactive_account(): void
    {
        $this->createActiveUser('nasabah', 'aktif@bss.uinsa.ac.id');

        $this->postJson('/api/v1/auth/login', [
            'email' => 'aktif@bss.uinsa.ac.id',
            'password' => 'salah-password',
        ])->assertStatus(401)
            ->assertJsonStructure(['error' => ['code', 'message', 'details']]);

        User::create([
            'nama_lengkap' => 'User Nonaktif',
            'email' => 'nonaktif@bss.uinsa.ac.id',
            'password_hash' => Hash::make('rahasia123'),
            'role' => 'nasabah',
            'status_akun' => 'Nonaktif',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'nonaktif@bss.uinsa.ac.id',
            'password' => 'rahasia123',
        ])->assertStatus(403)
            ->assertJsonPath('error.code', 'ACCOUNT_INACTIVE');
    }

    public function test_me_and_logout_enforce_token_and_active_account(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $user = $this->createActiveUser('bendahara', 'bendahara_uji@bss.uinsa.ac.id');
        $token = $user->createToken('test', [$user->role])->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.role', 'bendahara');

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        // Pastikan token benar-benar dihapus dari database
        $this->assertSame(0, $user->tokens()->count());
        app('auth')->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    public function test_deactivated_account_is_blocked_even_with_existing_token(): void
    {
        $user = $this->createActiveUser('nasabah', 'deact@bss.uinsa.ac.id');
        $token = $user->createToken('test', [$user->role])->plainTextToken;

        $user->update(['status_akun' => 'Nonaktif']);

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'ACCOUNT_INACTIVE');
    }

    public function test_forgot_verify_and_reset_password_with_hashed_otp(): void
    {
        Mail::fake();

        $user = $this->createActiveUser('nasabah', 'reset@bss.uinsa.ac.id');

        // Email tidak terdaftar tetap respons generik
        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'tidakada@bss.uinsa.ac.id',
        ])->assertOk();

        Mail::assertNothingQueued();

        // Email terdaftar mengirim OTP via queue dan hash tersimpan
        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'reset@bss.uinsa.ac.id',
        ])->assertOk();

        $capturedOtp = null;
        Mail::assertQueued(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otpCode;

            return strlen($capturedOtp) === 6;
        });

        $otpRecord = PasswordResetOtp::where('user_id', $user->id)->latest('id')->first();
        $this->assertNotNull($otpRecord);
        $this->assertNotSame($capturedOtp, $otpRecord->otp_code_hash);
        $this->assertTrue(Hash::check($capturedOtp, $otpRecord->otp_code_hash));

        // OTP salah ditolak
        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'reset@bss.uinsa.ac.id',
            'otp' => '000000',
        ])->assertStatus(422);

        // OTP benar diterima
        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'reset@bss.uinsa.ac.id',
            'otp' => $capturedOtp,
        ])->assertOk();

        // Reset kata sandi
        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'reset@bss.uinsa.ac.id',
            'otp' => $capturedOtp,
            'password' => 'barusekali123',
            'password_confirmation' => 'barusekali123',
        ])->assertOk();

        $this->assertTrue(Hash::check('barusekali123', $user->fresh()->password_hash));

        // OTP tidak bisa dipakai dua kali
        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'reset@bss.uinsa.ac.id',
            'otp' => $capturedOtp,
            'password' => 'barulagi123',
            'password_confirmation' => 'barulagi123',
        ])->assertStatus(422);
    }

    public function test_nfr04_database_triggers_block_unauthorized_updates_and_hard_deletes(): void
    {
        $petugas = $this->createActiveUser('petugas_piket', 'p@bss.uinsa.ac.id');
        $nasabahUser = $this->createActiveUser('nasabah', 'n@bss.uinsa.ac.id');

        $nasabah = Nasabah::create([
            'user_id' => $nasabahUser->id,
            'no_rekening' => 'REK-2026-00001',
            'tanggal_bergabung' => now()->toDateString(),
        ]);

        $sandi = SandiSampah::create([
            'kode' => 'A1',
            'jenis' => 'Kertas HVS',
            'kategori' => '[A] Kertas',
            'harga_acuan' => '1000.00',
            'is_active' => true,
        ]);

        $periode = PeriodePengepulan::create([
            'kode_periode' => 'PRD-2026-001',
            'tanggal_mulai' => now(),
            'total_berat_kg' => '1000.000',
            'status' => 'Final',
            'tanggal_final' => now(),
        ]);

        $tarif = PeriodeTarifSandi::create([
            'periode_id' => $periode->id,
            'sandi_id' => $sandi->id,
            'total_berat_sandi_kg' => '1000.000',
            'harga_acuan_periode' => '1000.00',
            'tarif_margin_per_kg' => '100.00',
            'harga_fix_per_kg' => '900.00',
        ]);

        $setoran = SetoranSampah::create([
            'kode_nota' => 'NOTA-20261129-0001',
            'nasabah_id' => $nasabah->id,
            'petugas_id' => $petugas->id,
            'sandi_id' => $sandi->id,
            'periode_id' => $periode->id,
            'tanggal_setor' => now(),
            'berat_kg' => '2.500',
            'harga_acuan_snapshot' => '1000.00',
            'estimasi_nilai' => '2500.00',
            'status' => 'Terkunci',
        ]);

        // 1. Update snapshot setoran ditolak
        try {
            DB::table('setoran_sampah')->where('id', $setoran->id)->update(['harga_acuan_snapshot' => '2000.00']);
            $this->fail('Seharusnya trigger menolak perubahan snapshot.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Snapshot', $e->getMessage());
        }

        // 2. Hard delete setoran ditolak
        try {
            DB::table('setoran_sampah')->where('id', $setoran->id)->delete();
            $this->fail('Seharusnya trigger menolak hard delete setoran.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Hard delete', $e->getMessage());
        }

        // 3. Update periode Final ditolak
        try {
            DB::table('periode_pengepulan')->where('id', $periode->id)->update(['total_margin_bss' => '99999.00']);
            $this->fail('Seharusnya trigger menolak update periode Final.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Final', $e->getMessage());
        }

        // 4. Update periode_tarif_sandi milik periode Final ditolak
        try {
            DB::table('periode_tarif_sandi')->where('id', $tarif->id)->update(['tarif_margin_per_kg' => '50.00']);
            $this->fail('Seharusnya trigger menolak update tarif pada periode Final.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Final', $e->getMessage());
        }
    }

    public function test_money_helper_uses_exact_decimal_half_up_rounding(): void
    {
        $this->assertSame('17600.00', Money::mul('17.600', '1000.00', 2));
        $this->assertSame('12.35', Money::roundRupiah('12.345'));
        $this->assertSame('1.250', Money::formatWeight('1.25'));
    }
}
