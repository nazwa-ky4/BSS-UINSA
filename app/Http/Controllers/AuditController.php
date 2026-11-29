<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        try {
            $logs = AuditLog::with('user')
                ->when($request->search, function ($q, $s) {
                    $q->where('aksi', 'like', "%{$s}%")
                        ->orWhere('nama_tabel', 'like', "%{$s}%")
                        ->orWhere('record_id', 'like', "%{$s}%")
                        ->orWhere('alasan', 'like', "%{$s}%");
                })
                ->orderByDesc('created_at')
                ->paginate(30);

            return view('portal.audit', compact('logs'));
        } catch (Throwable $e) {
            Log::error('Gagal memuat audit log', ['exception' => $e]);
            return back()->with('error', 'Gagal memuat data log aktivitas.');
        }
    }
}
