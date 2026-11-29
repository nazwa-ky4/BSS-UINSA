<?php

namespace Tests\Feature\Api\V1;

use App\Models\BukuTabungan;
use App\Models\DanaTabunganNasabah;
use App\Models\KasBss;
use App\Models\Nasabah;
use App\Models\PengajuanPencairan;
use App\Models\PeriodePengepulan;
use App\Models\PeriodeTarifSandi;
use App\Models\SandiSampah;
use App\Models\SetoranSampah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LaporanTest extends TestCase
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

    public function test_laporan_rekap_saldo_tabungan_and_exports(): void
    {
        [$bendahara, $bendaharaToken] = $this->createUserWithToken('bendahara', 'bendahara@bss.uinsa.ac.id');
        [, $ketuaToken] = $this->createUserWithToken('ketua', 'ketua@bss.uinsa.ac.id');
        [$petugas] = $this->createUserWithToken('petugas_piket', 'petugas@bss.uinsa.ac.id');
        [$nasabahUser, $nasabahToken] = $this->createUserWithToken('nasabah', 'nasabah@bss.uinsa.ac.id');

        // RBAC: nasabah tidak boleh akses laporan
        $this->asToken($nasabahToken)->getJson('/api/v1/laporan/rekap')->assertStatus(403);

        // Tanpa data -> pesan belum tersedia & ekspor ditolak 422
        $this->asToken($bendaharaToken)
            ->getJson('/api/v1/laporan/rekap')
            ->assertOk()
            ->assertJsonPath('message', 'Data laporan belum tersedia.');

        $this->asToken($bendaharaToken)
            ->getJson('/api/v1/laporan/export?format=xlsx&type=rekap')
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'EMPTY_EXPORT_DATA');

        $nasabah = Nasabah::create([
            'user_id' => $nasabahUser->id,
            'no_rekening' => 'REK-2026-00001',
            'tanggal_bergabung' => now()->toDateString(),
        ]);
        BukuTabungan::create([
            'nasabah_id' => $nasabah->id,
            'saldo_fix_total' => '0.00',
            'saldo_tertahan_pencairan' => '0.00',
            'saldo_tersedia' => '0.00',
            'updated_at' => now(),
        ]);

        $sandi = SandiSampah::create([
            'kode' => 'A1',
            'jenis' => 'Kertas HVS',
            'kategori' => '[A] Kertas',
            'harga_acuan' => '1100.00',
            'is_active' => true,
        ]);

        $periode = PeriodePengepulan::create([
            'kode_periode' => 'PRD-2026-001',
            'tanggal_mulai' => now()->subDays(2),
            'tanggal_terbentuk' => now()->subDay(),
            'tanggal_final' => now()->subHours(2),
            'total_berat_kg' => '18.188',
            'total_nilai_kotor' => '20006.80',
            'total_hak_nasabah' => '18188.00',
            'total_margin_bss' => '1818.80',
            'status' => 'Final',
            'difinalisasi_oleh' => $bendahara->id,
        ]);

        PeriodeTarifSandi::create([
            'periode_id' => $periode->id,
            'sandi_id' => $sandi->id,
            'total_berat_sandi_kg' => '18.188',
            'harga_acuan_periode' => '1100.00',
            'tarif_margin_per_kg' => '100.00',
            'harga_fix_per_kg' => '1000.00',
        ]);

        // Baris contoh Section 9: A1 / 17,6 × 1.000 -> Kredit Rp17.600
        SetoranSampah::create([
            'kode_nota' => 'NOTA-20261129-0001',
            'nasabah_id' => $nasabah->id,
            'petugas_id' => $petugas->id,
            'sandi_id' => $sandi->id,
            'periode_id' => $periode->id,
            'tanggal_setor' => now()->subDay(),
            'berat_kg' => '17.600',
            'harga_acuan_snapshot' => '1100.00',
            'estimasi_nilai' => '19360.00',
            'harga_fix_snapshot' => '1000.00',
            'nilai_fix' => '17600.00',
            'status' => 'Terkunci',
        ]);

        // Setoran tambahan 0.588 kg -> 588.00 (total saldo 18.188,00)
        SetoranSampah::create([
            'kode_nota' => 'NOTA-20261129-0002',
            'nasabah_id' => $nasabah->id,
            'petugas_id' => $petugas->id,
            'sandi_id' => $sandi->id,
            'periode_id' => $periode->id,
            'tanggal_setor' => now()->subDay(),
            'berat_kg' => '0.588',
            'harga_acuan_snapshot' => '1100.00',
            'estimasi_nilai' => '646.80',
            'harga_fix_snapshot' => '1000.00',
            'nilai_fix' => '588.00',
            'status' => 'Terkunci',
        ]);

        // Pencairan 18.188,00 dari saldo 18.188,00 -> saldo berjalan 0.00
        PengajuanPencairan::create([
            'no_pengajuan' => 'PC-2026-0001',
            'nasabah_id' => $nasabah->id,
            'nominal' => '18188.00',
            'status' => 'Selesai',
            'selesai_at' => now(),
            'created_at' => now(),
        ]);

        DanaTabunganNasabah::create(['total_dana' => '0.00', 'updated_at' => now()]);
        KasBss::create([
            'kode_referensi' => 'PRD-2026-001-MRG',
            'tanggal_transaksi' => now()->toDateString(),
            'jenis_arus' => 'Masuk',
            'kategori_kas' => 'Margin',
            'nominal' => '1818.80',
            'saldo_berjalan' => '1818.80',
            'keterangan' => 'Margin',
            'referensi_tipe' => 'periode_pengepulan',
            'referensi_id' => $periode->id,
            'is_locked' => true,
            'dicatat_oleh' => $bendahara->id,
            'created_at' => now(),
        ]);

        // Cek Rekap (Ketua juga berhak)
        $this->asToken($ketuaToken)
            ->getJson("/api/v1/laporan/rekap?periode_id={$periode->id}")
            ->assertOk()
            ->assertJsonPath('data.items.0.kode', 'A1')
            ->assertJsonPath('data.ringkasan_keuangan.sumber_dana_tabungan_nasabah.total_hak_nasabah', '18188.00')
            ->assertJsonPath('data.ringkasan_keuangan.sumber_dana_kas_bss.total_margin_bss', '1818.80');

        // Cek Saldo Tabungan: baris 1 = A1 / 17,6 × 1.000 -> Kredit 17600.00, baris 3 = Pencairan 18188.00 -> saldo 0.00
        $saldoRes = $this->asToken($bendaharaToken)
            ->getJson('/api/v1/laporan/saldo-tabungan')
            ->assertOk();

        $this->assertSame('A1 / 17,6 × 1.000', $saldoRes->json('data.0.keterangan'));
        $this->assertSame('17600.00', $saldoRes->json('data.0.kredit'));
        $this->assertSame('0.00', $saldoRes->json('data.2.saldo_berjalan'));

        // Cek ekspor Excel & PDF
        $this->asToken($bendaharaToken)
            ->get('/api/v1/laporan/export?format=xlsx&type=rekap')
            ->assertOk();

        $this->asToken($bendaharaToken)
            ->get('/api/v1/laporan/export?format=pdf&type=saldo_tabungan')
            ->assertOk();

        // Format ekspor invalid ditolak 422
        $this->asToken($bendaharaToken)
            ->getJson('/api/v1/laporan/export?format=csv')
            ->assertStatus(422);
    }
}
