<?php

namespace App\Services;

use App\Models\SandiSampah;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class SandiService
{
    public function create(array $data, User $admin): SandiSampah
    {
        return DB::transaction(function () use ($data, $admin) {
            $sandi = SandiSampah::create([
                'kode' => strtoupper(trim($data['kode'])),
                'jenis' => $data['jenis'],
                'kategori' => $data['kategori'],
                'harga_acuan' => Money::roundRupiah($data['harga_acuan']),
                'is_active' => $data['is_active'] ?? true,
                'updated_by' => $admin->id,
            ]);

            AuditLogger::log(
                $admin->id,
                'Tambah Sandi Sampah',
                'sandi_sampah',
                $sandi->id,
                null,
                $sandi->only(['kode', 'jenis', 'kategori', 'harga_acuan', 'is_active'])
            );

            return $sandi;
        });
    }

    public function update(SandiSampah $sandi, array $data, User $admin): SandiSampah
    {
        return DB::transaction(function () use ($sandi, $data, $admin) {
            $sebelum = $sandi->only(['kode', 'jenis', 'kategori', 'harga_acuan', 'is_active']);

            $payload = [];
            if (isset($data['kode'])) {
                $payload['kode'] = strtoupper(trim($data['kode']));
            }
            if (isset($data['jenis'])) {
                $payload['jenis'] = $data['jenis'];
            }
            if (isset($data['kategori'])) {
                $payload['kategori'] = $data['kategori'];
            }
            if (isset($data['harga_acuan'])) {
                $payload['harga_acuan'] = Money::roundRupiah($data['harga_acuan']);
            }
            $payload['updated_by'] = $admin->id;

            $sandi->update($payload);
            $fresh = $sandi->fresh();

            $aksi = isset($payload['harga_acuan']) && $payload['harga_acuan'] !== (string) $sebelum['harga_acuan']
                ? 'Ubah Harga Acuan Sandi'
                : 'Ubah Sandi Sampah';

            AuditLogger::log(
                $admin->id,
                $aksi,
                'sandi_sampah',
                $sandi->id,
                $sebelum,
                $fresh->only(['kode', 'jenis', 'kategori', 'harga_acuan', 'is_active'])
            );

            return $fresh;
        });
    }

    public function updateStatus(SandiSampah $sandi, bool $isActive, User $admin): SandiSampah
    {
        return DB::transaction(function () use ($sandi, $isActive, $admin) {
            $sebelum = ['is_active' => $sandi->is_active];

            $sandi->update([
                'is_active' => $isActive,
                'updated_by' => $admin->id,
            ]);

            AuditLogger::log(
                $admin->id,
                $isActive ? 'Aktifkan Sandi Sampah' : 'Nonaktifkan Sandi Sampah',
                'sandi_sampah',
                $sandi->id,
                $sebelum,
                ['is_active' => $isActive]
            );

            return $sandi->fresh();
        });
    }
}
