<?php

namespace Tests\Feature\Api\V1;

use App\Models\Nasabah;
use App\Models\SandiSampah;
use App\Models\SetoranSampah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SandiTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(string $role, string $email): array
    {
        $user = User::create([
            'nama_lengkap' => ucfirst($role),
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

    public function test_all_authenticated_users_can_view_and_filter_sandi_but_only_admin_can_modify(): void
    {
        [$admin, $adminToken] = $this->tokenFor('admin', 'admin@bss.uinsa.ac.id');
        [, $nasabahToken] = $this->tokenFor('nasabah', 'nasabah@bss.uinsa.ac.id');
        [, $petugasToken] = $this->tokenFor('petugas_piket', 'petugas@bss.uinsa.ac.id');

        // Non-admin ditolak tambah/ubah
        $this->asToken($nasabahToken)->postJson('/api/v1/sandi', [
            'kode' => 'A1',
            'jenis' => 'Kertas HVS',
            'kategori' => '[A] Kertas',
            'harga_acuan' => '1000.00',
        ])->assertStatus(403);

        // Admin menambah sandi
        $createRes = $this->asToken($adminToken)->postJson('/api/v1/sandi', [
            'kode' => 'a1',
            'jenis' => 'Kertas HVS',
            'kategori' => '[A] Kertas',
            'harga_acuan' => '1000.00',
        ])->assertStatus(201)
            ->assertJsonPath('data.kode', 'A1');

        $sandiId = $createRes->json('data.id');

        // Kode duplikat ditolak
        $this->asToken($adminToken)->postJson('/api/v1/sandi', [
            'kode' => 'A1',
            'jenis' => 'Duplikat',
            'kategori' => '[A] Kertas',
            'harga_acuan' => '1500.00',
        ])->assertStatus(422);

        // Semua user login bisa melihat & filter
        $this->asToken($petugasToken)
            ->getJson('/api/v1/sandi?kategori='.urlencode('[A] Kertas'))
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Setoran lama menggunakan harga 1000.00; perubahan harga acuan tidak mengubah transaksi lama
        $nasabahUser = User::where('email', 'nasabah@bss.uinsa.ac.id')->firstOrFail();
        $nasabah = Nasabah::create([
            'user_id' => $nasabahUser->id,
            'no_rekening' => 'REK-2026-00001',
            'tanggal_bergabung' => now()->toDateString(),
        ]);
        $petugasUser = User::where('email', 'petugas@bss.uinsa.ac.id')->firstOrFail();
        $setoran = SetoranSampah::create([
            'kode_nota' => 'NOTA-20261129-0001',
            'nasabah_id' => $nasabah->id,
            'petugas_id' => $petugasUser->id,
            'sandi_id' => $sandiId,
            'tanggal_setor' => now(),
            'berat_kg' => '2.500',
            'harga_acuan_snapshot' => '1000.00',
            'estimasi_nilai' => '2500.00',
            'status' => 'Tercatat',
        ]);

        // Admin mengubah harga acuan -> audit log tercatat, setoran lama tetap 1000.00
        $this->asToken($adminToken)->patchJson('/api/v1/sandi/'.$sandiId, [
            'harga_acuan' => '1500.00',
        ])->assertOk()
            ->assertJsonPath('data.harga_acuan', '1500.00');

        $this->assertSame('1000.00', (string) $setoran->fresh()->harga_acuan_snapshot);
        $this->assertDatabaseHas('audit_log', [
            'user_id' => $admin->id,
            'aksi' => 'Ubah Harga Acuan Sandi',
            'nama_tabel' => 'sandi_sampah',
            'record_id' => $sandiId,
        ]);

        // Nonaktifkan sandi (tidak hapus permanen)
        $this->asToken($adminToken)->patchJson('/api/v1/sandi/'.$sandiId.'/status', [
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('sandi_sampah', ['id' => $sandiId, 'is_active' => 0]);
    }
}
