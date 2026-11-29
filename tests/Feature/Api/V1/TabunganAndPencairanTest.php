<?php

namespace Tests\Feature\Api\V1;

use App\Models\BukuTabungan;
use App\Models\DanaTabunganNasabah;
use App\Models\KasBss;
use App\Models\Nasabah;
use App\Models\PeriodePengepulan;
use App\Models\SandiSampah;
use App\Models\SetoranSampah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TabunganAndPencairanTest extends TestCase
{
    use RefreshDatabase;

    private function asToken(string $token): self
    {
        app('auth')->forgetGuards();

        return $this->withToken($token);
    }

    private function createNasabahWithBalance(string $email, string $rek, string $saldo): array
    {
        $user = User::create([
            'nama_lengkap' => 'Nasabah '.$rek,
            'email' => $email,
            'password_hash' => Hash::make('rahasia123'),
            'role' => 'nasabah',
            'status_akun' => 'Aktif',
        ]);

        $nasabah = Nasabah::create([
            'user_id' => $user->id,
            'no_rekening' => $rek,
            'nim_nip_identitas' => '09010625001',
            'tanggal_bergabung' => now()->toDateString(),
        ]);

        $buku = BukuTabungan::create([
            'nasabah_id' => $nasabah->id,
            'saldo_fix_total' => $saldo,
            'saldo_tertahan_pencairan' => '0.00',
            'saldo_tersedia' => $saldo,
            'status' => 'Aktif',
            'updated_at' => now(),
        ]);

        return [$user, $user->createToken('test', ['nasabah'])->plainTextToken, $nasabah, $buku];
    }

    public function test_buku_tabungan_summary_riwayat_filtering_and_isolation(): void
    {
        [$userA, $tokenA, $nasabahA, $bukuA] = $this->createNasabahWithBalance('a@bss.uinsa.ac.id', 'REK-2026-00001', '17600.00');
        [, $tokenB, $nasabahB] = $this->createNasabahWithBalance('b@bss.uinsa.ac.id', 'REK-2026-00002', '50000.00');

        // Riwayat kosong -> pesan belum tersedia
        $this->asToken($tokenA)
            ->getJson('/api/v1/tabungan/me/riwayat')
            ->assertOk()
            ->assertJsonPath('message', 'Riwayat transaksi belum tersedia.')
            ->assertJsonCount(0, 'data');

        $petugas = User::create([
            'nama_lengkap' => 'Petugas',
            'email' => 'p@bss.uinsa.ac.id',
            'password_hash' => Hash::make('rahasia123'),
            'role' => 'petugas_piket',
            'status_akun' => 'Aktif',
        ]);

        $sandiA1 = SandiSampah::create([
            'kode' => 'A1',
            'jenis' => 'Kertas HVS',
            'kategori' => '[A] Kertas',
            'harga_acuan' => '1100.00',
            'is_active' => true,
        ]);

        $sandiB1 = SandiSampah::create([
            'kode' => 'B1',
            'jenis' => 'Botol PET',
            'kategori' => '[B] Plastik',
            'harga_acuan' => '2000.00',
            'is_active' => true,
        ]);

        $periode = PeriodePengepulan::create([
            'kode_periode' => 'PRD-2026-001',
            'tanggal_mulai' => now()->subDays(2),
            'tanggal_terbentuk' => now()->subDay(),
            'tanggal_final' => now(),
            'total_berat_kg' => '17.600',
            'status' => 'Final',
        ]);

        // Setoran Final milik A (A1 / 17.600 x 1000.00 = 17600.00)
        SetoranSampah::create([
            'kode_nota' => 'NOTA-20261129-0001',
            'nasabah_id' => $nasabahA->id,
            'petugas_id' => $petugas->id,
            'sandi_id' => $sandiA1->id,
            'periode_id' => $periode->id,
            'tanggal_setor' => now()->subDay(),
            'berat_kg' => '17.600',
            'harga_acuan_snapshot' => '1100.00',
            'estimasi_nilai' => '19360.00',
            'harga_fix_snapshot' => '1000.00',
            'nilai_fix' => '17600.00',
            'status' => 'Terkunci',
        ]);

        // Setoran Final milik B (tidak boleh muncul di riwayat A)
        SetoranSampah::create([
            'kode_nota' => 'NOTA-20261129-0002',
            'nasabah_id' => $nasabahB->id,
            'petugas_id' => $petugas->id,
            'sandi_id' => $sandiB1->id,
            'periode_id' => $periode->id,
            'tanggal_setor' => now()->subDay(),
            'berat_kg' => '25.000',
            'harga_acuan_snapshot' => '2000.00',
            'estimasi_nilai' => '50000.00',
            'harga_fix_snapshot' => '2000.00',
            'nilai_fix' => '50000.00',
            'status' => 'Terkunci',
        ]);

        // Filter kategori [A] Kertas untuk A -> 1 baris, saldo berjalan 17600.00
        $this->asToken($tokenA)
            ->getJson('/api/v1/tabungan/me/riwayat?kategori='.urlencode('[A] Kertas'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kredit', '17600.00')
            ->assertJsonPath('data.0.saldo_berjalan', '17600.00');

        // Filter kategori yang tidak ada hasilnya -> data tidak ditemukan
        $this->asToken($tokenA)
            ->getJson('/api/v1/tabungan/me/riwayat?kategori='.urlencode('[B] Plastik'))
            ->assertOk()
            ->assertJsonPath('message', 'Data tidak ditemukan.')
            ->assertJsonCount(0, 'data');

        // B hanya melihat miliknya sendiri (50000.00), bukan milik A
        $this->asToken($tokenB)
            ->getJson('/api/v1/tabungan/me')
            ->assertOk()
            ->assertJsonPath('data.saldo_fix_total', '50000.00');
    }

    public function test_pencairan_flow_validations_lookup_and_no_kas_bss_impact(): void
    {
        [, $nasabahToken, $nasabah, $buku] = $this->createNasabahWithBalance('c@bss.uinsa.ac.id', 'REK-2026-00003', '30000.00');
        DanaTabunganNasabah::create(['total_dana' => '30000.00', 'updated_at' => now()]);

        $bendahara = User::create([
            'nama_lengkap' => 'Bendahara',
            'email' => 'bendahara@bss.uinsa.ac.id',
            'password_hash' => Hash::make('rahasia123'),
            'role' => 'bendahara',
            'status_akun' => 'Aktif',
        ]);
        $bendaharaToken = $bendahara->createToken('test', ['bendahara'])->plainTextToken;

        // 1. Saldo tersedia 30.000 + pengajuan 40.000 -> ditolak & tidak tersimpan
        $this->asToken($nasabahToken)->postJson('/api/v1/pencairan', [
            'nominal' => '40000.00',
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'INSUFFICIENT_BALANCE');

        $this->assertDatabaseCount('pengajuan_pencairan', 0);

        // 2. Pengajuan valid 20.000 -> saldo tertahan 20.000, tersedia 10.000
        $p1 = $this->asToken($nasabahToken)->postJson('/api/v1/pencairan', [
            'nominal' => '20000.00',
        ])->assertStatus(201);
        $p1Id = $p1->json('data.id');

        $this->assertSame('20000.00', (string) $buku->fresh()->saldo_tertahan_pencairan);
        $this->assertSame('10000.00', (string) $buku->fresh()->saldo_tersedia);

        // 3. Tolak tanpa alasan -> 422; dengan alasan -> Ditolak & saldo tersedia kembali 30.000
        $this->asToken($bendaharaToken)->postJson("/api/v1/pencairan/{$p1Id}/reject", [])->assertStatus(422);

        $this->asToken($bendaharaToken)->postJson("/api/v1/pencairan/{$p1Id}/reject", [
            'alasan_penolakan' => 'Jadwal loket tutup.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'Ditolak')
            ->assertJsonPath('data.kode_verifikasi', null);

        $this->assertSame('0.00', (string) $buku->fresh()->saldo_tertahan_pencairan);
        $this->assertSame('30000.00', (string) $buku->fresh()->saldo_tersedia);

        // 4. Ajukan lagi 18188.00 -> Setujui -> kode verifikasi 12 karakter
        $p2 = $this->asToken($nasabahToken)->postJson('/api/v1/pencairan', [
            'nominal' => '18188.00',
        ])->assertStatus(201);
        $p2Id = $p2->json('data.id');

        $approveRes = $this->asToken($bendaharaToken)->postJson("/api/v1/pencairan/{$p2Id}/approve")->assertOk();
        $kode = $approveRes->json('data.kode_verifikasi');
        $this->assertSame(12, strlen($kode));

        // Nasabah dapat melihat kode verifikasi miliknya
        $this->asToken($nasabahToken)
            ->getJson('/api/v1/pencairan/me')
            ->assertOk()
            ->assertJsonPath('data.0.kode_verifikasi', $kode);

        // 5. Lookup kode salah -> 404 tanpa membocorkan data nasabah
        $badLookup = $this->asToken($bendaharaToken)->postJson('/api/v1/pencairan/serah-terima/lookup', [
            'kode_verifikasi' => 'SALAH1234567',
        ])->assertStatus(404);
        $this->assertStringNotContainsString('REK-2026-00003', $badLookup->getContent());

        // 6. Lookup kode benar -> tampilkan identitas & nominal, lalu konfirmasi
        $this->asToken($bendaharaToken)->postJson('/api/v1/pencairan/serah-terima/lookup', [
            'kode_verifikasi' => $kode,
        ])->assertOk()
            ->assertJsonPath('data.nominal', '18188.00')
            ->assertJsonPath('data.nasabah.no_rekening', 'REK-2026-00003');

        $this->asToken($bendaharaToken)->postJson("/api/v1/pencairan/{$p2Id}/serah-terima/confirm", [
            'kode_verifikasi' => $kode,
        ])->assertOk()
            ->assertJsonPath('data.status', 'Selesai');

        // Saldo fix & dana tabungan berkurang, Kas BSS tetap 0 (tidak tersentuh)
        $this->assertSame('11812.00', (string) $buku->fresh()->saldo_fix_total);
        $this->assertSame('0.00', (string) $buku->fresh()->saldo_tertahan_pencairan);
        $this->assertSame('11812.00', (string) $buku->fresh()->saldo_tersedia);
        $this->assertSame('11812.00', (string) DanaTabunganNasabah::first()->total_dana);
        $this->assertSame(0, KasBss::count());
    }
}
