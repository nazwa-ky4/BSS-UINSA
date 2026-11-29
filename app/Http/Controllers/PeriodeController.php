<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BukuTabungan;
use App\Models\KasBss;
use App\Models\PeriodePengepulan;
use App\Models\PeriodeTarifSandi;
use App\Models\SetoranSampah;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class PeriodeController extends Controller
{
    /** Daftar periode */
    public function index()
    {
        try {
            $periodes = PeriodePengepulan::with('difinalisasiOleh')->orderByDesc('created_at')->paginate(15);
            $periodeBerjalan = PeriodePengepulan::where('status', 'Berjalan')->first();
            return view('portal.periode', compact('periodes', 'periodeBerjalan'));
        } catch (Throwable $e) {
            Log::error('Gagal memuat daftar periode', ['exception' => $e]);
            return back()->with('error', 'Gagal memuat data periode pengepulan.');
        }
    }

    /** Detail periode + tarif sandi */
    public function show(int $id)
    {
        try {
            $periode = PeriodePengepulan::with(['tarifSandis.sandi', 'setorans.nasabah.user', 'setorans.sandi'])->findOrFail($id);
            return view('portal.periode-detail', compact('periode'));
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Periode pengepulan tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal memuat detail periode', ['id' => $id, 'exception' => $e]);
            return back()->with('error', 'Gagal memuat detail periode pengepulan.');
        }
    }

    /** Input nota penjualan (Bendahara) */
    public function inputNota(Request $request, int $id)
    {
        $data = $request->validate([
            'total_nilai_kotor' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $periode = PeriodePengepulan::findOrFail($id);

            if ($periode->status === 'Final') {
                return back()->with('error', 'Periode sudah Final, tidak dapat diubah.');
            }

            $before = $periode->toArray();
            $periode->update([
                'total_nilai_kotor' => $data['total_nilai_kotor'],
                'status'            => 'Diajukan',
            ]);

            AuditLog::catat(auth()->user(), 'Input nota periode', 'periode_pengepulan', $periode->id, $before, $periode->fresh()->toArray());

            return back()->with('success', 'Data nota penjualan periode berhasil disimpan dan diajukan.');
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Periode pengepulan tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal menyimpan nota periode', ['id' => $id, 'exception' => $e]);
            return back()->withInput()->with('error', 'Terjadi kesalahan saat menyimpan nota periode.');
        }
    }

    /** Update tarif margin per sandi (Ketua / Bendahara) */
    public function updateTarif(Request $request, int $id)
    {
        $request->validate([
            'tarifs'            => ['required', 'array'],
            'tarifs.*.tarif_id' => ['required', 'exists:periode_tarif_sandi,id'],
            'tarifs.*.nilai'    => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $periode = PeriodePengepulan::findOrFail($id);

            if ($periode->status === 'Final') {
                return back()->with('error', 'Periode sudah Final, tarif tidak dapat diubah.');
            }

            foreach ($request->tarifs as $item) {
                $tarif = PeriodeTarifSandi::with('sandi')->findOrFail($item['tarif_id']);

                if ($tarif->periode_id !== $periode->id) {
                    abort(403, 'Tarif tidak termasuk dalam periode ini.');
                }

                $margin = (float) $item['nilai'];
                $hargaAcuan = (float) $tarif->harga_acuan_periode;

                if ($margin > $hargaAcuan) {
                    $kode = $tarif->sandi?->kode ?? $tarif->id;
                    return back()->withErrors([
                        "tarifs.{$kode}" => "Tarif margin tidak boleh melebihi harga acuan ({$hargaAcuan}).",
                    ]);
                }

                $tarif->update([
                    'tarif_margin_per_kg' => $margin,
                    'harga_fix_per_kg'    => max(0, $hargaAcuan - $margin),
                ]);
            }

            AuditLog::catat(auth()->user(), 'Update tarif margin periode', 'periode_pengepulan', $periode->id);

            return back()->with('success', 'Tarif margin berhasil disimpan.');
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Periode atau tarif sandi tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal memperbarui tarif periode', ['id' => $id, 'exception' => $e]);
            return back()->withInput()->with('error', 'Terjadi kesalahan saat menyimpan tarif margin.');
        }
    }

    /** Finalisasi periode (Ketua BSS) */
    public function finalisasi(int $id)
    {
        try {
            $periode = PeriodePengepulan::with(['tarifSandis.sandi', 'setorans.nasabah'])->findOrFail($id);

            if ($periode->status === 'Final') {
                return back()->with('error', 'Periode sudah Final.');
            }

            $tarifTidakValid = $periode->tarifSandis->contains(function (PeriodeTarifSandi $tarif) {
                return $tarif->tarif_margin_per_kg === null
                    || (float) $tarif->tarif_margin_per_kg < 0
                    || (float) $tarif->tarif_margin_per_kg > (float) $tarif->harga_acuan_periode;
            });

            if ($periode->tarifSandis->isEmpty() || $tarifTidakValid) {
                return back()->with('error', 'Semua tarif margin harus diisi, tidak boleh negatif, dan tidak boleh melebihi harga acuan.');
            }

            DB::transaction(function () use ($periode) {
                $before = ['status' => $periode->status];
                $tarifMap = $periode->tarifSandis->keyBy('sandi_id');

                $totalMargin = 0;
                $totalHakNasabah = 0;

                $setorans = $periode->setorans->whereIn('status', ['Tercatat', 'Terkunci']);

                foreach ($setorans as $setoran) {
                    $tarif = $tarifMap->get($setoran->sandi_id);
                    if (! $tarif) {
                        continue;
                    }

                    $hargaFix = (float) ($tarif->harga_fix_per_kg ?? max(0, (float) $tarif->harga_acuan_periode - (float) $tarif->tarif_margin_per_kg));
                    $nilaiFix = round((float) $setoran->berat_kg * $hargaFix, 2);
                    $margin = round((float) $setoran->berat_kg * (float) $tarif->tarif_margin_per_kg, 2);

                    $setoran->update([
                        'harga_fix_snapshot' => $hargaFix,
                        'nilai_fix'          => $nilaiFix,
                        'status'             => 'Sudah Dikepulkan',
                    ]);

                    $buku = BukuTabungan::firstOrCreate(
                        ['nasabah_id' => $setoran->nasabah_id],
                        [
                            'saldo_fix_total'          => 0,
                            'saldo_tertahan_pencairan' => 0,
                            'saldo_tersedia'           => 0,
                            'status'                   => 'Aktif',
                        ]
                    );
                    $buku->increment('saldo_fix_total', $nilaiFix);
                    $buku->hitungUlangSaldo();

                    $totalMargin += $margin;
                    $totalHakNasabah += $nilaiFix;
                }

                if ($totalMargin > 0) {
                    $saldoKasSebelum = KasBss::hitungSaldo();
                    KasBss::create([
                        'kode_referensi'    => "MRG-{$periode->kode_periode}",
                        'tanggal_transaksi' => now()->toDateString(),
                        'jenis_arus'        => 'Pemasukan',
                        'kategori_kas'      => 'Margin Periode',
                        'nominal'           => $totalMargin,
                        'saldo_berjalan'    => $saldoKasSebelum + $totalMargin,
                        'keterangan'        => "Margin periode {$periode->kode_periode}",
                        'referensi_tipe'    => 'periode_pengepulan',
                        'referensi_id'      => $periode->id,
                        'is_locked'         => true,
                        'status'            => 'Terkunci',
                        'dicatat_oleh'      => auth()->id(),
                        'created_at'        => now(),
                    ]);
                }

                $periode->update([
                    'total_hak_nasabah' => $totalHakNasabah,
                    'total_margin_bss'  => $totalMargin,
                    'status'            => 'Final',
                    'tanggal_final'     => now(),
                    'difinalisasi_oleh' => auth()->id(),
                ]);

                AuditLog::catat(
                    auth()->user(),
                    'Finalisasi periode',
                    'periode_pengepulan',
                    $periode->id,
                    $before,
                    ['status' => 'Final', 'total_hak_nasabah' => $totalHakNasabah, 'total_margin_bss' => $totalMargin]
                );
            });

            return redirect('/portal/ketua/pengesahan')->with('success', "Periode {$periode->kode_periode} berhasil difinalisasi.");
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Periode pengepulan tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal finalisasi periode', ['id' => $id, 'exception' => $e]);
            return back()->with('error', 'Terjadi kesalahan saat memfinalisasi periode.');
        }
    }
}
