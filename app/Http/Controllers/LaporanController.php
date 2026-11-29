<?php

namespace App\Http\Controllers;

use App\Exports\LaporanExport;
use App\Services\LaporanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class LaporanController extends Controller
{
    public function __construct(
        private readonly LaporanService $laporanService,
    ) {}

    /**
     * UC-08 (FR-25, FR-35): Rekap & Laporan Keuangan BSS (Tabungan Nasabah vs Kas BSS terpisah).
     */
    public function index(Request $request)
    {
        $periodeId = $request->filled('periode_id') ? (int) $request->query('periode_id') : null;

        return response()->json([
            'rekap' => $this->laporanService->rekap($periodeId),
            'saldo_tabungan' => $this->laporanService->saldoTabungan($periodeId),
        ]);
    }

    /**
     * UC-08 (FR-26): Ekspor laporan ke Excel (.xlsx) atau PDF (.pdf).
     */
    public function export(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        if (! in_array($format, ['xlsx', 'pdf'], true)) {
            return back()->with('error', 'Format ekspor harus xlsx atau pdf.');
        }

        $type = (string) $request->query('type', 'rekap');
        $periodeId = $request->filled('periode_id') ? (int) $request->query('periode_id') : null;

        if ($type === 'saldo_tabungan') {
            $dataRows = $this->laporanService->saldoTabungan($periodeId);
            if (empty($dataRows)) {
                return back()->with('error', 'Data laporan saldo tabungan belum tersedia untuk diekspor.');
            }
            $title = 'Laporan Saldo Tabungan Nasabah BSS UINSA';
            $headings = ['No', 'Nama Nasabah', 'Tanggal Transaksi', 'Keterangan', 'Debet', 'Kredit', 'Saldo Berjalan'];
            $rows = array_map(fn (array $r) => [
                $r['no'],
                $r['nama_nasabah'],
                $r['tanggal_transaksi'],
                $r['keterangan'],
                $r['debet'],
                $r['kredit'],
                $r['saldo_berjalan'],
            ], $dataRows);
            $filename = 'laporan-saldo-tabungan';
        } else {
            $rekap = $this->laporanService->rekap($periodeId);
            if (empty($rekap['items'])) {
                return back()->with('error', 'Data rekap laporan belum tersedia untuk diekspor.');
            }
            $title = 'Rekapitulasi Keuangan & Sampah BSS UINSA';
            $headings = ['Kode', 'Jenis', 'Kategori', 'Harga Acuan', 'Tarif Margin', 'Harga Fix', 'Total Berat (kg)', 'Nilai Kotor', 'Hak Nasabah', 'Margin BSS'];
            $rows = array_map(fn (array $r) => [
                $r['kode'],
                $r['jenis'],
                $r['kategori'],
                $r['harga_acuan'],
                $r['tarif_margin'],
                $r['harga_fix'],
                $r['total_berat_kg'],
                $r['nilai_kotor'],
                $r['hak_nasabah'],
                $r['margin_bss'],
            ], $rekap['items']);
            $filename = 'laporan-rekap-bss';
        }

        try {
            if ($format === 'xlsx') {
                return Excel::download(new LaporanExport($headings, $rows), "{$filename}.xlsx");
            }

            $pdf = Pdf::loadView('exports.laporan-pdf', [
                'title' => $title,
                'headings' => $headings,
                'rows' => $rows,
            ]);

            return $pdf->download("{$filename}.pdf");
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal mengekspor laporan: '.$e->getMessage());
        }
    }
}
