<?php

namespace App\Http\Controllers;

use App\Models\BukuTabungan;
use App\Models\KasBss;
use App\Models\PendaftaranNasabah;
use App\Models\PengajuanPencairan;
use App\Models\PeriodePengepulan;
use App\Models\SandiSampah;
use App\Models\SetoranSampah;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

class PortalController extends Controller
{
    public function dashboard(string $role)
    {
        try {
            $user = auth()->user();
            $data = [];

            switch ($role) {
                case 'nasabah':
                    $nasabahId = $user?->nasabah?->id;
                    $buku = $nasabahId ? BukuTabungan::where('nasabah_id', $nasabahId)->first() : null;
                    $setoranMenunggu = $nasabahId
                        ? SetoranSampah::where('nasabah_id', $nasabahId)->where('status', 'Tercatat')->count()
                        : 0;
                    $pencairanAktif = $nasabahId
                        ? PengajuanPencairan::where('nasabah_id', $nasabahId)->whereIn('status', ['Diajukan', 'Disetujui'])->count()
                        : 0;

                    $data = [
                        'buku'             => $buku,
                        'setoran_menunggu' => $setoranMenunggu,
                        'pencairan_aktif'  => $pencairanAktif,
                    ];
                    break;

                case 'petugas':
                    $data = [
                        'setoran_hari_ini' => SetoranSampah::where('petugas_id', $user->id)
                            ->whereDate('created_at', today())->count(),
                        'total_berat_hari_ini' => SetoranSampah::where('petugas_id', $user->id)
                            ->whereDate('created_at', today())
                            ->where('status', '!=', 'Void')
                            ->sum('berat_kg'),
                        'menunggu_pengepulan' => SetoranSampah::where('petugas_id', $user->id)
                            ->where('status', 'Tercatat')->count(),
                    ];
                    break;

                case 'bendahara':
                    $data = [
                        'pendaftaran_menunggu' => PendaftaranNasabah::where('status_pendaftaran', 'Menunggu Verifikasi')->count(),
                        'periode_berjalan'     => PeriodePengepulan::where('status', 'Berjalan')->first(),
                        'pencairan_menunggu'   => PengajuanPencairan::where('status', 'Diajukan')->count(),
                        'saldo_kas'            => KasBss::hitungSaldo(),
                        'total_dana_tabungan'  => BukuTabungan::sum('saldo_fix_total'),
                    ];
                    break;

                case 'admin':
                    $data = [
                        'pengguna_aktif' => User::where('status_akun', 'Aktif')->count(),
                        'master_sandi'   => SandiSampah::count(),
                        'sandi_aktif'    => SandiSampah::aktif()->count(),
                    ];
                    break;

                case 'ketua':
                    $data = [
                        'menunggu_pengesahan' => PeriodePengepulan::where('status', 'Diajukan')->count(),
                        'setoran_bulan_ini'   => SetoranSampah::whereMonth('created_at', now()->month)
                            ->where('status', '!=', 'Void')->count(),
                        'berat_bulan_ini'     => SetoranSampah::whereMonth('created_at', now()->month)
                            ->where('status', '!=', 'Void')->sum('berat_kg'),
                        'posisi_kas'          => KasBss::hitungSaldo(),
                        'periode_final'       => PeriodePengepulan::where('status', 'Final')->count(),
                    ];
                    break;
            }

            return view('portal.dashboard', array_merge(['role' => $role], $data));
        } catch (Throwable $e) {
            Log::error('Gagal memuat dashboard portal', ['role' => $role, 'exception' => $e]);
            return back()->with('error', 'Gagal memuat ringkasan dashboard.');
        }
    }
}
