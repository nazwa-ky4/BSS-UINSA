import {
  Archive,
  Banknote,
  BookOpen,
  CircleDollarSign,
  ClipboardCheck,
  FileBarChart,
  Gauge,
  History,
  LayoutDashboard,
  NotebookTabs,
  PackageCheck,
  ReceiptText,
  ShieldCheck,
  Tags,
  UserCheck,
  Users,
  WalletCards,
  type LucideIcon,
} from "lucide-react";

export type RoleKey = "nasabah" | "petugas" | "bendahara" | "admin" | "ketua";

export type MenuItem = {
  slug: string;
  label: string;
  icon: LucideIcon;
};

export type RoleConfig = {
  label: string;
  user: string;
  description: string;
  menus: MenuItem[];
};

export const roles: Record<RoleKey, RoleConfig> = {
  nasabah: {
    label: "Nasabah",
    user: "Alya Rahma",
    description: "Pantau setoran, saldo, dan pencairan milik Anda.",
    menus: [
      { slug: "dashboard", label: "Dashboard", icon: LayoutDashboard },
      { slug: "buku-tabungan", label: "Buku Tabungan", icon: BookOpen },
      { slug: "pencairan", label: "Pencairan Saldo", icon: WalletCards },
      { slug: "harga-acuan", label: "Sandi dan Harga", icon: Tags },
      { slug: "profil", label: "Profil Saya", icon: UserCheck },
    ],
  },
  petugas: {
    label: "Petugas Piket",
    user: "Fikri Ramadhan",
    description: "Catat pemeriksaan dan penimbangan setoran.",
    menus: [
      { slug: "dashboard", label: "Dashboard", icon: LayoutDashboard },
      { slug: "input-setoran", label: "Input Setoran", icon: PackageCheck },
      { slug: "riwayat-setoran", label: "Riwayat Setoran", icon: History },
      { slug: "harga-acuan", label: "Sandi dan Harga", icon: Tags },
    ],
  },
  bendahara: {
    label: "Bendahara",
    user: "Nabila Putri",
    description: "Kelola verifikasi, periode, pencairan, dan rekap.",
    menus: [
      { slug: "dashboard", label: "Dashboard", icon: LayoutDashboard },
      { slug: "pendaftaran", label: "Pendaftaran", icon: UserCheck },
      { slug: "harga-acuan", label: "Sandi dan Harga", icon: Tags },
      { slug: "periode", label: "Periode Pengepulan", icon: ClipboardCheck },
      { slug: "pencairan", label: "Pencairan", icon: Banknote },
      { slug: "buku-tabungan", label: "Buku Tabungan", icon: NotebookTabs },
      { slug: "kas", label: "Kas BSS", icon: CircleDollarSign },
      { slug: "impor", label: "Impor Data", icon: Archive },
      { slug: "laporan", label: "Rekap & Laporan", icon: FileBarChart },
    ],
  },
  admin: {
    label: "Admin",
    user: "Dimas Akbar",
    description: "Kelola master data, pengguna, dan parameter sistem.",
    menus: [
      { slug: "dashboard", label: "Dashboard", icon: LayoutDashboard },
      { slug: "harga-acuan", label: "Sandi dan Harga", icon: Tags },
      { slug: "pengguna", label: "Pengguna & Peran", icon: Users },
      { slug: "buku-tabungan", label: "Buku Tabungan Nasabah", icon: NotebookTabs },
      { slug: "impor", label: "Impor Data Keanggotaan", icon: Archive },
      { slug: "audit", label: "Log Aktivitas", icon: ShieldCheck },
    ],
  },
  ketua: {
    label: "Ketua",
    user: "Dr. Ahmad Fauzan",
    description: "Sahkan periode dan pantau operasional BSS.",
    menus: [
      { slug: "dashboard", label: "Dashboard", icon: LayoutDashboard },
      { slug: "pengesahan", label: "Pengesahan Periode", icon: ClipboardCheck },
      { slug: "buku-tabungan", label: "Buku Tabungan", icon: BookOpen },
      { slug: "harga-acuan", label: "Sandi dan Harga", icon: Tags },
      { slug: "buku-kas", label: "Buku Kas BSS", icon: ReceiptText },
      { slug: "laporan", label: "Rekap & Laporan", icon: Gauge },
      { slug: "audit", label: "Audit Log", icon: ShieldCheck },
    ],
  },
};

export type PageConfig = {
  title: string;
  description: string;
  action?: string;
  kind?: "dashboard" | "table" | "form" | "settings" | "import" | "report";
  columns?: string[];
  rows?: string[][];
  crud?: CrudConfig;
};

export type CrudField = {
  key: string;
  label: string;
  type?: "text" | "date" | "number" | "select" | "email" | "password";
  options?: string[];
  createOnly?: boolean;
  optional?: boolean;
  placeholder?: string;
};

export type CrudConfig = {
  addLabel: string;
  noun: string;
  fields: CrudField[];
  toRow: (values: Record<string, string>, old: string[] | undefined, count: number) => string[];
  toValues: (row: string[]) => Record<string, string>;
  deleteNote?: string;
  reasonRequired?: boolean;
  softDelete?: (
    row: string[],
  ) => { index: number; value: string; label: string; note: string } | null;
  validate?: (values: Record<string, string>, rows: string[][], old?: string[]) => string | null;
  blockDelete?: (row: string[]) => string | null;
};

const MONTHS = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
const fmtDate = (iso: string) => {
  const [y, m, d] = iso.split("-");
  return y && m && d ? `${d} ${MONTHS[Number(m) - 1]} ${y}` : iso;
};
const isoDate = (text: string) => {
  const [d, m, y] = text.split(" ");
  const i = MONTHS.indexOf(m);
  return i < 0 ? "" : `${y}-${String(i + 1).padStart(2, "0")}-${d.padStart(2, "0")}`;
};
const rupiah = (n: string | number) => `Rp ${Number(n).toLocaleString("id-ID")}`;
const digits = (t: string) => t.replace(/\D/g, "");

const kasCrud: CrudConfig = {
  addLabel: "Tambah Transaksi Kas",
  noun: "transaksi kas",
  fields: [
    { key: "tanggal", label: "Tanggal", type: "date" },
    { key: "jenis", label: "Jenis", type: "select", options: ["Pemasukan", "Pengeluaran"] },
    { key: "keterangan", label: "Keterangan", placeholder: "Contoh: Penjualan periode" },
    {
      key: "referensi",
      label: "Referensi",
      optional: true,
      placeholder: "Opsional, jika tersedia",
    },
    { key: "nominal", label: "Nominal (Rp)", type: "number", placeholder: "Contoh: 50000" },
  ],
  toRow: (v, old, count) => [
    fmtDate(v.tanggal),
    v.referensi || old?.[1] || `KAS-${String(count + 1).padStart(4, "0")}`,
    v.keterangan,
    v.jenis === "Pemasukan" ? rupiah(v.nominal) : "—",
    v.jenis === "Pengeluaran" ? rupiah(v.nominal) : "—",
    "Tercatat",
  ],
  toValues: (r) => ({
    tanggal: isoDate(r[0]),
    jenis: r[3] !== "—" ? "Pemasukan" : "Pengeluaran",
    keterangan: r[2],
    referensi: r[1],
    nominal: digits(r[3] !== "—" ? r[3] : r[4]),
  }),
};

const sandiCrud: CrudConfig = {
  addLabel: "Tambah Sandi",
  noun: "sandi",
  fields: [
    { key: "jenis", label: "Jenis", placeholder: "Contoh: Kardus" },
    {
      key: "kategori",
      label: "Kategori",
      type: "select",
      options: ["Kertas", "Plastik", "Logam", "Kaca", "Lainnya"],
    },
    { key: "kode", label: "Kode", placeholder: "Contoh: A01" },
    { key: "harga", label: "Harga (Rp/kg)", type: "number", placeholder: "Contoh: 1000" },
  ],
  toRow: (v) => [v.jenis, v.kategori, v.kode, `${rupiah(v.harga)}/kg`],
  validate: (v, rows, old) =>
    rows.some((r) => r !== old && r[2].toLowerCase() === v.kode.trim().toLowerCase())
      ? `Kode sandi ${v.kode} sudah digunakan. Gunakan kode lain.`
      : Number(v.harga) <= 0
        ? "Harga acuan tidak valid."
        : null,
  blockDelete: (r) =>
    ["A01", "A04", "B03"].includes(r[2])
      ? `Sandi ${r[2]} sudah digunakan oleh transaksi, sehingga tidak dapat dihapus permanen untuk menjaga riwayat transaksi.`
      : null,
  toValues: (r) => ({ jenis: r[0], kategori: r[1], kode: r[2], harga: digits(r[3]) }),
};

const tabunganCrud: CrudConfig = {
  addLabel: "Tambah Buku Tabungan",
  noun: "buku tabungan",
  fields: [
    { key: "rek", label: "No. Rekening", placeholder: "Contoh: BSS-2025-0200" },
    { key: "nama", label: "Nasabah" },
    {
      key: "kategori",
      label: "Kategori",
      type: "select",
      options: ["Mahasiswa", "Dosen", "Tendik"],
    },
    { key: "fix", label: "Saldo Fix (Rp)", type: "number" },
    { key: "tersedia", label: "Saldo Tersedia (Rp)", type: "number" },
    { key: "status", label: "Status", type: "select", options: ["Aktif", "Nonaktif"] },
  ],
  reasonRequired: true,
  validate: (v, rows, old) =>
    rows.some((r) => r !== old && r[0] === v.rek.trim())
      ? `No. Rekening ${v.rek} sudah digunakan.`
      : null,
  softDelete: () => ({
    index: 5,
    value: "Dibatalkan",
    label: "Batalkan",
    note: "Penghapusan permanen histori keuangan tidak dilakukan. Catatan asal dipertahankan dan ditandai Dibatalkan, lalu tindakan dicatat pada audit log beserta alasannya.",
  }),
  toRow: (v) => [v.rek, v.nama, v.kategori, rupiah(v.fix), rupiah(v.tersedia), v.status],
  toValues: (r) => ({
    rek: r[0],
    nama: r[1],
    kategori: r[2],
    fix: digits(r[3]),
    tersedia: digits(r[4]),
    status: r[5],
  }),
};

const userCrud: CrudConfig = {
  addLabel: "Tambah Pengguna",
  noun: "pengguna",
  fields: [
    { key: "nama", label: "Nama Lengkap" },
    { key: "email", label: "Email", type: "email", createOnly: true },
    {
      key: "peran",
      label: "Peran",
      type: "select",
      options: ["Nasabah", "Petugas", "Bendahara", "Ketua"],
    },
    { key: "status", label: "Status", type: "select", options: ["Aktif", "Nonaktif"] },
    { key: "password", label: "Kata Sandi Sementara", type: "password", createOnly: true },
  ],
  toRow: (v, old, count) => [
    old?.[0] ?? `USR-${String(200 + count).padStart(4, "0")}`,
    v.nama,
    v.peran,
    v.status,
    old?.[4] ?? "Baru dibuat",
  ],
  toValues: (r) => ({ nama: r[1], peran: r[2], status: r[3] }),
  softDelete: (r) =>
    r[2] === "Nasabah"
      ? {
          index: 3,
          value: "Nonaktif",
          label: "Nonaktifkan",
          note: "Nasabah mengundurkan diri: akun dinonaktifkan dan tidak dapat dipakai untuk login. Identitas akun, buku tabungan, dan seluruh riwayat transaksi tetap tersimpan.",
        }
      : null,
  deleteNote: "Akun anggota BSS ini akan dihapus dari sistem.",
};

export const reportPeriods = ["Juni 2025", "Mei 2025", "April 2025"];
export const reportData: Record<string, string[][]> = {
  "Juni 2025": [
    ["Kardus", "Kertas", "A01", "Rp 1.000/kg"],
    ["Kertas HVS", "Kertas", "A04", "Rp 1.500/kg"],
    ["Botol PET", "Plastik", "B03", "Rp 2.500/kg"],
    ["Kaleng Aluminium", "Logam", "C02", "Rp 8.000/kg"],
  ],
  "Mei 2025": [
    ["Kardus", "Kertas", "A01", "Rp 900/kg"],
    ["Kertas HVS", "Kertas", "A04", "Rp 1.400/kg"],
    ["Botol PET", "Plastik", "B03", "Rp 2.300/kg"],
  ],
  "April 2025": [],
};

const commonRows = {
  deposits: [
    ["ST-240601", "12 Jun 2025", "A01", "Kertas", "2,50 kg", "Rp 2.500", "Menunggu pengepulan"],
    ["ST-240598", "10 Jun 2025", "B03", "Plastik", "1,80 kg", "Rp 4.500", "Terkunci"],
    ["ST-240571", "04 Jun 2025", "A04", "Kertas", "3,20 kg", "Rp 4.800", "Sudah dikepulkan"],
  ],
  users: [
    ["USR-0182", "Alya Rahma", "Nasabah", "Aktif", "12 Jun 2025"],
    ["USR-0041", "Fikri Ramadhan", "Petugas", "Aktif", "11 Jun 2025"],
    ["USR-0008", "Nabila Putri", "Bendahara", "Aktif", "10 Jun 2025"],
  ],
};

const sandiColumns = ["Jenis", "Kategori", "Kode", "Harga"];
const sandiRows = [
  ["Kardus", "Kertas", "A01", "Rp 1.000/kg"],
  ["Kertas HVS", "Kertas", "A04", "Rp 1.500/kg"],
  ["Botol PET", "Plastik", "B03", "Rp 2.500/kg"],
  ["Kaleng Aluminium", "Logam", "C02", "Rp 8.000/kg"],
];
const sandiHarga = (admin = false): PageConfig => ({
  title: "Sandi dan Harga",
  description: admin
    ? "Kelola jenis, kategori, kode, dan harga sampah. Hanya Admin yang dapat mengubah data."
    : "Daftar jenis, kategori, kode, dan harga sampah. Hanya Admin yang dapat mengubah data.",
  kind: "table",
  columns: sandiColumns,
  rows: sandiRows,
  crud: admin ? sandiCrud : undefined,
});

export const pageConfigs: Record<RoleKey, Record<string, PageConfig>> = {
  nasabah: {
    dashboard: {
      title: "Dashboard Nasabah",
      description: "Ringkasan saldo dan aktivitas tabungan Anda.",
      kind: "dashboard",
    },
    "buku-tabungan": {
      title: "Buku Tabungan Digital",
      description:
        "Cari, filter per kategori, dan buka menu titik tiga untuk rincian transaksi Anda.",
      kind: "table",
      columns: ["ID Setoran", "Tanggal", "Sandi", "Kategori", "Berat", "Estimasi", "Status"],
      rows: commonRows.deposits,
    },
    pencairan: {
      title: "Pencairan Saldo",
      description: "Ajukan pencairan dari Saldo Fix yang tersedia.",
      action: "Ajukan Pencairan",
      kind: "form",
    },
    "harga-acuan": sandiHarga(),
    profil: {
      title: "Profil Saya",
      description: "Periksa data akun dan informasi keanggotaan Anda.",
      action: "Simpan Perubahan",
      kind: "settings",
    },
  },
  petugas: {
    dashboard: {
      title: "Dashboard Petugas",
      description: "Pantau pelayanan dan setoran yang Anda catat hari ini.",
      action: "Input Setoran",
      kind: "dashboard",
    },
    "input-setoran": {
      title: "Input Setoran",
      description: "Catat nasabah, pemeriksaan awal, dan hasil penimbangan.",
      action: "Lanjut ke Konfirmasi",
      kind: "form",
    },
    "riwayat-setoran": {
      title: "Riwayat Setoran",
      description: "Setoran yang dibuat dan dapat Anda akses.",
      kind: "table",
      columns: ["ID Setoran", "Tanggal", "Nasabah", "Berat", "Estimasi", "Status"],
      rows: [
        ["ST-240601", "12 Jun 2025", "Alya Rahma", "2,50 kg", "Rp 2.500", "Menunggu"],
        ["ST-240600", "12 Jun 2025", "M. Iqbal", "5,20 kg", "Rp 8.750", "Menunggu"],
        ["ST-240598", "10 Jun 2025", "Siti Aminah", "1,80 kg", "Rp 4.500", "Terkunci"],
      ],
    },
    "harga-acuan": sandiHarga(),
  },
  bendahara: {
    dashboard: {
      title: "Dashboard Bendahara",
      description: "Tugas verifikasi dan ringkasan operasional yang perlu ditindaklanjuti.",
      kind: "dashboard",
    },
    pendaftaran: {
      title: "Pendaftaran Nasabah",
      description: "Periksa pendaftar baru dan aktifkan akun yang telah memenuhi persyaratan.",
      kind: "table",
      columns: ["Tanggal", "Nama", "Kategori", "Pembayaran", "Status", "Tindakan"],
      rows: [
        ["12 Jun 2025", "Rizka Amalia", "Mahasiswa", "Transfer", "Menunggu", "Periksa"],
        ["11 Jun 2025", "Bagus Pratama", "Mahasiswa", "Tunai", "Menunggu", "Periksa"],
        ["10 Jun 2025", "Dr. Nur Azizah", "Dosen", "Transfer", "Aktif", "Detail"],
      ],
    },
    "harga-acuan": sandiHarga(),
    periode: {
      title: "Periode Pengepulan",
      description: "Kelola cut-off, nota, perhitungan, dan pengajuan pengesahan.",
      action: "Buat Periode",
      kind: "table",
      columns: ["Periode", "Rentang Tanggal", "Total Berat", "Jumlah Setoran", "Status"],
      rows: [
        ["Juni II 2025", "11–20 Jun 2025", "42,80 kg", "18", "Terbuka"],
        ["Juni I 2025", "01–10 Jun 2025", "86,40 kg", "32", "Diajukan"],
        ["Mei II 2025", "16–25 Mei 2025", "108,70 kg", "41", "Final"],
      ],
    },
    pencairan: {
      title: "Pengajuan Pencairan",
      description: "Verifikasi saldo dan selesaikan pembayaran kepada nasabah.",
      kind: "table",
      columns: ["No. Pengajuan", "Nasabah", "Nominal", "Metode", "Tanggal", "Status"],
      rows: [
        ["PC-0051", "Alya Rahma", "Rp 50.000", "Transfer", "12 Jun 2025", "Diajukan"],
        ["PC-0050", "M. Iqbal", "Rp 75.000", "Tunai", "11 Jun 2025", "Diverifikasi"],
        ["PC-0049", "Siti Aminah", "Rp 40.000", "Transfer", "10 Jun 2025", "Dibayar"],
      ],
    },
    "buku-tabungan": {
      title: "Buku Tabungan Nasabah",
      description: "Cari dan pantau buku tabungan seluruh nasabah dalam mode baca.",
      kind: "table",
      columns: ["No. Rekening", "Nasabah", "Kategori", "Saldo Fix", "Tersedia", "Status"],
      rows: [
        ["BSS-2025-0182", "Alya Rahma", "Mahasiswa", "Rp 125.000", "Rp 100.000", "Aktif"],
        ["BSS-2024-0141", "M. Iqbal", "Mahasiswa", "Rp 210.500", "Rp 135.500", "Aktif"],
        ["BSS-2023-0098", "Siti Aminah", "Tendik", "Rp 88.000", "Rp 88.000", "Aktif"],
      ],
    },
    kas: {
      title: "Kas BSS",
      description: "Catat, ubah, dan hapus transaksi pemasukan dan pengeluaran Kas BSS.",
      kind: "table",
      columns: ["Tanggal", "Referensi", "Keterangan", "Masuk", "Keluar", "Status"],
      rows: [
        ["12 Jun 2025", "PG-0625-01", "Penjualan periode", "Rp 1.850.000", "—", "Tercatat"],
        ["12 Jun 2025", "PC-0049", "Pencairan Siti Aminah", "—", "Rp 40.000", "Dibayar"],
        ["10 Jun 2025", "REG-0182", "Biaya pendaftaran", "Rp 10.000", "—", "Tercatat"],
      ],
      crud: kasCrud,
    },
    impor: {
      title: "Impor Data Historis",
      description: "Unggah Excel/CSV, validasi anomali, lalu tinjau sebelum impor.",
      kind: "import",
    },
    laporan: {
      title: "Rekap & Laporan",
      description: "Rekap dan laporan keuangan BSS berdasarkan periode yang dipilih.",
      kind: "report",
    },
  },
  admin: {
    dashboard: {
      title: "Dashboard Admin",
      description: "Status master data, pengguna, parameter, dan aktivitas administrasi.",
      kind: "dashboard",
    },
    "buku-tabungan": {
      title: "Buku Tabungan Nasabah",
      description:
        "Kelola buku tabungan nasabah untuk memperbaiki kesalahan input petugas atau kesalahan data lainnya.",
      kind: "table",
      columns: ["No. Rekening", "Nasabah", "Kategori", "Saldo Fix", "Tersedia", "Status"],
      rows: [
        ["BSS-2025-0182", "Alya Rahma", "Mahasiswa", "Rp 125.000", "Rp 100.000", "Aktif"],
        ["BSS-2024-0141", "M. Iqbal", "Mahasiswa", "Rp 210.500", "Rp 135.500", "Aktif"],
        ["BSS-2023-0098", "Siti Aminah", "Tendik", "Rp 88.000", "Rp 88.000", "Aktif"],
      ],
      crud: tabunganCrud,
    },
    "harga-acuan": sandiHarga(true),
    pengguna: {
      title: "Pengguna & Peran",
      description:
        "Kelola akun anggota BSS (Ketua, Bendahara, Petugas) dan buat atau hapus akun nasabah langsung dari sistem.",
      kind: "table",
      columns: ["ID", "Nama", "Peran", "Status", "Aktivitas Terakhir"],
      rows: [
        ...commonRows.users,
        ["USR-0003", "Dr. Ahmad Fauzan", "Ketua", "Aktif", "09 Jun 2025"],
      ],
      crud: userCrud,
    },
    impor: {
      title: "Impor Data Keanggotaan",
      description:
        "Unggah, petakan, validasi, dan tinjau data anggota baru atau hasil migrasi sebelum diimpor, tanpa membuat anggota satu per satu.",
      kind: "import",
    },
    audit: {
      title: "Log Aktivitas / Audit",
      description: "Jejak perubahan penting beserta pengguna, waktu, dan alasannya.",
      kind: "table",
      columns: ["Waktu", "Pengguna", "Peran", "Aktivitas", "Objek", "Status"],
      rows: [
        ["12 Jun, 10:42", "Dimas Akbar", "Admin", "Ubah harga acuan", "A01", "Berhasil"],
        ["12 Jun, 09:18", "Fikri Ramadhan", "Petugas", "Buat setoran", "ST-240601", "Berhasil"],
        ["11 Jun, 15:30", "Dimas Akbar", "Admin", "Aktifkan pengguna", "USR-0182", "Berhasil"],
      ],
    },
  },
  ketua: {
    dashboard: {
      title: "Dashboard Ketua",
      description: "Periode menunggu pengesahan dan ringkasan pemantauan operasional.",
      kind: "dashboard",
    },
    pengesahan: {
      title: "Pengesahan Periode",
      description: "Tinjau nota, alokasi, tarif operasional, dan rekonsiliasi sebelum Final.",
      kind: "table",
      columns: ["Periode", "Cut-off", "Total Nota", "Selisih", "Tarif/kg", "Tindakan"],
      rows: [
        ["Juni I 2025", "10 Jun 2025", "Rp 1.850.000", "0,80 kg", "Rp 250", "Menunggu"],
        ["Mei II 2025", "25 Mei 2025", "Rp 1.420.000", "0,35 kg", "Rp 250", "Final"],
        ["Mei I 2025", "10 Mei 2025", "Rp 1.280.000", "0,20 kg", "Rp 225", "Final"],
      ],
    },
    "buku-tabungan": {
      title: "Buku Tabungan Nasabah",
      description: "Pantau saldo dan transaksi nasabah dalam mode baca.",
      kind: "table",
      columns: ["No. Rekening", "Nasabah", "Setoran", "Saldo Fix", "Tersedia", "Status"],
      rows: [
        ["BSS-2025-0182", "Alya Rahma", "12", "Rp 125.000", "Rp 100.000", "Aktif"],
        ["BSS-2024-0141", "M. Iqbal", "21", "Rp 210.500", "Rp 135.500", "Aktif"],
        ["BSS-2023-0098", "Siti Aminah", "18", "Rp 88.000", "Rp 88.000", "Aktif"],
      ],
    },
    "harga-acuan": sandiHarga(),
    "buku-kas": {
      title: "Buku Kas BSS",
      description: "Pantau pemasukan, pengeluaran, kas sosial, dan posisi kas.",
      kind: "table",
      columns: ["Tanggal", "Referensi", "Keterangan", "Debit", "Kredit", "Saldo"],
      rows: [
        ["12 Jun 2025", "PG-0625-01", "Penjualan periode", "Rp 1.850.000", "—", "Rp 3.425.000"],
        ["12 Jun 2025", "PC-0049", "Pencairan nasabah", "—", "Rp 40.000", "Rp 3.385.000"],
        ["10 Jun 2025", "OP-0018", "Operasional", "Rp 51.000", "—", "Rp 3.425.000"],
      ],
    },
    laporan: {
      title: "Rekap & Laporan",
      description: "Rekap dan laporan keuangan BSS berdasarkan periode yang dipilih.",
      kind: "report",
    },
    audit: {
      title: "Audit Log",
      description: "Pantau jejak aktivitas kritikal dalam mode hanya baca.",
      kind: "table",
      columns: ["Waktu", "Pengguna", "Peran", "Aktivitas", "Objek", "Status"],
      rows: [
        ["12 Jun, 10:42", "Dimas Akbar", "Admin", "Ubah harga acuan", "A01", "Berhasil"],
        ["12 Jun, 09:18", "Fikri Ramadhan", "Petugas", "Buat setoran", "ST-240601", "Berhasil"],
      ],
    },
  },
};
