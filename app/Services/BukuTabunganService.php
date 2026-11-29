<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\BukuTabungan;
use App\Models\Nasabah;
use App\Models\PengajuanPencairan;
use App\Models\SetoranSampah;
use App\Models\User;
use App\Support\Money;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class BukuTabunganService
{
    public function resolveNasabah(User $user): Nasabah
    {
        $nasabah = Nasabah::with('bukuTabungan')->where('user_id', $user->id)->first();
        if (! $nasabah || ! $nasabah->bukuTabungan) {
            throw new DomainException('Data buku tabungan nasabah tidak ditemukan.', 'TABUNGAN_NOT_FOUND', 404);
        }

        return $nasabah;
    }

    public function summary(User $user): array
    {
        $nasabah = $this->resolveNasabah($user);
        $buku = $nasabah->bukuTabungan;

        $menunggu = SetoranSampah::where('nasabah_id', $nasabah->id)
            ->where(function ($q) {
                $q->whereNull('periode_id')
                    ->orWhereHas('periode', fn ($p) => $p->where('status', '!=', 'Final'));
            })
            ->where('status', '!=', 'Void')
            ->get(['berat_kg', 'estimasi_nilai']);

        $totalBeratMenunggu = '0.000';
        $totalEstimasiMenunggu = '0.00';
        foreach ($menunggu as $item) {
            $totalBeratMenunggu = Money::add($totalBeratMenunggu, (string) $item->berat_kg, 3);
            $totalEstimasiMenunggu = Money::add($totalEstimasiMenunggu, (string) $item->estimasi_nilai, 2);
        }

        return [
            'no_rekening' => $nasabah->no_rekening,
            'saldo_fix_total' => (string) $buku->saldo_fix_total,
            'saldo_tertahan_pencairan' => (string) $buku->saldo_tertahan_pencairan,
            'saldo_tersedia' => (string) $buku->saldo_tersedia,
            'menunggu_pengepulan' => [
                'jumlah_nota' => $menunggu->count(),
                'total_berat_kg' => $totalBeratMenunggu,
                'total_estimasi_nilai' => $totalEstimasiMenunggu,
                'label_estimasi' => 'Estimasi, tidak mengikat',
            ],
        ];
    }

    public function menungguPengepulan(User $user, int $perPage = 15): LengthAwarePaginator
    {
        $nasabah = $this->resolveNasabah($user);

        return SetoranSampah::with(['sandi', 'periode'])
            ->where('nasabah_id', $nasabah->id)
            ->where('status', '!=', 'Void')
            ->where(function ($q) {
                $q->whereNull('periode_id')
                    ->orWhereHas('periode', fn ($p) => $p->where('status', '!=', 'Final'));
            })
            ->orderByDesc('tanggal_setor')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * Riwayat mutasi buku tabungan (Setoran Final sebagai Kredit + Pencairan Selesai sebagai Debet).
     *
     * @return array{paginator: LengthAwarePaginator, empty_reason: ?string}
     */
    public function riwayat(User $user, array $filters = [], int $perPage = 15, int $page = 1): array
    {
        $nasabah = $this->resolveNasabah($user);

        // 1. Ambil seluruh setoran Final milik nasabah (Kredit)
        $setorans = SetoranSampah::with(['sandi', 'periode'])
            ->where('nasabah_id', $nasabah->id)
            ->where('status', 'Terkunci')
            ->whereHas('periode', fn ($p) => $p->where('status', 'Final'))
            ->get();

        // 2. Ambil seluruh pencairan Selesai milik nasabah (Debet)
        $pencairans = PengajuanPencairan::where('nasabah_id', $nasabah->id)
            ->where('status', 'Selesai')
            ->get();

        $entries = new Collection();

        foreach ($setorans as $s) {
            $kodeSandi = $s->sandi?->kode ?? '-';
            $beratStr = (string) $s->berat_kg;
            $hargaStr = (string) ($s->harga_fix_snapshot ?? '0.00');
            $kredit = (string) ($s->nilai_fix ?? '0.00');

            $entries->push([
                'sort_at' => $s->periode?->tanggal_final ?? $s->tanggal_setor,
                'sort_order' => 1,
                'tanggal_transaksi' => ($s->periode?->tanggal_final ?? $s->tanggal_setor)?->toIso8601String(),
                'tipe' => 'setoran',
                'sandi_kode' => $kodeSandi,
                'sandi_jenis' => $s->sandi?->jenis,
                'sandi_kategori' => $s->sandi?->kategori,
                'uraian' => sprintf('%s / %s × %s', $kodeSandi, $beratStr, $hargaStr),
                'debet' => '0.00',
                'kredit' => $kredit,
                'referensi_kode' => $s->kode_nota,
            ]);
        }

        foreach ($pencairans as $p) {
            $entries->push([
                'sort_at' => $p->selesai_at ?? $p->created_at,
                'sort_order' => 2,
                'tanggal_transaksi' => ($p->selesai_at ?? $p->created_at)?->toIso8601String(),
                'tipe' => 'pencairan',
                'sandi_kode' => null,
                'sandi_jenis' => 'Pencairan',
                'sandi_kategori' => 'Pencairan',
                'uraian' => 'Pencairan Tabungan ('.($p->no_pengajuan ?? 'PC-'.$p->id).')',
                'debet' => (string) $p->nominal,
                'kredit' => '0.00',
                'referensi_kode' => $p->no_pengajuan ?? 'PC-'.$p->id,
            ]);
        }

        // Urutkan kronologis untuk menghitung saldo berjalan
        $chronological = $entries->sortBy([
            ['sort_at', 'asc'],
            ['sort_order', 'asc'],
        ])->values();

        if ($chronological->isEmpty()) {
            return [
                'paginator' => new LengthAwarePaginator([], 0, $perPage, $page),
                'empty_reason' => 'belum tersedia',
            ];
        }

        $running = '0.00';
        $withBalance = $chronological->map(function (array $row) use (&$running) {
            $running = Money::add($running, $row['kredit'], 2);
            $running = Money::sub($running, $row['debet'], 2);
            $row['saldo_berjalan'] = $running;
            unset($row['sort_at'], $row['sort_order']);

            return $row;
        });

        // Terapkan filter pencarian/jenis/kategori
        $q = strtolower(trim((string) ($filters['q'] ?? '')));
        $jenis = strtolower(trim((string) ($filters['jenis'] ?? '')));
        $kategori = strtolower(trim((string) ($filters['kategori'] ?? '')));

        $filtered = $withBalance->filter(function (array $row) use ($q, $jenis, $kategori) {
            if ($kategori !== '' && strtolower((string) $row['sandi_kategori']) !== $kategori) {
                return false;
            }
            if ($jenis !== '' && strtolower((string) $row['sandi_jenis']) !== $jenis) {
                return false;
            }
            if ($q !== '') {
                $haystack = strtolower(implode(' ', [
                    (string) $row['uraian'],
                    (string) $row['sandi_kode'],
                    (string) $row['sandi_jenis'],
                    (string) $row['sandi_kategori'],
                    (string) $row['referensi_kode'],
                ]));

                return str_contains($haystack, $q);
            }

            return true;
        })->reverse()->values();

        if ($filtered->isEmpty()) {
            return [
                'paginator' => new LengthAwarePaginator([], 0, $perPage, $page),
                'empty_reason' => 'data tidak ditemukan',
            ];
        }

        $total = $filtered->count();
        $items = $filtered->forPage($page, $perPage)->values();

        return [
            'paginator' => new LengthAwarePaginator($items, $total, $perPage, $page),
            'empty_reason' => null,
        ];
    }
}
