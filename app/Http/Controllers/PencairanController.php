<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Services\PencairanService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PencairanController extends Controller
{
    public function __construct(
        private readonly PencairanService $pencairanService,
    ) {}

    public function store(Request $request)
    {
        $data = $request->validate([
            'nominal' => ['required', 'numeric', 'min:1000'],
            'metode_pencairan' => ['nullable', 'in:Tunai,Transfer'],
            'tujuan_transfer' => ['nullable', 'string', 'max:120'],
        ]);

        try {
            $this->pencairanService->ajukan(
                $request->user(),
                (string) $data['nominal'],
                $data['metode_pencairan'] ?? 'Tunai',
                $data['tujuan_transfer'] ?? null
            );

            return back()->with('success', 'Pengajuan pencairan berhasil dikirim.');
        } catch (DomainException $e) {
            return back()->withErrors(['nominal' => $e->getMessage()])->withInput();
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data nasabah atau buku tabungan tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal mengajukan pencairan', ['user_id' => $request->user()?->id, 'exception' => $e]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat mengajukan pencairan.');
        }
    }

    public function approve(Request $request, int $id)
    {
        try {
            $this->pencairanService->approve($id, $request->user());

            return back()->with('success', 'Pencairan disetujui. Kode verifikasi serah terima diterbitkan.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data pengajuan pencairan tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal menyetujui pencairan', ['id' => $id, 'exception' => $e]);

            return back()->with('error', 'Terjadi kesalahan saat menyetujui pencairan.');
        }
    }

    public function reject(Request $request, int $id)
    {
        $data = $request->validate(['alasan' => ['required', 'string']]);

        try {
            $this->pencairanService->reject($id, $data['alasan'], $request->user());

            return back()->with('success', 'Pengajuan pencairan ditolak.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data pengajuan pencairan tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal menolak pencairan', ['id' => $id, 'exception' => $e]);

            return back()->with('error', 'Terjadi kesalahan saat menolak pengajuan pencairan.');
        }
    }

    /**
     * FR-18: Cek kode verifikasi serah terima sebelum konfirmasi penyerahan uang.
     */
    public function cekKode(Request $request)
    {
        $data = $request->validate([
            'kode_verifikasi' => ['required', 'string'],
        ]);

        try {
            $pencairan = $this->pencairanService->lookupByKode($data['kode_verifikasi']);

            return response()->json([
                'id' => $pencairan->id,
                'no_pengajuan' => $pencairan->no_pengajuan,
                'nasabah' => $pencairan->nasabah?->user?->nama_lengkap,
                'no_rekening' => $pencairan->nasabah?->no_rekening,
                'nominal' => $pencairan->nominal,
                'status' => $pencairan->status,
            ]);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status());
        } catch (Throwable $e) {
            Log::error('Gagal memeriksa kode verifikasi pencairan', ['exception' => $e]);

            return response()->json(['message' => 'Terjadi kesalahan saat memverifikasi kode.'], 500);
        }
    }

    public function selesai(Request $request, int $id)
    {
        $data = $request->validate(['kode_verifikasi' => ['required', 'string']]);

        try {
            $this->pencairanService->confirmSerahTerima($id, $data['kode_verifikasi'], $request->user());

            return back()->with('success', 'Serah terima pencairan berhasil diselesaikan!');
        } catch (DomainException $e) {
            return back()->withErrors(['kode_verifikasi' => $e->getMessage()]);
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data pencairan atau buku tabungan tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal menyelesaikan pencairan', ['id' => $id, 'exception' => $e]);

            return back()->with('error', 'Terjadi kesalahan saat menyelesaikan serah terima pencairan.');
        }
    }
}
