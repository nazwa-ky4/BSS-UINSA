<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Nasabah;
use App\Models\PeriodePengepulan;
use App\Models\PeriodeTarifSandi;
use App\Models\SandiSampah;
use App\Models\SetoranSampah;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SetoranController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'nasabah_id'       => ['required', 'exists:nasabah,id'],
            'items'            => ['required', 'array', 'min:1'],
            'items.*.sandi_id' => ['required', 'exists:sandi_sampah,id'],
            'items.*.berat_kg' => ['required', 'numeric', 'gt:0', 'regex:/^\d+(\.\d{1,3})?$/'],
        ]);

        try {
            $nasabah = Nasabah::with('user')->findOrFail($data['nasabah_id']);
            if (! $nasabah->user || $nasabah->user->status_akun !== 'Aktif') {
                return back()->withErrors(['nasabah_id' => 'Nasabah tidak aktif.']);
            }

            $periode = PeriodePengepulan::where('status', 'Berjalan')->first();
            if (! $periode) {
                $periode = PeriodePengepulan::create([
                    'kode_periode'   => 'PG-' . date('Y-m-') . (PeriodePengepulan::count() + 1),
                    'tanggal_mulai'  => now(),
                    'total_berat_kg' => 0,
                    'status'         => 'Berjalan',
                    'created_at'     => now(),
                ]);
            }

            DB::transaction(function () use ($data, $nasabah, $periode) {
                foreach ($data['items'] as $item) {
                    $sandi = SandiSampah::findOrFail($item['sandi_id']);
                    $berat = round((float) $item['berat_kg'], 3);
                    $hargaSnapshot = $sandi->harga_acuan;
                    $estimasi = round($berat * $hargaSnapshot, 2);

                    $setoran = SetoranSampah::create([
                        'kode_nota'            => SetoranSampah::generateKodeNota(),
                        'nasabah_id'           => $nasabah->id,
                        'petugas_id'           => auth()->id(),
                        'sandi_id'             => $sandi->id,
                        'periode_id'           => $periode->id,
                        'tanggal_setor'        => now(),
                        'berat_kg'             => $berat,
                        'harga_acuan_snapshot' => $hargaSnapshot,
                        'estimasi_nilai'       => $estimasi,
                        'status'               => 'Tercatat',
                        'created_at'           => now(),
                    ]);

                    $periode->increment('total_berat_kg', $berat);
                    $periode->refresh();

                    $pts = PeriodeTarifSandi::firstOrCreate(
                        ['periode_id' => $periode->id, 'sandi_id' => $sandi->id],
                        ['harga_acuan_periode' => $hargaSnapshot, 'total_berat_sandi_kg' => 0]
                    );
                    $pts->increment('total_berat_sandi_kg', $berat);

                    if ($periode->total_berat_kg >= 1000 && $periode->status === 'Berjalan') {
                        $periode->update([
                            'status'            => 'Terbentuk',
                            'tanggal_terbentuk' => now(),
                        ]);

                        SetoranSampah::where('periode_id', $periode->id)
                            ->where('status', 'Tercatat')
                            ->update(['status' => 'Terkunci']);
                    }

                    AuditLog::catat(
                        auth()->user(),
                        'Catat setoran sampah',
                        'setoran_sampah',
                        $setoran->id,
                        null,
                        $setoran->toArray()
                    );
                }
            });

            return back()->with('success', 'Setoran berhasil dicatat.');
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data nasabah atau sandi sampah tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal mencatat setoran sampah', ['exception' => $e]);
            return back()->withInput()->with('error', 'Terjadi kesalahan saat mencatat setoran.');
        }
    }

    public function void(Request $request, int $id)
    {
        $request->validate(['alasan' => ['required', 'string', 'min:5']]);

        try {
            $setoran = SetoranSampah::findOrFail($id);

            if ($setoran->petugas_id !== auth()->id()) {
                abort(403, 'Hanya petugas pencatat yang dapat membatalkan setoran ini.');
            }

            if ($setoran->status !== 'Tercatat') {
                return back()->withErrors(['void' => 'Setoran sudah terkunci dan tidak dapat di-void.']);
            }

            DB::transaction(function () use ($setoran, $request) {
                $before = $setoran->toArray();

                $setoran->update([
                    'status'      => 'Void',
                    'alasan_void' => $request->alasan,
                    'void_at'     => now(),
                ]);

                if ($setoran->periode_id) {
                    $setoran->periode->decrement('total_berat_kg', $setoran->berat_kg);
                }

                AuditLog::catat(
                    auth()->user(),
                    'Void setoran sampah',
                    'setoran_sampah',
                    $setoran->id,
                    $before,
                    $setoran->fresh()->toArray(),
                    $request->alasan
                );
            });

            return back()->with('success', 'Setoran berhasil di-void.');
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data setoran tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal melakukan void setoran', ['id' => $id, 'exception' => $e]);
            return back()->with('error', 'Terjadi kesalahan saat membatalkan setoran.');
        }
    }
}
