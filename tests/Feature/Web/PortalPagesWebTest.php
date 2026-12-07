<?php

namespace Tests\Feature\Web;

use App\Models\AuditLog;
use App\Models\BukuTabungan;
use App\Models\DanaTabunganNasabah;
use App\Models\KasBss;
use App\Models\Nasabah;
use App\Models\PendaftaranNasabah;
use App\Models\PeriodePengepulan;
use App\Models\SandiSampah;
use App\Models\SetoranSampah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalPagesWebTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $role, string $email, string $name): User
    {
        return User::create([
            'nama_lengkap' => $name,
            'email' => $email,
            'password_hash' => Hash::make('password123'),
            'role' => $role,
            'status_akun' => 'Aktif',
            'no_hp' => '081234567890',
        ]);
    }

    public function test_all_nasabah_portal_pages_render_with_live_data(): void
    {
        $user = $this->createUserWithRole('nasabah', 'nasabah@test.local', 'Siti Nasabah');
        $nasabah = Nasabah::create([
            'user_id' => $user->id,
            'no_rekening' => 'BSS-2026-0001',
            'nim_nip_identitas' => '09010101',
            'alamat' => 'Surabaya',
            'tanggal_bergabung' => now()->toDateString(),
        ]);
        BukuTabungan::create([
            'nasabah_id' => $nasabah->id,
            'saldo_fix_total' => 50000,
            'saldo_tertahan_pencairan' => 0,
            'saldo_tersedia' => 50000,
        ]);
        SandiSampah::create([
            'kode' => 'A01',
            'jenis' => 'Kardus Bagus',
            'kategori' => 'Kertas',
            'harga_acuan' => 1500,
            'is_active' => true,
        ]);

        $this->actingAs($user)->get('/portal/nasabah/dashboard')
            ->assertStatus(200)
            ->assertSee('Dashboard Nasabah');

        $this->actingAs($user)->get('/portal/nasabah/buku-tabungan')
            ->assertStatus(200)
            ->assertSee('Buku Tabungan Digital')
            ->assertSee('50.000');

        $this->actingAs($user)->get('/portal/nasabah/harga-acuan')
            ->assertStatus(200)
            ->assertSee('A01')
            ->assertSee('Kardus Bagus');

        $this->actingAs($user)->get('/portal/nasabah/profil')
            ->assertStatus(200)
            ->assertSee('Siti Nasabah')
            ->assertSee('BSS-2026-0001');

        $this->actingAs($user)->get('/portal/nasabah/pencairan')
            ->assertStatus(200)
            ->assertSee('50.000');

        // RBAC: nasabah tidak bisa akses halaman bendahara/admin
        $this->actingAs($user)->get('/portal/bendahara/laporan')->assertStatus(403);
        $this->actingAs($user)->get('/portal/admin/pengguna')->assertStatus(403);
    }

    public function test_all_petugas_piket_portal_pages_render_with_live_data(): void
    {
        $petugas = $this->createUserWithRole('petugas_piket', 'petugas@test.local', 'Budi Petugas');
        $nasabahUser = $this->createUserWithRole('nasabah', 'n2@test.local', 'Ani Nasabah');
        $nasabah = Nasabah::create([
            'user_id' => $nasabahUser->id,
            'no_rekening' => 'BSS-2026-0002',
            'nim_nip_identitas' => '09020202',
            'alamat' => 'Surabaya',
            'tanggal_bergabung' => now()->toDateString(),
        ]);
        $sandi = SandiSampah::create([
            'kode' => 'B01',
            'jenis' => 'Botol PET',
            'kategori' => 'Plastik',
            'harga_acuan' => 2500,
            'is_active' => true,
        ]);
        SetoranSampah::create([
            'kode_nota' => 'ST-TEST-001',
            'nasabah_id' => $nasabah->id,
            'petugas_id' => $petugas->id,
            'sandi_id' => $sandi->id,
            'tanggal_setor' => now(),
            'berat_kg' => '2.500',
            'harga_acuan_snapshot' => '2500.00',
            'estimasi_nilai' => '6250.00',
            'status' => 'Tercatat',
        ]);

        $this->actingAs($petugas)->get('/portal/petugas_piket/dashboard')->assertStatus(200);
        $this->actingAs($petugas)->get('/portal/petugas_piket/input-setoran')
            ->assertStatus(200)
            ->assertSee('B01');
        $this->actingAs($petugas)->get('/portal/petugas_piket/riwayat-setoran')
            ->assertStatus(200)
            ->assertSee('ST-TEST-001');
        $this->actingAs($petugas)->get('/portal/petugas_piket/harga-acuan')
            ->assertStatus(200)
            ->assertSee('Botol PET');
    }

    public function test_bendahara_ketua_and_admin_portal_pages_render_and_export_works(): void
    {
        $bendahara = $this->createUserWithRole('bendahara', 'bendahara@test.local', 'Nabila Bendahara');
        $ketua = $this->createUserWithRole('ketua', 'ketua@test.local', 'Fauzan Ketua');
        $admin = $this->createUserWithRole('admin', 'admin@test.local', 'Dimas Admin');

        $nasabahUser = $this->createUserWithRole('nasabah', 'n3@test.local', 'Rizka Nasabah');
        $nasabah = Nasabah::create([
            'user_id' => $nasabahUser->id,
            'no_rekening' => 'BSS-2026-0003',
            'nim_nip_identitas' => '09030303',
            'alamat' => 'Surabaya',
            'tanggal_bergabung' => now()->toDateString(),
        ]);
        BukuTabungan::create([
            'nasabah_id' => $nasabah->id,
            'saldo_fix_total' => 25000,
            'saldo_tertahan_pencairan' => 0,
            'saldo_tersedia' => 25000,
        ]);
        DanaTabunganNasabah::create(['total_dana' => 25000]);

        PendaftaranNasabah::create([
            'nama_lengkap' => 'Calon Baru',
            'email' => 'calon@test.local',
            'no_hp' => '0811111111',
            'nim_nip_identitas' => '09090909',
            'alamat' => 'Surabaya',
            'password_hash' => Hash::make('secret123'),
            'bukti_bayar_path' => 'bukti/test.jpg',
            'status_pendaftaran' => 'Menunggu Verifikasi',
        ]);

        KasBss::create([
            'tanggal_transaksi' => now()->toDateString(),
            'jenis_arus' => 'Pemasukan',
            'kategori_kas' => 'Donasi',
            'keterangan' => 'Donasi Awal',
            'nominal' => 100000,
            'saldo_berjalan' => 100000,
            'is_locked' => false,
            'dicatat_oleh' => $bendahara->id,
        ]);

        PeriodePengepulan::create([
            'kode_periode' => 'PRD-TEST-01',
            'tanggal_mulai' => now()->subDays(5),
            'total_berat_kg' => 1000,
            'jumlah_setoran' => 10,
            'status' => 'Terbentuk',
            'tanggal_terbentuk' => now(),
        ]);

        AuditLog::create([
            'user_id' => $admin->id,
            'aksi' => 'TEST_AUDIT',
            'nama_tabel' => 'users',
            'record_id' => $admin->id,
            'alasan' => 'Uji audit log',
        ]);

        // Bendahara
        $this->actingAs($bendahara)->get('/portal/bendahara/dashboard')->assertStatus(200);
        $this->actingAs($bendahara)->get('/portal/bendahara/pendaftaran')
            ->assertStatus(200)
            ->assertSee('Calon Baru');
        $this->actingAs($bendahara)->get('/portal/bendahara/periode')
            ->assertStatus(200)
            ->assertSee('PRD-TEST-01');
        $this->actingAs($bendahara)->get('/portal/bendahara/pencairan')->assertStatus(200);
        $this->actingAs($bendahara)->get('/portal/bendahara/buku-tabungan')
            ->assertStatus(200)
            ->assertSee('BSS-2026-0003')
            ->assertSee('Dana Tabungan Nasabah');
        $this->actingAs($bendahara)->get('/portal/bendahara/kas')
            ->assertStatus(200)
            ->assertSee('Donasi Awal');
        $this->actingAs($bendahara)->get('/portal/bendahara/laporan')
            ->assertStatus(200)
            ->assertSee('Rekap &amp; Laporan Keuangan', false);
        $this->actingAs($bendahara)->get('/portal/bendahara/harga-acuan')->assertStatus(200);

        // Ketua
        $this->actingAs($ketua)->get('/portal/ketua/dashboard')->assertStatus(200);
        $this->actingAs($ketua)->get('/portal/ketua/pengesahan')
            ->assertStatus(200)
            ->assertSee('PRD-TEST-01');
        $this->actingAs($ketua)->get('/portal/ketua/buku-tabungan')
            ->assertStatus(200)
            ->assertSee('BSS-2026-0003');
        $this->actingAs($ketua)->get('/portal/ketua/buku-kas')
            ->assertStatus(200)
            ->assertSee('Donasi Awal');
        $this->actingAs($ketua)->get('/portal/ketua/laporan')->assertStatus(200);
        $this->actingAs($ketua)->get('/portal/ketua/audit')
            ->assertStatus(200)
            ->assertSee('TEST_AUDIT');
        $this->actingAs($ketua)->get('/portal/ketua/harga-acuan')->assertStatus(200);

        // Admin
        $this->actingAs($admin)->get('/portal/admin/dashboard')
            ->assertStatus(200)
            ->assertSee('href="/portal/admin/audit"', false)
            ->assertSee('id="modal-panduan"', false)
            ->assertSee('data-open-panduan', false);
        $this->actingAs($admin)->get('/portal/admin/harga-acuan')->assertStatus(200);
        $this->actingAs($admin)->get('/portal/admin/pengguna')
            ->assertStatus(200)
            ->assertSee('Nabila Bendahara');
        $this->actingAs($admin)->get('/portal/admin/buku-tabungan')
            ->assertStatus(200)
            ->assertSee('Koreksi Buku Tabungan');
        $this->actingAs($admin)->get('/portal/admin/audit')
            ->assertStatus(200)
            ->assertSee('TEST_AUDIT');
    }

    public function test_registration_login_and_admin_followup_links_render_correctly(): void
    {
        $this->get('/daftar')
            ->assertStatus(200)
            ->assertSee('7123456789')
            ->assertSee('Bank Syariah Indonesia (BSI)')
            ->assertSee('rekening-transfer-box')
            ->assertSee('data-toggle-password', false);

        $this->get('/masuk')
            ->assertStatus(200)
            ->assertSee('data-toggle-password', false);

        $admin = $this->createUserWithRole('admin', 'admin-dash@test.local', 'Admin Dash');
        \App\Models\LogImporKeanggotaan::create([
            'nama_file' => 'arsip_uji.csv',
            'total_baris' => 10,
            'berhasil_disimpan' => 8,
            'gagal_duplikat' => 2,
            'ringkasan_error' => [],
            'diimpor_oleh' => $admin->id,
        ]);
        AuditLog::create([
            'user_id' => $admin->id,
            'aksi' => 'UPDATE_USER',
            'nama_tabel' => 'users',
            'record_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get('/portal/admin/dashboard')->assertStatus(200);
        $response->assertSee('href="/portal/admin/audit"', false);
        $response->assertSee('href="/portal/admin/impor"', false);
        $response->assertSee('href="/portal/admin/pengguna"', false);
        $response->assertSee('Panduan Portal Admin');
    }
}
