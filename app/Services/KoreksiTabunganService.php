<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\BukuTabungan;
use App\Models\DanaTabunganNasabah;
use App\Models\KoreksiTabungan;
use App\Models\MutasiDanaTabungan;
use App\Models\PeriodePengepulan;
use App\Models\SetoranSampah;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\Money;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class KoreksiTabunganService
{
    public function store(array $data, ?UploadedFile $buktiPendukung, User $admin, ?callable $beforeCommitHook = null): KoreksiTabungan
    {
        $nominal = Money::roundRupiah($data['nominal_selisih']);
        if (Money::compare($nominal, '0') <= 0) {
            throw new DomainException('Nominal selisih koreksi harus lebih dari 0.', 'INVALID_NOMINAL', 422);
        }

        $isFinalReference = false;
        if (! empty($data['periode_asal_id'])) {
            $periode = PeriodePengepulan::findOrFail($data['periode_asal_id']);
            if ($periode->status === 'Final') {
                $isFinalReference = true;
            }
        }
        if (! empty($data['setoran_asal_id'])) {
            $setoran = SetoranSampah::with('periode')->findOrFail($data['setoran_asal_id']);
            if ($setoran->periode && $setoran->periode->status === 'Final') {
                $isFinalReference = true;
            }
        }

        if ($isFinalReference && ! $buktiPendukung) {
            throw new DomainException(
                'Koreksi pada transaksi periode Final wajib melampirkan bukti pendukung.',
                'EVIDENCE_REQUIRED_FOR_FINAL',
                422
            );
        }

        $disk = config('bss.upload.disk', 'local');
        $buktiPath = $buktiPendukung ? $buktiPendukung->store('bukti-koreksi-tabungan', $disk) : null;

        try {
            return DB::transaction(function () use ($data, $nominal, $buktiPath, $admin, $beforeCommitHook) {
                $buku = BukuTabungan::where('nasabah_id', $data['nasabah_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $sebelum = $buku->only(['saldo_fix_total', 'saldo_tersedia']);
                $isPengurangan = $data['jenis_koreksi'] === 'Pengurangan';

                if ($isPengurangan) {
                    if (Money::compare($nominal, (string) $buku->saldo_tersedia) > 0) {
                        throw new DomainException(
                            'Nominal pengurangan koreksi melebihi saldo tersedia nasabah.',
                            'INSUFFICIENT_BALANCE_FOR_CORRECTION',
                            422
                        );
                    }
                    $newFix = Money::sub((string) $buku->saldo_fix_total, $nominal, 2);
                } else {
                    $newFix = Money::add((string) $buku->saldo_fix_total, $nominal, 2);
                }

                $newTersedia = Money::sub($newFix, (string) $buku->saldo_tertahan_pencairan, 2);

                $buku->update([
                    'saldo_fix_total' => $newFix,
                    'saldo_tersedia' => $newTersedia,
                    'updated_at' => now(),
                ]);

                $danaSingleton = DanaTabunganNasabah::lockForUpdate()->first();
                if (! $danaSingleton) {
                    $danaSingleton = DanaTabunganNasabah::create([
                        'total_dana' => '0.00',
                        'updated_at' => now(),
                    ]);
                }

                $newTotalDana = $isPengurangan
                    ? Money::sub((string) $danaSingleton->total_dana, $nominal, 2)
                    : Money::add((string) $danaSingleton->total_dana, $nominal, 2);

                $danaSingleton->update([
                    'total_dana' => $newTotalDana,
                    'updated_at' => now(),
                ]);

                $koreksi = KoreksiTabungan::create([
                    'nasabah_id' => $data['nasabah_id'],
                    'setoran_asal_id' => $data['setoran_asal_id'] ?? null,
                    'periode_asal_id' => $data['periode_asal_id'] ?? null,
                    'jenis_koreksi' => $data['jenis_koreksi'],
                    'nominal_selisih' => $nominal,
                    'alasan' => $data['alasan'],
                    'bukti_pendukung_path' => $buktiPath,
                    'dibuat_oleh' => $admin->id,
                    'created_at' => now(),
                ]);

                MutasiDanaTabungan::create([
                    'nasabah_id' => $data['nasabah_id'],
                    'jenis' => $isPengurangan ? 'Kurang' : 'Tambah',
                    'nominal' => $nominal,
                    'saldo_dana_setelah' => $newFix,
                    'referensi_tipe' => 'koreksi',
                    'referensi_id' => $koreksi->id,
                    'created_at' => now(),
                ]);

                if ($beforeCommitHook) {
                    $beforeCommitHook();
                }

                AuditLogger::log(
                    $admin->id,
                    'Koreksi Buku Tabungan',
                    'koreksi_tabungan',
                    $koreksi->id,
                    $sebelum,
                    [
                        'saldo_fix_total' => $newFix,
                        'saldo_tersedia' => $newTersedia,
                        'jenis_koreksi' => $data['jenis_koreksi'],
                        'nominal_selisih' => $nominal,
                    ],
                    $data['alasan']
                );

                return $koreksi->fresh(['nasabah.user']);
            });
        } catch (\Throwable $e) {
            if ($buktiPath) {
                Storage::disk($disk)->delete($buktiPath);
            }
            throw $e;
        }
    }
}
