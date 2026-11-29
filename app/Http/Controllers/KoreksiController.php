<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Services\KoreksiTabunganService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class KoreksiController extends Controller
{
    public function __construct(
        private readonly KoreksiTabunganService $koreksiTabunganService,
    ) {}

    public function store(Request $request)
    {
        $data = $request->validate([
            'nasabah_id' => ['required', 'exists:nasabah,id'],
            'setoran_asal_id' => ['nullable', 'exists:setoran_sampah,id'],
            'periode_asal_id' => ['nullable', 'exists:periode_pengepulan,id'],
            'jenis_koreksi' => ['required', 'in:Tambah,Kurang,Penyesuaian Final'],
            'nominal_selisih' => ['required', 'numeric'],
            'alasan' => ['required', 'string', 'min:5'],
            'bukti_pendukung' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        try {
            $this->koreksiTabunganService->store(
                $data,
                $request->file('bukti_pendukung'),
                $request->user()
            );

            return back()->with('success', 'Koreksi buku tabungan berhasil disimpan, Dana Tabungan Nasabah & Audit Log diperbarui.');
        } catch (DomainException $e) {
            return back()->withErrors(['koreksi' => $e->getMessage()])->withInput();
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data nasabah, setoran, atau periode tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal menyimpan koreksi buku tabungan', ['exception' => $e]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat menyimpan koreksi tabungan.');
        }
    }
}
