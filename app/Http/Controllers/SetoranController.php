<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Services\SetoranService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class SetoranController extends Controller
{
    public function __construct(
        private readonly SetoranService $setoranService,
    ) {}

    public function store(Request $request)
    {
        $data = $request->validate([
            'nasabah_id' => ['required', 'exists:nasabah,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sandi_id' => ['required', 'exists:sandi_sampah,id'],
            'items.*.berat_kg' => ['required', 'numeric', 'gt:0', 'regex:/^\d+(\.\d{1,3})?$/'],
        ]);

        try {
            $this->setoranService->recordBatch(
                (int) $data['nasabah_id'],
                $data['items'],
                $request->user()
            );

            return back()->with('success', 'Setoran berhasil dicatat.');
        } catch (DomainException $e) {
            return back()->withErrors(['setoran' => $e->getMessage()])->withInput();
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data nasabah atau sandi sampah tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal mencatat setoran sampah', ['exception' => $e]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat mencatat setoran.');
        }
    }

    public function void(Request $request, int $id)
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'min:5']]);

        try {
            $this->setoranService->void($id, $data['alasan'], $request->user());

            return back()->with('success', 'Setoran berhasil di-void.');
        } catch (DomainException $e) {
            if ($e->status() === 403) {
                abort(403, $e->getMessage());
            }

            return back()->withErrors(['void' => $e->getMessage()]);
        } catch (ModelNotFoundException $e) {
            return back()->with('error', 'Data setoran tidak ditemukan.');
        } catch (Throwable $e) {
            Log::error('Gagal melakukan void setoran', ['id' => $id, 'exception' => $e]);

            return back()->with('error', 'Terjadi kesalahan saat membatalkan setoran.');
        }
    }
}
