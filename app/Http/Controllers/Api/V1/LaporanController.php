<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\DomainException;
use App\Exports\LaporanExport;
use App\Http\Controllers\Controller;
use App\Services\LaporanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    public function __construct(
        private readonly LaporanService $laporanService,
    ) {}

    public function rekap(Request $request): JsonResponse
    {
        $periodeId = $request->filled('periode_id') ? (int) $request->query('periode_id') : null;
        $data = $this->laporanService->rekap($periodeId);

        $message = empty($data['items'])
            ? 'Data laporan belum tersedia.'
            : 'Rekap laporan berhasil diambil.';

        return response()->json([
            'message' => $message,
            'data' => $data,
        ]);
    }

    public function saldoTabungan(Request $request): JsonResponse
    {
        $periodeId = $request->filled('periode_id') ? (int) $request->query('periode_id') : null;
        $rows = $this->laporanService->saldoTabungan($periodeId);

        $message = empty($rows)
            ? 'Data laporan saldo tabungan belum tersedia.'
            : 'Laporan saldo tabungan berhasil diambil.';

        return response()->json([
            'message' => $message,
            'data' => $rows,
        ]);
    }

    public function export(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        if (! in_array($format, ['xlsx', 'pdf'], true)) {
            throw new DomainException('Format ekspor harus xlsx atau pdf.', 'INVALID_EXPORT_FORMAT', 422);
        }

        $type = (string) $request->query('type', 'rekap');
        $periodeId = $request->filled('periode_id') ? (int) $request->query('periode_id') : null;

        if ($type === 'saldo_tabungan') {
            $dataRows = $this->laporanService->saldoTabungan($periodeId);
            if (empty($dataRows)) {
                throw new DomainException('Data laporan belum tersedia untuk diekspor.', 'EMPTY_EXPORT_DATA', 422);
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
                throw new DomainException('Data laporan belum tersedia untuk diekspor.', 'EMPTY_EXPORT_DATA', 422);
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
        } catch (\Throwable $e) {
            throw new DomainException('Gagal mengekspor laporan: '.$e->getMessage(), 'EXPORT_FAILED', 500);
        }
    }
}
