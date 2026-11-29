<?php

namespace Tests\Feature\Web;

use App\Models\BukuTabungan;
use App\Models\DanaTabunganNasabah;
use App\Models\Nasabah;
use App\Models\PengajuanPencairan;
use App\Models\SandiSampah;
use App\Models\SetoranSampah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FourFlowsWebTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $role, string $email, string $status = 'Aktif'): User
    {
        return User::create([
            'nama_lengkap' => ucfirst($role).' Test',
            'email' => $email,
            'no_hp' => '08123456789',
            'password_hash' => Hash::make('secret123'),
            'role' => $role,
            'status_akun' => $status,
        ]);
    }

    private function createNasabahAccount(string $email = 'nasabah@test.local', string $saldoFix = '100000.00'): array
    {
        $user = $this->createUserWithRole('nasabah', $email);
        $nasabah = Nasabah::create([
            'user_id' => $user->id,
            'no_rekening' => 'BSS-2026-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'kategori' => 'Mahasiswa',
            'alamat' => 'Surabaya',
        ]);
        $buku = BukuTabungan::create([
            'nasabah_id' => $nasabah->id,
            'saldo_fix_total' => $saldoFix,
            'saldo_tertahan_pencairan' => '0.00',
            'saldo_tersedia' => $saldoFix,
            'updated_at' => now(),
        ]);

        return [$user, $nasabah, $buku];
    }

    public function test_web_login_logout_and_role_protection(): void
    {
        $petugas = $this->createUserWithRole('petugas_piket', 'petugas@test.local');
        $nonaktif = $this->createUserWithRole('nasabah', 'nonaktif@test.local', 'Nonaktif');

        // Gagal password salah
        $this->post('/masuk', ['email' => 'petugas@test.local', 'password' => 'salah'])
            ->assertSessionHasErrors('email');

        // Gagal akun nonaktif
        $this->post('/masuk', ['email' => 'nonaktif@test.local', 'password' => 'secret123'])
            ->assertSessionHasErrors('email');

        // Berhasil login
        $this->post('/masuk', ['email' => 'petugas@test.local', 'password' => 'secret123'])
            ->assertRedirect('/portal/petugas_piket/dashboard');

        $this->assertAuthenticatedAs($petugas);
        $this->assertDatabaseHas('audit_log', [
            'user_id' => $petugas->id,
            'aksi' => 'Login',
        ]);

        // Role salah mengakses portal bendahara
        $this->actingAs($petugas)
            ->get('/portal/bendahara/dashboard')
            ->assertStatus(403);

        // Logout
        $this->actingAs($petugas)
            ->post('/keluar')
            ->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_web_input_setoran_validation_role_and_void(): void
    {
        $petugas = $this->createUserWithRole('petugas_piket', 'petugas@test.local');
        $petugasLain = $this->createUserWithRole('petugas_piket', 'petugas2@test.local');
        [$nasabahUser, $nasabah] = $this->createNasabahAccount();

        $sandi = SandiSampah::create([
            'kode' => 'A1',
            'kategori' => '[A] Kertas',
            'jenis' => 'Kertas HVS',
            'harga_acuan' => 2000,
            'is_active' => true,
        ]);

        // Role salah (nasabah mencoba input setoran)
        $this->actingAs($nasabahUser)
            ->post('/setoran/simpan', [
                'nasabah_id' => $nasabah->id,
                'items' => [['sandi_id' => $sandi->id, 'berat_kg' => '2.5']],
            ])
            ->assertStatus(403);

        // Berat > 3 desimal harus gagal validasi
        $this->actingAs($petugas)
            ->post('/setoran/simpan', [
                'nasabah_id' => $nasabah->id,
                'items' => [['sandi_id' => $sandi->id, 'berat_kg' => '1.2345']],
            ])
            ->assertSessionHasErrors('items.0.berat_kg');

        // Berhasil simpan setoran melalui SetoranService
        $this->actingAs($petugas)
            ->post('/setoran/simpan', [
                'nasabah_id' => $nasabah->id,
                'items' => [['sandi_id' => $sandi->id, 'berat_kg' => '2.500']],
            ])
            ->assertSessionHas('success');

        $setoran = SetoranSampah::firstOrFail();
        $this->assertSame('5000.00', (string) $setoran->estimasi_nilai);

        // Petugas lain tidak boleh void setoran ini
        $this->actingAs($petugasLain)
            ->post("/setoran/{$setoran->id}/void", ['alasan' => 'Salah timbang'])
            ->assertStatus(403);

        // Petugas pencatat dapat void
        $this->actingAs($petugas)
            ->post("/setoran/{$setoran->id}/void", ['alasan' => 'Salah timbang'])
            ->assertSessionHas('success');

        $this->assertSame('Void', $setoran->fresh()->status);
    }

    public function test_web_buku_tabungan_and_role_access(): void
    {
        $petugas = $this->createUserWithRole('petugas_piket', 'petugas@test.local');
        $bendahara = $this->createUserWithRole('bendahara', 'bendahara@test.local');
        [$nasabahUser, $nasabah] = $this->createNasabahAccount('nasabah@test.local', '75000.00');

        // Role salah mengakses buku tabungan nasabah
        $this->actingAs($petugas)
            ->get('/buku-tabungan')
            ->assertStatus(403);

        // Nasabah mengakses buku tabungan
        $this->actingAs($nasabahUser)
            ->get('/buku-tabungan')
            ->assertStatus(200)
            ->assertJsonPath('summary.saldo_tersedia', '75000.00');

        // Role salah mengakses pemantauan dana tabungan
        $this->actingAs($nasabahUser)
            ->get('/dana-tabungan')
            ->assertStatus(403);

        // Bendahara mengakses pemantauan dana tabungan
        $this->actingAs($bendahara)
            ->get("/dana-tabungan/{$nasabah->id}")
            ->assertStatus(200)
            ->assertJsonPath('buku_tabungan.saldo_fix_total', '75000.00');
    }

    public function test_web_pencairan_ajukan_approve_reject_and_serah_terima(): void
    {
        $petugas = $this->createUserWithRole('petugas_piket', 'petugas@test.local');
        $bendahara = $this->createUserWithRole('bendahara', 'bendahara@test.local');
        [$nasabahUser, $nasabah, $buku] = $this->createNasabahAccount('nasabah@test.local', '50000.00');

        DanaTabunganNasabah::create(['total_dana' => '50000.00', 'updated_at' => now()]);

        // Role salah mengajukan pencairan
        $this->actingAs($petugas)
            ->post('/pencairan/ajukan', ['nominal' => 10000])
            ->assertStatus(403);

        // Nominal melebihi saldo tersedia harus gagal
        $this->actingAs($nasabahUser)
            ->post('/pencairan/ajukan', ['nominal' => 60000, 'metode_pencairan' => 'Tunai'])
            ->assertSessionHasErrors('nominal');

        // Pengajuan valid -> saldo tertahan bertambah, tersedia berkurang
        $this->actingAs($nasabahUser)
            ->post('/pencairan/ajukan', ['nominal' => 20000, 'metode_pencairan' => 'Tunai'])
            ->assertSessionHas('success');

        $buku->refresh();
        $this->assertSame('20000.00', (string) $buku->saldo_tertahan_pencairan);
        $this->assertSame('30000.00', (string) $buku->saldo_tersedia);

        $pencairan = PengajuanPencairan::firstOrFail();

        // Role salah (nasabah) menyetujui pencairan
        $this->actingAs($nasabahUser)
            ->post("/pencairan/{$pencairan->id}/setujui")
            ->assertStatus(403);

        // Bendahara menyetujui -> kode verifikasi terbit
        $this->actingAs($bendahara)
            ->post("/pencairan/{$pencairan->id}/setujui")
            ->assertSessionHas('success');

        $pencairan->refresh();
        $this->assertSame('Disetujui', $pencairan->status);
        $this->assertNotNull($pencairan->kode_verifikasi);

        // Cek kode serah terima
        $this->actingAs($bendahara)
            ->post('/pencairan/cek-kode', ['kode_verifikasi' => $pencairan->kode_verifikasi])
            ->assertStatus(200)
            ->assertJsonPath('no_pengajuan', $pencairan->no_pengajuan);

        // Selesai serah terima
        $this->actingAs($bendahara)
            ->post("/pencairan/{$pencairan->id}/selesai", ['kode_verifikasi' => $pencairan->kode_verifikasi])
            ->assertSessionHas('success');

        $this->assertSame('Selesai', $pencairan->fresh()->status);
        $this->assertSame('30000.00', (string) $buku->fresh()->saldo_fix_total);
        $this->assertSame('30000.00', (string) DanaTabunganNasabah::first()->total_dana);

        // Uji tolak mengembalikan saldo tersedia
        $this->actingAs($nasabahUser)
            ->post('/pencairan/ajukan', ['nominal' => 10000, 'metode_pencairan' => 'Tunai'])
            ->assertSessionHas('success');

        $pencairan2 = PengajuanPencairan::latest('id')->firstOrFail();
        $this->actingAs($bendahara)
            ->post("/pencairan/{$pencairan2->id}/tolak", ['alasan' => 'Loket tutup'])
            ->assertSessionHas('success');

        $this->assertSame('Ditolak', $pencairan2->fresh()->status);
        $this->assertSame('30000.00', (string) $buku->fresh()->saldo_tersedia);
    }

    public function test_bendahara_pencairan_portal_page_displays_real_data(): void
    {
        $bendahara = $this->createUserWithRole('bendahara', 'bendahara@test.local');
        [$nasabahUser, $nasabah] = $this->createNasabahAccount('nasabah@test.local', '50000.00');

        $this->actingAs($nasabahUser)
            ->post('/pencairan/ajukan', ['nominal' => 15000, 'metode_pencairan' => 'Tunai'])
            ->assertSessionHas('success');

        $pencairan = PengajuanPencairan::firstOrFail();

        $this->actingAs($bendahara)
            ->get('/portal/bendahara/pencairan')
            ->assertStatus(200)
            ->assertSee($pencairan->no_pengajuan)
            ->assertSee('Serah Terima Pencairan (Cek Kode Verifikasi)')
            ->assertSee('/pencairan/'.$pencairan->id.'/setujui');

        $this->actingAs($nasabahUser)
            ->get('/portal/bendahara/pencairan')
            ->assertStatus(403);
    }

    public function test_nasabah_pencairan_portal_page_displays_real_saldo_and_riwayat(): void
    {
        $bendahara = $this->createUserWithRole('bendahara', 'bendahara-np@test.local');
        [$nasabahUser, $nasabah] = $this->createNasabahAccount('nasabah-np@test.local', '75000.00');

        $this->actingAs($nasabahUser)
            ->get('/portal/nasabah/pencairan')
            ->assertStatus(200)
            ->assertSee('Rp 75.000')
            ->assertSee('/pencairan/ajukan')
            ->assertSee('Belum ada pengajuan pencairan.');

        $this->actingAs($nasabahUser)
            ->post('/pencairan/ajukan', ['nominal' => 25000, 'metode_pencairan' => 'Tunai'])
            ->assertSessionHas('success');

        $pencairan = PengajuanPencairan::latest('id')->firstOrFail();

        $this->actingAs($bendahara)
            ->post("/pencairan/{$pencairan->id}/setujui")
            ->assertSessionHas('success');

        $pencairan->refresh();

        $this->actingAs($nasabahUser)
            ->get('/portal/nasabah/pencairan')
            ->assertStatus(200)
            ->assertSee('Rp 50.000')
            ->assertSee($pencairan->no_pengajuan)
            ->assertSee($pencairan->kode_verifikasi);
    }

    public function test_petugas_piket_input_setoran_portal_page_displays_real_sandi_and_nasabah(): void
    {
        $petugas = $this->createUserWithRole('petugas_piket', 'petugas-is@test.local');
        [$nasabahUser, $nasabah] = $this->createNasabahAccount('nasabah-is@test.local');

        $sandi = SandiSampah::create([
            'kode' => 'K99',
            'jenis' => 'Karton Uji',
            'kategori' => 'Kertas',
            'harga_acuan' => '3200.00',
            'is_active' => true,
            'tanggal_berlaku' => now()->toDateString(),
        ]);

        $this->actingAs($petugas)
            ->get('/portal/petugas/input-setoran')
            ->assertRedirect('/portal/petugas_piket/input-setoran');

        $this->actingAs($petugas)
            ->get('/portal/petugas_piket/input-setoran')
            ->assertStatus(200)
            ->assertSee('/setoran/simpan')
            ->assertSee($nasabah->no_rekening)
            ->assertSee('K99')
            ->assertSee('Karton Uji')
            ->assertSee($petugas->nama_lengkap);
    }
}
