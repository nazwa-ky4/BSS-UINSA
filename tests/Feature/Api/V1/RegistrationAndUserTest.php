<?php

namespace Tests\Feature\Api\V1;

use App\Models\BukuTabungan;
use App\Models\Nasabah;
use App\Models\PendaftaranNasabah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationAndUserTest extends TestCase
{
    use RefreshDatabase;

    private function actingUser(string $role, string $email): array
    {
        $user = User::create([
            'nama_lengkap' => ucfirst($role).' Uji',
            'email' => $email,
            'password_hash' => Hash::make('rahasia123'),
            'role' => $role,
            'status_akun' => 'Aktif',
        ]);

        return [$user, $user->createToken('test', [$role])->plainTextToken];
    }

    private function asToken(string $token): self
    {
        app('auth')->forgetGuards();

        return $this->withToken($token);
    }

    public function test_public_registration_reject_reregister_and_bendahara_verify(): void
    {
        Storage::fake('local');

        // 1. Tolak jika password != confirm_password atau file invalid
        $this->postJson('/api/v1/registrations', [
            'nama_lengkap' => 'Siti Aminah',
            'email' => 'siti@uinsa.ac.id',
            'no_hp' => '081234567890',
            'nim_nip_identitas' => '09010626001',
            'alamat' => 'Surabaya',
            'password' => 'rahasia123',
            'confirm_password' => 'berbeda123',
            'bukti_bayar' => UploadedFile::fake()->create('malware.txt', 50),
        ])->assertStatus(422);

        // 2. Registrasi valid
        $file = UploadedFile::fake()->image('bukti.jpg', 300, 300);
        $res = $this->post('/api/v1/registrations', [
            'nama_lengkap' => 'Siti Aminah',
            'email' => 'siti@uinsa.ac.id',
            'no_hp' => '081234567890',
            'nim_nip_identitas' => '09010626001',
            'alamat' => 'Surabaya',
            'password' => 'rahasia123',
            'confirm_password' => 'rahasia123',
            'bukti_bayar' => $file,
        ], ['Accept' => 'application/json']);

        $res->assertStatus(201)
            ->assertJsonPath('data.status_pendaftaran', 'Menunggu Verifikasi')
            ->assertJsonPath('data.biaya_pendaftaran_info', 10000);

        $pendaftaran = PendaftaranNasabah::where('email', 'siti@uinsa.ac.id')->firstOrFail();
        Storage::disk('local')->assertExists($pendaftaran->bukti_bayar_path);

        // Pendaftar belum terverifikasi tidak bisa login
        $this->postJson('/api/v1/auth/login', [
            'email' => 'siti@uinsa.ac.id',
            'password' => 'rahasia123',
        ])->assertStatus(401);

        // 3. RBAC: bukan bendahara ditolak 403
        [, $nasabahToken] = $this->actingUser('nasabah', 'lain@bss.uinsa.ac.id');
        $this->asToken($nasabahToken)->getJson('/api/v1/registrations')->assertStatus(403);

        // 4. Bendahara melihat detail dan bukti bayar
        [$bendahara, $bendaharaToken] = $this->actingUser('bendahara', 'bendahara@bss.uinsa.ac.id');

        $this->asToken($bendaharaToken)
            ->getJson('/api/v1/registrations/'.$pendaftaran->id)
            ->assertOk()
            ->assertJsonPath('data.email', 'siti@uinsa.ac.id');

        $this->asToken($bendaharaToken)
            ->get('/api/v1/registrations/'.$pendaftaran->id.'/bukti-bayar')
            ->assertOk();

        // 5. Bendahara menolak tanpa alasan -> 422, dengan alasan -> Ditolak
        $this->asToken($bendaharaToken)
            ->postJson('/api/v1/registrations/'.$pendaftaran->id.'/reject', [])
            ->assertStatus(422);

        $this->asToken($bendaharaToken)
            ->postJson('/api/v1/registrations/'.$pendaftaran->id.'/reject', [
                'alasan_penolakan' => 'Bukti transfer buram.',
            ])->assertOk()
            ->assertJsonPath('data.status_pendaftaran', 'Ditolak');

        // 6. Pendaftar ditolak boleh registrasi ulang dengan email sama
        $this->post('/api/v1/registrations', [
            'nama_lengkap' => 'Siti Aminah Revisi',
            'email' => 'siti@uinsa.ac.id',
            'no_hp' => '081234567899',
            'nim_nip_identitas' => '09010626001',
            'alamat' => 'Surabaya Timur',
            'password' => 'rahasiaBaru123',
            'confirm_password' => 'rahasiaBaru123',
            'bukti_bayar' => UploadedFile::fake()->image('bukti2.png', 400, 400),
        ], ['Accept' => 'application/json'])
            ->assertStatus(201)
            ->assertJsonPath('data.status_pendaftaran', 'Menunggu Verifikasi');

        // 7. Bendahara verifikasi -> membuat user + nasabah + buku_tabungan + audit_log
        $verifyRes = $this->asToken($bendaharaToken)
            ->postJson('/api/v1/registrations/'.$pendaftaran->id.'/verify');

        $verifyRes->assertOk()
            ->assertJsonPath('data.registration.status_pendaftaran', 'Aktif')
            ->assertJsonPath('data.user.role', 'nasabah');

        $createdUser = User::where('email', 'siti@uinsa.ac.id')->firstOrFail();
        $nasabah = Nasabah::where('user_id', $createdUser->id)->firstOrFail();
        $this->assertStringStartsWith('REK-'.now()->format('Y').'-', $nasabah->no_rekening);

        $buku = BukuTabungan::where('nasabah_id', $nasabah->id)->firstOrFail();
        $this->assertSame('0.00', (string) $buku->saldo_fix_total);

        $this->assertDatabaseHas('audit_log', [
            'user_id' => $bendahara->id,
            'aksi' => 'Verifikasi Pendaftaran Nasabah',
            'record_id' => $pendaftaran->id,
        ]);

        // Nasabah baru sekarang bisa login
        $this->postJson('/api/v1/auth/login', [
            'email' => 'siti@uinsa.ac.id',
            'password' => 'rahasiaBaru123',
        ])->assertOk()
            ->assertJsonPath('data.role', 'nasabah');
    }

    public function test_admin_user_management_separation_of_duties_deactivation_and_backup_reset(): void
    {
        [$admin, $adminToken] = $this->actingUser('admin', 'admin@bss.uinsa.ac.id');
        [, $ketuaToken] = $this->actingUser('ketua', 'ketua@bss.uinsa.ac.id');

        // Non-admin ditolak 403
        $this->asToken($ketuaToken)->getJson('/api/v1/users')->assertStatus(403);

        // Kombinasi role terlarang (admin + ketua) ditolak
        $this->asToken($adminToken)->postJson('/api/v1/users', [
            'nama_lengkap' => 'Rangkap Jabatan',
            'email' => 'rangkap@bss.uinsa.ac.id',
            'password' => 'rahasia123',
            'role' => 'admin',
            'roles' => ['admin', 'ketua'],
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'FORBIDDEN_ROLE_COMBINATION');

        // Admin membuat akun nasabah -> otomatis buat nasabah + buku tabungan
        $createRes = $this->asToken($adminToken)->postJson('/api/v1/users', [
            'nama_lengkap' => 'Budi Santoso',
            'email' => 'budi@bss.uinsa.ac.id',
            'no_hp' => '08111111111',
            'password' => 'rahasia123',
            'role' => 'nasabah',
        ])->assertStatus(201);

        $budiId = $createRes->json('data.id');
        $this->assertNotNull($createRes->json('data.nasabah.no_rekening'));

        // Admin tidak boleh ubah role sendiri atau nonaktifkan diri sendiri
        $this->asToken($adminToken)->patchJson('/api/v1/users/'.$admin->id, [
            'role' => 'ketua',
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'FORBIDDEN_SELF_ROLE_CHANGE');

        $this->asToken($adminToken)->patchJson('/api/v1/users/'.$admin->id.'/status', [
            'status_akun' => 'Nonaktif',
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'FORBIDDEN_SELF_DEACTIVATION');

        // Reset sandi cadangan oleh Admin: kata sandi lama tidak berlaku
        $resetRes = $this->asToken($adminToken)->postJson('/api/v1/users/'.$budiId.'/reset-password', [
            'alasan' => 'Verifikasi KTM langsung di loket.',
        ])->assertOk();

        $tempPass = $resetRes->json('data.temporary_password');
        $this->assertNotEmpty($tempPass);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'budi@bss.uinsa.ac.id',
            'password' => 'rahasia123',
        ])->assertStatus(401);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'budi@bss.uinsa.ac.id',
            'password' => $tempPass,
        ])->assertOk();

        // Nonaktifkan akun nasabah: login tertutup, tetapi nasabah & buku tabungan tetap tersimpan
        $this->asToken($adminToken)->patchJson('/api/v1/users/'.$budiId.'/status', [
            'status_akun' => 'Nonaktif',
            'alasan' => 'Lulus kuliah',
        ])->assertOk()
            ->assertJsonPath('data.status_akun', 'Nonaktif');

        $this->postJson('/api/v1/auth/login', [
            'email' => 'budi@bss.uinsa.ac.id',
            'password' => $tempPass,
        ])->assertStatus(403);

        $this->assertDatabaseHas('nasabah', ['user_id' => $budiId]);
        $this->assertDatabaseHas('audit_log', [
            'user_id' => $admin->id,
            'aksi' => 'Nonaktifkan Pengguna',
            'record_id' => $budiId,
        ]);
    }
}
