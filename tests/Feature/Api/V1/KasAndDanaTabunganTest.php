<?php

namespace Tests\Feature\Api\V1;

use App\Models\BukuTabungan;
use App\Models\DanaTabunganNasabah;
use App\Models\KasBss;
use App\Models\MutasiDanaTabungan;
use App\Models\Nasabah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KasAndDanaTabunganTest extends TestCase
{
    use RefreshDatabase;

    private function asToken(string $token): self
    {
        app('auth')->forgetGuards();

        return $this->withToken($token);
    }

    private function createUserWithToken(string $role, string $email): array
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

    public function test_kas_bss_crud_running_balance_lock_and_penyesuaian(): void
    {
        [$bendahara, $bendaharaToken] = $this->createUserWithToken('bendahara', 'bendahara@bss.uinsa.ac.id');
        [, $adminToken] = $this->createUserWithToken('admin', 'admin@bss.uinsa.ac.id');

        // RBAC: selain bendahara -> 403
        $this->asToken($adminToken)->getJson('/api/v1/kas')->assertStatus(403);

        // 1. Tambah Donasi Masuk Rp 500.000
        $k1 = $this->asToken($bendaharaToken)->postJson('/api/v1/kas', [
            'tanggal_transaksi' => '2026-11-28',
            'jenis_arus' => 'Masuk',
            'kategori_kas' => 'Donasi',
            'nominal' => '500000.00',
            'keterangan' => 'Donasi alumni UINSA',
        ])->assertStatus(201)
            ->assertJsonPath('data.saldo_berjalan', '500000.00');

        // 2. Tambah Operasional Keluar Rp 120.000 -> saldo_berjalan = 380.000
        $k2 = $this->asToken($bendaharaToken)->postJson('/api/v1/kas', [
            'tanggal_transaksi' => '2026-11-29',
            'jenis_arus' => 'Keluar',
            'kategori_kas' => 'Operasional',
            'nominal' => '120000.00',
            'keterangan' => 'Beli karung',
        ])->assertStatus(201)
            ->assertJsonPath('data.saldo_berjalan', '380000.00');

        // 3. Edit transaksi manual pertama menjadi Rp 600.000 -> saldo baris 2 ikut terhitung ulang jadi 480.000
        $this->asToken($bendaharaToken)->patchJson('/api/v1/kas/'.$k1->json('data.id'), [
            'nominal' => '600000.00',
        ])->assertOk()
            ->assertJsonPath('data.saldo_berjalan', '600000.00');

        $this->assertSame('480000.00', (string) KasBss::find($k2->json('data.id'))->saldo_berjalan);

        // 4. Hapus transaksi manual kedua -> saldo kembali 600.000 + audit log
        $this->asToken($bendaharaToken)
            ->deleteJson('/api/v1/kas/'.$k2->json('data.id'))
            ->assertOk();

        $this->assertDatabaseHas('audit_log', [
            'user_id' => $bendahara->id,
            'aksi' => 'Hapus Transaksi Kas BSS Manual',
        ]);

        // 5. Transaksi terkunci (mis. margin periode) tidak dapat di-edit atau di-hapus langsung
        $locked = KasBss::create([
            'kode_referensi' => 'PRD-2026-001-MRG',
            'tanggal_transaksi' => '2026-11-29',
            'jenis_arus' => 'Masuk',
            'kategori_kas' => 'Margin',
            'nominal' => '100000.00',
            'saldo_berjalan' => '700000.00',
            'keterangan' => 'Margin periode',
            'is_locked' => true,
            'dicatat_oleh' => $bendahara->id,
            'created_at' => now(),
        ]);

        $this->asToken($bendaharaToken)->patchJson('/api/v1/kas/'.$locked->id, [
            'nominal' => '150000.00',
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'KAS_LOCKED');

        $this->asToken($bendaharaToken)->deleteJson('/api/v1/kas/'.$locked->id)
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'KAS_LOCKED');

        // 6. Penyesuaian beraudit berhasil & konsisten
        $this->asToken($bendaharaToken)->postJson('/api/v1/kas/penyesuaian', [
            'jenis_arus' => 'Keluar',
            'nominal' => '10000.00',
            'alasan' => 'Koreksi selisih margin',
            'referensi_id' => $locked->id,
        ])->assertStatus(201)
            ->assertJsonPath('data.saldo_berjalan', '690000.00');
    }

    public function test_dana_tabungan_invariant_and_endpoints(): void
    {
        [, $bendaharaToken] = $this->createUserWithToken('bendahara', 'bendahara@bss.uinsa.ac.id');
        [$u1] = $this->createUserWithToken('nasabah', 'n1@bss.uinsa.ac.id');
        [$u2] = $this->createUserWithToken('nasabah', 'n2@bss.uinsa.ac.id');

        $n1 = Nasabah::create(['user_id' => $u1->id, 'no_rekening' => 'REK-2026-00001', 'tanggal_bergabung' => now()->toDateString()]);
        $n2 = Nasabah::create(['user_id' => $u2->id, 'no_rekening' => 'REK-2026-00002', 'tanggal_bergabung' => now()->toDateString()]);

        BukuTabungan::create(['nasabah_id' => $n1->id, 'saldo_fix_total' => '100000.00', 'saldo_tertahan_pencairan' => '0.00', 'saldo_tersedia' => '100000.00', 'updated_at' => now()]);
        BukuTabungan::create(['nasabah_id' => $n2->id, 'saldo_fix_total' => '50000.00', 'saldo_tertahan_pencairan' => '10000.00', 'saldo_tersedia' => '40000.00', 'updated_at' => now()]);

        DanaTabunganNasabah::create(['total_dana' => '150000.00', 'updated_at' => now()]);
        MutasiDanaTabungan::create(['nasabah_id' => $n1->id, 'jenis' => 'Tambah', 'nominal' => '100000.00', 'saldo_dana_setelah' => '100000.00', 'referensi_tipe' => 'periode_final', 'referensi_id' => 1, 'created_at' => now()]);

        $this->asToken($bendaharaToken)
            ->getJson('/api/v1/dana-tabungan/summary')
            ->assertOk()
            ->assertJsonPath('data.total_dana', '150000.00')
            ->assertJsonPath('data.sum_saldo_fix_nasabah', '150000.00')
            ->assertJsonPath('data.is_invariant_valid', true);

        $this->asToken($bendaharaToken)
            ->getJson('/api/v1/dana-tabungan/nasabah')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->asToken($bendaharaToken)
            ->getJson('/api/v1/dana-tabungan/nasabah/'.$n1->id)
            ->assertOk()
            ->assertJsonPath('data.buku_tabungan.saldo_fix_total', '100000.00');

        $this->asToken($bendaharaToken)
            ->getJson('/api/v1/dana-tabungan/mutasi')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
