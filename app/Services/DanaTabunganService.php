<?php

namespace App\Services;

use App\Models\BukuTabungan;
use App\Models\DanaTabunganNasabah;
use App\Models\MutasiDanaTabungan;
use App\Models\Nasabah;
use App\Support\Money;
use Illuminate\Pagination\LengthAwarePaginator;

class DanaTabunganService
{
    public function summary(): array
    {
        $singleton = DanaTabunganNasabah::first();
        $totalDana = $singleton ? (string) $singleton->total_dana : '0.00';

        $bukus = BukuTabungan::all(['saldo_fix_total', 'saldo_tertahan_pencairan', 'saldo_tersedia']);
        $sumFix = '0.00';
        $sumTertahan = '0.00';
        $sumTersedia = '0.00';

        foreach ($bukus as $b) {
            $sumFix = Money::add($sumFix, (string) $b->saldo_fix_total, 2);
            $sumTertahan = Money::add($sumTertahan, (string) $b->saldo_tertahan_pencairan, 2);
            $sumTersedia = Money::add($sumTersedia, (string) $b->saldo_tersedia, 2);
        }

        return [
            'total_dana' => $totalDana,
            'sum_saldo_fix_nasabah' => $sumFix,
            'total_saldo_tertahan' => $sumTertahan,
            'total_saldo_tersedia' => $sumTersedia,
            'jumlah_nasabah' => $bukus->count(),
            'is_invariant_valid' => Money::compare($totalDana, $sumFix) === 0,
            'updated_at' => $singleton?->updated_at?->toIso8601String(),
        ];
    }

    public function listNasabah(?string $q = null, int $perPage = 15): LengthAwarePaginator
    {
        $query = Nasabah::with(['user', 'bukuTabungan'])->orderByDesc('id');

        if ($q !== null && trim($q) !== '') {
            $like = '%'.trim($q).'%';
            $query->where(function ($sub) use ($like) {
                $sub->where('no_rekening', 'like', $like)
                    ->orWhereHas('user', fn ($u) => $u->where('nama_lengkap', 'like', $like));
            });
        }

        return $query->paginate($perPage);
    }

    public function detailNasabah(int $nasabahId): array
    {
        $nasabah = Nasabah::with(['user', 'bukuTabungan'])->findOrFail($nasabahId);
        $mutasi = MutasiDanaTabungan::where('nasabah_id', $nasabah->id)
            ->orderByDesc('id')
            ->paginate(15);

        return [
            'nasabah' => [
                'id' => $nasabah->id,
                'no_rekening' => $nasabah->no_rekening,
                'nama_lengkap' => $nasabah->user?->nama_lengkap,
                'status_akun' => $nasabah->user?->status_akun,
            ],
            'buku_tabungan' => [
                'saldo_fix_total' => (string) ($nasabah->bukuTabungan?->saldo_fix_total ?? '0.00'),
                'saldo_tertahan_pencairan' => (string) ($nasabah->bukuTabungan?->saldo_tertahan_pencairan ?? '0.00'),
                'saldo_tersedia' => (string) ($nasabah->bukuTabungan?->saldo_tersedia ?? '0.00'),
            ],
            'mutasi' => $mutasi,
        ];
    }

    public function listMutasi(?int $nasabahId = null, ?string $jenis = null, int $perPage = 15): LengthAwarePaginator
    {
        $query = MutasiDanaTabungan::with('nasabah.user')->orderByDesc('id');

        if ($nasabahId !== null) {
            $query->where('nasabah_id', $nasabahId);
        }

        if ($jenis !== null && $jenis !== '') {
            $query->where('jenis', $jenis);
        }

        return $query->paginate($perPage);
    }
}
