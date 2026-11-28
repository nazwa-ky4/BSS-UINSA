<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->search, fn($q, $s) => $q->where('aktivitas', 'like', "%$s%")
                ->orWhere('objek_id', 'like', "%$s%"))
            ->latest()
            ->paginate(30);

        return view('portal.audit', compact('logs'));
    }
}
