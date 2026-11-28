<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BukuTabungan;
use App\Models\KasBss;
use App\Models\Periode;
use App\Models\PeriodeTarifSandi;
use App\Models\RiwayatDanaTabungan;
use App\Models\Setoran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PeriodeController extends Controller
{
    /** Daftar periode */
    public function index()
    {
        $periodes = Periode::with('pengesah')->latest()->paginate(15);
        $periodeBerjalan = Periode::where('status', 'Berjalan')->first();
        return view('portal.periode', compact('periodes', 'periodeBerjalan'));
    }

    /** Detail periode + tarif sandis */
    public function show(int $id)
    {
        $periode = Periode::with(['tarifSandis.sandi', 'setorans.nasabah', 'setorans.sandi'])->findOrFail($id);
        return view('portal.periode-detail', compact('periode'));
    }

    /** Input nota penjualan (Bendahara) */
    public function inputNota(Request $request, int $id)
    {
        $data = $request->validate([
            'total_nota'    => ['required', 'numeric', 'min:0'],
            'bukti_nota'    => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'total_selisih' => ['nullable', 'numeric'],
        ]);

        $periode = Periode::findOrFail($id);

        if ($periode->isFinal()) {
            return back()->with('error', 'Periode sudah Final, tidak dapat diubah.');
        }

        $buktiBayarPath = null;
        if ($request->hasFile('bukti_nota')) {
            $buktiBayarPath = $request->file('bukti_nota')->store('bukti-nota', 'public');
        }

        $periode->update([
            'total_nota'     => $data['total_nota'],
            'total_selisih'  => $data['total_selisih'] ?? null,
            'bukti_nota'     => $buktiBayarPath ?? $periode->bukti_nota,
            'status'         => 'Diajukan',
        ]);

        return back()->with('success', 'Data nota berhasil disimpan.');
    }

    /** Update tarif margin per sandi (Ketua BSS) */
    public function updateTarif(Request $request, int $id)
    {
        $request->validate([
            'tarifs'              => ['required', 'array'],
            'tarifs.*.tarif_id'   => ['required', 'exists:periode_tarif_sandis,id'],
            'tarifs.*.nilai'      => ['required', 'numeric', 'min:0'],
        ]);

        $periode = Periode::findOrFail($id);

        if ($periode->isFinal()) {
            return back()->with('error', 'Periode sudah Final, tarif tidak dapat diubah.');
        }

        foreach ($request->tarifs as $item) {
            $tarif = PeriodeTarifSandi::findOrFail($item['tarif_id']);

            if ($tarif->periode_id !== $periode->id) {
                abort(403);
            }

            // Validasi tarif tidak melebihi harga acuan
            if ((float) $item['nilai'] > (float) $tarif->harga_acuan_periode) {
                return back()->withErrors([
                    "tarifs.{$tarif->sandi->kode}" => "Tarif margin tidak boleh melebihi harga acuan ({$tarif->harga_acuan_periode})."
                ]);
            }

            $tarif->update(['tarif_margin_per_kg' => $item['nilai']]);
            $tarif->hitungHargaFix();
        }

        return back()->with('success', 'Tarif margin berhasil disimpan.');
    }

    /** Finalisasi periode (Ketua BSS) */
    public function finalisasi(int $id)
    {
        $periode = Periode::with(['tarifSandis.sandi', 'setorans.nasabah'])->findOrFail($id);

        if ($periode->isFinal()) {
            return back()->with('error', 'Periode sudah Final.');
        }

        if (! $periode->semuaTarifValid()) {
            return back()->with('error', 'Semua tarif margin harus diisi, tidak boleh negatif, dan tidak boleh melebihi harga acuan.');
        }

        DB::transaction(function () use ($periode) {
            // Kelompokkan tarif per sandi
            $tarifMap = $periode->tarifSandis->keyBy('sandi_id');

            // Hitung nilai_fix setiap setoran dan update Saldo Fix nasabah
            $totalMargine = 0;
            $totalSaldoNasabah = 0;

            foreach ($periode->setorans->where('status', 'Terkunci') as $setoran) {
                $tarif = $tarifMap->get($setoran->sandi_id);
                if (! $tarif) {
                    continue;
                }

                $hargaFix = (float) $tarif->harga_fix;
                $nilaifix = round($setoran->berat * $hargaFix, 2);
                $margin = round($setoran->berat * (float) $tarif->tarif_margin_per_kg, 2);

                $setoran->update([
                    'nilai_fix' => $nilaifix,
                    'status'    => 'Sudah Dikepulkan',
                ]);

                // Update Saldo Fix nasabah
                $buku = BukuTabungan::firstOrCreate(
                    ['nasabah_id' => $setoran->nasabah_id],
                    ['saldo_fix' => 0, 'saldo_tertahan' => 0]
                );
                $buku->increment('saldo_fix', $nilaifix);

                $totalMargine += $margin;
                $totalSaldoNasabah += $nilaifix;

                // Riwayat dana tabungan per nasabah
                \App\Models\RiwayatDanaTabungan::create([
                    'jenis'      => 'Kredit',
                    'nominal'    => $nilaifix,
                    'keterangan' => "Finalisasi periode {$periode->nama}",
                    'referensi'  => (string) $periode->id,
                    'nasabah_id' => $setoran->nasabah_id,
                ]);
            }

            // Catat total margin ke Kas BSS
            if ($totalMargine > 0) {
                KasBss::create([
                    'referensi'   => "MRG-{$periode->id}",
                    'tanggal'     => now()->toDateString(),
                    'jenis'       => 'Pemasukan',
                    'kategori_kas'=> 'Margin Periode',
                    'keterangan'  => "Margin periode {$periode->nama}",
                    'nominal'     => $totalMargine,
                    'status'      => 'Terkunci',
                    'otomatis'    => true,
                    'dibuat_oleh' => auth()->id(),
                ]);
            }

            // Update total Dana Tabungan Nasabah
            $dtn = \App\Models\DanaTabunganNasabah::firstOrCreate(['id' => 1], ['total_dana' => 0]);
            $dtn->increment('total_dana', $totalSaldoNasabah);

            $periode->update([
                'status'       => 'Final',
                'tanggal_final'=> now(),
                'pengesah_id'  => auth()->id(),
            ]);

            AuditLog::catat(
                auth()->user(),
                'Finalisasi periode',
                'Periode',
                $periode->id,
                ['status' => $periode->getOriginal('status')],
                ['status' => 'Final']
            );
        });

        return redirect("/portal/ketua/pengesahan")->with('success', "Periode {$periode->nama} berhasil difinalisasi.");
    }
}
