<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Nasabah;
use App\Models\SandiSampah;
use App\Models\SetoranSampah;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\CodeGenerator;
use App\Support\Money;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SetoranService
{
    public function __construct(
        private readonly PeriodeService $periodeService,
    ) {}

    public function record(array $data, User $petugas): SetoranSampah
    {
        return $this->recordBatch((int) $data['nasabah_id'], [
            [
                'sandi_id' => $data['sandi_id'],
                'berat_kg' => $data['berat_kg'],
            ],
        ], $petugas)[0];
    }

    /**
     * Mencatat satu atau lebih item setoran dalam satu transaksi atomik.
     *
     * @param  array<int, array{sandi_id: int|string, berat_kg: int|float|string}>  $items
     * @return array<int, SetoranSampah>
     */
    public function recordBatch(int $nasabahId, array $items, User $petugas): array
    {
        $nasabah = Nasabah::with('user')->find($nasabahId);
        if (! $nasabah || ! $nasabah->user || $nasabah->user->status_akun !== 'Aktif') {
            throw new DomainException('Nasabah tidak ditemukan atau berstatus Nonaktif.', 'INACTIVE_NASABAH', 422);
        }

        $prepared = [];
        foreach ($items as $item) {
            $beratStr = Money::formatWeight($item['berat_kg']);
            if (Money::compare($beratStr, '0') <= 0) {
                throw new DomainException('Berat setoran harus lebih dari 0 kg.', 'INVALID_WEIGHT', 422);
            }

            $sandi = SandiSampah::find($item['sandi_id']);
            if (! $sandi || ! $sandi->is_active) {
                throw new DomainException('Sandi sampah tidak ditemukan atau tidak aktif.', 'INACTIVE_SANDI', 422);
            }

            $prepared[] = ['sandi' => $sandi, 'berat' => $beratStr];
        }

        $lock = Cache::lock('bss:periode-accumulation', 10);

        return $lock->block(5, function () use ($nasabah, $prepared, $petugas) {
            return DB::transaction(function () use ($nasabah, $prepared, $petugas) {
                $recorded = [];

                foreach ($prepared as $entry) {
                    $sandi = $entry['sandi'];
                    $beratStr = $entry['berat'];
                    $hargaSnapshot = Money::roundRupiah((string) $sandi->harga_acuan);
                    $estimasi = Money::mul($beratStr, $hargaSnapshot, 2);

                    $setoran = SetoranSampah::create([
                        'kode_nota' => CodeGenerator::nextNotaCode(),
                        'nasabah_id' => $nasabah->id,
                        'petugas_id' => $petugas->id,
                        'sandi_id' => $sandi->id,
                        'periode_id' => null,
                        'tanggal_setor' => now(),
                        'berat_kg' => $beratStr,
                        'harga_acuan_snapshot' => $hargaSnapshot,
                        'estimasi_nilai' => $estimasi,
                        'status' => 'Tercatat',
                        'created_at' => now(),
                    ]);

                    AuditLogger::log(
                        $petugas->id,
                        'Catat Setoran Sampah',
                        'setoran_sampah',
                        $setoran->id,
                        null,
                        $setoran->only(['kode_nota', 'nasabah_id', 'sandi_id', 'berat_kg', 'harga_acuan_snapshot', 'estimasi_nilai', 'status'])
                    );

                    $this->periodeService->createIfThresholdReached($petugas);

                    $recorded[] = $setoran->fresh(['nasabah.user', 'sandi', 'periode']);
                }

                return $recorded;
            });
        });
    }

    public function void(int $setoranId, string $alasan, User $petugas): SetoranSampah
    {
        return DB::transaction(function () use ($setoranId, $alasan, $petugas) {
            $setoran = SetoranSampah::lockForUpdate()->findOrFail($setoranId);

            if ($setoran->petugas_id !== $petugas->id) {
                throw new DomainException(
                    'Anda hanya dapat membatalkan (void) setoran yang Anda catat sendiri.',
                    'FORBIDDEN_VOID_OTHER_PETUGAS',
                    403
                );
            }

            if ($setoran->status === 'Terkunci') {
                throw new DomainException(
                    'Setoran yang sudah Terkunci dalam periode tidak dapat di-void.',
                    'SETORAN_LOCKED',
                    422
                );
            }

            if ($setoran->status === 'Void') {
                throw new DomainException(
                    'Setoran ini sudah berstatus Void.',
                    'SETORAN_ALREADY_VOID',
                    422
                );
            }

            $sebelum = $setoran->only(['status', 'alasan_void', 'void_at']);

            $setoran->update([
                'status' => 'Void',
                'alasan_void' => $alasan,
                'void_at' => now(),
            ]);

            AuditLogger::log(
                $petugas->id,
                'Void Setoran Sampah',
                'setoran_sampah',
                $setoran->id,
                $sebelum,
                ['status' => 'Void', 'alasan_void' => $alasan],
                $alasan
            );

            return $setoran->fresh(['nasabah.user', 'sandi']);
        });
    }
}
