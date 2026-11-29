<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\KasBss;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class KasService
{
    public function store(array $data, User $bendahara): KasBss
    {
        $nominal = Money::roundRupiah($data['nominal']);
        if (Money::compare($nominal, '0') <= 0) {
            throw new DomainException('Nominal transaksi kas harus lebih dari 0.', 'INVALID_NOMINAL', 422);
        }

        return DB::transaction(function () use ($data, $nominal, $bendahara) {
            $lastId = (int) KasBss::lockForUpdate()->max('id');
            $kodeRef = sprintf('KAS-%s-%04d', now()->format('Y'), $lastId + 1);

            $kas = KasBss::create([
                'kode_referensi' => $kodeRef,
                'tanggal_transaksi' => $data['tanggal_transaksi'],
                'jenis_arus' => $data['jenis_arus'],
                'kategori_kas' => $data['kategori_kas'],
                'nominal' => $nominal,
                'saldo_berjalan' => '0.00',
                'keterangan' => $data['keterangan'],
                'referensi_tipe' => $data['referensi_tipe'] ?? 'MANUAL',
                'referensi_id' => $data['referensi_id'] ?? null,
                'is_locked' => false,
                'status' => 'Tercatat',
                'dicatat_oleh' => $bendahara->id,
                'created_at' => now(),
            ]);

            $this->recalculateRunningBalances();
            $fresh = $kas->fresh();

            AuditLogger::log(
                $bendahara->id,
                'Tambah Transaksi Kas BSS',
                'kas_bss',
                $fresh->id,
                null,
                $fresh->only(['kode_referensi', 'tanggal_transaksi', 'jenis_arus', 'kategori_kas', 'nominal', 'saldo_berjalan'])
            );

            return $fresh;
        });
    }

    public function update(int $id, array $data, User $bendahara): KasBss
    {
        return DB::transaction(function () use ($id, $data, $bendahara) {
            $kas = KasBss::lockForUpdate()->findOrFail($id);

            if ($kas->is_locked) {
                throw new DomainException(
                    'Transaksi kas yang terkunci tidak dapat diubah langsung. Gunakan transaksi penyesuaian.',
                    'KAS_LOCKED',
                    422
                );
            }

            if (isset($data['nominal']) && Money::compare(Money::roundRupiah($data['nominal']), '0') <= 0) {
                throw new DomainException('Nominal transaksi kas harus lebih dari 0.', 'INVALID_NOMINAL', 422);
            }

            $sebelum = $kas->only(['tanggal_transaksi', 'jenis_arus', 'kategori_kas', 'nominal', 'keterangan', 'saldo_berjalan']);

            $payload = [];
            foreach (['tanggal_transaksi', 'jenis_arus', 'kategori_kas', 'keterangan'] as $field) {
                if (isset($data[$field])) {
                    $payload[$field] = $data[$field];
                }
            }
            if (isset($data['nominal'])) {
                $payload['nominal'] = Money::roundRupiah($data['nominal']);
            }

            $kas->update($payload);
            $this->recalculateRunningBalances();
            $fresh = $kas->fresh();

            AuditLogger::log(
                $bendahara->id,
                'Ubah Transaksi Kas BSS',
                'kas_bss',
                $fresh->id,
                $sebelum,
                $fresh->only(['tanggal_transaksi', 'jenis_arus', 'kategori_kas', 'nominal', 'keterangan', 'saldo_berjalan'])
            );

            return $fresh;
        });
    }

    public function delete(int $id, User $bendahara): void
    {
        DB::transaction(function () use ($id, $bendahara) {
            $kas = KasBss::lockForUpdate()->findOrFail($id);

            if ($kas->is_locked) {
                throw new DomainException(
                    'Transaksi kas yang terkunci tidak dapat dihapus langsung. Gunakan transaksi penyesuaian.',
                    'KAS_LOCKED',
                    422
                );
            }

            $sebelum = $kas->only(['kode_referensi', 'tanggal_transaksi', 'jenis_arus', 'kategori_kas', 'nominal', 'keterangan', 'saldo_berjalan']);
            $kasId = $kas->id;

            $kas->delete();
            $this->recalculateRunningBalances();

            AuditLogger::log(
                $bendahara->id,
                'Hapus Transaksi Kas BSS Manual',
                'kas_bss',
                $kasId,
                $sebelum,
                null
            );
        });
    }

    public function penyesuaian(array $data, User $bendahara): KasBss
    {
        $nominal = Money::roundRupiah($data['nominal']);
        if (Money::compare($nominal, '0') <= 0) {
            throw new DomainException('Nominal penyesuaian harus lebih dari 0.', 'INVALID_NOMINAL', 422);
        }

        return DB::transaction(function () use ($data, $nominal, $bendahara) {
            $lastId = (int) KasBss::lockForUpdate()->max('id');
            $kodeRef = sprintf('KAS-ADJ-%s-%04d', now()->format('Y'), $lastId + 1);

            $kas = KasBss::create([
                'kode_referensi' => $kodeRef,
                'tanggal_transaksi' => $data['tanggal_transaksi'] ?? now()->toDateString(),
                'jenis_arus' => $data['jenis_arus'],
                'kategori_kas' => 'Penyesuaian',
                'nominal' => $nominal,
                'saldo_berjalan' => '0.00',
                'keterangan' => $data['alasan'],
                'referensi_tipe' => 'PENYESUAIAN',
                'referensi_id' => $data['referensi_id'] ?? null,
                'is_locked' => true,
                'status' => 'Tercatat',
                'dicatat_oleh' => $bendahara->id,
                'created_at' => now(),
            ]);

            $this->recalculateRunningBalances();
            $fresh = $kas->fresh();

            AuditLogger::log(
                $bendahara->id,
                'Penyesuaian Kas BSS',
                'kas_bss',
                $fresh->id,
                null,
                $fresh->only(['kode_referensi', 'jenis_arus', 'nominal', 'saldo_berjalan', 'referensi_id']),
                $data['alasan']
            );

            return $fresh;
        });
    }

    public function recalculateRunningBalances(): string
    {
        $rows = KasBss::lockForUpdate()
            ->orderBy('tanggal_transaksi')
            ->orderBy('id')
            ->get();

        $saldo = '0.00';
        foreach ($rows as $row) {
            if (in_array($row->jenis_arus, ['Masuk', 'Pemasukan'], true)) {
                $saldo = Money::add($saldo, (string) $row->nominal, 2);
            } else {
                $saldo = Money::sub($saldo, (string) $row->nominal, 2);
            }

            if ((string) $row->saldo_berjalan !== $saldo) {
                $row->update(['saldo_berjalan' => $saldo]);
            }
        }

        return $saldo;
    }

    public function currentSaldo(): string
    {
        $last = KasBss::orderByDesc('tanggal_transaksi')->orderByDesc('id')->first();

        return $last ? (string) $last->saldo_berjalan : '0.00';
    }
}
