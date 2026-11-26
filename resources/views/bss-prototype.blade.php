@php
    $publicPrices = [
        ['A01', 'Kardus', 'Kertas', 'Rp 1.000/kg', '1 Juni 2025'],
        ['A04', 'Kertas HVS', 'Kertas', 'Rp 1.500/kg', '1 Juni 2025'],
        ['B03', 'Botol PET', 'Plastik', 'Rp 2.500/kg', '1 Juni 2025'],
        ['C02', 'Kaleng Aluminium', 'Logam', 'Rp 8.000/kg', '1 Juni 2025'],
    ];

    $roleKey = explode('/', $path)[1] ?? '';
    $roles = [
        'nasabah' => [
            'name' => 'Alya Rahma',
            'initials' => 'AR',
            'label' => 'Nasabah',
            'menu' => [
                ['Dashboard', '/portal/nasabah/dashboard'],
                ['Buku Tabungan', '/portal/nasabah/buku-tabungan'],
                ['Pencairan Saldo', '/portal/nasabah/pencairan'],
                ['Sandi dan Harga', '/portal/nasabah/harga-acuan'],
                ['Profil Saya', '/portal/nasabah/profil'],
            ],
        ],
        'petugas' => [
            'name' => 'Fikri Ramadhan',
            'initials' => 'FR',
            'label' => 'Petugas Piket',
            'menu' => [
                ['Dashboard', '/portal/petugas/dashboard'],
                ['Input Setoran', '/portal/petugas/input-setoran'],
                ['Riwayat Setoran', '/portal/petugas/riwayat-setoran'],
                ['Sandi dan Harga', '/portal/petugas/harga-acuan'],
            ],
        ],
        'bendahara' => [
            'name' => 'Nabila Putri',
            'initials' => 'NP',
            'label' => 'Bendahara',
            'menu' => [
                ['Dashboard', '/portal/bendahara/dashboard'],
                ['Pendaftaran · 12', '/portal/bendahara/pendaftaran'],
                ['Sandi dan Harga', '/portal/bendahara/harga-acuan'],
                ['Periode Pengepulan', '/portal/bendahara/periode'],
                ['Pencairan', '/portal/bendahara/pencairan'],
                ['Buku Tabungan', '/portal/bendahara/buku-tabungan'],
                ['Kas BSS', '/portal/bendahara/kas'],
                ['Impor Data', '/portal/bendahara/impor'],
                ['Rekap & Laporan', '/portal/bendahara/laporan'],
            ],
        ],
        'admin' => [
            'name' => 'Dimas Akbar',
            'initials' => 'DA',
            'label' => 'Admin',
            'menu' => [
                ['Dashboard', '/portal/admin/dashboard'],
                ['Sandi dan Harga', '/portal/admin/harga-acuan'],
                ['Pengguna & Peran', '/portal/admin/pengguna'],
                ['Buku Tabungan Nasabah', '/portal/admin/buku-tabungan'],
                ['Impor Data Keanggotaan', '/portal/admin/impor'],
                ['Log Aktivitas', '/portal/admin/audit'],
            ],
        ],
        'ketua' => [
            'name' => 'Dr. Ahmad Fauzan',
            'initials' => 'DA',
            'label' => 'Ketua',
            'menu' => [
                ['Dashboard', '/portal/ketua/dashboard'],
                ['Pengesahan Periode', '/portal/ketua/pengesahan'],
                ['Buku Tabungan', '/portal/ketua/buku-tabungan'],
                ['Sandi dan Harga', '/portal/ketua/harga-acuan'],
                ['Buku Kas BSS', '/portal/ketua/buku-kas'],
                ['Rekap & Laporan', '/portal/ketua/laporan'],
                ['Audit Log', '/portal/ketua/audit'],
            ],
        ],
    ];

    $dashboardData = [
        'nasabah' => [
            'title' => 'Dashboard Nasabah',
            'description' => 'Ringkasan saldo dan aktivitas tabungan Anda.',
            'metrics' => [
                ['Saldo Rupiah Fix', 'Rp 125.000', 'Nilai yang sudah pasti'],
                ['Saldo Ditahan', 'Rp 25.000', 'Pengajuan belum dibayar'],
                ['Saldo Tersedia', 'Rp 100.000', 'Saldo Fix dikurangi saldo ditahan'],
                ['Sampah Menunggu Setoran', '42,50 kg', 'Estimasi Rupiah: Rp48.500,-'],
            ],
            'activity' => [
                ['Setoran kardus tercatat', '2,50 kg · Estimasi Rp 2.500', 'Menunggu'],
                ['Periode Mei II disahkan', 'Nilai pasti masuk ke Saldo Fix', 'Final'],
                ['Pencairan PC-0042', 'Rp 25.000 melalui transfer', 'Dibayar'],
            ],
        ],
        'petugas' => [
            'title' => 'Dashboard Petugas',
            'description' => 'Pantau pelayanan dan setoran yang Anda catat hari ini.',
            'metrics' => [
                ['Setoran Hari Ini', '8', 'Transaksi berhasil dicatat'],
                ['Total Berat', '24,80 kg', 'Akumulasi hari ini'],
                ['Menunggu Pengepulan', '18', 'Setoran belum terkunci'],
                ['Perlu Diperiksa', '2', 'Data membutuhkan perhatian'],
            ],
            'activity' => [
                ['ST-240601 · Alya Rahma', 'Kardus · 2,50 kg', 'Menunggu'],
                ['ST-240600 · M. Iqbal', 'Campuran · 5,20 kg', 'Menunggu'],
                ['ST-240598 · Siti Aminah', 'Botol PET · 1,80 kg', 'Terkunci'],
            ],
        ],
        'bendahara' => [
            'title' => 'Dashboard Bendahara',
            'description' => 'Tugas verifikasi dan ringkasan operasional yang perlu ditindaklanjuti.',
            'metrics' => [
                ['Pendaftaran', '12', 'Menunggu verifikasi'],
                ['Periode Berjalan', '1', 'Draf Juni II 2025'],
                ['Pencairan', '5', 'Perlu ditindaklanjuti'],
                ['Saldo Kas BSS', 'Rp 3.385.000', 'Posisi kas tercatat'],
            ],
            'activity' => [
                ['Verifikasi Rizka Amalia', 'Bukti pembayaran telah diunggah', 'Periksa'],
                ['Pencairan PC-0051', 'Alya Rahma · Rp 50.000', 'Diajukan'],
                ['Periode Juni I 2025', 'Menunggu keputusan Ketua', 'Diajukan'],
            ],
        ],
        'admin' => [
            'title' => 'Dashboard Admin',
            'description' => 'Status master data, pengguna, parameter, dan aktivitas administrasi.',
            'metrics' => [
                ['Pengguna Aktif', '248', 'Seluruh peran'],
                ['Master Sandi', '55', '52 aktif, 3 nonaktif'],
                ['Anomali Impor', '7', 'Perlu ditinjau'],
                ['Aktivitas Hari Ini', '24', 'Perubahan tercatat'],
            ],
            'activity' => [
                ['Impor arsip 2020', '7 baris ditandai anomali', 'Periksa'],
                ['Pengguna USR-0182', 'Akun diaktifkan oleh Admin', 'Selesai'],
                ['Parameter kapasitas', 'Diperbarui 2 jam lalu', 'Tercatat'],
            ],
        ],
        'ketua' => [
            'title' => 'Dashboard Ketua',
            'description' => 'Periode menunggu pengesahan dan ringkasan pemantauan operasional.',
            'metrics' => [
                ['Menunggu Pengesahan', '1', 'Juni I 2025'],
                ['Setoran Bulan Ini', '50', '129,20 kg tercatat'],
                ['Posisi Kas', 'Rp 3.385.000', 'Data terakhir tercatat'],
                ['Periode Final', '10', 'Tahun berjalan'],
            ],
            'activity' => [
                ['Periode Juni I 2025', 'Nota Rp 1.850.000 · Selisih 0,80 kg', 'Tinjau'],
                ['Laporan Mei 2025', 'Rekap bulanan telah Final', 'Tersedia'],
                ['Posisi kas BSS', 'Terakhir diperbarui hari ini', 'Tercatat'],
            ],
        ],
    ];

    $tablePages = [
        'portal/nasabah/buku-tabungan' => [
            'title' => 'Buku Tabungan Digital', 'role' => 'Nasabah',
            'description' => 'Cari, filter per kategori, dan buka rincian transaksi Anda.',
            'headers' => ['ID Setoran', 'Tanggal', 'Sandi', 'Kategori', 'Berat', 'Estimasi', 'Status'],
            'rows' => [
                ['ST-240601', '12 Jun 2025', 'A01', 'Kertas', '2,50 kg', 'Rp 2.500', 'Menunggu pengepulan'],
                ['ST-240598', '10 Jun 2025', 'B03', 'Plastik', '1,80 kg', 'Rp 4.500', 'Terkunci'],
                ['ST-240571', '04 Jun 2025', 'A04', 'Kertas', '3,20 kg', 'Rp 4.800', 'Sudah dikepulkan'],
            ],
        ],
        'portal/nasabah/harga-acuan' => [
            'title' => 'Sandi dan Harga', 'role' => 'Nasabah',
            'description' => 'Daftar jenis, kategori, kode, dan harga sampah.',
            'headers' => ['Jenis', 'Kategori', 'Kode', 'Harga'],
            'rows' => [['Kardus', 'Kertas', 'A01', 'Rp 1.000/kg'], ['Kertas HVS', 'Kertas', 'A04', 'Rp 1.500/kg'], ['Botol PET', 'Plastik', 'B03', 'Rp 2.500/kg'], ['Kaleng Aluminium', 'Logam', 'C02', 'Rp 8.000/kg']],
        ],
        'portal/petugas/riwayat-setoran' => [
            'title' => 'Riwayat Setoran', 'role' => 'Petugas Piket',
            'description' => 'Setoran yang dibuat dan dapat Anda akses.',
            'headers' => ['ID Setoran', 'Tanggal', 'Nasabah', 'Berat', 'Estimasi', 'Status'],
            'rows' => [['ST-240601', '12 Jun 2025', 'Alya Rahma', '2,50 kg', 'Rp 2.500', 'Menunggu'], ['ST-240600', '12 Jun 2025', 'M. Iqbal', '5,20 kg', 'Rp 8.750', 'Menunggu'], ['ST-240598', '10 Jun 2025', 'Siti Aminah', '1,80 kg', 'Rp 4.500', 'Terkunci']],
        ],
        'portal/petugas/harga-acuan' => [
            'title' => 'Sandi dan Harga', 'role' => 'Petugas Piket',
            'description' => 'Daftar jenis, kategori, kode, dan harga sampah. Hanya Admin yang dapat mengubah data.',
            'headers' => ['Jenis', 'Kategori', 'Kode', 'Harga'],
            'rows' => [['Kardus', 'Kertas', 'A01', 'Rp 1.000/kg'], ['Kertas HVS', 'Kertas', 'A04', 'Rp 1.500/kg'], ['Botol PET', 'Plastik', 'B03', 'Rp 2.500/kg'], ['Kaleng Aluminium', 'Logam', 'C02', 'Rp 8.000/kg']],
        ],
        'portal/bendahara/pendaftaran' => [
            'title' => 'Pendaftaran Nasabah', 'role' => 'Bendahara',
            'description' => 'Periksa pendaftar baru dan aktifkan akun yang telah memenuhi persyaratan.',
            'headers' => ['Tanggal', 'Nama', 'Kategori', 'Pembayaran', 'Status'],
            'rows' => [['12 Jun 2025', 'Rizka Amalia', 'Mahasiswa', 'Transfer', 'Menunggu'], ['11 Jun 2025', 'Bagus Pratama', 'Mahasiswa', 'Tunai', 'Menunggu'], ['10 Jun 2025', 'Dr. Nur Azizah', 'Dosen', 'Transfer', 'Aktif']],
        ],
        'portal/bendahara/harga-acuan' => [
            'title' => 'Sandi dan Harga', 'role' => 'Bendahara',
            'description' => 'Daftar jenis, kategori, kode, dan harga sampah. Hanya Admin yang dapat mengubah data.',
            'headers' => ['Jenis', 'Kategori', 'Kode', 'Harga'],
            'rows' => [['Kardus', 'Kertas', 'A01', 'Rp 1.000/kg'], ['Kertas HVS', 'Kertas', 'A04', 'Rp 1.500/kg'], ['Botol PET', 'Plastik', 'B03', 'Rp 2.500/kg'], ['Kaleng Aluminium', 'Logam', 'C02', 'Rp 8.000/kg']],
        ],
        'portal/bendahara/pencairan' => [
            'title' => 'Pengajuan Pencairan', 'role' => 'Bendahara',
            'description' => 'Verifikasi saldo dan selesaikan pembayaran kepada nasabah.',
            'headers' => ['No. Pengajuan', 'Nasabah', 'Nominal', 'Metode', 'Tanggal', 'Status'],
            'rows' => [['PC-0051', 'Alya Rahma', 'Rp 50.000', 'Transfer', '12 Jun 2025', 'Diajukan'], ['PC-0050', 'M. Iqbal', 'Rp 75.000', 'Tunai', '11 Jun 2025', 'Diverifikasi'], ['PC-0049', 'Siti Aminah', 'Rp 40.000', 'Transfer', '10 Jun 2025', 'Dibayar']],
        ],
        'portal/bendahara/buku-tabungan' => [
            'title' => 'Buku Tabungan Nasabah', 'role' => 'Bendahara',
            'description' => 'Cari dan pantau buku tabungan seluruh nasabah dalam mode baca.',
            'headers' => ['No. Rekening', 'Nasabah', 'Kategori', 'Saldo Fix', 'Tersedia', 'Status'],
            'rows' => [['BSS-2025-0182', 'Alya Rahma', 'Mahasiswa', 'Rp 125.000', 'Rp 100.000', 'Aktif'], ['BSS-2024-0141', 'M. Iqbal', 'Mahasiswa', 'Rp 210.500', 'Rp 135.500', 'Aktif'], ['BSS-2023-0098', 'Siti Aminah', 'Tendik', 'Rp 88.000', 'Rp 88.000', 'Aktif']],
        ],
        'portal/bendahara/kas' => [
            'title' => 'Kas BSS', 'role' => 'Bendahara',
            'description' => 'Catat, ubah, dan hapus transaksi pemasukan dan pengeluaran Kas BSS.',
            'headers' => ['Tanggal', 'Referensi', 'Keterangan', 'Masuk', 'Keluar', 'Status'],
            'rows' => [['12 Jun 2025', 'PG-0625-01', 'Penjualan periode', 'Rp 1.850.000', '—', 'Tercatat'], ['12 Jun 2025', 'PC-0049', 'Pencairan Siti Aminah', '—', 'Rp 40.000', 'Dibayar'], ['10 Jun 2025', 'REG-0182', 'Biaya pendaftaran', 'Rp 10.000', '—', 'Tercatat']],
        ],
        'portal/bendahara/laporan' => [
            'title' => 'Rekap & Laporan', 'role' => 'Bendahara',
            'description' => 'Rekap dan laporan keuangan BSS berdasarkan periode yang dipilih.',
            'headers' => ['Jenis', 'Kategori', 'Kode', 'Harga'],
            'rows' => [['Kardus', 'Kertas', 'A01', 'Rp 1.000/kg'], ['Kertas HVS', 'Kertas', 'A04', 'Rp 1.500/kg'], ['Botol PET', 'Plastik', 'B03', 'Rp 2.500/kg'], ['Kaleng Aluminium', 'Logam', 'C02', 'Rp 8.000/kg']],
        ],
        'portal/admin/harga-acuan' => [
            'title' => 'Sandi dan Harga', 'role' => 'Admin',
            'description' => 'Kelola jenis, kategori, kode, dan harga sampah. Hanya Admin yang dapat mengubah data.',
            'headers' => ['Jenis', 'Kategori', 'Kode', 'Harga'],
            'rows' => [['Kardus', 'Kertas', 'A01', 'Rp 1.000/kg'], ['Kertas HVS', 'Kertas', 'A04', 'Rp 1.500/kg'], ['Botol PET', 'Plastik', 'B03', 'Rp 2.500/kg'], ['Kaleng Aluminium', 'Logam', 'C02', 'Rp 8.000/kg']],
        ],
        'portal/admin/pengguna' => [
            'title' => 'Pengguna & Peran', 'role' => 'Admin',
            'description' => 'Kelola akun anggota BSS dan buat atau hapus akun nasabah langsung dari sistem.',
            'headers' => ['ID', 'Nama', 'Peran', 'Status', 'Aktivitas Terakhir'],
            'rows' => [['USR-0182', 'Alya Rahma', 'Nasabah', 'Aktif', '12 Jun 2025'], ['USR-0041', 'Fikri Ramadhan', 'Petugas', 'Aktif', '11 Jun 2025'], ['USR-0008', 'Nabila Putri', 'Bendahara', 'Aktif', '10 Jun 2025'], ['USR-0003', 'Dr. Ahmad Fauzan', 'Ketua', 'Aktif', '09 Jun 2025']],
        ],
        'portal/admin/buku-tabungan' => [
            'title' => 'Buku Tabungan Nasabah', 'role' => 'Admin',
            'description' => 'Kelola buku tabungan nasabah untuk memperbaiki kesalahan input petugas atau kesalahan data lainnya.',
            'headers' => ['No. Rekening', 'Nasabah', 'Kategori', 'Saldo Fix', 'Tersedia', 'Status'],
            'rows' => [['BSS-2025-0182', 'Alya Rahma', 'Mahasiswa', 'Rp 125.000', 'Rp 100.000', 'Aktif'], ['BSS-2024-0141', 'M. Iqbal', 'Mahasiswa', 'Rp 210.500', 'Rp 135.500', 'Aktif'], ['BSS-2023-0098', 'Siti Aminah', 'Tendik', 'Rp 88.000', 'Rp 88.000', 'Aktif']],
        ],
        'portal/admin/audit' => [
            'title' => 'Log Aktivitas / Audit', 'role' => 'Admin',
            'description' => 'Jejak perubahan penting beserta pengguna, waktu, dan alasannya.',
            'headers' => ['Waktu', 'Pengguna', 'Peran', 'Aktivitas', 'Objek', 'Status'],
            'rows' => [['12 Jun, 10:42', 'Dimas Akbar', 'Admin', 'Ubah harga acuan', 'A01', 'Berhasil'], ['12 Jun, 09:18', 'Fikri Ramadhan', 'Petugas', 'Buat setoran', 'ST-240601', 'Berhasil'], ['11 Jun, 15:30', 'Dimas Akbar', 'Admin', 'Aktifkan pengguna', 'USR-0182', 'Berhasil']],
        ],
        'portal/ketua/pengesahan' => [
            'title' => 'Pengesahan Periode', 'role' => 'Ketua',
            'description' => 'Tinjau nota, alokasi, tarif operasional, dan rekonsiliasi sebelum Final.',
            'headers' => ['Periode', 'Cut-off', 'Total Nota', 'Selisih', 'Tarif/kg', 'Status'],
            'rows' => [['Juni I 2025', '10 Jun 2025', 'Rp 1.850.000', '0,80 kg', 'Rp 250', 'Menunggu persetujuan'], ['Mei II 2025', '25 Mei 2025', 'Rp 1.420.000', '0,35 kg', 'Rp 250', 'Final'], ['Mei I 2025', '10 Mei 2025', 'Rp 1.280.000', '0,20 kg', 'Rp 225', 'Final']],
        ],
        'portal/ketua/buku-tabungan' => [
            'title' => 'Buku Tabungan Nasabah', 'role' => 'Ketua',
            'description' => 'Pantau saldo dan transaksi nasabah dalam mode baca.',
            'headers' => ['No. Rekening', 'Nasabah', 'Setoran', 'Saldo Fix', 'Tersedia', 'Status'],
            'rows' => [['BSS-2025-0182', 'Alya Rahma', '12', 'Rp 125.000', 'Rp 100.000', 'Aktif'], ['BSS-2024-0141', 'M. Iqbal', '21', 'Rp 210.500', 'Rp 135.500', 'Aktif'], ['BSS-2023-0098', 'Siti Aminah', '18', 'Rp 88.000', 'Rp 88.000', 'Aktif']],
        ],
        'portal/ketua/harga-acuan' => [
            'title' => 'Sandi dan Harga', 'role' => 'Ketua',
            'description' => 'Daftar jenis, kategori, kode, dan harga sampah. Hanya Admin yang dapat mengubah data.',
            'headers' => ['Jenis', 'Kategori', 'Kode', 'Harga'],
            'rows' => [['Kardus', 'Kertas', 'A01', 'Rp 1.000/kg'], ['Kertas HVS', 'Kertas', 'A04', 'Rp 1.500/kg'], ['Botol PET', 'Plastik', 'B03', 'Rp 2.500/kg'], ['Kaleng Aluminium', 'Logam', 'C02', 'Rp 8.000/kg']],
        ],
        'portal/ketua/buku-kas' => [
            'title' => 'Buku Kas BSS', 'role' => 'Ketua',
            'description' => 'Pantau pemasukan, pengeluaran, kas sosial, dan posisi kas.',
            'headers' => ['Tanggal', 'Referensi', 'Keterangan', 'Debit', 'Kredit', 'Saldo'],
            'rows' => [['12 Jun 2025', 'PG-0625-01', 'Penjualan periode', 'Rp 1.850.000', '—', 'Rp 3.425.000'], ['12 Jun 2025', 'PC-0049', 'Pencairan nasabah', '—', 'Rp 40.000', 'Rp 3.385.000'], ['10 Jun 2025', 'OP-0018', 'Operasional', 'Rp 51.000', '—', 'Rp 3.425.000']],
        ],
        'portal/ketua/laporan' => [
            'title' => 'Rekap & Laporan', 'role' => 'Ketua',
            'description' => 'Rekap dan laporan keuangan BSS berdasarkan periode yang dipilih.',
            'headers' => ['Jenis', 'Kategori', 'Kode', 'Harga'],
            'rows' => [['Kardus', 'Kertas', 'A01', 'Rp 1.000/kg'], ['Kertas HVS', 'Kertas', 'A04', 'Rp 1.500/kg'], ['Botol PET', 'Plastik', 'B03', 'Rp 2.500/kg'], ['Kaleng Aluminium', 'Logam', 'C02', 'Rp 8.000/kg']],
        ],
        'portal/ketua/audit' => [
            'title' => 'Audit Log', 'role' => 'Ketua',
            'description' => 'Pantau jejak aktivitas kritikal dalam mode hanya baca.',
            'headers' => ['Waktu', 'Pengguna', 'Peran', 'Aktivitas', 'Objek', 'Status'],
            'rows' => [['12 Jun, 10:42', 'Dimas Akbar', 'Admin', 'Ubah harga acuan', 'A01', 'Berhasil'], ['12 Jun, 09:18', 'Fikri Ramadhan', 'Petugas', 'Buat setoran', 'ST-240601', 'Berhasil']],
        ],
    ];

    $isPortal = str_starts_with($path, 'portal/');
    $role = $roles[$roleKey] ?? $roles['nasabah'];
    $dashboard = $dashboardData[$roleKey] ?? $dashboardData['nasabah'];
    $tablePage = $tablePages[$path] ?? null;
    $screenTitles = [
        'daftar' => 'Pendaftaran Nasabah',
        'cara-daftar' => 'Cara Pendaftaran',
        'profil' => 'Profil BSS',
        'harga-acuan' => 'Harga Acuan',
        'masuk' => 'Masuk ke portal BSS',
        'portal/nasabah/pencairan' => 'Pencairan Saldo',
        'portal/nasabah/profil' => 'Profil Saya',
        'portal/petugas/input-setoran' => 'Input Setoran',
        'portal/bendahara/periode' => 'Periode Pengepulan',
        'portal/bendahara/impor' => 'Impor Data Historis',
        'portal/admin/impor' => 'Impor Data Keanggotaan',
    ];
    $pageTitle = $tablePage['title'] ?? $screenTitles[$path] ?? $dashboard['title'];
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7f4">
    <title>BSS UINSA — {{ $pageTitle }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f5f7f4] font-sans text-[#183b31] antialiased">
@if (!$isPortal)
    <header class="border-b border-[#e5eae4] bg-white">
        <nav class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 sm:px-8" aria-label="Navigasi utama">
            <a href="/" class="flex items-center gap-3 font-bold text-[#174a3a]">
                <span class="flex size-10 items-center justify-center rounded-xl bg-[#087a59] text-lg text-white">♻</span>
                BSS UINSA
            </a>
            <div class="hidden items-center gap-6 text-sm font-medium text-[#52645c] md:flex">
                <a href="/profil" class="hover:text-[#087a59]">Tentang BSS</a>
                <a href="/cara-daftar" class="hover:text-[#087a59]">Cara Daftar</a>
                <a href="/harga-acuan" class="hover:text-[#087a59]">Harga Acuan</a>
            </div>
            <a href="/masuk" class="rounded-full bg-[#087a59] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#066849]">Masuk</a>
        </nav>
    </header>

    <main class="mx-auto max-w-6xl px-5 py-12 sm:px-8 sm:py-16">
        @if ($path === 'daftar')
            <div class="grid gap-8 lg:grid-cols-[0.8fr_1.2fr]">
                <section class="h-fit rounded-3xl bg-[#0b684e] p-7 text-white sm:p-9">
                    <a href="/" class="text-sm font-medium text-white/75 hover:text-white">← Kembali ke beranda</a>
                    <p class="mt-10 text-sm font-semibold uppercase tracking-widest text-[#b8e3c9]">Pendaftaran Nasabah</p>
                    <h1 class="mt-3 text-3xl font-semibold sm:text-4xl">Mulai tabungan sampah Anda.</h1>
                    <p class="mt-4 leading-7 text-white/75">Lengkapi informasi awal. Pendaftaran akan diverifikasi oleh Bendahara BSS.</p>
                    <div class="mt-8 rounded-2xl bg-white/10 p-5">
                        <span class="text-sm text-white/70">Biaya pendaftaran</span>
                        <strong class="mt-1 block text-3xl">Rp 10.000</strong>
                        <span class="mt-1 block text-sm text-white/70">Dibayarkan sesuai metode yang dipilih.</span>
                    </div>
                </section>
                <form class="space-y-5 rounded-3xl border border-[#e3e9e2] bg-white p-6 shadow-sm sm:p-8">
                    @foreach ([['1', 'Data diri', 'Informasi dasar calon nasabah.'], ['2', 'Kata sandi', 'Siapkan akses akun dengan minimal 8 karakter.'], ['3', 'Metode & bukti bayar', 'Pilih Tunai di loket atau Transfer dengan bukti pembayaran.']] as $step)
                        <div class="flex gap-3 border-b border-[#edf0eb] pb-4">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#e7f2e9] text-sm font-bold text-[#087a59]">{{ $step[0] }}</span>
                            <div><h2 class="font-semibold">{{ $step[1] }}</h2><p class="mt-1 text-sm text-[#738078]">{{ $step[2] }}</p></div>
                        </div>
                        @if ($step[0] === '1')
                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="text-sm font-medium">Nama lengkap<input class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal outline-none focus:border-[#087a59]" placeholder="Masukkan nama lengkap"></label>
                                <label class="text-sm font-medium">Kategori<select class="mt-2 w-full rounded-xl border border-[#dce4dc] bg-white px-4 py-3 font-normal"><option>Pilih kategori</option><option>Mahasiswa</option><option>Dosen</option><option>Tenaga Kependidikan</option><option>Umum</option></select></label>
                                <label class="text-sm font-medium">Email<input type="email" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" placeholder="nama@email.com"></label>
                                <label class="text-sm font-medium">Nomor kontak<input class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" placeholder="08xxxxxxxxxx"></label>
                            </div>
                        @elseif ($step[0] === '2')
                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="text-sm font-medium">Kata sandi<input type="password" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" placeholder="Minimal 8 karakter"></label>
                                <label class="text-sm font-medium">Konfirmasi kata sandi<input type="password" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" placeholder="Ulangi kata sandi"></label>
                            </div>
                        @else
                            <label class="block text-sm font-medium">Metode pembayaran<select class="mt-2 w-full rounded-xl border border-[#dce4dc] bg-white px-4 py-3 font-normal"><option>Pilih metode</option><option>Tunai di loket</option><option>Transfer</option></select></label>
                            <label class="flex items-start gap-3 text-sm leading-6 text-[#58675f]"><input type="checkbox" class="mt-1 accent-[#087a59]">Saya menyatakan data yang diisi benar dan siap mengikuti proses verifikasi.</label>
                        @endif
                    @endforeach
                    <button type="button" class="w-full rounded-xl bg-[#087a59] px-5 py-3.5 font-semibold text-white hover:bg-[#066849]">Kirim Pendaftaran</button>
                </form>
            </div>
        @elseif ($path === 'cara-daftar')
            <section class="mx-auto max-w-3xl text-center">
                <p class="text-sm font-bold uppercase tracking-widest text-[#168262]">Cara Pendaftaran</p>
                <h1 class="mt-3 text-4xl font-semibold tracking-tight sm:text-5xl">Menjadi nasabah dalam beberapa langkah.</h1>
                <p class="mt-5 leading-7 text-[#6b7971]">Siapkan data diri, pilih kategori nasabah, dan selesaikan biaya pendaftaran sebelum verifikasi.</p>
            </section>
            <div class="mt-10 grid gap-4 sm:grid-cols-2">
                @foreach ([['01', 'Isi formulir', 'Lengkapi identitas, kontak, kategori, dan informasi akun.'], ['02', 'Selesaikan biaya', 'Biaya pendaftaran Rp10.000 melalui metode yang tersedia.'], ['03', 'Tunggu verifikasi', 'Bendahara memeriksa data dan bukti pembayaran.'], ['04', 'Akun aktif', 'Nomor rekening diterbitkan dan portal nasabah dapat digunakan.']] as $step)
                    <article class="rounded-3xl border border-[#e3e9e2] bg-white p-6 sm:p-8">
                        <span class="text-sm font-bold tracking-widest text-[#e99a38]">{{ $step[0] }}</span>
                        <h2 class="mt-4 text-xl font-semibold">{{ $step[1] }}</h2>
                        <p class="mt-2 leading-7 text-[#738078]">{{ $step[2] }}</p>
                    </article>
                @endforeach
            </div>
            <div class="mt-8 text-center"><a href="/daftar" class="inline-flex rounded-full bg-[#087a59] px-6 py-3.5 font-semibold text-white">Mulai Pendaftaran →</a></div>
        @elseif ($path === 'profil')
            <section class="mx-auto max-w-3xl text-center">
                <p class="text-sm font-bold uppercase tracking-widest text-[#168262]">Profil BSS</p>
                <h1 class="mt-3 text-4xl font-semibold sm:text-5xl">Mengelola sampah dengan nilai amanah.</h1>
                <p class="mt-5 leading-7 text-[#6b7971]">Bank Sampah Syariah UINSA hadir sebagai ruang belajar dan layanan pengelolaan sampah terpilah di lingkungan kampus.</p>
            </section>
            <section class="mt-12 grid items-center gap-8 rounded-3xl border border-[#e3e9e2] bg-white p-6 sm:p-9 lg:grid-cols-2">
                <img class="h-72 w-full rounded-2xl object-cover" src="https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?auto=format&fit=crop&w=1000&q=85" alt="Kegiatan pemilahan sampah BSS" loading="lazy">
                <div>
                    <h2 class="text-2xl font-semibold">Tertib, transparan, dan bermanfaat</h2>
                    <p class="mt-4 leading-7 text-[#6b7971]">BSS membantu pencatatan setoran, proses pengepulan, dan pengelolaan tabungan sampah secara terpusat. Nasabah dapat mengikuti status transaksi melalui portal pribadi.</p>
                    <ul class="mt-6 space-y-3 text-sm font-medium text-[#37614e]">
                        <li>✓ Edukasi pemilahan</li><li>✓ Pencatatan digital</li><li>✓ Pengelolaan amanah</li>
                    </ul>
                </div>
            </section>
        @elseif ($path === 'harga-acuan')
            <section class="mb-8">
                <p class="text-sm font-bold uppercase tracking-widest text-[#168262]">Harga Acuan</p>
                <h1 class="mt-3 text-4xl font-semibold">Referensi estimasi nilai sampah.</h1>
                <p class="mt-3 max-w-3xl leading-7 text-[#6b7971]">Harga acuan membantu memberikan estimasi awal. Nilai akhir ditetapkan setelah periode pengepulan disahkan.</p>
            </section>
            <div class="overflow-hidden rounded-3xl border border-[#e3e9e2] bg-white">
                <p class="border-b border-amber-100 bg-amber-50 px-5 py-4 text-sm text-amber-900">Harga berikut adalah contoh data prototipe dan digunakan untuk estimasi, bukan nilai pasti pencairan.</p>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[650px] text-left text-sm">
                        <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#718078]"><tr>@foreach (['Sandi', 'Jenis Sampah', 'Kategori', 'Harga Acuan/kg', 'Berlaku'] as $header)<th class="px-5 py-4 font-semibold">{{ $header }}</th>@endforeach</tr></thead>
                        <tbody class="divide-y divide-[#edf0eb]">@foreach ($publicPrices as $row)<tr class="text-[#40554b]">@foreach ($row as $cell)<td class="px-5 py-4">{{ $cell }}</td>@endforeach</tr>@endforeach</tbody>
                    </table>
                </div>
            </div>
        @elseif ($path === 'masuk')
            <section class="mx-auto max-w-lg rounded-3xl border border-[#e3e9e2] bg-white p-7 shadow-sm sm:p-9">
                <a href="/" class="text-sm font-medium text-[#087a59]">← Kembali ke beranda</a>
                <div class="mt-7 text-center">
                    <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-[#087a59] text-2xl text-white">♻</span>
                    <p class="mt-5 text-sm font-semibold text-[#168262]">Portal pengguna</p>
                    <h1 class="mt-2 text-3xl font-semibold">Masuk ke portal BSS</h1>
                    <p class="mt-3 text-sm leading-6 text-[#738078]">Peran dan dashboard ditentukan otomatis dari akun yang terdaftar, bukan dipilih pengguna.</p>
                </div>
                <form class="mt-7 space-y-4">
                    <label class="block text-sm font-medium">Email atau username<input class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" value="alya.rahma"></label>
                    <label class="block text-sm font-medium">Kata sandi<input type="password" class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3 font-normal" value="demobss"></label>
                    <button type="button" class="w-full rounded-xl bg-[#087a59] px-5 py-3.5 font-semibold text-white">Masuk ke Portal →</button>
                    <button type="button" class="w-full text-center text-sm font-medium text-[#087a59]">Lupa kata sandi?</button>
                </form>
                <div class="mt-7 border-t border-[#edf0eb] pt-5">
                    <p class="text-center text-xs font-semibold uppercase tracking-widest text-[#859189]">Pratinjau desain portal</p>
                    <div class="mt-3 flex flex-wrap justify-center gap-2">@foreach (['Nasabah' => 'nasabah', 'Petugas Piket' => 'petugas', 'Bendahara' => 'bendahara', 'Admin' => 'admin', 'Ketua' => 'ketua'] as $label => $previewRole)<a class="rounded-full border border-[#dce4dc] px-3 py-2 text-xs font-semibold text-[#37614e] hover:bg-[#f1f5ef]" href="/portal/{{ $previewRole }}/dashboard">{{ $label }}</a>@endforeach</div>
                    <p class="mt-4 text-center text-xs leading-5 text-[#87938c]">Tautan pratinjau hanya untuk demonstrasi desain dan bukan pemilihan peran saat login.</p>
                </div>
            </section>
        @else
            <section class="rounded-3xl border border-[#e3e9e2] bg-white p-8 text-center">
                <h1 class="text-2xl font-semibold">Halaman tidak ditemukan</h1>
                <a class="mt-4 inline-block text-sm font-semibold text-[#087a59]" href="/">Kembali ke beranda</a>
            </section>
        @endif
    </main>
    <footer class="border-t border-[#e4e9e3] bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-6 text-xs text-[#87938c] sm:flex-row sm:justify-between sm:px-8">
            <span>© {{ date('Y') }} BSS UINSA</span><span>Dikelola dengan amanah untuk lingkungan · UIN Sunan Ampel Surabaya</span>
        </div>
    </footer>
@else
    <div class="min-h-screen lg:flex">
        <aside class="flex w-full shrink-0 flex-col border-b border-[#e1e8e1] bg-white lg:fixed lg:inset-y-0 lg:w-72 lg:border-b-0 lg:border-r">
            <div class="flex items-center justify-between px-5 py-5 lg:px-6">
                <a href="/" class="flex items-center gap-3 font-bold text-[#174a3a]">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-[#087a59] text-lg text-white">♻</span>BSS UINSA
                </a>
                <details class="relative lg:hidden">
                    <summary class="cursor-pointer list-none rounded-lg border border-[#dce4dc] px-3 py-2 text-sm font-semibold text-[#37614e]">Menu</summary>
                    <nav class="absolute right-0 top-12 z-30 flex w-64 flex-col rounded-xl border border-[#e3e9e2] bg-white p-2 shadow-xl">
                        @foreach ($role['menu'] as $item)<a class="rounded-lg px-3 py-2.5 text-sm hover:bg-[#f1f5ef]" href="{{ $item[1] }}">{{ $item[0] }}</a>@endforeach
                        <a class="rounded-lg px-3 py-2.5 text-sm text-[#9a483e] hover:bg-red-50" href="/masuk">Keluar dari portal</a>
                    </nav>
                </details>
            </div>
            <div class="hidden items-center gap-3 border-y border-[#edf0eb] px-6 py-4 lg:flex">
                <span class="flex size-10 items-center justify-center rounded-full bg-[#e8f1e8] text-sm font-bold text-[#087a59]">{{ $role['initials'] }}</span>
                <span><strong class="block text-sm">{{ $role['name'] }}</strong><span class="text-xs text-[#758279]">{{ $role['label'] }}</span></span>
            </div>
            <nav class="hidden flex-1 overflow-y-auto px-4 py-5 lg:block" aria-label="Menu portal">
                <p class="px-3 pb-3 text-xs font-bold uppercase tracking-widest text-[#9aa49d]">Menu Utama</p>
                <div class="space-y-1">
                    @foreach ($role['menu'] as $item)
                        <a class="{{ $path === ltrim($item[1], '/') ? 'bg-[#eaf4ed] font-semibold text-[#087a59]' : 'text-[#53645b] hover:bg-[#f4f7f3]' }} flex rounded-xl px-3 py-2.5 text-sm transition" href="{{ $item[1] }}">{{ $item[0] }}</a>
                    @endforeach
                </div>
            </nav>
            <div class="hidden border-t border-[#edf0eb] p-5 lg:block">
                <div class="rounded-2xl bg-[#f2f7f1] p-4">
                    <strong class="text-sm">Butuh bantuan?</strong>
                    <p class="mt-1 text-xs leading-5 text-[#748078]">Lihat panduan penggunaan portal BSS.</p>
                    <button type="button" class="mt-3 text-xs font-semibold text-[#087a59]">Buka panduan →</button>
                </div>
                <a href="/masuk" class="mt-4 block px-2 py-2 text-sm font-medium text-[#9a483e]">Keluar dari portal</a>
            </div>
        </aside>

        <div class="min-w-0 flex-1 lg:ml-72">
            <header class="flex items-center justify-between border-b border-[#e5eae4] bg-white px-5 py-4 sm:px-8">
                <div class="text-sm text-[#758279]"><a class="hover:text-[#087a59]" href="/portal/{{ $roleKey }}/dashboard">{{ $role['label'] }}</a><span class="px-2">/</span>{{ $pageTitle }}</div>
                <button type="button" class="flex size-10 items-center justify-center rounded-full bg-[#e8f1e8] text-sm font-bold text-[#087a59]" aria-label="Profil akun">{{ $role['initials'] }}</button>
            </header>

            <main class="mx-auto max-w-7xl space-y-6 px-5 py-7 sm:px-8 sm:py-9">
                @if (str_ends_with($path, '/dashboard'))
                    <section>
                        <p class="text-sm font-semibold text-[#168262]">{{ $role['label'] }}</p>
                        <h1 class="mt-1 text-3xl font-semibold tracking-tight sm:text-4xl">{{ $dashboard['title'] }}</h1>
                        <p class="mt-2 text-sm text-[#738078]">{{ $dashboard['description'] }}</p>
                    </section>
                    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        @foreach ($dashboard['metrics'] as $index => $metric)
                            <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
                                <div class="flex items-center justify-between"><span class="text-sm text-[#718078]">{{ $metric[0] }}</span><span class="flex size-9 items-center justify-center rounded-xl {{ $index % 2 ? 'bg-[#fff1d9] text-[#c07a20]' : 'bg-[#e7f2e9] text-[#087a59]' }}">↗</span></div>
                                <strong class="mt-4 block text-2xl tracking-tight">{{ $metric[1] }}</strong>
                                <span class="mt-1 block text-xs text-[#89948d]">{{ $metric[2] }}</span>
                            </article>
                        @endforeach
                    </section>
                    <section class="grid gap-6 xl:grid-cols-[1.6fr_1fr]">
                        <div class="rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
                            <div class="flex items-start justify-between gap-4">
                                <div><h2 class="text-lg font-semibold">Perlu Ditindaklanjuti</h2><p class="mt-1 text-sm text-[#738078]">Informasi terbaru sesuai kewenangan Anda.</p></div>
                                <a class="text-sm font-semibold text-[#087a59]" href="{{ $role['menu'][1][1] }}">Lihat semua →</a>
                            </div>
                            <div class="mt-5 divide-y divide-[#edf0eb]">
                                @foreach ($dashboard['activity'] as $activity)
                                    <a class="flex items-center justify-between gap-4 py-4 first:pt-0 last:pb-0" href="{{ $role['menu'][1][1] }}">
                                        <span><strong class="block text-sm">{{ $activity[0] }}</strong><span class="mt-1 block text-xs text-[#738078]">{{ $activity[1] }}</span></span>
                                        <span class="shrink-0 rounded-full bg-[#edf6ee] px-3 py-1 text-xs font-semibold text-[#28704f]">{{ $activity[2] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                        <aside class="rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
                            <div class="flex items-start justify-between"><div><h2 class="font-semibold">Periode Berjalan</h2><p class="mt-1 text-sm text-[#738078]">Juni II 2025</p></div><span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">Draf</span></div>
                            <div class="mt-6 grid grid-cols-2 gap-4">
                                <div class="rounded-xl bg-[#f6f8f5] p-4"><span class="text-xs text-[#78857d]">Setoran masuk</span><strong class="mt-1 block text-sm">18 transaksi</strong></div>
                                <div class="rounded-xl bg-[#f6f8f5] p-4"><span class="text-xs text-[#78857d]">Total berat</span><strong class="mt-1 block text-sm">42,50 kg</strong></div>
                            </div>
                            <p class="mt-4 text-xs leading-5 text-[#87938c]">Cut-off 20 Juni. Data masih dapat berubah sebelum periode dikunci.</p>
                        </aside>
                    </section>
                @elseif ($tablePage && $path !== 'portal/bendahara/kas')
                    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                        <div><p class="text-sm font-semibold text-[#168262]">{{ $tablePage['role'] }}</p><h1 class="mt-1 text-3xl font-semibold tracking-tight">{{ $tablePage['title'] }}</h1><p class="mt-2 max-w-3xl text-sm leading-6 text-[#738078]">{{ $tablePage['description'] }}</p></div>
                        @if ($path === 'portal/petugas/input-setoran')
                            <a href="#form-setoran" class="rounded-xl bg-[#087a59] px-4 py-3 text-sm font-semibold text-white">Input Setoran</a>
                        @elseif ($path === 'portal/admin/harga-acuan')
                            <button class="rounded-xl bg-[#087a59] px-4 py-3 text-sm font-semibold text-white">+ Tambah Sandi</button>
                        @elseif ($path === 'portal/admin/pengguna')
                            <button class="rounded-xl bg-[#087a59] px-4 py-3 text-sm font-semibold text-white">+ Tambah Pengguna</button>
                        @elseif ($path === 'portal/admin/buku-tabungan')
                            <button class="rounded-xl bg-[#087a59] px-4 py-3 text-sm font-semibold text-white">+ Tambah Buku Tabungan</button>
                        @endif
                    </section>
                    @if (in_array($path, ['portal/bendahara/laporan', 'portal/ketua/laporan'], true))
                        <section class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#e3e9e2] bg-white p-4">
                            <label class="text-sm font-medium">Periode laporan
                                <select class="ml-2 rounded-lg border border-[#dce4dc] bg-white px-3 py-2"><option>Juni 2025</option><option>Mei 2025</option><option>April 2025</option></select>
                            </label>
                            <button class="rounded-lg border border-[#dce4dc] px-4 py-2 text-sm font-semibold text-[#37614e]">Ekspor Laporan</button>
                        </section>
                    @endif
                    <section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
                        <div class="flex flex-col gap-3 border-b border-[#edf0eb] p-4 sm:flex-row sm:items-center sm:justify-between">
                            <label class="flex min-w-0 items-center gap-2 rounded-xl border border-[#dce4dc] px-3 py-2.5 sm:w-80">
                                <span class="text-[#87938c]">⌕</span><input class="min-w-0 flex-1 border-0 p-0 text-sm outline-none focus:ring-0" placeholder="Cari data...">
                            </label>
                            <div class="flex flex-wrap items-center gap-2">
                                @if (str_contains($path, 'harga-acuan') || $path === 'portal/bendahara/pendaftaran' || str_contains($path, 'buku-tabungan'))
                                    <select class="rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5 text-sm"><option>Semua kategori</option><option>Kertas</option><option>Plastik</option><option>Logam</option></select>
                                @endif
                                <button class="rounded-xl border border-[#dce4dc] px-3 py-2.5 text-sm text-[#52645c]">Semua status⌄</button>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[720px] text-left text-sm">
                                <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]"><tr>@foreach ($tablePage['headers'] as $header)<th class="px-4 py-4 font-semibold">{{ $header }}</th>@endforeach<th class="px-4 py-4 font-semibold">Aksi</th></tr></thead>
                                <tbody class="divide-y divide-[#edf0eb]">
                                    @foreach ($tablePage['rows'] as $index => $row)
                                        <tr class="text-[#40554b] hover:bg-[#fbfcfa]">
                                            @foreach ($row as $cell)
                                                <td class="whitespace-nowrap px-4 py-4 {{ $loop->last ? 'font-medium' : '' }}">{{ $cell }}</td>
                                            @endforeach
                                            <td class="whitespace-nowrap px-4 py-4">
                                                @if (in_array($path, ['portal/bendahara/pendaftaran', 'portal/bendahara/pencairan', 'portal/ketua/pengesahan'], true) && $index === 0)
                                                    <button class="rounded-lg bg-[#e8f3e9] px-3 py-1.5 text-xs font-semibold text-[#087a59]">{{ $path === 'portal/bendahara/pendaftaran' ? 'Verifikasi' : ($path === 'portal/ketua/pengesahan' ? 'Tinjau' : 'Setujui') }}</button>
                                                @else
                                                    <button class="text-xs font-semibold text-[#087a59]">Lihat detail</button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="flex items-center justify-between border-t border-[#edf0eb] px-4 py-3 text-xs text-[#78857d]">
                            <span>Menampilkan {{ count($tablePage['rows']) }} data</span>
                            <div class="flex items-center gap-1"><button class="rounded-lg border border-[#e3e9e2] px-2.5 py-1.5">‹</button><button class="rounded-lg bg-[#087a59] px-2.5 py-1.5 text-white">1</button><button class="rounded-lg border border-[#e3e9e2] px-2.5 py-1.5">2</button><button class="rounded-lg border border-[#e3e9e2] px-2.5 py-1.5">›</button></div>
                        </div>
                    </section>
                @elseif ($path === 'portal/nasabah/pencairan')
                    <section><p class="text-sm font-semibold text-[#168262]">Nasabah</p><h1 class="mt-1 text-3xl font-semibold">Pencairan Saldo</h1><p class="mt-2 text-sm text-[#738078]">Ajukan pencairan dari Saldo Fix yang tersedia.</p></section>
                    <div class="grid gap-6 xl:grid-cols-[0.85fr_1.15fr]">
                        <section class="space-y-5">
                            <div class="rounded-2xl bg-[#0b684e] p-6 text-white"><span class="text-sm text-white/75">Saldo Tersedia</span><strong class="mt-2 block text-3xl">Rp 100.000</strong><span class="mt-2 block text-xs text-white/75">Dari Saldo Fix Rp 125.000</span></div>
                            <form class="space-y-4 rounded-2xl border border-[#e3e9e2] bg-white p-5">
                                <div><h2 class="text-lg font-semibold">Ajukan Pencairan</h2><p class="mt-1 text-sm text-[#738078]">Nominal tidak boleh melebihi saldo tersedia.</p></div>
                                <label class="block text-sm font-medium">Nominal pencairan<div class="mt-2 flex rounded-xl border border-[#dce4dc]"><span class="border-r border-[#dce4dc] px-3 py-3 text-[#738078]">Rp</span><input class="min-w-0 flex-1 rounded-r-xl px-3 py-3" placeholder="0"></div><span class="mt-1 block text-xs text-[#87938c]">Maksimal Rp100.000 (Saldo Tersedia)</span></label>
                                <button type="button" class="text-sm font-semibold text-[#087a59]">Pakai semua saldo</button>
                                <label class="block text-sm font-medium">Metode pencairan<select class="mt-2 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-3"><option>Pilih metode</option><option>Tunai di loket</option><option>Transfer</option></select></label>
                                <label class="block text-sm font-medium">Catatan (opsional)<textarea class="mt-2 w-full rounded-xl border border-[#dce4dc] px-3 py-3" placeholder="Tambahkan catatan..."></textarea></label>
                                <button type="button" class="w-full rounded-xl bg-[#087a59] px-4 py-3 font-semibold text-white">Ajukan Pencairan</button>
                            </form>
                        </section>
                        <section class="rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
                            <h2 class="text-lg font-semibold">Riwayat Pencairan</h2><p class="mt-1 text-sm text-[#738078]">Pengajuan terakhir Anda.</p>
                            <div class="mt-5 flex items-center justify-between rounded-xl bg-[#f5f8f4] p-4"><span><strong class="block text-sm">PC-0051</strong><span class="text-xs text-[#738078]">Rp 50.000</span></span><span class="rounded-full bg-[#e7f2e9] px-3 py-1 text-xs font-semibold text-[#28704f]">Dibayar</span></div>
                            <div class="mt-5 rounded-xl border border-[#dce9dd] bg-[#f8fbf7] p-4"><span class="text-xs text-[#738078]">Kode verifikasi pencairan</span><strong class="mt-1 block text-2xl tracking-[0.2em]">824193</strong><p class="mt-2 text-xs leading-5 text-[#738078]">Setelah uang Anda terima, berikan kode ini kepada Bendahara agar transaksi menjadi Selesai.</p></div>
                            <ol class="mt-6 grid grid-cols-2 gap-3 text-xs sm:grid-cols-4">@foreach (['Diajukan', 'Disetujui', 'Dibayar', 'Selesai'] as $step)<li class="rounded-xl bg-[#f5f8f4] p-3"><span class="block size-6 rounded-full bg-[#dcefe0] text-center leading-6 text-[#087a59]">✓</span><strong class="mt-2 block">{{ $step }}</strong><span class="mt-1 block text-[#87938c]">{{ $loop->last ? 'Menunggu kode' : 'Tercatat' }}</span></li>@endforeach</ol>
                        </section>
                    </div>
                @elseif ($path === 'portal/nasabah/profil')
                    <section><p class="text-sm font-semibold text-[#168262]">Nasabah</p><h1 class="mt-1 text-3xl font-semibold">Profil Saya</h1><p class="mt-2 text-sm text-[#738078]">Periksa data akun dan informasi keanggotaan Anda.</p></section>
                    <form class="grid gap-4 rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:grid-cols-2 sm:p-7">
                        @foreach ([['Nama lengkap', 'Alya Rahma'], ['Email', 'alya.rahma@email.com'], ['Nomor kontak', '081234567890'], ['Kategori', 'Mahasiswa'], ['Nomor rekening', 'BSS-2025-0182'], ['Status akun', 'Aktif']] as $field)
                            <label class="text-sm font-medium">{{ $field[0] }}<input class="mt-2 w-full rounded-xl border border-[#dce4dc] bg-[#fafbf9] px-4 py-3 font-normal" value="{{ $field[1] }}"></label>
                        @endforeach
                        <div class="sm:col-span-2"><button type="button" class="rounded-xl bg-[#087a59] px-5 py-3 font-semibold text-white">Simpan Perubahan</button></div>
                    </form>
                @elseif ($path === 'portal/petugas/input-setoran')
                    <section><p class="text-sm font-semibold text-[#168262]">Petugas Piket</p><h1 class="mt-1 text-3xl font-semibold">Input Setoran</h1><p class="mt-2 text-sm text-[#738078]">Catat nasabah, pemeriksaan awal, dan hasil penimbangan.</p></section>
                    <div class="grid gap-5 xl:grid-cols-2">
                        <section class="space-y-5 rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
                            <div><h2 class="text-lg font-semibold">01 · Nasabah</h2><p class="mt-1 text-sm text-[#738078]">Cari dan periksa identitas nasabah aktif.</p><input class="mt-4 w-full rounded-xl border border-[#dce4dc] px-4 py-3" value="Alya Rahma — BSS-2025-0182"><div class="mt-3 flex items-center justify-between rounded-xl bg-[#f2f7f1] p-4"><span><strong class="block">Alya Rahma</strong><span class="text-xs text-[#738078]">Mahasiswa · Akun aktif</span></span><span class="text-xs font-semibold text-[#087a59]">Aktif</span></div></div>
                            <div><h2 class="text-lg font-semibold">02 · Pemeriksaan awal</h2><p class="mt-1 text-sm text-[#738078]">Pastikan kondisi sampah sesuai prosedur layanan.</p><div class="mt-3 space-y-2 text-sm text-[#40554b]"><label class="flex gap-2"><input type="checkbox" checked class="accent-[#087a59]"> Kondisi sampah sesuai</label><label class="flex gap-2"><input type="checkbox" checked class="accent-[#087a59]"> Sampah dapat diterima</label><label class="flex gap-2"><input type="checkbox" checked class="accent-[#087a59]"> Pemeriksaan selesai</label></div></div>
                        </section>
                        <section id="form-setoran" class="space-y-4 rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-6">
                            <div><h2 class="text-lg font-semibold">03 · Rincian penimbangan</h2><p class="mt-1 text-sm text-[#738078]">Masukkan sandi dan berat dalam kilogram.</p></div>
                            <label class="block text-sm font-medium">Sandi<select class="mt-2 w-full rounded-xl border border-[#dce4dc] bg-white px-4 py-3"><option>A01 — Kardus</option><option>A04 — Kertas HVS</option></select></label>
                            <label class="block text-sm font-medium">Berat (kg)<input class="mt-2 w-full rounded-xl border border-[#dce4dc] px-4 py-3" value="2,500"></label>
                            <div class="grid grid-cols-2 gap-3"><div class="rounded-xl bg-[#f5f8f4] p-4"><span class="text-xs text-[#738078]">Harga acuan</span><strong class="mt-1 block">Rp 1.000/kg</strong></div><div class="rounded-xl bg-[#eaf4ed] p-4"><span class="text-xs text-[#738078]">Estimasi</span><strong class="mt-1 block">Rp 2.500</strong></div></div>
                            <button class="text-sm font-semibold text-[#087a59]">+ Tambah Sandi</button>
                            <div class="rounded-xl border border-[#e3e9e2] p-4"><p class="flex justify-between text-sm"><span>Total berat</span><strong>2,50 kg</strong></p><p class="mt-2 flex justify-between text-sm"><span>Estimasi total</span><strong>Rp 2.500</strong></p><span class="mt-2 block text-xs text-[#87938c]">Estimasi, tidak mengikat</span></div>
                            <div class="space-y-2 text-sm"><label class="flex gap-2"><input type="checkbox" class="accent-[#087a59]"> Tandai sebagai donasi ke Kas Sosial</label><label class="flex gap-2"><input type="checkbox" class="accent-[#087a59]"> Nasabah telah menyaksikan ringkasan berat dan estimasi</label></div>
                            <p class="text-xs leading-5 text-[#87938c]">Petugas pencatat: Fikri Ramadhan. Transaksi otomatis terikat ke akun petugas yang sedang masuk.</p>
                            <button class="w-full rounded-xl bg-[#087a59] px-4 py-3 font-semibold text-white">Simpan Setoran</button>
                        </section>
                    </div>
                @elseif ($path === 'portal/bendahara/periode')
                    <section><p class="text-sm font-semibold text-[#168262]">Bendahara</p><h1 class="mt-1 text-3xl font-semibold">Periode Pengepulan</h1><p class="mt-2 text-sm text-[#738078]">Kelola cut-off, nota, perhitungan, dan pengajuan pengesahan.</p></section>
                    <section class="rounded-2xl border border-[#e3e9e2] bg-white p-5">
                        <div class="grid gap-2 sm:grid-cols-3 lg:grid-cols-6">@foreach (['Buat Periode', 'Tutup & Kunci', 'Input Nota', 'Cek Alokasi', 'Ajukan ke Ketua', 'Final'] as $step)<div class="rounded-xl {{ $loop->first ? 'bg-[#eaf4ed] text-[#087a59]' : 'bg-[#f7f9f6] text-[#758279]' }} p-3 text-center text-xs font-semibold"><span class="mx-auto mb-2 flex size-7 items-center justify-center rounded-full bg-white">{{ $loop->iteration }}</span>{{ $step }}</div>@endforeach</div>
                        <p class="mt-4 rounded-xl bg-[#f5f8f4] p-4 text-sm leading-6 text-[#637168]">Total berat dan jumlah setoran dihitung otomatis selama periode Terbuka, lalu dibekukan saat periode Ditutup.</p>
                        <div class="mt-4 flex flex-wrap justify-between gap-3"><input class="rounded-xl border border-[#dce4dc] px-4 py-2.5" placeholder="Cari data..."><button class="rounded-xl bg-[#087a59] px-4 py-2.5 text-sm font-semibold text-white">+ Buat Periode</button></div>
                    </section>
                    <section class="rounded-2xl border border-[#e3e9e2] bg-white p-5"><h2 class="mb-4 font-semibold">Daftar Periode</h2><div class="space-y-3">@foreach ([['Juni II 2025', '11–20 Jun 2025', '42,80 kg', '18', 'Terbuka'], ['Juni I 2025', '01–10 Jun 2025', '86,40 kg', '32', 'Diajukan'], ['Mei II 2025', '16–25 Mei 2025', '108,70 kg', '41', 'Final']] as $period)<div class="grid gap-2 rounded-xl bg-[#f8faf7] p-4 text-sm sm:grid-cols-5"><strong>{{ $period[0] }}</strong><span>{{ $period[1] }}</span><span>{{ $period[2] }}</span><span>{{ $period[3] }} setoran</span><span class="font-semibold text-[#087a59]">{{ $period[4] }}</span></div>@endforeach</div></section>
                @elseif (in_array($path, ['portal/bendahara/impor', 'portal/admin/impor'], true))
                    <section><p class="text-sm font-semibold text-[#168262]">{{ $role['label'] }}</p><h1 class="mt-1 text-3xl font-semibold">{{ $path === 'portal/admin/impor' ? 'Impor Data Keanggotaan' : 'Impor Data Historis' }}</h1><p class="mt-2 max-w-3xl text-sm leading-6 text-[#738078]">{{ $path === 'portal/admin/impor' ? 'Unggah, petakan, validasi, dan tinjau data anggota baru atau hasil migrasi sebelum diimpor, tanpa membuat anggota satu per satu.' : 'Unggah Excel/CSV, validasi anomali, lalu tinjau sebelum impor.' }}</p></section>
                    <section class="rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:p-7">
                        <div class="grid gap-2 sm:grid-cols-5">@foreach (['Unggah File', 'Pemetaan Kolom', 'Validasi', 'Pratinjau', 'Impor'] as $step)<div class="rounded-xl {{ $loop->first ? 'bg-[#eaf4ed] text-[#087a59]' : 'bg-[#f7f9f6] text-[#758279]' }} p-3 text-center text-xs font-semibold"><span class="mx-auto mb-2 flex size-7 items-center justify-center rounded-full bg-white">{{ $loop->iteration }}</span>{{ $step }}</div>@endforeach</div>
                        <div class="mt-7 rounded-2xl border-2 border-dashed border-[#cbd9cc] bg-[#f9fbf8] px-5 py-12 text-center">
                            <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-[#e7f2e9] text-2xl text-[#087a59]">↑</span>
                            <h2 class="mt-4 text-lg font-semibold">{{ $path === 'portal/admin/impor' ? 'Unggah data keanggotaan' : 'Unggah arsip historis' }}</h2>
                            <p class="mt-2 text-sm text-[#738078]">Format yang didukung: Excel atau CSV. Maksimal 10 MB.</p>
                            <label class="mt-5 inline-flex cursor-pointer rounded-xl bg-[#087a59] px-5 py-3 text-sm font-semibold text-white">Pilih File<input type="file" accept=".csv,.xls,.xlsx" class="sr-only"></label>
                        </div>
                    </section>
                @elseif ($path === 'portal/bendahara/kas')
                    <section class="grid gap-4 sm:grid-cols-3">@foreach ([['Saldo Kas BSS', 'Rp 1.820.000'], ['Total Pemasukan', 'Rp 1.860.000'], ['Total Pengeluaran', 'Rp 40.000']] as $metric)<article class="rounded-2xl border border-[#e3e9e2] bg-white p-5"><span class="text-sm text-[#738078]">{{ $metric[0] }}</span><strong class="mt-3 block text-2xl">{{ $metric[1] }}</strong></article>@endforeach</section>
                    <section class="rounded-2xl border border-[#e3e9e2] bg-white p-5"><div class="flex justify-between"><h2 class="font-semibold">Transaksi Kas</h2><button class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white">+ Tambah Transaksi Kas</button></div><div class="mt-4 space-y-3">@foreach ($tablePage['rows'] as $row)<div class="grid gap-2 rounded-xl bg-[#f8faf7] p-4 text-sm sm:grid-cols-6">@foreach ($row as $cell)<span>{{ $cell }}</span>@endforeach</div>@endforeach</div></section>
                @else
                    <section class="rounded-2xl border border-[#e3e9e2] bg-white p-8">
                        <h1 class="text-2xl font-semibold">Halaman tidak ditemukan</h1>
                        <p class="mt-2 text-sm text-[#738078]">Kembali ke dashboard atau pilih menu dari navigasi.</p>
                        <a class="mt-5 inline-block rounded-xl bg-[#087a59] px-4 py-3 text-sm font-semibold text-white" href="/portal/{{ $roleKey }}/dashboard">Buka Dashboard</a>
                    </section>
                @endif
            </main>
        </div>
    </div>
@endif
</body>
</html>
