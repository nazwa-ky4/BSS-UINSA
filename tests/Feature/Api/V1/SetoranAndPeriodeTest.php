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
use App\Services\PeriodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SetoranAndPeriodeTest extends TestCase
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

    private function createNasabah(string $email, string $rek): Nasabah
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

        return $nasabah;
    }

    public function test_weight_validation_estimation_and_void_rules(): void
    {
        [$petugas1, $petugas1Token] = $this->tokenFor('petugas_piket', 'p1@bss.uinsa.ac.id');
        [, $petugas2Token] = $this->tokenFor('petugas_piket', 'p2@bss.uinsa.ac.id');
        $nasabah = $this->createNasabah('n1@bss.uinsa.ac.id', 'REK-2026-00001');

        $sandi = SandiSampah::create([
            'kode' => 'A1',
            'jenis' => 'Kertas',
            'kategori' => '[A] Kertas',
            'harga_acuan' => '1000.00',
            'is_active' => true,
        ]);

        // Berat > 3 desimal, 0, negatif ditolak
        foreach (['1.2501', '0', '0.000', '-1.5'] as $badWeight) {
            $this->asToken($petugas1Token)->postJson('/api/v1/setoran', [
                'nasabah_id' => $nasabah->id,
                'sandi_id' => $sandi->id,
                'berat_kg' => $badWeight,
            ])->assertStatus(422);
        }

        // Berat valid 1.250 dan 2.500 -> estimasi 2.500 * 1000 = 2500.00
        $this->asToken($petugas1Token)->postJson('/api/v1/setoran', [
            'nasabah_id' => $nasabah->id,
            'sandi_id' => $sandi->id,
            'berat_kg' => '1.250',
        ])->assertStatus(201);

        $res2 = $this->asToken($petugas1Token)->postJson('/api/v1/setoran', [
            'nasabah_id' => $nasabah->id,
            'sandi_id' => $sandi->id,
            'berat_kg' => '2.500',
        ])->assertStatus(201)
            ->assertJsonPath('data.estimasi_nilai', '2500.00')
            ->assertJsonPath('data.label_estimasi', 'Estimasi, tidak mengikat');

        $setoran2Id = $res2->json('data.id');

        // Void tanpa alasan -> 422
        $this->asToken($petugas1Token)
            ->postJson("/api/v1/setoran/{$setoran2Id}/void", [])
            ->assertStatus(422);

        // Void oleh petugas lain -> 403
        $this->asToken($petugas2Token)
            ->postJson("/api/v1/setoran/{$setoran2Id}/void", ['alasan_void' => 'Salah input'])
            ->assertStatus(403);

        // Void oleh petugas pencatat asal -> berhasil, tidak masuk akumulasi
        $this->asToken($petugas1Token)
            ->postJson("/api/v1/setoran/{$setoran2Id}/void", ['alasan_void' => 'Salah timbang'])
            ->assertOk()
            ->assertJsonPath('data.status', 'Void');

        $acc = $this->asToken($petugas1Token)
            ->getJson('/api/v1/periode/current-accumulation')
            ->assertOk();

        $this->assertSame('1.250', $acc->json('data.total_berat_kg'));
    }

    public function test_auto_period_creation_margin_validation_finalization_and_rollback(): void
    {
        [, $petugasToken] = $this->tokenFor('petugas_piket', 'p@bss.uinsa.ac.id');
        [$ketua, $ketuaToken] = $this->tokenFor('ketua', 'ketua@bss.uinsa.ac.id');
        [, $bendaharaToken] = $this->tokenFor('bendahara', 'bendahara@bss.uinsa.ac.id');

        $nasabah = $this->createNasabah('n@bss.uinsa.ac.id', 'REK-2026-00002');
        $sandi = SandiSampah::create([
            'kode' => 'A1',
            'jenis' => 'Kertas',
            'kategori' => '[A] Kertas',
            'harga_acuan' => '1000.00',
            'is_active' => true,
        ]);

        // Setoran 1: 600 kg (< 1000 kg -> belum terbentuk periode)
        $s1 = $this->asToken($petugasToken)->postJson('/api/v1/setoran', [
            'nasabah_id' => $nasabah->id,
            'sandi_id' => $sandi->id,
            'berat_kg' => '600.000',
        ])->assertStatus(201);

        $this->assertSame(0, PeriodePengepulan::count());

        // Setoran 2: 450 kg (akumulasi 1050 kg -> periode terbentuk, nota pemicu masuk utuh, tidak dipecah)
        $s2 = $this->asToken($petugasToken)->postJson('/api/v1/setoran', [
            'nasabah_id' => $nasabah->id,
            'sandi_id' => $sandi->id,
            'berat_kg' => '450.000',
        ])->assertStatus(201);

        $this->assertSame(1, PeriodePengepulan::count());
        $periode = PeriodePengepulan::firstOrFail();
        $this->assertSame('Terbentuk', $periode->status);
        $this->assertSame('1050.000', (string) $periode->total_berat_kg);

        // Semua setoran menjadi Terkunci dan tidak bisa di-void
        $this->assertSame('Terkunci', SetoranSampah::find($s1->json('data.id'))->status);
        $this->assertSame('Terkunci', SetoranSampah::find($s2->json('data.id'))->status);
        $this->asToken($petugasToken)
            ->postJson('/api/v1/setoran/'.$s2->json('data.id').'/void', ['alasan_void' => 'Tes'])
            ->assertStatus(422);

        // Setoran ke-3 (10 kg) tidak membentuk periode ganda
        $this->asToken($petugasToken)->postJson('/api/v1/setoran', [
            'nasabah_id' => $nasabah->id,
            'sandi_id' => $sandi->id,
            'berat_kg' => '10.000',
        ])->assertStatus(201);
        $this->assertSame(1, PeriodePengepulan::count());

        // Finalisasi ditolak jika tarif margin masih NULL
        $this->asToken($ketuaToken)
            ->postJson("/api/v1/periode/{$periode->id}/finalize")
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'INCOMPLETE_MARGIN');

        // Bendahara tidak boleh isi tarif margin atau finalisasi (403)
        $this->asToken($bendaharaToken)
            ->putJson("/api/v1/periode/{$periode->id}/tarif/{$sandi->id}", ['tarif_margin_per_kg' => '100.00'])
            ->assertStatus(403);

        // Ketua isi margin negatif atau melebihi harga acuan -> ditolak
        $this->asToken($ketuaToken)
            ->putJson("/api/v1/periode/{$periode->id}/tarif/{$sandi->id}", ['tarif_margin_per_kg' => '-10'])
            ->assertStatus(422);
        $this->asToken($ketuaToken)
            ->putJson("/api/v1/periode/{$periode->id}/tarif/{$sandi->id}", ['tarif_margin_per_kg' => '1500.00'])
            ->assertStatus(422);

        // Ketua isi margin valid Rp100/kg -> Harga Fix = Rp900/kg
        $this->asToken($ketuaToken)
            ->putJson("/api/v1/periode/{$periode->id}/tarif/{$sandi->id}", ['tarif_margin_per_kg' => '100.00'])
            ->assertOk()
            ->assertJsonPath('data.tarif_margin_per_kg', '100.00');

        // Simulasi kegagalan di tengah finalisasi -> rollback total (NFR-13)
        try {
            app(PeriodeService::class)->finalize($periode->id, $ketua, function () {
                throw new \RuntimeException('Simulasi kegagalan disk/audit.');
            });
            $this->fail('Seharusnya finalisasi gagal dan rollback.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulasi kegagalan disk/audit.', $e->getMessage());
        }

        $this->assertSame('Terbentuk', $periode->fresh()->status);
        $this->assertSame('0.00', (string) $nasabah->bukuTabungan->fresh()->saldo_fix_total);
        $this->assertSame(0, KasBss::count());
        $this->assertSame(0, DanaTabunganNasabah::count());

        // Finalisasi sukses
        $this->asToken($ketuaToken)
            ->postJson("/api/v1/periode/{$periode->id}/finalize")
            ->assertOk()
            ->assertJsonPath('data.status', 'Final')
            ->assertJsonPath('data.total_nilai_kotor', '1050000.00')
            ->assertJsonPath('data.total_hak_nasabah', '945000.00')
            ->assertJsonPath('data.total_margin_bss', '105000.00');

        $buku = $nasabah->bukuTabungan->fresh();
        $this->assertSame('945000.00', (string) $buku->saldo_fix_total);
        $this->assertSame('945000.00', (string) $buku->saldo_tersedia);

        $dana = DanaTabunganNasabah::firstOrFail();
        $this->assertSame('945000.00', (string) $dana->total_dana);

        // Margin masuk Kas BSS terpisah dari dana tabungan
        $kas = KasBss::firstOrFail();
        $this->assertSame('105000.00', (string) $kas->nominal);
        $this->assertSame('Margin', $kas->kategori_kas);
        $this->assertTrue($kas->is_locked);

        // Perubahan tarif setelah Final ditolak
        $this->asToken($ketuaToken)
            ->putJson("/api/v1/periode/{$periode->id}/tarif/{$sandi->id}", ['tarif_margin_per_kg' => '200.00'])
            ->assertStatus(422);
    }
}
