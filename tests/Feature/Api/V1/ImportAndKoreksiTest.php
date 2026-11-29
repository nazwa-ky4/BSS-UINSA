<?php

namespace Tests\Feature\Api\V1;

use App\Models\BukuTabungan;
use App\Models\DanaTabunganNasabah;
use App\Models\Nasabah;
use App\Models\PeriodePengepulan;
use App\Models\User;
use App\Services\KoreksiTabunganService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportAndKoreksiTest extends TestCase
{
    use RefreshDatabase;

    private function asToken(string $token): self
    {
        app('auth')->forgetGuards();

        return $this->withToken($token);
    }

    private function createAdminToken(): array
    {
        $admin = User::create([
            'nama_lengkap' => 'Admin BSS',
            'email' => 'admin@bss.uinsa.ac.id',
            'password_hash' => Hash::make('rahasia123'),
            'role' => 'admin',
            'status_akun' => 'Aktif',
        ]);

        return [$admin, $admin->createToken('test', ['admin'])->plainTextToken];
    }

    public function test_import_preview_does_not_persist_and_confirm_imports_only_valid_rows(): void
    {
        [, $adminToken] = $this->createAdminToken();

        $csv = implode("\n", [
            'nama_lengkap,email,no_hp,nim_nip_identitas,alamat,tanggal_bergabung',
            'Zahra Nabila,zahra@uinsa.ac.id,08123450001,09010626010,Surabaya,2026-11-01',
            'Duplikat Admin,admin@bss.uinsa.ac.id,08123450002,09010626011,Surabaya,2026-11-01',
        ]);

        $file = UploadedFile::fake()->createWithContent('anggota.csv', $csv);

        $previewRes = $this->asToken($adminToken)->post('/api/v1/imports/preview', [
            'file' => $file,
        ], ['Accept' => 'application/json']);

        $previewRes->assertOk()
            ->assertJsonPath('data.jumlah_valid', 1)
            ->assertJsonPath('data.jumlah_ditolak', 1);

        // Preview TIDAK menyimpan apa pun ke database
        $this->assertDatabaseMissing('users', ['email' => 'zahra@uinsa.ac.id']);
        $this->assertDatabaseCount('log_impor_keanggotaan', 0);

        $token = $previewRes->json('data.preview_token');

        // Confirm hanya menyimpan baris yang valid
        $this->asToken($adminToken)->postJson('/api/v1/imports/confirm', [
            'preview_token' => $token,
        ])->assertStatus(201)
            ->assertJsonPath('data.berhasil_disimpan', 1)
            ->assertJsonPath('data.gagal_duplikat', 1);

        $this->assertDatabaseHas('users', ['email' => 'zahra@uinsa.ac.id', 'role' => 'nasabah']);
        $this->assertDatabaseCount('log_impor_keanggotaan', 1);

        $this->asToken($adminToken)->getJson('/api/v1/imports/logs')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_koreksi_tabungan_requires_evidence_for_final_period_and_is_atomic(): void
    {
        Storage::fake('local');
        [$admin, $adminToken] = $this->createAdminToken();

        $u = User::create([
            'nama_lengkap' => 'Nasabah Koreksi',
            'email' => 'kor@bss.uinsa.ac.id',
            'password_hash' => Hash::make('rahasia123'),
            'role' => 'nasabah',
            'status_akun' => 'Aktif',
        ]);
        $nasabah = Nasabah::create([
            'user_id' => $u->id,
            'no_rekening' => 'REK-2026-00099',
            'tanggal_bergabung' => now()->toDateString(),
        ]);
        $buku = BukuTabungan::create([
            'nasabah_id' => $nasabah->id,
            'saldo_fix_total' => '100000.00',
            'saldo_tertahan_pencairan' => '0.00',
            'saldo_tersedia' => '100000.00',
            'updated_at' => now(),
        ]);
        DanaTabunganNasabah::create(['total_dana' => '100000.00', 'updated_at' => now()]);

        $periodeFinal = PeriodePengepulan::create([
            'kode_periode' => 'PRD-2026-009',
            'tanggal_mulai' => now()->subDays(2),
            'tanggal_terbentuk' => now()->subDay(),
            'tanggal_final' => now(),
            'total_berat_kg' => '1000.000',
            'status' => 'Final',
        ]);

        // Koreksi pada periode Final tanpa bukti pendukung -> ditolak 422
        $this->asToken($adminToken)->postJson('/api/v1/koreksi-tabungan', [
            'nasabah_id' => $nasabah->id,
            'periode_asal_id' => $periodeFinal->id,
            'jenis_koreksi' => 'Penambahan',
            'nominal_selisih' => '5000.00',
            'alasan' => 'Selisih timbangan',
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'EVIDENCE_REQUIRED_FOR_FINAL');

        // Simulasi kegagalan di tengah koreksi -> rollback total
        try {
            app(KoreksiTabunganService::class)->store([
                'nasabah_id' => $nasabah->id,
                'periode_asal_id' => $periodeFinal->id,
                'jenis_koreksi' => 'Penambahan',
                'nominal_selisih' => '5000.00',
                'alasan' => 'Selisih timbangan',
            ], UploadedFile::fake()->create('berita_acara.pdf', 100), $admin, function () {
                throw new \RuntimeException('Simulasi gagal audit log.');
            });
            $this->fail('Seharusnya koreksi rollback.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulasi gagal audit log.', $e->getMessage());
        }

        $this->assertSame('100000.00', (string) $buku->fresh()->saldo_fix_total);

        // Koreksi sah dengan bukti pendukung -> sukses & atomik
        $this->asToken($adminToken)->post('/api/v1/koreksi-tabungan', [
            'nasabah_id' => $nasabah->id,
            'periode_asal_id' => $periodeFinal->id,
            'jenis_koreksi' => 'Penambahan',
            'nominal_selisih' => '5000.00',
            'alasan' => 'Berita acara koreksi berat',
            'bukti_pendukung' => UploadedFile::fake()->create('berita_acara.pdf', 100),
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $this->assertSame('105000.00', (string) $buku->fresh()->saldo_fix_total);
        $this->assertSame('105000.00', (string) DanaTabunganNasabah::first()->total_dana);

        $this->asToken($adminToken)->getJson('/api/v1/audit-logs?nama_tabel=koreksi_tabungan')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_openapi_docs_endpoint_is_accessible(): void
    {
        $this->get('/docs/api')->assertOk();
    }
}
