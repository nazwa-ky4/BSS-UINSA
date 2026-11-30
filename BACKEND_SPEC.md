# BACKEND_SPEC.md — Spesifikasi Teknis Backend & Integrasi Frontend `BSS_UINSA`

Dokumen ini disusun berdasarkan audit langsung terhadap seluruh berkas pada workspace `BSS_UINSA` (`resources/views/`, `ui_source/`, `routes/`, `app/`, `config/`, dan `database/`) untuk menjadi referensi teknis utama dalam merancang, menyinkronkan, atau menyempurnakan arsitektur Backend Laravel agar 100% selaras dengan tampilan Frontend yang ada.

---

## 1. Ringkasan Sistem & Aktor (User Roles)

**BSS UINSA (Bank Sampah Syariah UIN Sunan Ampel Surabaya)** adalah sistem informasi manajemen bank sampah berbasis web di bawah naungan PJ Lab FEBI UINSA (`resources/views/bss-prototype.blade.php`). Sistem ini memfasilitasi pendaftaran nasabah, pencatatan setoran sampah terpilah, akumulasi periode pengepulan otomatis pada ambang batas `1000.000` kg (`config/bss.php`), penetapan tarif margin & harga fix, pengelolaan buku tabungan digital, pencairan saldo dengan kode verifikasi 6 digit, pembukuan kas terpisah, impor keanggotaan, koreksi beraudit, serta jejak audit.

### Daftar Aktor / Role (`config/bss.php` & `routes/web.php`)
1. **Pengunjung / Calon Nasabah (Publik / Guest):** Mengakses informasi profil BSS, cara daftar, harga acuan, formulir pendaftaran nasabah baru, cek status pendaftaran, login, serta reset kata sandi mandiri via OTP.
2. **Nasabah (`nasabah`):** Mengakses dashboard saldo, buku tabungan digital (saldo fix, tertahan, tersedia, setoran menunggu, riwayat mutasi), pengajuan pencairan saldo, daftar sandi & harga acuan, serta pembaruan profil.
3. **Petugas Piket (`petugas`):** Mencatat setoran sampah multi-item, melihat riwayat setoran, melakukan *void* setoran pra-kunci (khusus transaksi yang dicatatnya sendiri dan masih berstatus `Tercatat`), serta melihat daftar sandi & harga acuan.
4. **Bendahara (`bendahara`):** Memverifikasi atau menolak pendaftaran nasabah baru, memantau periode pengepulan & menginput nota penjualan pengepul, menyetujui/menolak pengajuan pencairan serta melakukan verifikasi kode serah terima, memantau Dana Tabungan Nasabah (mode pantau), mengelola transaksi Kas BSS (terpisah dari Dana Tabungan Nasabah), serta melihat & mengekspor Rekap & Laporan Keuangan.
5. **Ketua BSS (`ketua`):** Mengisi tarif margin per kg per sandi dan mengesahkan/memfinalisasi periode pengepulan, memantau Buku Tabungan Nasabah (mode baca), memantau Buku Kas BSS (mode baca), melihat daftar sandi & harga acuan, melihat & mengekspor Rekap & Laporan Keuangan, serta memantau Audit Log.
6. **Admin (`admin`):** Mengelola master sandi & harga acuan, mengelola pengguna & peran (dengan validasi *Segregation of Duties* / SoD serta reset kata sandi cadangan), melakukan koreksi buku tabungan beraudit (non-Final & penyesuaian khusus periode Final), melakukan impor data keanggotaan massal (CSV/XLSX), serta memantau Audit Log.

> **Catatan Rangkap Peran (SoD):** Model `User` mendukung `secondary_role`, namun `User::melanggarPemisahanTugas()` menolak kombinasi terlarang yang didefinisikan pada `config/bss.php` (`admin` dengan `ketua`/`bendahara`/`petugas`, `ketua` dengan `bendahara`/`petugas`, `bendahara` dengan `petugas`).

---

## 2. Inventaris Halaman & Komponen Frontend (`resources/views/` & `ui_source/`)

### A. Tampilan Blade Aktif (`resources/views/`)

| File View | Jalur Akses / Route | Fungsi & Keterangan |
|---|---|---|
| `resources/views/bss.blade.php` | `/` (beranda); meng-`@include('bss-prototype')` jika `request()->path() !== ''` | Halaman landing page publik (Hero, Tentang BSS, Cara Kerja, Layanan, CTA Daftar/Masuk). |
| `resources/views/bss-prototype.blade.php` | `/daftar`, `/cara-daftar`, `/profil`, `/harga-acuan`, `/kontak`, `/masuk`, `/lupa-kata-sandi`, `/reset-kata-sandi`, serta layout shell portal `/portal/{role}/{page}` | Layout utama halaman publik & portal terproteksi (sidebar, header, flash messages `success`/`error`/`$errors`, dan `@include` konten per role). |
| `resources/views/portal/shared.blade.php` | `/portal/{role}/harga-acuan`, `/portal/{role}/laporan`, `/portal/{role}/audit` | Halaman bersama lintas peran (Sandi & Harga dengan modal CRUD khusus `admin`, Rekap & Laporan Keuangan untuk `bendahara` & `ketua`, dan Audit Log untuk `admin` & `ketua`). |
| `resources/views/portal/nasabah.blade.php` | `/portal/nasabah/{dashboard, buku-tabungan, pencairan, profil}` | Seluruh halaman khusus peran `nasabah`. |
| `resources/views/portal/petugas.blade.php` | `/portal/petugas/{dashboard, input-setoran, riwayat-setoran}` | Seluruh halaman khusus peran `petugas`. |
| `resources/views/portal/bendahara.blade.php` | `/portal/bendahara/{dashboard, pendaftaran, periode, pencairan, buku-tabungan, kas}` | Seluruh halaman khusus peran `bendahara`. |
| `resources/views/portal/ketua.blade.php` | `/portal/ketua/{dashboard, pengesahan, buku-tabungan, buku-kas}` | Seluruh halaman khusus peran `ketua`. |
| `resources/views/portal/admin.blade.php` | `/portal/admin/{dashboard, pengguna, buku-tabungan, impor}` | Seluruh halaman khusus peran `admin`. |
| `resources/views/welcome.blade.php` | — (tidak dipakai di `routes/web.php`) | Halaman bawaan default Laravel. |

---

### B. Rincian Form, Input, Validasi Tersirat, & Variabel Blade per Halaman

#### 1) Halaman Publik & Autentikasi (`resources/views/bss-prototype.blade.php`)
* **Halaman `/daftar`:**
  * **Form Cek Status Pendaftaran:** `POST /daftar/cek-status`
    * Input: `email` (`type="email"`, `required`)
    * Tombol: `Cek`
    * Session diharapkan: `session('status_pendaftaran_info')` (`['nama_lengkap', 'email', 'status', 'alasan']`)
  * **Form Pendaftaran Nasabah:** `POST /daftar` (`enctype="multipart/form-data"`)
    * Input/Select:
      * `nama_lengkap` (`required`)
      * `kategori` (`select`, `required`, opsi: `Mahasiswa`, `Dosen`, `Tenaga Kependidikan`, `Umum`)
      * `email` (`type="email"`, `required`)
      * `no_hp` (`required`)
      * `nim_nip_identitas` (`required`)
      * `alamat` (`required`)
      * `password` (`type="password"`, `required`, `minlength="8"`)
      * `password_confirmation` (`type="password"`, `required`, `minlength="8"`)
      * `metode_pembayaran` (`select`, opsi: `Transfer`, `Tunai di loket`)
      * `bukti_pembayaran` (`type="file"`, `required`, `accept=".jpg,.jpeg,.png,.pdf"`)
    * Tombol: `Kirim Pendaftaran`
* **Halaman `/harga-acuan`:**
  * **Form Filter:** `GET /harga-acuan`, input `q`
  * Variabel: `$publicSandis` (koleksi `SandiSampah` aktif)
* **Halaman `/masuk`:**
  * **Form Login:** `POST /masuk`
    * Input: `email` (`type="email"`, `required`), `password` (`type="password"`, `required`)
    * Tombol: `Masuk ke Portal →`
* **Halaman `/lupa-kata-sandi`:**
  * **Form Minta OTP:** `POST /lupa-kata-sandi`
    * Input: `email` (`type="email"`, `required`)
    * Tombol: `Kirim Kode OTP ke Email`
* **Halaman `/reset-kata-sandi`:**
  * **Form Reset Sandi:** `POST /reset-kata-sandi`
    * Input: `email` (`type="email"`, `required`), `otp` (`required`, `maxlength="6"`), `password` (`type="password"`, `required`, `minlength="8"`), `password_confirmation` (`type="password"`, `required`, `minlength="8"`)
    * Tombol: `Perbarui Kata Sandi`
* **Halaman `/kontak`:**
  * Sudah diimplementasikan pada blok `@elseif ($path === 'kontak')` di `resources/views/bss-prototype.blade.php` (baris 405–445). Menampilkan informasi statis lokasi operasional (PJ Lab FEBI UINSA Kampus II), jam operasional, saluran komunikasi (`bss@febi.uinsa.ac.id`, WhatsApp, Instagram `@bss.uinsa`), serta tombol tautan ke `/daftar` (tidak ada form submit atau variabel dinamis Controller).

#### 2) Layout Shell Portal (`resources/views/bss-prototype.blade.php`)
* Variabel global portal: `$roleKey`, `$page`, `$currentUser`, `$pendaftaranMenungguCount`, `$q`, `$kategori`, `$statusFilter`, `$periodeBerjalan`.
* Form Logout: `POST /keluar` (tombol `Keluar dari portal`).

#### 3) Halaman Bersama (`resources/views/portal/shared.blade.php`)
* **`harga-acuan`:**
  * Form Filter: `GET /portal/{$roleKey}/harga-acuan` (input `q`, select `kategori`)
  * Variabel: `$sandis`, `$q`, `$kategori`
  * Khusus `admin`:
    * **Form Tambah Sandi (`#modalTambahSandi`):** `POST /sandi/simpan` — input `kode` (`required`, `maxlength="10"`), `jenis` (`required`), `kategori` (`select`, `required`), `harga_acuan` (`type="number"`, `step="0.01"`, `min="1"`, `required`).
    * **Form Edit Sandi (`#formEditSandi`):** `POST /sandi/{id}` + `@method('PUT')` — input `jenis` (`required`), `kategori` (`select`, `required`), `harga_acuan` (`type="number"`, `step="0.01"`, `min="1"`, `required`), `is_active` (`type="checkbox"`, `value="1"`).
    * **Form Hapus/Nonaktifkan Sandi:** `POST /sandi/{id}` + `@method('DELETE')`.
* **`laporan` (`bendahara`, `ketua`):**
  * Form Filter: `GET /portal/{$roleKey}/laporan` (select `periode_id`, `kategori`, `sumber_dana` dengan nilai `""`, `"tabungan"`, `"kas"`).
  * Aksi Ekspor: `GET /laporan/ekspor-excel?...` dan `GET /laporan/ekspor-pdf?...`
  * Variabel: `$report` berisi `['ringkasan', 'periodes', 'selectedPeriode', 'kategori', 'sumberDana', 'rekapSandi', 'mutasiTabungan', 'kasTransaksis']`.
* **`audit` (`admin`, `ketua`):**
  * Form Filter: `GET /portal/{$roleKey}/audit` (input `q`).
  * Variabel: `$auditLogs` (relasi `user`).

#### 4) Portal Nasabah (`resources/views/portal/nasabah.blade.php`)
* **`dashboard`:** Variabel `$nasabah`, `$buku`, `$menungguKg`, `$menungguEstimasi`, `$recentSetorans`, `$periodeBerjalan`.
* **`buku-tabungan`:**
  * Form Filter: `GET /portal/nasabah/buku-tabungan` (input `q`, select `kategori`, select `status`: `Tercatat`, `Terkunci`, `Sudah Dikepulkan`, `Void`, `Selesai`).
  * Variabel: `$nasabah`, `$buku`, `$setoranMenunggu`, `$mutasiRows` (`tanggal`, `kode_nota`, `sandi_berat`, `is_estimasi`, `estimasi`, `debet`, `kredit`, `saldo_berjalan`, `status`), `$isFiltered`.
* **`pencairan`:**
  * **Form Ajukan Pencairan:** `POST /pencairan/ajukan`
    * Input: `nominal` (`type="number"`, `step="0.01"`, `min="1"`, `required`), `metode` (`select`: `Tunai di loket`, `Transfer`), `catatan` (`textarea`, opsional).
    * Tombol: `Kirim Pengajuan Pencairan`
  * Variabel: `$buku`, `$pencairans`.
* **`profil`:**
  * **Form Update Profil:** `POST /portal/nasabah/profil`
    * Input: `nama_lengkap` (`required`), `no_hp` (`required`), `alamat` (`textarea`).
    * Field `disabled` (read-only): Email, No. Rekening, NIM/NIP/Identitas, Kategori & Status.

#### 5) Portal Petugas (`resources/views/portal/petugas.blade.php`)
* **`dashboard`:** Variabel `$setoranHariIni`, `$totalBeratHariIni`, `$menungguPengepulan`, `$periodeBerjalan`, `$recentSetorans`.
* **`input-setoran`:**
  * **Form Input Setoran:** `POST /setoran/simpan`
    * Input: `nasabah_id` (`select`, `required`), array dinamis `items[i][sandi_id]` (`select`, `required`) dan `items[i][berat_kg]` (`type="text"`, `inputmode="decimal"`, `required`).
    * Variabel: `$nasabahsAktif`, `$sandisAktif`, `$periodeBerjalan`.
* **`riwayat-setoran`:**
  * Form Filter: `GET /portal/petugas/riwayat-setoran` (input `q`, select `status`).
  * **Form Void Setoran (`#formVoid`):** `POST /setoran/{id}/void` — `textarea name="alasan"` (`required`, `minlength="3"`).
  * Variabel: `$setorans`.

#### 6) Portal Bendahara (`resources/views/portal/bendahara.blade.php`)
* **`dashboard`:** Variabel `$pendaftaranMenungguCount`, `$periodeBerjalan`, `$pencairanMenungguCount`, `$saldoKas`, `$totalDanaTabungan`, `$recentPendaftarans`, `$recentPencairans`.
* **`pendaftaran`:**
  * Form Filter: `GET /portal/bendahara/pendaftaran` (input `q`, select `status`).
  * **Form Verifikasi (`#formVerifyPd`):** `POST /pendaftaran/{id}/verifikasi`
  * **Form Tolak (`#formRejectPd`):** `POST /pendaftaran/{id}/tolak` — input `alasan` (opsional di HTML, divalidasi di controller).
  * Variabel: `$pendaftarans`.
* **`periode`:**
  * **Form Input Nota Penjualan:** `POST /periode/{id}/nota` (`enctype="multipart/form-data"`) — input `total_nota` (`type="number"`, `step="0.01"`, `min="0"`, `required`), `total_selisih_kg` (`type="number"`, `step="0.001"`), `bukti_nota` (`type="file"`, `accept=".jpg,.jpeg,.png,.pdf"`).
  * Variabel: `$periodeBerjalan`, `$periodes` (eager-load `tarifSandis.sandi`, `setorans`, `difinalisasiOleh`).
* **`pencairan`:**
  * **AJAX Cek Kode Serah Terima:** `POST /pencairan/cek-kode` (JSON body `{ kode_verifikasi }`, mengharapkan JSON `{ valid, data: { id, kode, nama_nasabah, no_rekening, nominal, metode }, message }`).
  * **Form Konfirmasi Serah Terima:** `POST /pencairan/serah-terima` — hidden `kode_verifikasi`.
  * Form Filter: `GET /portal/bendahara/pencairan` (input `q`, select `status`).
  * **Form Setujui:** `POST /pencairan/{id}/setujui`.
  * **Form Tolak (`#formTolakPencairan`):** `POST /pencairan/{id}/tolak` — `textarea name="alasan"` (`required`, `minlength="3"`).
  * Variabel: `$pencairans`.
* **`buku-tabungan`:**
  * Form Filter: `GET /portal/bendahara/buku-tabungan` (input `q`).
  * Variabel: `$totalDanaTabungan`, `$saldoKas`, `$nasabahs`, `$selectedNasabah`, `$riwayatDana`.
* **`kas`:**
  * Form Filter: `GET /portal/bendahara/kas` (input `q`).
  * **Form Tambah Kas (`#modalTambahKas`):** `POST /kas/simpan` — `tanggal_transaksi` (`date`, `required`), `jenis_arus` (`select`, `required`), `kategori_kas` (`select`, `required`), `keterangan` (`required`), `nominal` (`type="number"`, `step="0.01"`, `min="1"`, `required`).
  * **Form Edit Kas (`#formEditKas`):** `POST /kas/{id}` + `@method('PUT')` — `tanggal_transaksi`, `jenis_arus`, `kategori_kas`, `keterangan`, `nominal`, `alasan` (`required`, `minlength="3"`).
  * **Form Hapus Kas:** `POST /kas/{id}` + `@method('DELETE')`.
  * **Form Penyesuaian Kas Terkunci (`#formAdjKas`):** `POST /kas/{id}/penyesuaian` — `tanggal_transaksi`, `jenis_arus`, `nominal`, `alasan` (`textarea`, `required`, `minlength="5"`).
  * Variabel: `$saldoKas`, `$totalPemasukan`, `$totalPengeluaran`, `$kasList`.

#### 7) Portal Ketua BSS (`resources/views/portal/ketua.blade.php`)
* **`dashboard`:** Variabel `$menungguPengesahan`, `$setoranBulanIni`, `$beratBulanIni`, `$saldoKas`, `$periodeFinalCount`, `$totalDanaTabungan`, `$pendingPeriodes`.
* **`pengesahan`:**
  * **Form Simpan Tarif Margin:** `POST /periode/{id}/tarif` — array `tarifs[idx][tarif_id]` (`hidden`) & `tarifs[idx][nilai]` (`type="number"`, `step="0.01"`, `min="0"`, `max=harga_acuan_periode`).
  * **Form Finalisasi Periode:** `POST /periode/{id}/finalisasi`.
  * Variabel: `$periodes`.
* **`buku-tabungan`:** Read-only, variabel `$totalDanaTabungan`, `$nasabahs`.
* **`buku-kas`:** Read-only, variabel `$saldoKas`, `$kasList`.

#### 8) Portal Admin (`resources/views/portal/admin.blade.php`)
* **`dashboard`:** Variabel `$penggunaAktifCount`, `$masterSandiCount`, `$sandiAktifCount`, `$imporCount`, `$aktivitasHariIni`, `$recentAudits`.
* **`pengguna`:**
  * Form Filter: `GET /portal/admin/pengguna` (input `q`, select `status`).
  * **Form Tambah Pengguna (`#modalTambahUser`):** `POST /pengguna/simpan` — `nama_lengkap`, `email`, `role`, `secondary_role`, `password` (`minlength="8"`).
  * **Form Edit Pengguna (`#formEditUser`):** `POST /pengguna/{id}` + `@method('PUT')` — `nama_lengkap`, `role`, `secondary_role`, `status_akun`.
  * **Form Reset Sandi Cadangan (`#formResetPwd`):** `POST /pengguna/{id}/reset-password` — `password`, `password_confirmation`, `alasan`.
  * **Form Nonaktifkan Pengguna:** `POST /pengguna/{id}/nonaktifkan`.
  * Variabel: `$users`.
* **`buku-tabungan`:**
  * Form Filter: `GET /portal/admin/buku-tabungan` (input `q`).
  * **Form Penyesuaian Khusus Periode Final:** `POST /koreksi-tabungan/penyesuaian` (`enctype="multipart/form-data"`) — `nasabah_id` (`hidden`), `jenis_koreksi` (`select`, `required`), `nominal_selisih` (`type="number"`, `step="0.01"`, `required`), `setoran_asal_id`, `periode_asal_id`, `alasan` (`textarea`, `required`, `minlength="5"`), `bukti_pendukung` (`type="file"`, `required`, `accept=".jpg,.jpeg,.png,.pdf"`).
  * **Form Koreksi Non-Final (`#formKnf`):** `POST /koreksi-tabungan/non-final/{setoranId}` (`enctype="multipart/form-data"`) — `sandi_id` (`select`, `required`), `berat_kg` (`required`), `alasan` (`textarea`, `required`, `minlength="5"`), `bukti_pendukung` (`type="file"`, `required`).
  * Variabel: `$nasabahs`, `$selectedNasabah`, `$selectedSetorans`, `$selectedKoreksis`, `$sandisAll`, `$periodesFinal`.
* **`impor`:**
  * Unduh Template: `GET /impor/template`
  * **Form Preview Impor:** `POST /impor/preview` (`enctype="multipart/form-data"`) — `file` (`required`, `accept=".csv,.xlsx"`).
  * **Form Konfirmasi & Batal:** `POST /impor/konfirmasi` & `POST /impor/batal`.
  * Variabel: `$imporPreview`, `$imporLogs`.

#### C. Folder `ui_source/` (Prototipe Referensi Figma Make)
* Berisi proyek React 19 + TypeScript + React Router 7 + Vite 8 (`ui_source/package.json`).
* File utama: `ui_source/src/app/App.tsx`, `routes.tsx`, `Public.tsx`, `Portal.tsx`, `data.ts`.
* Menggunakan data statis mock (`data.ts` & `roleStats` di `Portal.tsx`) untuk keperluan desain/preview Figma Make (`ui_source/AGENTS.md`) dan **tidak terintegrasi dengan runtime Laravel**.

---

## 3. Status Backend Saat Ini (Audit Kode Aktual)

### A. Migrasi & Tabel Database (`database/migrations/`)
Seluruh tabel berikut **sudah dibuat**:
1. `0001_01_01_000000_create_users_table.php`: `users` (`id`, `nama_lengkap`, `email`, `password_hash`, `role`, `status_akun`, `remember_token`, `timestamps`), `password_reset_tokens`, `sessions`.
2. `2025_01_01_000001_create_bss_tables.php`:
   * `nasabah`, `buku_tabungan`, `pendaftaran_nasabah`, `password_reset_otps`, `log_impor_keanggotaan`, `pengajuan_pencairan`, `sandi_sampah`, `periode_pengepulan`, `periode_tarif_sandi`, `setoran_sampah`, `koreksi_tabungan`, `kas_bss`, `audit_log`.
3. `2025_01_01_000002_add_sdd_fields_and_dana_tabungan_tables.php`:
   * Penambahan kolom: `users.secondary_role`, `nasabah.kategori`, `pendaftaran_nasabah.kategori`, `pendaftaran_nasabah.metode_pembayaran`, `pengajuan_pencairan.{kode_pengajuan, metode, catatan}`, `periode_pengepulan.{total_nota, total_selisih_kg, bukti_nota_path, catatan_nota, nota_diinput_oleh, nota_diinput_at}`, `setoran_sampah.void_oleh`.
   * Tabel baru: `dana_tabungan_nasabah`, `riwayat_dana_tabungan`.
4. `2026_11_28_125413_align_bss_schema_with_sdd.php` *(baru)*:
   * Memperbesar `setoran_sampah.status` dari `VARCHAR(15)` menjadi `VARCHAR(20)` (menampung `"Sudah Dikepulkan"` 16 karakter) dan `kas_bss.jenis_arus` dari `VARCHAR(10)` menjadi `VARCHAR(20)` (menampung `"Pengeluaran"` 11 karakter).
   * Menambahkan kolom `created_at` (`timestamp`, nullable) pada `buku_tabungan` serta menambahkan unique index `buku_tabungan_nasabah_id_unique` pada `buku_tabungan.nasabah_id` (disertai pengecekan duplikasi terlebih dahulu).
   * Menyamakan tipe kolom referensi menjadi `BIGINT UNSIGNED NULL` pada `audit_log.record_id`, `kas_bss.referensi_id`, dan `riwayat_dana_tabungan.referensi_id`. *(Catatan: menggunakan sintaks SQL khusus MySQL `ALTER TABLE ... MODIFY` dan `SHOW INDEX`.)*
5. `database/seeders/DatabaseSeeder.php`: Seeder lengkap untuk 5 role, 2 nasabah, 4 sandi, periode berjalan, setoran awal, pencairan, pendaftaran menunggu, kas awal, dan audit log awal.

### B. Models (`app/Models/`)
Seluruh 16 model Eloquent sudah dibuat dan memiliki relasi serta helper method masing-masing:
`User`, `Nasabah`, `BukuTabungan`, `PendaftaranNasabah`, `PasswordResetOtp`, `LogImporKeanggotaan`, `PengajuanPencairan`, `SandiSampah`, `PeriodePengepulan`, `PeriodeTarifSandi`, `SetoranSampah`, `KoreksiTabungan`, `DanaTabunganNasabah`, `RiwayatDanaTabungan`, `KasBss`, `AuditLog`.

### C. Controllers (`app/Http/Controllers/`) & Routes (`routes/web.php`)
* **Sudah fungsional penuh (14 Controller):** `AuthController`, `PasswordResetController`, `PendaftaranController`, `PortalController`, `SetoranController`, `PeriodeController`, `PencairanController`, `KasController`, `LaporanController`, `SandiController`, `PenggunaController`, `KoreksiTabunganController`, `ImporKeanggotaanController`, serta `AuditController` (endpoint JSON `GET /audit/data` untuk role `admin,ketua` dengan nama route `audit.data`).

### D. Log Analisis Perubahan Terbaru (Hasil Pembaruan Rekan Tim)
Berikut rincian lengkap perubahan terbaru yang terdeteksi di working tree:
1. **Penambahan Halaman Publik `/kontak` (`resources/views/bss-prototype.blade.php`):**
   * Menambahkan blok `@elseif ($path === 'kontak')` (baris 405–445) berisi informasi lokasi PJ Lab FEBI UINSA, jam operasional, email (`bss@febi.uinsa.ac.id`), WhatsApp, Instagram, serta tautan ke `/daftar`. Celah route `/kontak` sebelumnya kini telah teratasi.
2. **Aktivasi Endpoint JSON Audit Log (`routes/web.php`):**
   * Menambahkan route `GET /audit/data` (`->name('audit.data')`) di dalam middleware `role:admin,ketua` yang memanggil `AuditController@index` untuk mendukung paginasi AJAX dan pencarian audit log.
3. **Penyelarasan Skema Database SDD (`database/migrations/2026_11_28_125413_align_bss_schema_with_sdd.php`):**
   * Memperbaiki batas panjang kolom `setoran_sampah.status` (`VARCHAR(20)`) dan `kas_bss.jenis_arus` (`VARCHAR(20)`) agar tidak terpotong pada mode strict MySQL.
   * Menambahkan `buku_tabungan.created_at` dan unique constraint `buku_tabungan_nasabah_id_unique` pada `nasabah_id`.
   * Mengubah `audit_log.record_id`, `kas_bss.referensi_id`, dan `riwayat_dana_tabungan.referensi_id` menjadi `BIGINT UNSIGNED NULL`.
4. **Pengisian `created_at` pada Pembuatan `BukuTabungan` (`app/Http/Controllers/PendaftaranController.php` & `app/Http/Controllers/PenggunaController.php`):**
   * Menambahkan `'created_at' => now()` pada pemanggilan `BukuTabungan::create(...)` di `PendaftaranController@verify`, `PenggunaController@store`, dan `PenggunaController@update`.
   * **Catatan Teknis Penting:** Pada `app/Models/BukuTabungan.php`, properti `$fillable` saat ini belum mencantumkan `'created_at'` dan `$timestamps = false`, sehingga nilai `'created_at' => now()` yang dikirim dari controller tersebut akan diabaikan oleh *mass assignment* Laravel sampai `'created_at'` ditambahkan ke `$fillable` pada model `BukuTabungan`.

---

## 4. Kebutuhan Skema Database (Rancangan ERD & Tabel)

Berdasarkan seluruh form input dan alur bisnis pada Frontend, struktur tabel yang sudah ada pada `database/migrations/` telah mencakup seluruh kebutuhan inti. Berikut ringkasan skema ERD & relasi yang harus dipertahankan/dijaga konsistensinya:

* **`users` (PK: `id`)**
  * `nama_lengkap` (varchar 120), `email` (unique, varchar 120), `password_hash` (varchar 255), `role` (`nasabah|petugas|bendahara|admin|ketua`), `secondary_role` (nullable), `status_akun` (`Aktif|Nonaktif`).
* **`nasabah` (PK: `id`, FK: `user_id` -> `users.id`)**
  * `no_rekening` (unique, `BSS-YYYY-XXXX`), `nim_nip_identitas`, `kategori` (`Mahasiswa|Dosen|Tenaga Kependidikan|Umum`), `no_hp`, `alamat`, `tanggal_bergabung`.
* **`buku_tabungan` (PK: `id`, FK/Unique: `nasabah_id` -> `nasabah.id`)**
  * `saldo_fix_total` (decimal 14,2), `saldo_tertahan_pencairan` (decimal 14,2), `saldo_tersedia` (decimal 14,2 = `saldo_fix_total - saldo_tertahan_pencairan`), `created_at` (timestamp nullable), `updated_at` (timestamp nullable).
* **`pendaftaran_nasabah` (PK: `id`, FK: `diverifikasi_oleh` -> `users.id`)**
  * `nama_lengkap`, `email`, `no_hp`, `nim_nip_identitas`, `kategori`, `alamat`, `password_hash`, `metode_pembayaran`, `bukti_bayar_path`, `status_pendaftaran` (`Menunggu Verifikasi|Aktif|Ditolak`), `alasan_penolakan`, `diverifikasi_at`.
* **`sandi_sampah` (PK: `id`, FK: `updated_by` -> `users.id`)**
  * `kode` (unique, varchar 10), `jenis`, `kategori` (`Kertas|Plastik|Logam|Kaca|Lainnya`), `harga_acuan` (decimal 12,2), `is_active` (bool).
* **`periode_pengepulan` (PK: `id`, FK: `difinalisasi_oleh` & `nota_diinput_oleh` -> `users.id`)**
  * `kode_periode` (unique), `tanggal_mulai`, `tanggal_terbentuk`, `tanggal_final`, `total_berat_kg` (decimal 12,3), `total_nilai_kotor`, `total_hak_nasabah`, `total_margin_bss`, `total_nota`, `total_selisih_kg`, `bukti_nota_path`, `catatan_nota`, `status` (`Berjalan|Terbentuk|Diajukan|Final`).
* **`periode_tarif_sandi` (PK: `id`, FK: `periode_id` -> `periode_pengepulan.id`, `sandi_id` -> `sandi_sampah.id`, Unique: `periode_id + sandi_id`)**
  * `total_berat_sandi_kg` (decimal 12,3), `harga_acuan_periode`, `tarif_margin_per_kg` (nullable), `harga_fix_per_kg` (nullable).
* **`setoran_sampah` (PK: `id`, FK: `nasabah_id`, `petugas_id`, `sandi_id`, `periode_id`, `void_oleh`)**
  * `kode_nota` (unique), `tanggal_setor`, `berat_kg` (decimal 10,3), `harga_acuan_snapshot`, `estimasi_nilai`, `harga_fix_snapshot` (nullable), `nilai_fix` (nullable), `status` (`Tercatat|Terkunci|Sudah Dikepulkan|Void`), `alasan_void`, `void_at`.
* **`pengajuan_pencairan` (PK: `id`, FK: `nasabah_id`, `diproses_oleh` -> `users.id`)**
  * `kode_pengajuan` (unique), `nominal`, `metode`, `catatan`, `status` (`Diajukan|Disetujui|Ditolak|Selesai`), `kode_verifikasi` (unique, 6 digit), `alasan_penolakan`, `disetujui_at`, `selesai_at`.
* **`koreksi_tabungan` (PK: `id`, FK: `nasabah_id`, `setoran_asal_id`, `periode_asal_id`, `dibuat_oleh`)**
  * `jenis_koreksi`, `nominal_selisih`, `alasan`, `bukti_pendukung_path`.
* **`dana_tabungan_nasabah` & `riwayat_dana_tabungan`**
  * Menyimpan total agregat & mutasi (`Kredit`, `Debet`, `Koreksi`) hak tabungan nasabah secara terpisah dari `kas_bss`.
* **`kas_bss` (PK: `id`, FK: `dicatat_oleh` -> `users.id`)**
  * `tanggal_transaksi`, `jenis_arus` (`Pemasukan|Pengeluaran`), `kategori_kas`, `nominal`, `saldo_berjalan`, `keterangan`, `referensi_tipe`, `referensi_id`, `is_locked`.
* **`password_reset_otps`, `log_impor_keanggotaan`, `audit_log`**
  * Tabel pendukung keamanan OTP, histori impor massal, dan audit trail JSON (`data_sebelum`, `data_sesudah`).

---

## 5. Kebutuhan Endpoint, Routing & Logika Bisnis

### A. Daftar Endpoint (`routes/web.php`)
* **Publik (`GET`/`POST`):**
  * `GET /`, `GET /{page}` (`cara-daftar`, `profil`, `kontak`), `GET /harga-acuan`
  * `GET /masuk`, `POST /masuk`, `POST /keluar`
  * `GET /lupa-kata-sandi`, `POST /lupa-kata-sandi`, `GET /reset-kata-sandi`, `POST /reset-kata-sandi`
  * `GET /daftar`, `POST /daftar`, `POST /daftar/cek-status`
* **Portal Terproteksi (`auth`):**
  * `GET /portal/{role}/{page}` (validasi `CheckRole` & `User::hasRole($role)`)
* **Nasabah (`role:nasabah`):**
  * `POST /portal/nasabah/profil`, `POST /pencairan/ajukan`
* **Petugas (`role:petugas`):**
  * `POST /setoran/simpan`, `POST /setoran/{id}/void`
* **Bendahara (`role:bendahara`):**
  * `POST /pendaftaran/{id}/verifikasi`, `POST /pendaftaran/{id}/tolak`
  * `POST /pencairan/{id}/setujui`, `POST /pencairan/{id}/tolak`, `POST /pencairan/cek-kode`, `POST /pencairan/serah-terima`, `POST /pencairan/{id}/selesai`
  * `POST /periode/{id}/nota`
  * `POST /kas/simpan`, `PUT /kas/{id}`, `DELETE /kas/{id}`, `POST /kas/{id}/penyesuaian`
* **Ketua BSS (`role:ketua`):**
  * `POST /periode/{id}/tarif`, `POST /periode/{id}/finalisasi`
* **Bendahara & Ketua (`role:bendahara,ketua`):**
  * `GET /laporan/ekspor-excel`, `GET /laporan/ekspor-pdf`
* **Admin (`role:admin`):**
  * `POST /sandi/simpan`, `PUT /sandi/{id}`, `DELETE /sandi/{id}`
  * `POST /pengguna/simpan`, `PUT /pengguna/{id}`, `POST /pengguna/{id}/nonaktifkan`, `POST /pengguna/{id}/reset-password`
  * `POST /koreksi-tabungan/non-final/{setoranId}`, `POST /koreksi-tabungan/penyesuaian`
  * `GET /impor/template`, `POST /impor/preview`, `POST /impor/konfirmasi`, `POST /impor/batal`
* **Admin & Ketua (`role:admin,ketua`):**
  * `GET /audit/data` (`audit.data` — JSON paginasi & pencarian `AuditLog`)

### B. Rincian Logika Bisnis Krusial
1. **Input Setoran & Pembentukan Periode Otomatis (`SetoranController@store`):**
   * Normalisasi desimal koma menjadi titik sebelum validasi regex maks. 3 desimal.
   * Menyimpan `harga_acuan_snapshot` dan `estimasi_nilai = round(berat * harga_acuan, 2)`.
   * Menambahkan berat ke `periode_pengepulan` berstatus `Berjalan` (atau membuat baru) dan mengagregasi ke `periode_tarif_sandi`.
   * Jika `total_berat_kg >= 1000.000`, status periode otomatis berubah menjadi `Terbentuk` dan seluruh setoran `Tercatat` pada periode tersebut berubah menjadi `Terkunci`.
2. **Finalisasi Periode (`PeriodeController@finalisasi`):**
   * Dijalankan dalam `DB::transaction()` secara atomik.
   * Memastikan seluruh baris `periode_tarif_sandi` memiliki `0 <= tarif_margin_per_kg <= harga_acuan_periode`.
   * Menghitung `harga_fix = harga_acuan - tarif_margin`, `nilai_fix = berat * harga_fix`, mengubah status setoran menjadi `Sudah Dikepulkan`.
   * Mengkredit `buku_tabungan.saldo_fix_total`, menghitung ulang `saldo_tersedia`, mencatat `riwayat_dana_tabungan`, menyinkronkan `dana_tabungan_nasabah`, dan mencatat total margin ke `kas_bss` dengan `is_locked = true`.
3. **Pencairan Saldo (`PencairanController`):**
   * Saat pengajuan (`store`): memindahkan nominal ke `saldo_tertahan_pencairan` dan mengurangi `saldo_tersedia`.
   * Saat disetujui (`approve`): menerbitkan `kode_verifikasi` 6 digit unik.
   * Saat ditolak (`reject`): mengembalikan `saldo_tertahan_pencairan` ke `saldo_tersedia`.
   * Saat serah terima selesai (`selesai`): mengurangi `saldo_fix_total` dan `saldo_tertahan_pencairan`, mencatat `riwayat_dana_tabungan` (`Debet`), menyinkronkan `dana_tabungan_nasabah`, **tanpa menyentuh `kas_bss`**.
4. **Pemisahan Dana (`KasController`):**
   * Menolak kategori kas yang mengandung kata `tabungan` atau `pencairan nasabah`.
   * Transaksi dengan `is_locked = true` tidak boleh diubah/dihapus langsung; harus melalui `POST /kas/{id}/penyesuaian` dengan alasan wajib.

---

## 6. Catatan & Konvensi Teknis

1. **Versi Runtime & Framework (`composer.json` & `package.json`):**
   * PHP `^8.2`, Laravel Framework `^12.0`.
   * Vite `^7.0.7`, `laravel-vite-plugin` `^2.0.0`, `@tailwindcss/vite` `^4.0.0`, Tailwind CSS `^4.0.0`, Axios `^1.11.0`.
2. **Autentikasi Kolom Password Kustom (`app/Models/User.php`):**
   * Tabel `users` menggunakan kolom `password_hash` (bukan `password`). Oleh karena itu `User::getAuthPassword()` dan `User::getAuthPasswordName()` wajib dipertahankan agar `Auth::attempt()` Laravel bekerja dengan benar.
3. **Konvensi Blade & CSS:**
   * Seluruh layout portal dan halaman publik menggunakan utility class Tailwind CSS v4 langsung di dalam `resources/views/*.blade.php` dengan palet warna utama hijau emerald (`#087a59`, `#173c32`, `#f5f7f4`, `#e3e9e2`).
   *Jangan mengubah struktur class atau `<meta name="csrf-token">` pada `bss-prototype.blade.php` karena fungsi JavaScript modal dan `fetch('/pencairan/cek-kode')` bergantung pada ID elemen dan meta CSRF tersebut.
4. **Penyimpanan Berkas Upload:**
   * Upload bukti pendaftaran (`bukti-bayar`), bukti nota periode (`bukti-nota`), dan bukti koreksi (`bukti-koreksi`) disimpan ke disk `public` (`storage/app/public/...`) dan diakses via `asset('storage/...')`, sehingga perintah `php artisan storage:link` wajib dijalankan pada environment deployment.
5. **Pembangunan Aset & Layanan Ekspor:**
   * Perubahan tampilan Blade/CSS memerlukan `npm run dev` atau `npm run build` (`vite.config.js`).
   * Ekspor PDF dan Excel (`PdfReportService`, `SpreadsheetService`) ditulis dalam pure PHP (membutuhkan ekstensi PHP `zip` untuk `ZipArchive` pada `.xlsx`) tanpa paket Composer eksternal.
