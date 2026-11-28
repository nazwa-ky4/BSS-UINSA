<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BukuTabungan;
use App\Models\Nasabah;
use App\Models\PengajuanPencairan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PencairanController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'nominal' => ['required', 'numeric', 'min:1000'],
        ]);

        $nasabah = Nasabah::where('user_id', auth()->id())->firstOrFail();
        $buku = BukuTabungan::where('nasabah_id', $nasabah->id)->firstOrFail();

        if ((float) $data['nominal'] > (float) $buku->saldo_tersedia) {
            return back()->withErrors(['nominal' => 'Nominal melebihi saldo tersedia.']);
        }

        DB::transaction(function () use ($data, $nasabah, $buku) {
            $pencairan = PengajuanPencairan::create([
                'nasabah_id' => $nasabah->id,
                'nominal'    => $data['nominal'],
                'status'     => 'Diajukan',
                'created_at' => now(),
            ]);

            // Tahan saldo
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
    }

    public function approve(int $id)
    {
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
    }

    public function reject(Request $request, int $id)
    {
        $request->validate(['alasan' => ['required', 'string']]);

        $pencairan = PengajuanPencairan::findOrFail($id);

        DB::transaction(function () use ($pencairan, $request) {
            $pencairan->update([
                'status'           => 'Ditolak',
                'alasan_penolakan' => $request->alasan,
                'diproses_oleh'    => auth()->id(),
            ]);

            // Kembalikan saldo tertahan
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
    }

    public function selesai(Request $request, int $id)
    {
        $request->validate(['kode_verifikasi' => ['required', 'string']]);

        $pencairan = PengajuanPencairan::findOrFail($id);

        if ($pencairan->kode_verifikasi !== $request->kode_verifikasi) {
            return back()->withErrors(['kode_verifikasi' => 'Kode verifikasi tidak sesuai.']);
        }

        DB::transaction(function () use ($pencairan) {
            $buku = BukuTabungan::where('nasabah_id', $pencairan->nasabah_id)->firstOrFail();

            // Kurangi saldo_fix_total dan saldo_tertahan_pencairan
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
    }
}
