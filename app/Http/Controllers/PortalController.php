<?php

namespace App\Http\Controllers;

use App\Models\BukuTabungan;
use App\Models\DanaTabunganNasabah;
use App\Models\KasBss;
use App\Models\Pencairan;
use App\Models\Pendaftaran;
use App\Models\Periode;
use App\Models\Sandi;
use App\Models\Setoran;
use App\Models\User;

class PortalController extends Controller
{
    public function dashboard(string $role)
    {
        $user = auth()->user();
        $data = [];

        switch ($role) {
            case 'nasabah':
                $buku = BukuTabungan::where('nasabah_id', $user->id)->first();
                $setoranMenunggu = Setoran::where('nasabah_id', $user->id)
                    ->where('status', 'Tercatat')->count();
                $data = [
                    'buku' => $buku,
                    'setoran_menunggu' => $setoranMenunggu,
                    'pencairan_aktif' => Pencairan::where('nasabah_id', $user->id)
                        ->whereIn('status', ['Diajukan', 'Disetujui'])->count(),
                ];
                break;

            case 'petugas':
                $data = [
                    'setoran_hari_ini' => Setoran::where('petugas_id', $user->id)
                        ->whereDate('created_at', today())->count(),
                    'total_berat_hari_ini' => Setoran::where('petugas_id', $user->id)
                        ->whereDate('created_at', today())->aktif()->sum('berat'),
                    'menunggu_pengepulan' => Setoran::where('petugas_id', $user->id)
                        ->where('status', 'Tercatat')->count(),
                ];
                break;

            case 'bendahara':
                $data = [
                    'pendaftaran_menunggu' => Pendaftaran::where('status', 'Menunggu Verifikasi')->count(),
                    'periode_berjalan' => Periode::where('status', 'Berjalan')->first(),
                    'pencairan_menunggu' => Pencairan::where('status', 'Diajukan')->count(),
                    'saldo_kas' => KasBss::hitungSaldo(),
                    'total_dana_tabungan' => DanaTabunganNasabah::first()?->total_dana ?? 0,
                ];
                break;

            case 'admin':
                $data = [
                    'pengguna_aktif' => User::where('status_akun', 'Aktif')->count(),
                    'master_sandi' => Sandi::count(),
                    'sandi_aktif' => Sandi::aktif()->count(),
                ];
                break;

            case 'ketua':
                $data = [
                    'menunggu_pengesahan' => Periode::where('status', 'Diajukan')->count(),
                    'setoran_bulan_ini' => Setoran::whereMonth('created_at', now()->month)->aktif()->count(),
                    'berat_bulan_ini' => Setoran::whereMonth('created_at', now()->month)->aktif()->sum('berat'),
                    'posisi_kas' => KasBss::hitungSaldo(),
                    'periode_final' => Periode::where('status', 'Final')->count(),
                ];
                break;
        }

        return view('portal.dashboard', array_merge(['role' => $role], $data));
    }
}
