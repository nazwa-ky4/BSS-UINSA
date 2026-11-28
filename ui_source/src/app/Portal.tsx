import { FormEvent, Fragment, useMemo, useState } from "react";
import {
  AlertCircle,
  ArrowLeft,
  ArrowRight,
  Bell,
  Check,
  CheckCircle2,
  ChevronDown,
  ChevronRight,
  Copy,
  Download,
  FileSpreadsheet,
  Filter,
  HandCoins,
  KeyRound,
  LogOut,
  Menu,
  MoreHorizontal,
  Pencil,
  Trash2,
  Plus,
  Search,
  UploadCloud,
  UserRound,
  X,
} from "lucide-react";
import { Link, NavLink, Navigate, useNavigate, useParams } from "react-router";
import { Brand } from "./Public";
import {
  reportData,
  reportPeriods,
  pageConfigs,
  roles,
  type PageConfig,
  type RoleKey,
} from "./data";

const roleStats: Record<RoleKey, [string, string, string][]> = {
  nasabah: [
    ["Saldo Rupiah Fix", "Rp 125.000", "Nilai yang sudah pasti"],
    ["Saldo Ditahan", "Rp 25.000", "Pengajuan belum dibayar"],
    ["Saldo Tersedia", "Rp 100.000", "Saldo Fix dikurangi saldo ditahan"],
    ["SAMPAH MENUNGGU SETORAN", "42,50 kg", "Estimasi Rupiah: Rp48.500,-"],
  ],
  petugas: [
    ["Setoran Hari Ini", "8", "Transaksi berhasil dicatat"],
    ["Total Berat", "24,80 kg", "Akumulasi hari ini"],
    ["Menunggu Pengepulan", "18", "Setoran belum terkunci"],
    ["Perlu Diperiksa", "2", "Data membutuhkan perhatian"],
  ],
  bendahara: [
    ["Pendaftaran", "12", "Menunggu verifikasi"],
    ["Periode Berjalan", "1", "Draf Juni II 2025"],
    ["Pencairan", "5", "Perlu ditindaklanjuti"],
    ["Saldo Kas BSS", "Rp 3.385.000", "Posisi kas tercatat"],
  ],
  admin: [
    ["Pengguna Aktif", "248", "Seluruh peran"],
    ["Master Sandi", "55", "52 aktif, 3 nonaktif"],
    ["Anomali Impor", "7", "Perlu ditinjau"],
    ["Aktivitas Hari Ini", "24", "Perubahan tercatat"],
  ],
  ketua: [
    ["Menunggu Pengesahan", "1", "Juni I 2025"],
    ["Setoran Bulan Ini", "50", "129,20 kg tercatat"],
    ["Posisi Kas", "Rp 3.385.000", "Data terakhir tercatat"],
    ["Periode Final", "10", "Tahun berjalan"],
  ],
};

const taskText: Record<RoleKey, [string, string, string][]> = {
  nasabah: [
    ["Setoran kardus tercatat", "2,50 kg • Estimasi Rp 2.500", "Menunggu"],
    ["Periode Mei II disahkan", "Nilai pasti masuk ke Saldo Fix", "Final"],
    ["Pencairan PC-0042", "Rp 25.000 melalui transfer", "Dibayar"],
  ],
  petugas: [
    ["ST-240601 • Alya Rahma", "Kardus 2,50 kg", "Menunggu"],
    ["ST-240600 • M. Iqbal", "Campuran 5,20 kg", "Menunggu"],
    ["ST-240598 • Siti Aminah", "Botol PET 1,80 kg", "Terkunci"],
  ],
  bendahara: [
    ["Verifikasi Rizka Amalia", "Bukti pembayaran telah diunggah", "Periksa"],
    ["Pencairan PC-0051", "Alya Rahma • Rp 50.000", "Diajukan"],
    ["Periode Juni I 2025", "Menunggu keputusan Ketua", "Diajukan"],
  ],
  admin: [
    ["Impor arsip 2020", "7 baris ditandai anomali", "Periksa"],
    ["Pengguna USR-0182", "Akun diaktifkan oleh Admin", "Selesai"],
    ["Parameter kapasitas", "Diperbarui 2 jam lalu", "Tercatat"],
  ],
  ketua: [
    ["Periode Juni I 2025", "Nota Rp 1.850.000 • Selisih 0,80 kg", "Tinjau"],
    ["Laporan Mei 2025", "Rekap bulanan telah Final", "Tersedia"],
    ["Posisi kas BSS", "Terakhir diperbarui hari ini", "Tercatat"],
  ],
};

function StatusBadge({ value }: { value: string }) {
  const lower = value.toLowerCase();
  const tone =
    lower.includes("final") ||
    lower.includes("aktif") ||
    lower.includes("dibayar") ||
    lower.includes("selesai")
      ? "success"
      : lower.includes("void") || lower.includes("ditolak")
        ? "danger"
        : lower.includes("menunggu") || lower.includes("diajukan") || lower.includes("periksa")
          ? "warning"
          : "info";
  return <span className={`portal-badge ${tone}`}>{value}</span>;
}

const digitsOnly = (t: string) => t.replace(/\D/g, "");

function CrudModal({
  crud,
  mode,
  row,
  rows,
  onClose,
  onSubmit,
  onDelete,
}: {
  crud: NonNullable<PageConfig["crud"]>;
  mode: "add" | "edit" | "delete";
  row?: string[];
  rows: string[][];
  onClose: () => void;
  onSubmit: (values: Record<string, string>) => void;
  onDelete: () => void;
}) {
  const initial = row ? crud.toValues(row) : {};
  const [done, setDone] = useState(false);
  const [error, setError] = useState("");
  const [reason, setReason] = useState("");
  const soft = row ? crud.softDelete?.(row) : null;
  const blocked = row ? crud.blockDelete?.(row) : null;
  const fields = crud.fields.filter((f) => mode === "add" || !f.createOnly);
  const message =
    mode === "delete"
      ? soft
        ? `Data ${crud.noun} berhasil di${soft.label.toLowerCase()}.`
        : `Data ${crud.noun} berhasil dihapus.`
      : mode === "add"
        ? `Data ${crud.noun} berhasil ditambahkan.`
        : `Data ${crud.noun} berhasil diperbarui.`;
  const reasonField = (
    <label>
      Alasan koreksi
      <textarea
        required
        value={reason}
        onChange={(event) => setReason(event.target.value)}
        placeholder="Wajib diisi dan dicatat pada audit log"
      />
    </label>
  );
  return (
    <div className="portal-modal-backdrop" onMouseDown={onClose}>
      <section className="portal-modal" onMouseDown={(event) => event.stopPropagation()}>
        <button className="portal-modal-close" onClick={onClose}>
          <X size={18} />
        </button>
        {done ? (
          <div className="action-complete">
            <span>
              <CheckCircle2 size={27} />
            </span>
            <h2>{message}</h2>
            <button className="button button-primary button-wide" onClick={onClose}>
              Selesai
            </button>
          </div>
        ) : mode === "delete" ? (
          <div className="modal-form">
            <p className="eyebrow">
              {soft ? soft.label : "Hapus"} {crud.noun}
            </p>
            <h2>{row?.slice(0, 2).join(" — ")}</h2>
            <div className="inline-notice compact">
              <AlertCircle size={17} />
              {blocked ??
                soft?.note ??
                crud.deleteNote ??
                `Data ${crud.noun} ini akan dihapus. Lanjutkan?`}
            </div>
            {!blocked && crud.reasonRequired && reasonField}
            <div className="form-actions">
              <button className="button button-secondary" type="button" onClick={onClose}>
                {blocked ? "Tutup" : "Batal"}
              </button>
              {!blocked && (
                <button
                  className="button button-primary"
                  type="button"
                  disabled={crud.reasonRequired && !reason.trim()}
                  onClick={() => {
                    onDelete();
                    setDone(true);
                  }}
                >
                  {soft ? soft.label : "Hapus"}
                </button>
              )}
            </div>
          </div>
        ) : (
          <form
            className="modal-form"
            onSubmit={(event) => {
              event.preventDefault();
              const form = new FormData(event.currentTarget);
              const values: Record<string, string> = {};
              fields.forEach((f) => (values[f.key] = String(form.get(f.key) ?? "")));
              const problem = crud.validate?.(values, rows, row) ?? null;
              if (problem) {
                setError(problem);
                return;
              }
              onSubmit(values);
              setDone(true);
            }}
          >
            <p className="eyebrow">{mode === "add" ? "Tambah Data" : "Ubah Data"}</p>
            <h2>{mode === "add" ? crud.addLabel : `Ubah ${crud.noun}`}</h2>
            {fields.map((f) => (
              <label key={f.key}>
                {f.label}
                {f.type === "select" ? (
                  <select name={f.key} required defaultValue={initial[f.key] ?? f.options?.[0]}>
                    {f.options?.map((o) => (
                      <option key={o}>{o}</option>
                    ))}
                  </select>
                ) : (
                  <input
                    name={f.key}
                    required={!f.optional}
                    type={f.type ?? "text"}
                    min={f.type === "number" ? 1 : undefined}
                    defaultValue={initial[f.key] ?? ""}
                    placeholder={f.placeholder}
                  />
                )}
              </label>
            ))}
            {crud.reasonRequired && reasonField}
            {error && <small className="field-error-text">{error}</small>}
            <button className="button button-primary button-wide" type="submit">
              Simpan
            </button>
          </form>
        )}
      </section>
    </div>
  );
}

function ReportTable() {
  const [period, setPeriod] = useState(reportPeriods[0]);
  const [failed, setFailed] = useState(false);
  const rows = reportData[period] || [];
  const columns = ["Jenis", "Kategori", "Kode", "Harga"];
  function exportCsv() {
    try {
      const csv = [columns, ...rows].map((r) => r.map((c) => `"${c}"`).join(",")).join("\n");
      const url = URL.createObjectURL(new Blob([csv], { type: "text/csv" }));
      const link = document.createElement("a");
      link.href = url;
      link.download = `laporan-bss-${period.replace(/\s+/g, "-").toLowerCase()}.csv`;
      link.click();
      URL.revokeObjectURL(url);
      setFailed(false);
    } catch {
      setFailed(true);
    }
  }
  return (
    <section className="portal-card table-card">
      <div className="table-toolbar">
        <label className="category-filter">
          <Filter size={15} />
          <select value={period} onChange={(event) => setPeriod(event.target.value)}>
            {reportPeriods.map((value) => (
              <option key={value}>{value}</option>
            ))}
          </select>
        </label>
        <div className="table-filter-group">
          <button className="button button-primary" style={{ minHeight: 40 }} onClick={exportCsv}>
            <Download size={16} /> Ekspor Laporan
          </button>
        </div>
      </div>
      {failed && (
        <div className="inline-notice compact">
          <AlertCircle size={17} /> Ekspor laporan gagal. Laporan tidak berhasil dibuat.
        </div>
      )}
      <div className="table-scroll">
        <table className="portal-table">
          <thead>
            <tr>
              {columns.map((column) => (
                <th key={column}>{column}</th>
              ))}
            </tr>
          </thead>
          <tbody>
            {rows.map((row) => (
              <tr key={row[2]}>
                {row.map((cell, index) => (
                  <td key={index}>{cell}</td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      {rows.length === 0 && (
        <div className="empty-state">Data laporan untuk periode {period} belum tersedia.</div>
      )}
    </section>
  );
}

function DataTable({ config }: { config: PageConfig }) {
  const [query, setQuery] = useState("");
  const [waitingOnly, setWaitingOnly] = useState(false);
  const [category, setCategory] = useState("Semua");
  const [selectedRow, setSelectedRow] = useState<string[] | null>(null);
  const [mutasiFilter, setMutasiFilter] = useState<"semua" | "kredit" | "debit">("semua");
  const [exportedToast, setExportedToast] = useState(false);
  const [payoutStage, setPayoutStage] = useState<"review" | "approved" | "paid" | "complete">(
    "review",
  );
  const [verificationCode, setVerificationCode] = useState("");
  const [codeError, setCodeError] = useState("");
  const [statusOverride, setStatusOverride] = useState<Record<string, string>>({});
  const [data, setData] = useState<string[][]>(config.rows || []);
  const [crudModal, setCrudModal] = useState<{
    mode: "add" | "edit" | "delete";
    row?: string[];
  } | null>(null);
  const crud = config.crud;
  const [rejectRow, setRejectRow] = useState<string[] | null>(null);
  const [rejectReason, setRejectReason] = useState("");
  const [voidRow, setVoidRow] = useState<string[] | null>(null);
  const [resetRow, setResetRow] = useState<string[] | null>(null);
  const [approval, setApproval] = useState<{
    mode: "Setujui" | "Tolak" | "Edit";
    row: string[];
  } | null>(null);
  const [approvalStep, setApprovalStep] = useState<1 | 2>(1);
  const [approvalDone, setApprovalDone] = useState(false);
  const [approvalInput, setApprovalInput] = useState("");
  const categoryIndex = config.columns?.findIndex((column) => column === "Kategori") ?? -1;
  const categories =
    categoryIndex >= 0 ? Array.from(new Set(data.map((row) => row[categoryIndex]))) : [];
  const rows = useMemo(
    () =>
      data.filter(
        (row) =>
          row.some((cell) => cell.toLowerCase().includes(query.toLowerCase())) &&
          (!waitingOnly ||
            row.some(
              (cell) =>
                cell.toLowerCase().includes("menunggu") || cell.toLowerCase().includes("diajukan"),
            )) &&
          (category === "Semua" || (categoryIndex >= 0 && row[categoryIndex] === category)),
      ),
    [category, categoryIndex, data, query, waitingOnly],
  );

  const isAccountTable = config.columns?.includes("No. Rekening");
  const isDepositTable =
    config.columns?.includes("ID Setoran") && config.columns?.includes("Kategori");
  const isPriceTable =
    config.columns?.includes("Harga Saat Ini") && config.columns?.includes("Berlaku Sejak");
  const canViewPriceHistory = !config.title.includes("Daftar Sandi");
  const isPayoutTable = config.columns?.includes("No. Pengajuan");
  const isRegistrationTable =
    config.columns?.includes("Pembayaran") && config.columns?.includes("Tindakan");
  const isApprovalTable =
    config.columns?.includes("Total Nota") && config.columns?.includes("Tindakan");
  const isPeriodTable =
    config.columns?.includes("Rentang Tanggal") && config.columns?.includes("Total Berat");

  const customerMutations = useMemo(() => {
    if (!selectedRow || !isAccountTable) return [];
    const noRek = selectedRow[0] || "";

    if (noRek.includes("0182")) {
      return [
        {
          id: "ST-240601",
          tanggal: "12 Jun 2025, 09:40 WIB",
          keterangan: "Setoran Sampah - Kardus & Botol PET (2,50 kg)",
          jenis: "kredit" as const,
          nominal: "Rp 25.000",
          nominalNum: 25000,
          saldoBerjalan: "Rp 125.000",
          status: "Selesai",
          catatan: "Petugas: Fikri Ramadhan • Sandi A01, B03",
        },
        {
          id: "PC-0051",
          tanggal: "10 Jun 2025, 14:15 WIB",
          keterangan: "Pencairan Saldo via Transfer Bank Jatim",
          jenis: "debit" as const,
          nominal: "Rp 50.000",
          nominalNum: 50000,
          saldoBerjalan: "Rp 100.000",
          status: "Selesai",
          catatan: "Rek. 0142981290 a.n. Alya Rahma",
        },
        {
          id: "ST-240571",
          tanggal: "04 Jun 2025, 10:10 WIB",
          keterangan: "Setoran Sampah - Kertas HVS (3,20 kg)",
          jenis: "kredit" as const,
          nominal: "Rp 35.000",
          nominalNum: 35000,
          saldoBerjalan: "Rp 150.000",
          status: "Selesai",
          catatan: "Petugas: Fikri Ramadhan • Sandi A04",
        },
        {
          id: "ST-240512",
          tanggal: "28 Mei 2025, 11:30 WIB",
          keterangan: "Setoran Sampah - Botol PET Bersih (4,00 kg)",
          jenis: "kredit" as const,
          nominal: "Rp 40.000",
          nominalNum: 40000,
          saldoBerjalan: "Rp 115.000",
          status: "Selesai",
          catatan: "Petugas: Siti Aminah • Sandi B03",
        },
        {
          id: "ST-240480",
          tanggal: "15 Mei 2025, 08:30 WIB",
          keterangan: "Setoran Perdana & Pembukaan Tabungan BSS",
          jenis: "kredit" as const,
          nominal: "Rp 75.000",
          nominalNum: 75000,
          saldoBerjalan: "Rp 75.000",
          status: "Selesai",
          catatan: "Petugas: Fikri Ramadhan • Saldo Awal",
        },
      ];
    }

    if (noRek.includes("0141")) {
      return [
        {
          id: "PC-0050",
          tanggal: "11 Jun 2025, 13:20 WIB",
          keterangan: "Pengajuan Pencairan Saldo Tunai BSS",
          jenis: "debit" as const,
          nominal: "Rp 75.000",
          nominalNum: 75000,
          saldoBerjalan: "Rp 135.500",
          status: "Diverifikasi",
          catatan: "Verifikator: Bendahara Nabila Putri",
        },
        {
          id: "ST-240590",
          tanggal: "08 Jun 2025, 10:05 WIB",
          keterangan: "Setoran Sampah - Botol PET & Kaleng (6,20 kg)",
          jenis: "kredit" as const,
          nominal: "Rp 55.500",
          nominalNum: 55500,
          saldoBerjalan: "Rp 210.500",
          status: "Selesai",
          catatan: "Petugas: Fikri Ramadhan • Sandi B03, C02",
        },
        {
          id: "ST-240525",
          tanggal: "25 Mei 2025, 09:15 WIB",
          keterangan: "Setoran Sampah - Kardus & Duplek (8,00 kg)",
          jenis: "kredit" as const,
          nominal: "Rp 60.000",
          nominalNum: 60000,
          saldoBerjalan: "Rp 155.000",
          status: "Selesai",
          catatan: "Petugas: Fikri Ramadhan • Sandi A01",
        },
        {
          id: "PC-0042",
          tanggal: "10 Mei 2025, 15:00 WIB",
          keterangan: "Pencairan Saldo via E-Wallet (ShopeePay)",
          jenis: "debit" as const,
          nominal: "Rp 50.000",
          nominalNum: 50000,
          saldoBerjalan: "Rp 95.000",
          status: "Selesai",
          catatan: "No. E-Wallet: 08123456789",
        },
        {
          id: "ST-240455",
          tanggal: "02 Mei 2025, 08:45 WIB",
          keterangan: "Setoran Sampah - Kertas Campur & Buku (12,0 kg)",
          jenis: "kredit" as const,
          nominal: "Rp 145.000",
          nominalNum: 145000,
          saldoBerjalan: "Rp 145.000",
          status: "Selesai",
          catatan: "Petugas: Fikri Ramadhan",
        },
      ];
    }

    if (noRek.includes("0098")) {
      return [
        {
          id: "PC-0049",
          tanggal: "10 Jun 2025, 11:00 WIB",
          keterangan: "Pencairan Saldo ke Bank Mandiri",
          jenis: "debit" as const,
          nominal: "Rp 40.000",
          nominalNum: 40000,
          saldoBerjalan: "Rp 88.000",
          status: "Dibayar",
          catatan: "Rek. Mandiri 142001928374 • Serah terima selesai",
        },
        {
          id: "ST-240582",
          tanggal: "05 Jun 2025, 09:30 WIB",
          keterangan: "Setoran Sampah - Botol Kaca & PET (4,10 kg)",
          jenis: "kredit" as const,
          nominal: "Rp 38.000",
          nominalNum: 38000,
          saldoBerjalan: "Rp 128.000",
          status: "Selesai",
          catatan: "Petugas: Fikri Ramadhan • Sandi D01, B03",
        },
        {
          id: "ST-240518",
          tanggal: "22 Mei 2025, 14:15 WIB",
          keterangan: "Setoran Sampah - Kardus Tebal (6,00 kg)",
          jenis: "kredit" as const,
          nominal: "Rp 42.000",
          nominalNum: 42000,
          saldoBerjalan: "Rp 90.000",
          status: "Selesai",
          catatan: "Petugas: Fikri Ramadhan • Sandi A01",
        },
        {
          id: "ST-240490",
          tanggal: "12 Mei 2025, 10:00 WIB",
          keterangan: "Setoran Perdana - Plastik Bening & HVS (3,5 kg)",
          jenis: "kredit" as const,
          nominal: "Rp 48.000",
          nominalNum: 48000,
          saldoBerjalan: "Rp 48.000",
          status: "Selesai",
          catatan: "Petugas: Fikri Ramadhan",
        },
      ];
    }

    // Default fallback mutasi for other rows
    const saldoFixStr = selectedRow[3] || "Rp 100.000";
    return [
      {
        id: "ST-240605",
        tanggal: "11 Jun 2025, 10:00 WIB",
        keterangan: "Setoran Sampah Terakhir (Kardus & Botol)",
        jenis: "kredit" as const,
        nominal: "Rp 45.000",
        nominalNum: 45000,
        saldoBerjalan: saldoFixStr,
        status: "Selesai",
        catatan: "Petugas: Fikri Ramadhan",
      },
      {
        id: "ST-240560",
        tanggal: "29 Mei 2025, 14:20 WIB",
        keterangan: "Setoran Sampah - Campuran Plastik & Kertas",
        jenis: "kredit" as const,
        nominal: "Rp 35.000",
        nominalNum: 35000,
        saldoBerjalan: "Rp 55.000",
        status: "Selesai",
        catatan: "Petugas: Fikri Ramadhan",
      },
      {
        id: "ST-240501",
        tanggal: "15 Mei 2025, 09:15 WIB",
        keterangan: "Setoran Registrasi & Tabungan Awal BSS",
        jenis: "kredit" as const,
        nominal: "Rp 20.000",
        nominalNum: 20000,
        saldoBerjalan: "Rp 20.000",
        status: "Selesai",
        catatan: "Pendaftaran Nasabah",
      },
    ];
  }, [selectedRow, isAccountTable]);

  const filteredMutasi = useMemo(() => {
    if (mutasiFilter === "kredit") {
      return customerMutations.filter((m) => m.jenis === "kredit");
    }
    if (mutasiFilter === "debit") {
      return customerMutations.filter((m) => m.jenis === "debit");
    }
    return customerMutations;
  }, [customerMutations, mutasiFilter]);

  const totalKredit = useMemo(() => {
    return customerMutations
      .filter((m) => m.jenis === "kredit")
      .reduce((acc, curr) => acc + curr.nominalNum, 0);
  }, [customerMutations]);

  const totalDebit = useMemo(() => {
    return customerMutations
      .filter((m) => m.jenis === "debit")
      .reduce((acc, curr) => acc + curr.nominalNum, 0);
  }, [customerMutations]);

  const handleDownloadMutasi = () => {
    if (!selectedRow) return;
    const headers = [
      "ID Transaksi",
      "Tanggal & Waktu",
      "Keterangan",
      "Jenis",
      "Nominal",
      "Saldo Berjalan",
      "Status",
      "Catatan",
    ];
    const csvRows = customerMutations.map((m) => [
      m.id,
      `"${m.tanggal}"`,
      `"${m.keterangan}"`,
      m.jenis === "kredit" ? "KREDIT (+)" : "DEBIT (-)",
      `"${m.nominal}"`,
      `"${m.saldoBerjalan}"`,
      m.status,
      `"${m.catatan || ""}"`,
    ]);
    const csvContent =
      "data:text/csv;charset=utf-8,\uFEFF" +
      [headers.join(";"), ...csvRows.map((r) => r.join(";"))].join("\n");
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute(
      "download",
      `Mutasi_${selectedRow[0]}_${selectedRow[1]?.replace(/\s+/g, "_") || "Nasabah"}.csv`,
    );
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    setExportedToast(true);
    setTimeout(() => setExportedToast(false), 3500);
  };

  return (
    <section className="portal-card table-card">
      {isPeriodTable && (
        <>
          <div className="portal-stepper">
            {[
              "Buat Periode",
              "Tutup & Kunci",
              "Input Nota",
              "Cek Alokasi",
              "Ajukan ke Ketua",
              "Final",
            ].map((label, index) => (
              <button className={index === 0 ? "active" : ""} disabled={index > 0} key={label}>
                <span>{index + 1}</span>
                {label}
              </button>
            ))}
          </div>
          <div className="inline-notice compact">
            <AlertCircle size={17} />
            Total berat dan jumlah setoran dihitung otomatis selama periode Terbuka, lalu dibekukan
            saat periode Ditutup.
          </div>
        </>
      )}
      {config.title === "Kas BSS" && (
        <div className="summary-grid" style={{ padding: "16px 16px 0" }}>
          {(() => {
            const sum = (i: number) =>
              data.reduce((a, r) => a + Number(digitsOnly(r[i] === "—" ? "0" : r[i])), 0);
            const fmt = (n: number) => `Rp ${n.toLocaleString("id-ID")}`;
            return [
              ["Saldo Kas BSS", fmt(sum(3) - sum(4))],
              ["Total Pemasukan", fmt(sum(3))],
              ["Total Pengeluaran", fmt(sum(4))],
            ].map(([label, value], index) => (
              <article className={`summary-card ${index === 0 ? "featured" : ""}`} key={label}>
                <div className="summary-label">
                  <span>{label}</span>
                </div>
                <strong>{value}</strong>
              </article>
            ));
          })()}
        </div>
      )}
      {isPriceTable && !config.action && (
        <div className="inline-notice compact">
          <AlertCircle size={17} />
          Mode hanya baca. Harga acuan dan alasan perubahannya dikelola oleh Admin.
        </div>
      )}
      <div className="table-toolbar">
        <label className="portal-search">
          <Search size={17} />
          <input
            value={query}
            onChange={(event) => setQuery(event.target.value)}
            placeholder="Cari data..."
          />
        </label>
        <div className="table-filter-group">
          {categories.length > 0 && (
            <label className="category-filter">
              <Filter size={15} />
              <select value={category} onChange={(event) => setCategory(event.target.value)}>
                <option>Semua</option>
                {categories.map((value) => (
                  <option key={value}>{value}</option>
                ))}
              </select>
            </label>
          )}
          {crud && (
            <button
              className="button button-primary"
              style={{ minHeight: 40 }}
              onClick={() => setCrudModal({ mode: "add" })}
            >
              <Plus size={16} /> {crud.addLabel}
            </button>
          )}
          <button
            className={`portal-filter ${waitingOnly ? "active" : ""}`}
            onClick={() => setWaitingOnly((value) => !value)}
          >
            <Filter size={16} /> Status menunggu
          </button>
        </div>
      </div>
      <div className="table-scroll">
        <table className="portal-table">
          <thead>
            <tr>
              {config.columns?.map((column) => (
                <th key={column}>{column}</th>
              ))}
              {!isRegistrationTable && !isApprovalTable && <th aria-label="Aksi" />}
            </tr>
          </thead>
          <tbody>
            {rows.map((row, rowIndex) => (
              <tr key={`${row[0]}-${rowIndex}`}>
                {row.map((cell, index) => {
                  const statusIdx = isRegistrationTable ? row.length - 2 : row.length - 1;
                  const shown =
                    index === statusIdx ? (statusOverride[row[0] + row[1]] ?? cell) : cell;
                  if (isRegistrationTable && index === row.length - 1) {
                    const done = (statusOverride[row[0] + row[1]] ?? row[statusIdx]) !== "Menunggu";
                    return (
                      <td key={`${cell}-${index}`}>
                        <button
                          className={`button ${done ? "button-secondary" : "button-primary"}`}
                          style={{ minHeight: 34, padding: "0 14px" }}
                          onClick={() => setSelectedRow(row)}
                        >
                          {done ? "Detail" : "Verifikasi"}
                        </button>
                      </td>
                    );
                  }
                  if (isApprovalTable && index === row.length - 1) {
                    const pending = cell === "Menunggu";
                    return (
                      <td key={`${cell}-${index}`}>
                        {pending ? (
                          <span style={{ display: "inline-flex", gap: 6 }}>
                            {(["Setujui", "Tolak", "Edit"] as const).map((mode) => (
                              <button
                                key={mode}
                                className={`button ${mode === "Setujui" ? "button-primary" : "button-secondary"}`}
                                style={{ minHeight: 34, padding: "0 14px" }}
                                onClick={() => {
                                  setApproval({ mode, row });
                                  setApprovalStep(1);
                                  setApprovalDone(false);
                                  setApprovalInput(mode === "Edit" ? digitsOnly(row[4]) : "");
                                }}
                              >
                                {mode}
                              </button>
                            ))}
                          </span>
                        ) : (
                          <StatusBadge value={cell} />
                        )}
                      </td>
                    );
                  }
                  const showBadge = crud
                    ? Boolean(config.columns?.[index]?.includes("Status"))
                    : index === statusIdx || (!isRegistrationTable && index === row.length - 1);
                  return (
                    <td key={`${cell}-${index}`}>
                      {showBadge ? <StatusBadge value={shown} /> : cell}
                    </td>
                  );
                })}
                {crud && (
                  <td>
                    <span style={{ display: "inline-flex", gap: 6 }}>
                      {isAccountTable && (
                        <button
                          className="row-action"
                          aria-label="Lihat detail"
                          onClick={() => setSelectedRow(row)}
                        >
                          <MoreHorizontal size={18} />
                        </button>
                      )}
                      {crud.noun === "pengguna" && (
                        <button
                          className="row-action"
                          aria-label="Reset kata sandi"
                          onClick={() => setResetRow(row)}
                        >
                          <KeyRound size={16} />
                        </button>
                      )}
                      <button
                        className="row-action"
                        aria-label="Ubah"
                        onClick={() => setCrudModal({ mode: "edit", row })}
                      >
                        <Pencil size={16} />
                      </button>
                      <button
                        className="row-action"
                        aria-label="Hapus"
                        onClick={() => setCrudModal({ mode: "delete", row })}
                      >
                        <Trash2 size={16} />
                      </button>
                    </span>
                  </td>
                )}
                {!isRegistrationTable && !isApprovalTable && !crud && (
                  <td>
                    {config.columns?.includes("ID Setoran") &&
                      config.columns?.includes("Nasabah") &&
                      !["Terkunci", "Void"].includes(
                        statusOverride[row[0] + row[1]] ?? row[row.length - 1],
                      ) && (
                        <button
                          className="button button-secondary"
                          style={{ minHeight: 34, padding: "0 14px", marginRight: 8 }}
                          onClick={() => {
                            setVoidRow(row);
                            setRejectReason("");
                          }}
                        >
                          Void
                        </button>
                      )}
                    {isPayoutTable &&
                      (statusOverride[row[0] + row[1]] ?? row[row.length - 1]) === "Diajukan" && (
                        <span style={{ display: "inline-flex", gap: 6, marginRight: 8 }}>
                          <button
                            className="button button-primary"
                            style={{ minHeight: 34, padding: "0 14px" }}
                            onClick={() =>
                              setStatusOverride((v) => ({ ...v, [row[0] + row[1]]: "Disetujui" }))
                            }
                          >
                            Setujui
                          </button>
                          <button
                            className="button button-secondary"
                            style={{ minHeight: 34, padding: "0 14px" }}
                            onClick={() =>
                              setStatusOverride((v) => ({ ...v, [row[0]]: "Ditolak" }))
                            }
                          >
                            Tolak
                          </button>
                        </span>
                      )}
                    <button
                      className="row-action"
                      aria-label="Lihat detail"
                      onClick={() => {
                        setSelectedRow(row);
                        setPayoutStage("review");
                        setVerificationCode("");
                        setCodeError("");
                      }}
                    >
                      <MoreHorizontal size={18} />
                    </button>
                  </td>
                )}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      {rows.length === 0 && (
        <div className="empty-state">Data tidak ditemukan. Hapus atau ubah kata pencarian.</div>
      )}
      <div className="table-footer">
        <span>Menampilkan {rows.length} data</span>
        <div>
          <button disabled>‹</button>
          <button className="active">1</button>
          <button>2</button>
          <button>›</button>
        </div>
      </div>
      {(rejectRow || voidRow) && (
        <div
          className="portal-modal-backdrop"
          onMouseDown={() => {
            setRejectRow(null);
            setVoidRow(null);
          }}
        >
          <section className="portal-modal" onMouseDown={(event) => event.stopPropagation()}>
            <button
              className="portal-modal-close"
              onClick={() => {
                setRejectRow(null);
                setVoidRow(null);
              }}
            >
              <X size={18} />
            </button>
            <div className="modal-form">
              <p className="eyebrow">{rejectRow ? "Tolak Pengajuan" : "Void Transaksi"}</p>
              <h2>{(rejectRow ?? voidRow)?.[0]}</h2>
              <label>
                {rejectRow ? "Alasan penolakan" : "Alasan pembatalan"}
                <textarea
                  value={rejectReason}
                  onChange={(event) => setRejectReason(event.target.value)}
                  placeholder="Wajib diisi"
                />
              </label>
              <small>
                {rejectRow
                  ? "Alasan disimpan, status menjadi Ditolak, dan nominal kembali ke saldo tersedia."
                  : "Status menjadi Void dan jejak aktivitas tersimpan tanpa menghapus catatan transaksi."}
              </small>
              <div className="form-actions">
                <button
                  className="button button-secondary"
                  onClick={() => {
                    setRejectRow(null);
                    setVoidRow(null);
                  }}
                >
                  Batal
                </button>
                <button
                  className="button button-primary"
                  disabled={!rejectReason.trim()}
                  onClick={() => {
                    const target = (rejectRow ?? voidRow)!;
                    setStatusOverride((v) => ({
                      ...v,
                      [target[0] + target[1]]: rejectRow ? "Ditolak" : "Void",
                    }));
                    setRejectRow(null);
                    setVoidRow(null);
                  }}
                >
                  {rejectRow ? "Tolak Pengajuan" : "Void Transaksi"}
                </button>
              </div>
            </div>
          </section>
        </div>
      )}
      {resetRow && (
        <div className="portal-modal-backdrop" onMouseDown={() => setResetRow(null)}>
          <section className="portal-modal" onMouseDown={(event) => event.stopPropagation()}>
            <button className="portal-modal-close" onClick={() => setResetRow(null)}>
              <X size={18} />
            </button>
            <div className="modal-form">
              <p className="eyebrow">Reset Kata Sandi</p>
              <h2>{resetRow[1]}</h2>
              <div className="inline-notice compact">
                <AlertCircle size={17} />
                Gunakan hanya setelah memverifikasi identitas pengguna secara langsung, misalnya
                saat pengguna tidak dapat mengakses email terdaftar. Tindakan dicatat pada audit
                log.
              </div>
              <div className="form-actions">
                <button className="button button-secondary" onClick={() => setResetRow(null)}>
                  Batal
                </button>
                <button className="button button-primary" onClick={() => setResetRow(null)}>
                  Kirim Ulang Kredensial
                </button>
              </div>
            </div>
          </section>
        </div>
      )}
      {approval && (
        <div className="portal-modal-backdrop" onMouseDown={() => setApproval(null)}>
          <section className="portal-modal" onMouseDown={(event) => event.stopPropagation()}>
            <button className="portal-modal-close" onClick={() => setApproval(null)}>
              <X size={18} />
            </button>
            {approvalDone ? (
              <div className="action-complete">
                <span>
                  <CheckCircle2 size={27} />
                </span>
                <h2>
                  {approval.mode === "Setujui"
                    ? "Periode berhasil disahkan"
                    : approval.mode === "Tolak"
                      ? "Periode ditolak"
                      : "Perubahan tersimpan"}
                </h2>
                <button
                  className="button button-primary button-wide"
                  onClick={() => {
                    setApproval(null);
                    setApprovalDone(false);
                  }}
                >
                  Selesai
                </button>
              </div>
            ) : (
              <div className="modal-form">
                <p className="eyebrow">
                  {approval.mode === "Edit" ? "Edit" : approval.mode} Periode • Langkah{" "}
                  {approvalStep} dari 2
                </p>
                <h2>{approval.row[0]}</h2>
                <div className="detail-list">
                  {approval.row.slice(0, 5).map((value, index) => (
                    <div key={index}>
                      <span>{config.columns?.[index]}</span>
                      <strong>{value}</strong>
                    </div>
                  ))}
                </div>
                {approvalStep === 1 ? (
                  <>
                    {approval.mode === "Edit" && (
                      <label>
                        Tarif/kg baru (Rp)
                        <input
                          type="number"
                          min={1}
                          value={approvalInput}
                          onChange={(event) => setApprovalInput(event.target.value)}
                        />
                      </label>
                    )}
                    {approval.mode === "Tolak" && (
                      <label>
                        Alasan penolakan
                        <textarea
                          value={approvalInput}
                          onChange={(event) => setApprovalInput(event.target.value)}
                        />
                      </label>
                    )}
                    <div className="form-actions">
                      <button className="button button-secondary" onClick={() => setApproval(null)}>
                        Batal
                      </button>
                      <button
                        className="button button-primary"
                        disabled={approval.mode !== "Setujui" && !approvalInput.trim()}
                        onClick={() => setApprovalStep(2)}
                      >
                        Lanjutkan
                      </button>
                    </div>
                  </>
                ) : (
                  <>
                    <div className="inline-notice compact">
                      <AlertCircle size={17} />
                      {approval.mode === "Setujui"
                        ? "Anda yakin menyetujui dan mengesahkan periode ini? Tindakan ini tidak dapat dibatalkan."
                        : approval.mode === "Tolak"
                          ? "Anda yakin menolak periode ini? Periode akan dikembalikan ke Bendahara."
                          : `Anda yakin mengubah Tarif/kg menjadi Rp ${approvalInput}?`}
                    </div>
                    <div className="form-actions">
                      <button
                        className="button button-secondary"
                        onClick={() => setApprovalStep(1)}
                      >
                        Kembali
                      </button>
                      <button
                        className="button button-primary"
                        onClick={() => {
                          setData((list) =>
                            list.map((r) => {
                              if (r !== approval.row) return r;
                              const next = [...r];
                              if (approval.mode === "Setujui") next[5] = "Final";
                              if (approval.mode === "Tolak") next[5] = "Ditolak";
                              if (approval.mode === "Edit") next[4] = `Rp ${approvalInput}`;
                              return next;
                            }),
                          );
                          setApprovalDone(true);
                        }}
                      >
                        Ya, Konfirmasi
                      </button>
                    </div>
                  </>
                )}
              </div>
            )}
          </section>
        </div>
      )}
      {crud && crudModal && (
        <CrudModal
          crud={crud}
          mode={crudModal.mode}
          row={crudModal.row}
          rows={data}
          onClose={() => setCrudModal(null)}
          onSubmit={(values) => {
            const old = crudModal.row;
            const next = crud.toRow(values, old, data.length);
            setData((list) => (old ? list.map((r) => (r === old ? next : r)) : [next, ...list]));
          }}
          onDelete={() => {
            const target = crudModal.row;
            const soft = target ? crud.softDelete?.(target) : null;
            setData((list) =>
              soft
                ? list.map((r) =>
                    r === target ? r.map((c, i) => (i === soft.index ? soft.value : c)) : r,
                  )
                : list.filter((r) => r !== target),
            );
          }}
        />
      )}
      {selectedRow && (
        <div className="portal-modal-backdrop" onMouseDown={() => setSelectedRow(null)}>
          {isDepositTable ? (
            <section className="portal-modal" onMouseDown={(event) => event.stopPropagation()}>
              <button className="portal-modal-close" onClick={() => setSelectedRow(null)}>
                <X size={18} />
              </button>
              <p className="eyebrow">Detail Transaksi Setoran</p>
              <h2>{selectedRow[0]}</h2>
              <div className="detail-list">
                <div>
                  <span>Tanggal & waktu</span>
                  <strong>{selectedRow[1]}, 09:40 WIB</strong>
                </div>
                <div>
                  <span>Petugas pencatat</span>
                  <strong>Fikri Ramadhan</strong>
                </div>
                <div>
                  <span>Sandi & kategori</span>
                  <strong>
                    {selectedRow[2]} • {selectedRow[3]}
                  </strong>
                </div>
                <div>
                  <span>Berat</span>
                  <strong>{selectedRow[4]}</strong>
                </div>
                <div>
                  <span>Harga acuan saat transaksi</span>
                  <strong>{selectedRow[2] === "B03" ? "Rp 2.500/kg" : "Rp 1.000/kg"}</strong>
                </div>
                <div>
                  <span>Estimasi nilai</span>
                  <strong>{selectedRow[5]} • Estimasi, tidak mengikat</strong>
                </div>
                <div>
                  <span>Status</span>
                  <StatusBadge value={selectedRow[6]} />
                </div>
                <div>
                  <span>Periode pengepulan</span>
                  <strong>
                    {selectedRow[6]?.includes("dikepulkan") ? "Mei II 2025 • Final" : "Belum Final"}
                  </strong>
                </div>
                <div>
                  <span>Nilai pasti</span>
                  <strong>
                    {selectedRow[6]?.includes("dikepulkan")
                      ? selectedRow[5]
                      : "Belum tersedia sampai periode disahkan"}
                  </strong>
                </div>
              </div>
              <div className="inline-notice compact">
                <AlertCircle size={17} />
                Nilai estimasi dapat berubah sampai periode pengepulan berstatus Final.
              </div>
              <button
                className="button button-primary button-wide"
                onClick={() => setSelectedRow(null)}
              >
                Tutup
              </button>
            </section>
          ) : isAccountTable ? (
            <section
              className="portal-modal"
              style={{
                width: "min(860px, calc(100vw - 32px))",
                maxWidth: "860px",
                maxHeight: "calc(100dvh - 32px)",
                overflowY: "auto",
                padding: "24px 28px",
              }}
              onMouseDown={(event) => event.stopPropagation()}
            >
              <button
                className="portal-modal-close"
                aria-label="Tutup modal"
                onClick={() => {
                  setSelectedRow(null);
                  setMutasiFilter("semua");
                  setExportedToast(false);
                }}
              >
                <X size={18} />
              </button>

              {/* Header Informasi Buku Tabungan / Mutasi */}
              <div style={{ marginBottom: "16px" }}>
                <p className="eyebrow" style={{ color: "var(--primary)", fontWeight: 700 }}>
                  Buku Tabungan BSS • Rincian Mutasi Rekening
                </p>
                <div
                  style={{
                    display: "flex",
                    alignItems: "center",
                    flexWrap: "wrap",
                    gap: "10px",
                    marginTop: "4px",
                  }}
                >
                  <h2
                    style={{ fontSize: "21px", fontWeight: 800, margin: 0, paddingRight: "40px" }}
                  >
                    {selectedRow[1] || selectedRow[0]}
                  </h2>
                  <span
                    style={{
                      padding: "2px 8px",
                      borderRadius: "6px",
                      fontSize: "12px",
                      fontFamily: "monospace",
                      fontWeight: 700,
                      background: "#e8f4ed",
                      color: "#0c5c42",
                      border: "1px solid #c9e4d4",
                    }}
                  >
                    {selectedRow[0]}
                  </span>
                  {selectedRow[2] && (
                    <span
                      style={{
                        padding: "2px 8px",
                        borderRadius: "6px",
                        fontSize: "11px",
                        fontWeight: 600,
                        background: "#f1f5f9",
                        color: "#475569",
                      }}
                    >
                      {selectedRow[2]}
                    </span>
                  )}
                  {selectedRow[5] && <StatusBadge value={selectedRow[5]} />}
                </div>
              </div>

              {/* Ringkasan Saldo Rekening */}
              <div
                style={{
                  display: "grid",
                  gridTemplateColumns: "repeat(auto-fit, minmax(180px, 1fr))",
                  gap: "12px",
                  marginBottom: "20px",
                }}
              >
                <div
                  style={{
                    padding: "12px 14px",
                    borderRadius: "12px",
                    background: "#f4faf6",
                    border: "1px solid #bce1cf",
                  }}
                >
                  <span
                    style={{
                      fontSize: "10px",
                      fontWeight: 700,
                      textTransform: "uppercase",
                      color: "#0c5c42",
                      letterSpacing: "0.04em",
                    }}
                  >
                    Saldo Fix (Tervalidasi)
                  </span>
                  <div
                    style={{
                      fontSize: "19px",
                      fontWeight: 800,
                      color: "#087653",
                      marginTop: "4px",
                    }}
                  >
                    {selectedRow[3] || "Rp 0"}
                  </div>
                  <small style={{ fontSize: "10px", color: "var(--muted)" }}>
                    Total nilai setoran sah
                  </small>
                </div>

                <div
                  style={{
                    padding: "12px 14px",
                    borderRadius: "12px",
                    background: "#f8fafc",
                    border: "1px solid #e2e8f0",
                  }}
                >
                  <span
                    style={{
                      fontSize: "10px",
                      fontWeight: 700,
                      textTransform: "uppercase",
                      color: "#475569",
                      letterSpacing: "0.04em",
                    }}
                  >
                    Saldo Tersedia (Dapat Ditarik)
                  </span>
                  <div
                    style={{
                      fontSize: "19px",
                      fontWeight: 800,
                      color: "#1e293b",
                      marginTop: "4px",
                    }}
                  >
                    {selectedRow[4] || "Rp 0"}
                  </div>
                  <small style={{ fontSize: "10px", color: "var(--muted)" }}>
                    Setelah dikurangi pencairan aktif
                  </small>
                </div>

                <div
                  style={{
                    padding: "12px 14px",
                    borderRadius: "12px",
                    background: "#f8fafc",
                    border: "1px solid #e2e8f0",
                  }}
                >
                  <span
                    style={{
                      fontSize: "10px",
                      fontWeight: 700,
                      textTransform: "uppercase",
                      color: "#475569",
                      letterSpacing: "0.04em",
                    }}
                  >
                    Akumulasi Riwayat
                  </span>
                  <div
                    style={{
                      fontSize: "12px",
                      fontWeight: 700,
                      color: "#334155",
                      marginTop: "6px",
                      display: "flex",
                      flexDirection: "column",
                      gap: "2px",
                    }}
                  >
                    <span style={{ color: "#0c5c42" }}>
                      Masuk (+): Rp {totalKredit.toLocaleString("id-ID")}
                    </span>
                    <span style={{ color: "#c84c4c" }}>
                      Keluar (-): Rp {totalDebit.toLocaleString("id-ID")}
                    </span>
                  </div>
                </div>
              </div>

              {/* Toolbar Filter Mutasi & Aksi Download */}
              <div
                style={{
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "space-between",
                  flexWrap: "wrap",
                  gap: "10px",
                  marginBottom: "12px",
                }}
              >
                <div style={{ display: "flex", gap: "6px" }}>
                  <button
                    type="button"
                    onClick={() => setMutasiFilter("semua")}
                    style={{
                      padding: "5px 12px",
                      borderRadius: "8px",
                      fontSize: "11px",
                      fontWeight: 700,
                      border: "1px solid",
                      borderColor: mutasiFilter === "semua" ? "var(--primary)" : "var(--border)",
                      background: mutasiFilter === "semua" ? "#e8f4ed" : "white",
                      color: mutasiFilter === "semua" ? "var(--primary)" : "var(--deep)",
                      cursor: "pointer",
                    }}
                  >
                    Semua ({customerMutations.length})
                  </button>
                  <button
                    type="button"
                    onClick={() => setMutasiFilter("kredit")}
                    style={{
                      padding: "5px 12px",
                      borderRadius: "8px",
                      fontSize: "11px",
                      fontWeight: 700,
                      border: "1px solid",
                      borderColor: mutasiFilter === "kredit" ? "#0c5c42" : "var(--border)",
                      background: mutasiFilter === "kredit" ? "#e8f4ed" : "white",
                      color: mutasiFilter === "kredit" ? "#0c5c42" : "var(--deep)",
                      cursor: "pointer",
                    }}
                  >
                    Setoran / Masuk ({customerMutations.filter((m) => m.jenis === "kredit").length})
                  </button>
                  <button
                    type="button"
                    onClick={() => setMutasiFilter("debit")}
                    style={{
                      padding: "5px 12px",
                      borderRadius: "8px",
                      fontSize: "11px",
                      fontWeight: 700,
                      border: "1px solid",
                      borderColor: mutasiFilter === "debit" ? "#c84c4c" : "var(--border)",
                      background: mutasiFilter === "debit" ? "#fef2f2" : "white",
                      color: mutasiFilter === "debit" ? "#c84c4c" : "var(--deep)",
                      cursor: "pointer",
                    }}
                  >
                    Pencairan / Keluar (
                    {customerMutations.filter((m) => m.jenis === "debit").length})
                  </button>
                </div>

                <button
                  type="button"
                  onClick={handleDownloadMutasi}
                  style={{
                    display: "inline-flex",
                    alignItems: "center",
                    gap: "6px",
                    padding: "6px 12px",
                    borderRadius: "8px",
                    fontSize: "11px",
                    fontWeight: 700,
                    background: "white",
                    color: "var(--deep)",
                    border: "1px solid var(--border)",
                    cursor: "pointer",
                  }}
                >
                  <Download size={14} /> Cetak Rekening Koran
                </button>
              </div>

              {exportedToast && (
                <div
                  style={{
                    display: "flex",
                    alignItems: "center",
                    gap: "8px",
                    padding: "8px 12px",
                    borderRadius: "8px",
                    background: "#eaf8f1",
                    border: "1px solid #c2e5d3",
                    color: "#0c5c42",
                    fontSize: "11px",
                    fontWeight: 650,
                    marginBottom: "12px",
                  }}
                >
                  <CheckCircle2 size={16} /> Berkas CSV mutasi rekening berhasil diunduh.
                </div>
              )}

              {/* Tabel Mutasi Rekening */}
              <div
                style={{
                  overflowX: "auto",
                  border: "1px solid var(--border)",
                  borderRadius: "10px",
                  marginBottom: "18px",
                }}
              >
                <table style={{ width: "100%", borderCollapse: "collapse", fontSize: "11px" }}>
                  <thead>
                    <tr style={{ background: "#f8faf8", borderBottom: "1px solid var(--border)" }}>
                      <th
                        style={{
                          textAlign: "left",
                          padding: "10px 12px",
                          fontWeight: 700,
                          color: "var(--muted)",
                        }}
                      >
                        Tanggal & Jam
                      </th>
                      <th
                        style={{
                          textAlign: "left",
                          padding: "10px 12px",
                          fontWeight: 700,
                          color: "var(--muted)",
                        }}
                      >
                        No. Ref
                      </th>
                      <th
                        style={{
                          textAlign: "left",
                          padding: "10px 12px",
                          fontWeight: 700,
                          color: "var(--muted)",
                        }}
                      >
                        Keterangan Transaksi
                      </th>
                      <th
                        style={{
                          textAlign: "right",
                          padding: "10px 12px",
                          fontWeight: 700,
                          color: "var(--muted)",
                        }}
                      >
                        Mutasi
                      </th>
                      <th
                        style={{
                          textAlign: "right",
                          padding: "10px 12px",
                          fontWeight: 700,
                          color: "var(--muted)",
                        }}
                      >
                        Saldo Berjalan
                      </th>
                      <th
                        style={{
                          textAlign: "center",
                          padding: "10px 12px",
                          fontWeight: 700,
                          color: "var(--muted)",
                        }}
                      >
                        Status
                      </th>
                    </tr>
                  </thead>
                  <tbody>
                    {filteredMutasi.map((item) => (
                      <tr
                        key={item.id}
                        style={{
                          borderBottom: "1px solid var(--border)",
                          background: "white",
                        }}
                      >
                        <td
                          style={{
                            padding: "10px 12px",
                            whiteSpace: "nowrap",
                            color: "var(--deep)",
                            fontWeight: 600,
                          }}
                        >
                          {item.tanggal}
                        </td>
                        <td style={{ padding: "10px 12px", whiteSpace: "nowrap" }}>
                          <span
                            style={{
                              fontFamily: "monospace",
                              fontSize: "10px",
                              fontWeight: 700,
                              padding: "2px 6px",
                              borderRadius: "4px",
                              background: "#f1f5f9",
                              color: "#334155",
                            }}
                          >
                            {item.id}
                          </span>
                        </td>
                        <td style={{ padding: "10px 12px" }}>
                          <div style={{ fontWeight: 650, color: "var(--deep)" }}>
                            {item.keterangan}
                          </div>
                          {item.catatan && (
                            <div
                              style={{ fontSize: "10px", color: "var(--muted)", marginTop: "2px" }}
                            >
                              {item.catatan}
                            </div>
                          )}
                        </td>
                        <td
                          style={{
                            padding: "10px 12px",
                            textAlign: "right",
                            whiteSpace: "nowrap",
                            fontWeight: 800,
                            color: item.jenis === "kredit" ? "#0c5c42" : "#c84c4c",
                          }}
                        >
                          {item.jenis === "kredit" ? `+ ${item.nominal}` : `- ${item.nominal}`}
                        </td>
                        <td
                          style={{
                            padding: "10px 12px",
                            textAlign: "right",
                            whiteSpace: "nowrap",
                            fontWeight: 700,
                            color: "var(--deep)",
                          }}
                        >
                          {item.saldoBerjalan}
                        </td>
                        <td
                          style={{
                            padding: "10px 12px",
                            textAlign: "center",
                            whiteSpace: "nowrap",
                          }}
                        >
                          <StatusBadge value={item.status} />
                        </td>
                      </tr>
                    ))}
                    {filteredMutasi.length === 0 && (
                      <tr>
                        <td
                          colSpan={6}
                          style={{
                            textAlign: "center",
                            padding: "24px 12px",
                            color: "var(--muted)",
                            fontStyle: "italic",
                          }}
                        >
                          Tidak ada riwayat transaksi mutasi untuk filter ini.
                        </td>
                      </tr>
                    )}
                  </tbody>
                </table>
              </div>

              {/* Tombol Tutup */}
              <div style={{ display: "flex", justifyContent: "flex-end", gap: "10px" }}>
                <button
                  type="button"
                  className="button button-primary"
                  style={{ minWidth: "120px" }}
                  onClick={() => {
                    setSelectedRow(null);
                    setMutasiFilter("semua");
                    setExportedToast(false);
                  }}
                >
                  Tutup
                </button>
              </div>
            </section>
          ) : isRegistrationTable ? (
            <section className="portal-modal" onMouseDown={(event) => event.stopPropagation()}>
              <button className="portal-modal-close" onClick={() => setSelectedRow(null)}>
                <X size={18} />
              </button>
              <p className="eyebrow">Verifikasi Pendaftaran Nasabah</p>
              <h2>{selectedRow[1]}</h2>
              {(() => {
                const key = selectedRow[0] + selectedRow[1];
                const status = statusOverride[key] ?? selectedRow[4];
                const transfer = selectedRow[3] === "Transfer";
                const slug = selectedRow[1].toLowerCase().replace(/[^a-z]+/g, ".");
                return (
                  <>
                    <div className="detail-list">
                      <div>
                        <span>Tanggal daftar</span>
                        <strong>{selectedRow[0]}</strong>
                      </div>
                      <div>
                        <span>Nama lengkap</span>
                        <strong>{selectedRow[1]}</strong>
                      </div>
                      <div>
                        <span>Kategori</span>
                        <strong>{selectedRow[2]}</strong>
                      </div>
                      <div>
                        <span>Email</span>
                        <strong>{slug}@student.uinsby.ac.id</strong>
                      </div>
                      <div>
                        <span>Metode pembayaran</span>
                        <strong>{selectedRow[3]}</strong>
                      </div>
                      <div>
                        <span>Status</span>
                        <StatusBadge value={status} />
                      </div>
                    </div>
                    <div className="inline-notice compact">
                      <AlertCircle size={17} />
                      {transfer
                        ? "Bukti pembayaran: bukti-transfer-" + slug + ".jpg (diunggah nasabah)"
                        : "Pembayaran tunai diserahkan langsung kepada Bendahara."}
                    </div>
                    {status === "Menunggu" ? (
                      <div className="form-actions">
                        <button
                          className="button button-secondary"
                          onClick={() => {
                            setStatusOverride((v) => ({ ...v, [key]: "Ditolak" }));
                            setSelectedRow(null);
                          }}
                        >
                          Tolak
                        </button>
                        <button
                          className="button button-primary"
                          onClick={() => {
                            setStatusOverride((v) => ({ ...v, [key]: "Aktif" }));
                            setSelectedRow(null);
                          }}
                        >
                          Verifikasi & Aktifkan Akun
                        </button>
                      </div>
                    ) : (
                      <button
                        className="button button-primary button-wide"
                        onClick={() => setSelectedRow(null)}
                      >
                        Tutup
                      </button>
                    )}
                  </>
                );
              })()}
            </section>
          ) : isPayoutTable ? (
            <section className="portal-modal" onMouseDown={(event) => event.stopPropagation()}>
              <button className="portal-modal-close" onClick={() => setSelectedRow(null)}>
                <X size={18} />
              </button>
              <p className="eyebrow">Pencairan & Serah Terima</p>
              <h2>{selectedRow[0]}</h2>
              <div className="detail-list">
                {selectedRow.map((value, index) => (
                  <div key={`${value}-${index}`}>
                    <span>{config.columns?.[index]}</span>
                    <strong>{value}</strong>
                  </div>
                ))}
              </div>

              {payoutStage === "review" && (
                <>
                  <div className="inline-notice compact">
                    <AlertCircle size={17} />
                    Pastikan saldo tersedia dan identitas nasabah sesuai sebelum mengambil
                    keputusan.
                  </div>
                  <div className="form-actions">
                    <button
                      className="button button-secondary"
                      onClick={() => {
                        setRejectRow(selectedRow);
                        setRejectReason("");
                        setSelectedRow(null);
                      }}
                    >
                      Tolak
                    </button>
                    <button
                      className="button button-primary"
                      onClick={() => setPayoutStage("approved")}
                    >
                      Setujui Pengajuan
                    </button>
                  </div>
                </>
              )}

              {payoutStage === "approved" && (
                <div className="modal-form">
                  <StatusBadge value="Disetujui" />
                  <label>
                    Bukti transfer pencairan
                    <input type="file" accept=".jpg,.jpeg,.png,.pdf" />
                    <small>Wajib untuk metode Transfer. JPG, PNG, atau PDF.</small>
                  </label>
                  <button
                    className="button button-primary button-wide"
                    onClick={() => setPayoutStage("paid")}
                  >
                    Sudah Dibayar
                  </button>
                </div>
              )}

              {payoutStage === "paid" && (
                <div className="modal-form">
                  <StatusBadge value="Dibayar" />
                  <p>
                    Kode telah terbit di akun nasabah. Saldo Fix dan Kas belum berkurang sampai kode
                    cocok dan status menjadi Selesai.
                  </p>
                  <label>
                    Kode verifikasi nasabah
                    <input
                      inputMode="numeric"
                      maxLength={6}
                      value={verificationCode}
                      className={codeError ? "field-error" : ""}
                      onChange={(event) => {
                        setVerificationCode(event.target.value.replace(/\D/g, ""));
                        setCodeError("");
                      }}
                      placeholder="6 digit"
                    />
                  </label>
                  {codeError && <small className="field-error-text">{codeError}</small>}
                  <button
                    className="button button-primary button-wide"
                    disabled={verificationCode.length !== 6}
                    onClick={() => {
                      if (verificationCode !== "824193") {
                        setCodeError(
                          "Kode tidak cocok. Minta nasabah memeriksa kode di halaman Pencairan.",
                        );
                        return;
                      }
                      setPayoutStage("complete");
                    }}
                  >
                    Konfirmasi Selesai
                  </button>
                  <small>Kode demo prototipe: 824193</small>
                </div>
              )}

              {payoutStage === "complete" && (
                <div className="action-complete">
                  <span>
                    <CheckCircle2 size={27} />
                  </span>
                  <h2>Pencairan selesai</h2>
                  <p>Saldo Fix nasabah dan Buku Kas diperbarui pada tahap ini.</p>
                  <StatusBadge value="Selesai" />
                  <button
                    className="button button-primary button-wide"
                    onClick={() => setSelectedRow(null)}
                  >
                    Tutup
                  </button>
                </div>
              )}
            </section>
          ) : isPriceTable && canViewPriceHistory ? (
            <section className="portal-modal" onMouseDown={(event) => event.stopPropagation()}>
              <button className="portal-modal-close" onClick={() => setSelectedRow(null)}>
                <X size={18} />
              </button>
              <p className="eyebrow">Detail Perubahan Harga</p>
              <h2>
                {selectedRow[0]} • {selectedRow[1]}
              </h2>
              <div className="detail-list">
                <div>
                  <span>Kategori</span>
                  <strong>{selectedRow[2]}</strong>
                </div>
                <div>
                  <span>Tanggal & waktu perubahan</span>
                  <strong>01 Jun 2025, 08:30 WIB</strong>
                </div>
                <div>
                  <span>Perubahan harga</span>
                  <strong>Rp 900/kg → {selectedRow[3]}</strong>
                </div>
                <div>
                  <span>Selisih</span>
                  <strong>+ Rp 100/kg (+11,11%)</strong>
                </div>
                <div>
                  <span>Admin pengubah</span>
                  <strong>Dimas Akbar</strong>
                </div>
                <div>
                  <span>Sumber & alasan</span>
                  <strong>Estimasi pengepul • Penyesuaian daftar harga terbaru</strong>
                </div>
                <div>
                  <span>Dampak estimasi</span>
                  <strong>4 setoran belum Final • 3 nasabah dihitung ulang</strong>
                </div>
              </div>
              <div className="inline-notice compact">
                <AlertCircle size={17} />
                Setoran yang sudah Final tidak berubah.
              </div>
              <button
                className="button button-primary button-wide"
                onClick={() => setSelectedRow(null)}
              >
                Tutup
              </button>
            </section>
          ) : (
            <section className="portal-modal" onMouseDown={(event) => event.stopPropagation()}>
              <button className="portal-modal-close" onClick={() => setSelectedRow(null)}>
                <X size={18} />
              </button>
              <p className="eyebrow">Detail Data</p>
              <h2>{selectedRow[0]}</h2>
              <div className="detail-list">
                {selectedRow.map((value, index) => (
                  <div key={`${value}-${index}`}>
                    <span>{config.columns?.[index]}</span>
                    <strong>{value}</strong>
                  </div>
                ))}
              </div>
              <button
                className="button button-primary button-wide"
                onClick={() => setSelectedRow(null)}
              >
                Selesai
              </button>
            </section>
          )}
        </div>
      )}
    </section>
  );
}

function ActionModal({ title, onClose }: { title: string; onClose: () => void }) {
  const [complete, setComplete] = useState(false);
  const isPriceAction = title.toLowerCase().includes("harga");
  const isPeriodAction = title.toLowerCase().includes("periode");
  return (
    <div className="portal-modal-backdrop" onMouseDown={onClose}>
      <section className="portal-modal" onMouseDown={(event) => event.stopPropagation()}>
        <button className="portal-modal-close" onClick={onClose}>
          <X size={18} />
        </button>
        {complete ? (
          <div className="action-complete">
            <span>
              <CheckCircle2 size={27} />
            </span>
            <h2>Data berhasil disimpan</h2>
            <p>Perubahan prototipe telah diterapkan pada tampilan.</p>
            <button className="button button-primary button-wide" onClick={onClose}>
              Selesai
            </button>
          </div>
        ) : (
          <form
            className="modal-form"
            onSubmit={(event) => {
              event.preventDefault();
              setComplete(true);
            }}
          >
            <p className="eyebrow">Tindakan Baru</p>
            <h2>{title}</h2>
            <p>
              {isPriceAction
                ? "Harga baru hanya menghitung ulang estimasi setoran yang belum Final."
                : "Lengkapi informasi dasar untuk melanjutkan tindakan."}
            </p>
            {isPriceAction ? (
              <>
                <label>
                  Sandi sampah
                  <select required defaultValue="">
                    <option value="" disabled>
                      Pilih sandi aktif
                    </option>
                    <option>A01 — Kardus (Kertas)</option>
                    <option>A04 — Kertas HVS (Kertas)</option>
                    <option>B03 — Botol PET (Plastik)</option>
                  </select>
                </label>
                <label>
                  Harga baru (Rp/kg)
                  <input required min="1" inputMode="numeric" placeholder="Contoh: 1500" />
                </label>
                <label>
                  Sumber harga
                  <select required defaultValue="Estimasi pengepul">
                    <option>Estimasi pengepul</option>
                    <option>Lainnya</option>
                  </select>
                </label>
                <label>
                  Tanggal berlaku
                  <input required type="date" defaultValue="2025-06-12" />
                </label>
                <label>
                  Alasan perubahan
                  <textarea required placeholder="Jelaskan alasan perubahan harga" />
                </label>
                <div className="inline-notice compact">
                  <AlertCircle size={17} /> Dampak pratinjau: 4 setoran belum Final dan 3 nasabah
                  akan dihitung ulang. Setoran Final tidak berubah.
                </div>
              </>
            ) : isPeriodAction ? (
              <>
                <label>
                  ID Periode
                  <input required placeholder="Contoh: PRD-2025-07" />
                </label>
                <label>
                  Nama Periode
                  <input required placeholder="Contoh: Juli I 2025" />
                </label>
                <label>
                  Tanggal Dimulai
                  <input required type="date" />
                </label>
                <label>
                  Tanggal Pengepulan
                  <input required type="date" />
                </label>
                <label>
                  Berat Sampah (kg)
                  <input required min="0" step="0.01" type="number" placeholder="0,00" />
                </label>
                <label>
                  Jumlah Setoran
                  <input required min="0" type="number" placeholder="0" />
                </label>
              </>
            ) : (
              <>
                <label>
                  Nama atau keterangan
                  <input required placeholder="Masukkan keterangan" />
                </label>
                <label>
                  Catatan
                  <textarea placeholder="Tambahkan catatan bila diperlukan" />
                </label>
              </>
            )}
            <button className="button button-primary button-wide" type="submit">
              {isPriceAction ? "Simpan & Perbarui Estimasi Saldo" : "Simpan Data"}
            </button>
          </form>
        )}
      </section>
    </div>
  );
}

function Dashboard({ role }: { role: RoleKey }) {
  return (
    <>
      <div className="summary-grid">
        {roleStats[role].map(([label, value, meta], index) => (
          <article className={`summary-card ${index === 0 ? "featured" : ""}`} key={label}>
            <div className="summary-label">
              <span>{label}</span>
              <span className="summary-dot" />
            </div>
            <strong>{value}</strong>
            <small>{meta}</small>
          </article>
        ))}
      </div>
      <div className="dashboard-grid">
        <section className="portal-card task-panel">
          <div className="card-heading">
            <div>
              <h2>{role === "nasabah" ? "Aktivitas Terbaru" : "Perlu Ditindaklanjuti"}</h2>
              <p>Informasi terbaru sesuai kewenangan Anda.</p>
            </div>
            <button className="text-action">
              Lihat semua <ArrowRight size={15} />
            </button>
          </div>
          <div className="task-list">
            {taskText[role].map(([title, meta, status]) => (
              <button
                className="task-row"
                style={{ gridTemplateColumns: "1fr auto auto" }}
                key={title}
              >
                <span style={{ display: "grid", gap: "4px" }}>
                  <strong>{title}</strong>
                  <small>{meta}</small>
                </span>
                <StatusBadge value={status} />
                <ChevronRight size={16} />
              </button>
            ))}
          </div>
        </section>
        <aside className="portal-card period-panel">
          <div className="card-heading">
            <div>
              <h2>Periode Berjalan</h2>
              <p>Juni II 2025</p>
            </div>
            <StatusBadge value="Draf" />
          </div>
          <div className="period-progress">
            <div>
              <span>Setoran masuk</span>
              <strong>18 transaksi</strong>
            </div>
            <div className="progress-track">
              <span />
            </div>
            <div className="progress-labels">
              <span>42,50 kg</span>
              <span>Cut-off 20 Juni</span>
            </div>
          </div>
          <div className="inline-notice compact">
            <AlertCircle size={17} />
            Data masih dapat berubah sebelum periode dikunci.
          </div>
        </aside>
      </div>
    </>
  );
}

function DepositForm() {
  const [step, setStep] = useState(2);
  const [saved, setSaved] = useState(false);

  if (saved) {
    return (
      <section className="portal-card form-success">
        <span>
          <CheckCircle2 size={30} />
        </span>
        <h2>Setoran berhasil disimpan</h2>
        <p>Transaksi ST-240602 tercatat dengan status Menunggu Pengepulan.</p>
        <button className="button button-primary" onClick={() => setSaved(false)}>
          Input setoran lain
        </button>
      </section>
    );
  }

  return (
    <>
      <div className="portal-stepper">
        {["Nasabah", "Pemeriksaan & Penimbangan", "Konfirmasi"].map((label, index) => (
          <button
            className={step >= index + 1 ? "active" : ""}
            onClick={() => setStep(index + 1)}
            key={label}
          >
            <span>{step > index + 1 ? <Check size={14} /> : index + 1}</span>
            {label}
          </button>
        ))}
      </div>
      <section className="portal-card operation-form">
        <div className="form-block">
          <div className="form-block-heading">
            <span>01</span>
            <div>
              <h2>Nasabah</h2>
              <p>Cari dan periksa identitas nasabah aktif.</p>
            </div>
          </div>
          <label className="large-search">
            <Search size={18} />
            <input defaultValue="Alya Rahma — BSS-2025-0182" />
          </label>
          <div className="selected-customer">
            <span>AR</span>
            <div>
              <strong>Alya Rahma</strong>
              <small>Mahasiswa • Akun aktif</small>
            </div>
            <StatusBadge value="Aktif" />
          </div>
        </div>
        <div className="form-block">
          <div className="form-block-heading">
            <span>02</span>
            <div>
              <h2>Pemeriksaan awal</h2>
              <p>Pastikan kondisi sampah sesuai prosedur layanan.</p>
            </div>
          </div>
          <div className="check-options">
            <label>
              <input type="checkbox" defaultChecked />
              <span>
                <Check size={14} />
              </span>
              Kondisi sampah sesuai
            </label>
            <label>
              <input type="checkbox" defaultChecked />
              <span>
                <Check size={14} />
              </span>
              Sampah dapat diterima
            </label>
            <label>
              <input type="checkbox" defaultChecked />
              <span>
                <Check size={14} />
              </span>
              Pemeriksaan selesai
            </label>
          </div>
        </div>
        <div className="form-block">
          <div className="form-block-heading">
            <span>03</span>
            <div>
              <h2>Rincian penimbangan</h2>
              <p>Masukkan sandi dan berat dalam kilogram.</p>
            </div>
          </div>
          <div className="deposit-line">
            <label>
              Sandi
              <select defaultValue="A01">
                <option>A01 — Kardus</option>
                <option>A04 — Kertas HVS</option>
              </select>
            </label>
            <label>
              Berat (kg)
              <input
                defaultValue="2,500"
                inputMode="decimal"
                pattern="^[0-9]+([,.][0-9]{1,3})?$"
                title="Berat dalam kg, maksimal 3 angka desimal (hingga 0,001 kg) dan lebih dari nol"
              />
            </label>
            <div>
              <small>Harga acuan</small>
              <strong>Rp 1.000/kg</strong>
            </div>
            <div>
              <small>Estimasi</small>
              <strong>Rp 2.500</strong>
            </div>
            <button>
              <X size={17} />
            </button>
          </div>
          <button className="add-line">
            <Plus size={16} /> Tambah Sandi
          </button>
        </div>
        <div className="form-total">
          <span>
            <small>Total berat</small>
            <strong>2,50 kg</strong>
          </span>
          <span>
            <small>Estimasi total</small>
            <strong>Rp 2.500</strong>
          </span>
          <p>Estimasi, tidak mengikat</p>
        </div>
        <div className="form-block">
          <div className="check-options">
            <label>
              <input type="checkbox" />
              <span>
                <Check size={14} />
              </span>
              Tandai sebagai donasi ke Kas Sosial
            </label>
            <label>
              <input type="checkbox" defaultChecked />
              <span>
                <Check size={14} />
              </span>
              Nasabah telah menyaksikan ringkasan berat dan estimasi
            </label>
          </div>
          <div className="inline-notice compact">
            <UserRound size={17} /> Petugas pencatat: Fikri Ramadhan. Transaksi otomatis terikat ke
            akun petugas yang sedang masuk.
          </div>
        </div>
        <div className="form-actions">
          <button className="button button-primary" onClick={() => setSaved(true)}>
            Simpan Setoran <ArrowRight size={17} />
          </button>
        </div>
      </section>
    </>
  );
}

function WithdrawalForm() {
  const [success, setSuccess] = useState(false);
  const [amount, setAmount] = useState("");
  const [method, setMethod] = useState("");
  const maxBalance = 100000;
  const numericAmount = Number(amount.replace(/\D/g, ""));
  const amountError =
    numericAmount > maxBalance
      ? "Nominal melebihi saldo tersedia. Sebagian saldo masih dalam pengajuan sebelumnya."
      : numericAmount < 1 && amount
        ? "Nominal pencairan harus lebih dari Rp0."
        : "";

  return (
    <div className="form-page-grid">
      <section className="portal-card balance-highlight">
        <span>Saldo Tersedia</span>
        <strong>Rp 100.000</strong>
        <small>Dari Saldo Fix Rp 125.000</small>
      </section>
      <section className="portal-card simple-form">
        {success ? (
          <div className="form-success compact-success">
            <span>
              <CheckCircle2 size={28} />
            </span>
            <h2>Pengajuan berhasil dibuat</h2>
            <p>Status pengajuan Anda saat ini adalah Diajukan.</p>
            <button className="button button-secondary" onClick={() => setSuccess(false)}>
              Buat pengajuan lain
            </button>
          </div>
        ) : (
          <form
            onSubmit={(e) => {
              e.preventDefault();
              setSuccess(true);
            }}
          >
            <div className="card-heading">
              <div>
                <h2>Ajukan Pencairan</h2>
                <p>Nominal tidak boleh melebihi saldo tersedia.</p>
              </div>
            </div>
            <label>
              Nominal pencairan
              <div className="money-input">
                <span>Rp</span>
                <input
                  required
                  inputMode="numeric"
                  placeholder="0"
                  value={amount}
                  className={amountError ? "field-error" : ""}
                  onChange={(event) => setAmount(event.target.value.replace(/\D/g, ""))}
                />
              </div>
              <small>Maksimal Rp100.000 (Saldo Tersedia)</small>
              {amountError && <small className="field-error-text">{amountError}</small>}
              <button
                type="button"
                className="text-action"
                onClick={() => setAmount(String(maxBalance))}
              >
                Pakai semua saldo
              </button>
            </label>
            <label>
              Metode pencairan
              <select required value={method} onChange={(event) => setMethod(event.target.value)}>
                <option value="" disabled>
                  Pilih metode
                </option>
                <option value="Tunai">Tunai di loket</option>
                <option value="Transfer">Transfer</option>
              </select>
            </label>
            {method === "Transfer" && (
              <>
                <label>
                  Bank tujuan
                  <input required placeholder="Contoh: Bank Syariah Indonesia" />
                </label>
                <label>
                  Nomor rekening & atas nama
                  <input required placeholder="Nomor rekening — nama pemilik" />
                </label>
              </>
            )}
            <label>
              Catatan (opsional)
              <textarea placeholder="Tambahkan catatan..." />
            </label>
            <button
              className="button button-primary button-wide"
              type="submit"
              disabled={Boolean(amountError) || numericAmount < 1}
            >
              Ajukan Pencairan
            </button>
          </form>
        )}
      </section>
      <section className="portal-card history-mini">
        <div className="card-heading">
          <div>
            <h2>Riwayat Pencairan</h2>
            <p>Pengajuan terakhir Anda.</p>
          </div>
        </div>
        <div>
          <span>PC-0051 • Rp 50.000</span>
          <StatusBadge value="Dibayar" />
        </div>
        <div className="verification-code">
          <small>Kode verifikasi pencairan</small>
          <strong>824193</strong>
          <p>
            Setelah uang Anda terima, berikan kode ini kepada Bendahara agar transaksi menjadi
            Selesai.
          </p>
        </div>
        <div className="two-way-status">
          {["Diajukan", "Disetujui", "Dibayar", "Selesai"].map((status, index) => (
            <div className={index < 3 ? "complete" : ""} key={status}>
              <span>{index < 3 ? <Check size={14} /> : index + 1}</span>
              <div>
                <strong>{status}</strong>
                <small>{index < 3 ? "Tercatat" : "Menunggu kode dikonfirmasi"}</small>
              </div>
            </div>
          ))}
        </div>
      </section>
    </div>
  );
}

function SettingsForm({ role, page }: { role: RoleKey; page: string }) {
  const [saved, setSaved] = useState(false);
  const isProfile = page === "profil";
  const fields = isProfile
    ? [
        ["Nama lengkap", "Alya Rahma"],
        ["Email", "alya.rahma@email.com"],
        ["Nomor kontak", "081234567890"],
        ["Kategori", "Mahasiswa"],
        ["Nomor rekening", "BSS-2025-0182"],
        ["Status akun", "Aktif"],
      ]
    : [
        ["Ambang selisih berat", "2,00 %"],
        ["Kapasitas stok", "500 kg"],
        ["Presisi berat", "3 desimal"],
        ["Program donasi", "Aktif"],
        ["Batas file impor", "10 MB"],
        ["Sesi pengguna", "60 menit"],
      ];
  return (
    <section className="portal-card settings-card">
      {saved && (
        <div className="save-banner">
          <CheckCircle2 size={18} /> Perubahan berhasil disimpan.
        </div>
      )}
      <div className="settings-grid">
        {fields.map(([label, value], index) => (
          <label key={label}>
            {label}
            <input defaultValue={value} readOnly={isProfile && index >= 4} />
          </label>
        ))}
      </div>
      <div className="form-actions">
        <button className="button button-primary" onClick={() => setSaved(true)}>
          Simpan Perubahan
        </button>
      </div>
      {role === "admin" && (
        <div className="inline-notice compact">
          <AlertCircle size={17} /> Perubahan parameter akan dicatat pada Log Aktivitas.
        </div>
      )}
    </section>
  );
}

function ImportPanel({ members = false }: { members?: boolean }) {
  const [file, setFile] = useState(false);
  return (
    <>
      <div className="portal-stepper import-stepper">
        {["Unggah File", "Pemetaan Kolom", "Validasi", "Pratinjau", "Impor"].map((label, index) => (
          <button className={index === 0 ? "active" : ""} key={label}>
            <span>{index + 1}</span>
            {label}
          </button>
        ))}
      </div>
      <section className="portal-card upload-card">
        <span className="upload-icon">
          <UploadCloud size={29} />
        </span>
        <h2>{members ? "Unggah data keanggotaan" : "Unggah arsip historis"}</h2>
        <p>Format yang didukung: Excel atau CSV. Maksimal 10 MB.</p>
        <label className="button button-secondary">
          <input type="file" accept=".xlsx,.xls,.csv" onChange={() => setFile(true)} />
          <FileSpreadsheet size={17} /> Pilih File
        </label>
        {file && (
          <div className="file-selected">
            <FileSpreadsheet size={20} />
            <span>
              <strong>{members ? "data-anggota-bss.xlsx" : "arsip-bss-2020.xlsx"}</strong>
              <small>2,4 MB • Siap diproses</small>
            </span>
            <CheckCircle2 size={19} />
          </div>
        )}
      </section>
    </>
  );
}

function HandoverPage({ role }: { role: "nasabah" | "bendahara" }) {
  const [code, setCode] = useState("");
  const [stage, setStage] = useState<"code" | "verified" | "handed">("code");
  const [error, setError] = useState("");
  const [received, setReceived] = useState(false);
  const [copied, setCopied] = useState(false);
  const verificationCode = "824193";

  if (role === "nasabah") {
    return (
      <div className="handover-layout">
        <section className="portal-card handover-main">
          <div className="handover-title">
            <span>
              <HandCoins size={23} />
            </span>
            <div>
              <p className="eyebrow">Pengajuan PC-0051</p>
              <h2>Serah terima pencairan</h2>
              <p>Tunjukkan kode ini kepada Bendahara saat proses penyerahan dana.</p>
            </div>
          </div>
          {!received ? (
            <>
              <div className="verification-code">
                <small>Kode verifikasi penyerahan</small>
                <strong>{verificationCode}</strong>
                <button
                  onClick={() => {
                    void navigator.clipboard?.writeText(verificationCode);
                    setCopied(true);
                  }}
                >
                  <Copy size={15} /> {copied ? "Tersalin" : "Salin kode"}
                </button>
              </div>
              <div className="inline-notice compact">
                <AlertCircle size={17} />
                Jangan berikan kode sebelum bertemu Bendahara dan memastikan nominal pencairan
                sesuai.
              </div>
              <div className="two-way-status">
                <div className="complete">
                  <span>
                    <Check size={16} />
                  </span>
                  <div>
                    <strong>Diverifikasi Bendahara</strong>
                    <small>Hari ini, 10:32 WIB</small>
                  </div>
                </div>
                <div>
                  <span>2</span>
                  <div>
                    <strong>Konfirmasi Nasabah</strong>
                    <small>Konfirmasi setelah dana diterima</small>
                  </div>
                </div>
              </div>
              <button
                className="button button-primary button-wide"
                onClick={() => setReceived(true)}
              >
                Saya Sudah Menerima Dana
              </button>
            </>
          ) : (
            <div className="handover-success">
              <span>
                <CheckCircle2 size={29} />
              </span>
              <h2>Serah terima selesai</h2>
              <p>Konfirmasi dua arah telah lengkap. Pengajuan PC-0051 berstatus Dibayar.</p>
              <StatusBadge value="Dibayar" />
            </div>
          )}
        </section>
        <aside className="portal-card handover-summary">
          <h3>Ringkasan pencairan</h3>
          <div>
            <span>Nasabah</span>
            <strong>Alya Rahma</strong>
          </div>
          <div>
            <span>No. rekening</span>
            <strong>BSS-2025-0182</strong>
          </div>
          <div>
            <span>Nominal</span>
            <strong>Rp 50.000</strong>
          </div>
          <div>
            <span>Metode</span>
            <strong>Tunai</strong>
          </div>
          <div>
            <span>Status</span>
            <StatusBadge value={received ? "Dibayar" : "Diverifikasi"} />
          </div>
        </aside>
      </div>
    );
  }

  return (
    <div className="handover-layout">
      <section className="portal-card handover-main">
        <div className="handover-title">
          <span>
            <KeyRound size={23} />
          </span>
          <div>
            <p className="eyebrow">Verifikasi dua arah</p>
            <h2>Penyerahan dana kepada nasabah</h2>
            <p>Cocokkan identitas dan masukkan kode yang ditunjukkan oleh nasabah.</p>
          </div>
        </div>
        {stage === "code" && (
          <form
            className="code-form"
            onSubmit={(event) => {
              event.preventDefault();
              if (code !== verificationCode) {
                setError("Kode tidak cocok. Periksa kembali kode pada portal nasabah.");
                return;
              }
              setError("");
              setStage("verified");
            }}
          >
            <label>
              Kode verifikasi 6 digit
              <input
                inputMode="numeric"
                maxLength={6}
                value={code}
                className={error ? "field-error" : ""}
                onChange={(event) => {
                  setCode(event.target.value.replace(/\D/g, ""));
                  setError("");
                }}
                placeholder="000000"
              />
            </label>
            {error && <p className="field-error-text">{error}</p>}
            <button className="button button-primary button-wide" disabled={code.length !== 6}>
              Verifikasi Kode
            </button>
            <small>Kode demo prototipe: 824193</small>
          </form>
        )}
        {stage === "verified" && (
          <div className="verification-result">
            <span>
              <CheckCircle2 size={28} />
            </span>
            <h3>Kode dan identitas sesuai</h3>
            <p>Pastikan dana Rp 50.000 telah diserahkan kepada Alya Rahma.</p>
            <div className="confirm-impact">
              Setelah dikonfirmasi, sistem menunggu konfirmasi penerimaan dari nasabah.
            </div>
            <button
              className="button button-primary button-wide"
              onClick={() => setStage("handed")}
            >
              Konfirmasi Dana Telah Diserahkan
            </button>
          </div>
        )}
        {stage === "handed" && (
          <div className="handover-success">
            <span>
              <CheckCircle2 size={29} />
            </span>
            <h2>Penyerahan dicatat</h2>
            <p>Menunggu Alya Rahma mengonfirmasi bahwa dana sudah diterima.</p>
            <StatusBadge value="Menunggu konfirmasi Nasabah" />
          </div>
        )}
      </section>
      <aside className="portal-card handover-summary">
        <h3>Data penerima</h3>
        <div>
          <span>Pengajuan</span>
          <strong>PC-0051</strong>
        </div>
        <div>
          <span>Nasabah</span>
          <strong>Alya Rahma</strong>
        </div>
        <div>
          <span>No. rekening</span>
          <strong>BSS-2025-0182</strong>
        </div>
        <div>
          <span>Nominal</span>
          <strong>Rp 50.000</strong>
        </div>
        <div>
          <span>Saldo saat diajukan</span>
          <strong>Rp 100.000</strong>
        </div>
      </aside>
    </div>
  );
}

function PageBody({ role, page, config }: { role: RoleKey; page: string; config: PageConfig }) {
  if (page === "dashboard") return <Dashboard role={role} />;
  if (role === "petugas" && page === "input-setoran") return <DepositForm />;
  if (role === "nasabah" && page === "pencairan") return <WithdrawalForm />;
  if (config.kind === "settings") return <SettingsForm role={role} page={page} />;
  if (config.kind === "import") return <ImportPanel members={role === "admin"} />;
  if (config.kind === "report") return <ReportTable />;
  if (config.kind === "table") return <DataTable config={config} />;
  return <DataTable config={config} />;
}

export function PortalPage() {
  const params = useParams();
  const navigate = useNavigate();
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const [actionOpen, setActionOpen] = useState(false);
  const role = params.role as RoleKey;
  const page = params.page || "dashboard";

  if (!roles[role]) return <Navigate to="/masuk" replace />;
  const roleConfig = roles[role];
  const config = pageConfigs[role][page];
  if (!config) return <Navigate to={`/portal/${role}/dashboard`} replace />;

  const action = config.action;
  const actionTarget =
    role === "petugas" && page === "dashboard" ? `/portal/${role}/input-setoran` : undefined;

  function handleAction() {
    if (!action) return;
    if (actionTarget) {
      navigate(actionTarget);
      return;
    }
    if (action.includes("Ekspor")) {
      const csv = [config.columns || [], ...(config.rows || [])]
        .map((row) => row.map((cell) => `"${cell}"`).join(","))
        .join("\n");
      const url = URL.createObjectURL(new Blob([csv], { type: "text/csv" }));
      const link = document.createElement("a");
      link.href = url;
      link.download = "laporan-bss.csv";
      link.click();
      URL.revokeObjectURL(url);
      return;
    }
    setActionOpen(true);
  }

  return (
    <div className="portal-shell">
      <aside className={`portal-sidebar ${sidebarOpen ? "open" : ""}`}>
        <div className="sidebar-brand">
          <Brand inverted hideIcon />
          <button onClick={() => setSidebarOpen(false)} aria-label="Tutup menu" />
        </div>
        <div className="role-summary">
          <span>
            {roleConfig.user
              .split(" ")
              .map((v) => v[0])
              .slice(0, 2)
              .join("")}
          </span>
          <div>
            <strong>{roleConfig.user}</strong>
            <small>{roleConfig.label}</small>
          </div>
        </div>
        <nav className="portal-nav">
          <p>Menu Utama</p>
          {roleConfig.menus.map(({ slug, label, icon: Icon }) => (
            <NavLink
              key={slug}
              to={`/portal/${role}/${slug}`}
              onClick={() => setSidebarOpen(false)}
            >
              {slug !== "dashboard" && <Icon size={18} />}
              <span>{label}</span>
              {slug === "pendaftaran" && <b>12</b>}
            </NavLink>
          ))}
        </nav>
        <div className="sidebar-help">
          <span>
            <AlertCircle size={18} />
          </span>
          <strong>Butuh bantuan?</strong>
          <p>Lihat panduan penggunaan portal BSS.</p>
          <button>Buka panduan</button>
        </div>
        <Link className="sidebar-logout" to="/masuk">
          <LogOut size={17} /> Keluar dari portal
        </Link>
      </aside>
      {sidebarOpen && (
        <button
          className="sidebar-overlay"
          onClick={() => setSidebarOpen(false)}
          aria-label="Tutup menu"
        />
      )}
      <div className="portal-main">
        <header className="portal-topbar">
          <button className="portal-menu-button" onClick={() => setSidebarOpen(true)}>
            <Menu size={21} />
          </button>
          <div>
            <span>Portal {roleConfig.label}</span>
            <ChevronRight size={13} />
            <strong>{config.title}</strong>
          </div>
          <div className="topbar-actions">
            <button>
              <Bell size={19} />
              <span />
            </button>
            <button className="topbar-user">
              <span>
                {roleConfig.user
                  .split(" ")
                  .map((v) => v[0])
                  .slice(0, 2)
                  .join("")}
              </span>
              <div>
                <strong>{roleConfig.user}</strong>
                <small>{roleConfig.label}</small>
              </div>
              <ChevronDown size={14} />
            </button>
          </div>
        </header>
        <main className="portal-content">
          <div className="portal-page-heading">
            <div>
              <p>{roleConfig.label}</p>
              <h1>{config.title}</h1>
              <span>{config.description}</span>
            </div>
            {action && config.kind !== "settings" && (
              <button className="button button-primary" onClick={handleAction}>
                {action.includes("Ekspor") ? <Download size={17} /> : <Plus size={17} />}
                {action}
              </button>
            )}
          </div>
          <PageBody key={`${role}-${page}`} role={role} page={page} config={config} />
        </main>
      </div>
      {actionOpen && action && <ActionModal title={action} onClose={() => setActionOpen(false)} />}
    </div>
  );
}
