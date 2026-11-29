<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BukuTabungan;
use App\Models\Nasabah;
use App\Models\PengajuanPencairan;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class PencairanController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'nominal'          => ['required', 'numeric', 'min:1000'],
            'metode_pencairan' => ['nullable', 'in:Tunai,Transfer'],
            'tujuan_transfer'  => ['nullable', 'string', 'max:120'],
        ]);

        try {
            $nasabah = Nasabah::where('user_id', auth()->id())->firstOrFail();
            $buku = BukuTabungan::where('nasabah_id', $nasabah->id)->firstOrFail();

            if ((float) $data['nominal'] > (float) $buku->saldo_tersedia) {
                return back()->withErrors(['nominal' => 'Nominal melebihi saldo tersedia.']);
            }

            DB::transaction(function () use ($data, $nasabah, $buku) {
                $pencairan = PengajuanPencairan::create([
                    'no_pengajuan'     => PengajuanPencairan::generateNoPengajuan(),
                    'nasabah_id'       => $nasabah->id,
                    'nominal'          => $data['nominal'],
                    'metode_pencairan' => $data['metode_pencairan'] ?? 'Tunai',
                    'tujuan_transfer'  => $data['tujuan_transfer'] ?? null,
                    'status'           => 'Diajukan',
                    'created_at'       => now(),
                ]);

                $buku->increment('saldo_tertahan_pencairan', $data['nominal']);
                $buku->hitungUlangSaldo();

                AuditLog::catat(
                    auth()->user(),
                    'Ajukan pencairan saldo',
                    'pengajuan_pencairan',
                    $pencairan->id,
                    null,
                    $pencairan->toArray()
                );
            });

            return back()->with('success', 'Pengajuan pencairan berhasil dikirim.');
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data nasabah atau buku tabungan tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal mengajukan pencairan', ['user_id' => auth()->id(), 'exception' => $e]);
            return back()->withInput()->with('error', 'Terjadi kesalahan saat mengajukan pencairan.');
        }
    }

    public function approve(int $id)
    {
        try {
            $pencairan = PengajuanPencairan::findOrFail($id);

            if ($pencairan->status !== 'Diajukan') {
                return back()->with('error', 'Status bukan Diajukan.');
            }

            $pencairan->update([
                'status'          => 'Disetujui',
                'kode_verifikasi' => PengajuanPencairan::generateKodeVerifikasi(),
                'diproses_oleh'   => auth()->id(),
                'disetujui_at'    => now(),
            ]);

            AuditLog::catat(auth()->user(), 'Setujui pencairan saldo', 'pengajuan_pencairan', $pencairan->id);

            return back()->with('success', 'Pencairan disetujui. Kode verifikasi serah terima diterbitkan.');
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data pengajuan pencairan tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal menyetujui pencairan', ['id' => $id, 'exception' => $e]);
            return back()->with('error', 'Terjadi kesalahan saat menyetujui pencairan.');
        }
    }

    public function reject(Request $request, int $id)
    {
        $request->validate(['alasan' => ['required', 'string']]);

        try {
            $pencairan = PengajuanPencairan::findOrFail($id);

            DB::transaction(function () use ($pencairan, $request) {
                $pencairan->update([
                    'status'           => 'Ditolak',
                    'alasan_penolakan' => $request->alasan,
                    'diproses_oleh'    => auth()->id(),
                ]);

                $buku = BukuTabungan::where('nasabah_id', $pencairan->nasabah_id)->first();
                if ($buku) {
                    $buku->decrement('saldo_tertahan_pencairan', $pencairan->nominal);
                    $buku->hitungUlangSaldo();
                }

                AuditLog::catat(
                    auth()->user(),
                    'Tolak pencairan saldo',
                    'pengajuan_pencairan',
                    $pencairan->id,
                    null,
                    null,
                    $request->alasan
                );
            });

            return back()->with('success', 'Pengajuan pencairan ditolak.');
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data pengajuan pencairan tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal menolak pencairan', ['id' => $id, 'exception' => $e]);
            return back()->with('error', 'Terjadi kesalahan saat menolak pengajuan pencairan.');
        }
    }

    public function selesai(Request $request, int $id)
    {
        $request->validate(['kode_verifikasi' => ['required', 'string']]);

        try {
            $pencairan = PengajuanPencairan::findOrFail($id);

            if ($pencairan->kode_verifikasi !== $request->kode_verifikasi) {
                return back()->withErrors(['kode_verifikasi' => 'Kode verifikasi tidak sesuai.']);
            }

            DB::transaction(function () use ($pencairan) {
                $buku = BukuTabungan::where('nasabah_id', $pencairan->nasabah_id)->firstOrFail();

                $buku->decrement('saldo_fix_total', $pencairan->nominal);
                $buku->decrement('saldo_tertahan_pencairan', $pencairan->nominal);
                $buku->hitungUlangSaldo();

                $pencairan->update([
                    'status'     => 'Selesai',
                    'selesai_at' => now(),
                ]);

                AuditLog::catat(
                    auth()->user(),
                    'Selesai serah terima pencairan',
                    'pengajuan_pencairan',
                    $pencairan->id
                );
            });

            return back()->with('success', 'Serah terima pencairan berhasil diselesaikan!');
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data pencairan atau buku tabungan tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal menyelesaikan pencairan', ['id' => $id, 'exception' => $e]);
            return back()->with('error', 'Terjadi kesalahan saat menyelesaikan serah terima pencairan.');
        }
    }
}
