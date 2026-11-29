# Backend REST API — Bank Sampah Syariah (BSS) UINSA

Backend REST API berbasis **Laravel 12 (PHP 8.2+)** dan **MariaDB/MySQL (InnoDB)** untuk Sistem Informasi Manajemen Bank Sampah Syariah UIN Sunan Ampel Surabaya.

---

## 1. Cara Menjalankan

### A. Lokal (XAMPP / PHP 8.2+)
```bash
composer install
cp .env.example .env
php artisan key:generate
# Sesuaikan DB_DATABASE=bss_uinsa di .env, lalu jalankan migrasi:
php artisan migrate
php artisan db:seed
php artisan serve
```

Untuk menjalankan queue worker (OTP email) & scheduler (backup harian):
```bash
php artisan queue:work
php artisan schedule:work
```

### B. Docker
```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan migrate --force
```

### C. Pengujian Otomatis (`bss_uinsa_test`)
Pastikan database terpisah `bss_uinsa_test` tersedia di MySQL/MariaDB (lihat `phpunit.xml`):
```bash
php artisan test
```

### D. Dokumentasi OpenAPI & Healthcheck
- **OpenAPI UI (Scramble)**: `GET /docs/api`
- **Healthcheck**: `GET /up`

---

## 2. Arsitektur Proyek

```
routes/api.php (/api/v1)
  └── Middleware (auth:sanctum, api.active, api.role)
        └── Controller tipis (app/Http/Controllers/Api/V1/*)
              ├── FormRequest (app/Http/Requests/Api/*)
              ├── Service/Action dalam DB::transaction (app/Services/*)
              ├── Support (Money, CodeGenerator, AuditLogger)
              └── Resource (app/Http/Resources/*)
```

- **Presisi Angka**: Seluruh perhitungan uang (`2` desimal, `ROUND_HALF_UP`) dan berat (`3` desimal) menggunakan `App\Support\Money` (`brick/math`) tanpa `float`.
- **Integritas Level Database (NFR-04)**: Trigger MySQL/MariaDB (`SIGNAL SQLSTATE '45000'`) menolak `UPDATE`/`DELETE` langsung pada `setoran_sampah` berstatus `Terkunci`, snapshot setoran, `periode_pengepulan` berstatus `Final`, dan `periode_tarif_sandi` milik periode `Final`.

---

## 3. Daftar Asumsi (Bagian 10)

1. **Pengaitan setoran ke periode**: `setoran_sampah.periode_id` bernilai `NULL` hingga akumulasi setoran valid mencapai `>= 1000.000 kg`. Saat tercapai, seluruh setoran valid terkait (termasuk nota pemicu utuh) dikaitkan ke periode baru dan berstatus `Terkunci`.
2. **Acuan Harga Fix**: Dihitung dari `periode_tarif_sandi.harga_acuan_periode - tarif_margin_per_kg`.
3. **Peran ganda**: Skema `users.role` menyimpan satu peran per akun; validasi `FORBIDDEN_ROLE_COMBINATIONS` tetap tersedia di `config/bss.php`.
4. **Template impor keanggotaan**: Kolom wajib `nama_lengkap, email, no_hp, nim_nip_identitas, alamat, tanggal_bergabung`; deteksi duplikat via `email` dan `nim_nip_identitas`; akun impor diberi kata sandi acak dan disetel pengguna via OTP.
5. **OTP & SMTP**: Masa berlaku OTP memakai `OTP_TTL_MINUTES` (default `10` menit) dan dikirim melalui queue mail.
6. **Dana Tabungan Nasabah**: Dikelola terpisah dari Kas BSS melalui tabel `dana_tabungan_nasabah` dan `mutasi_dana_tabungan`.
7. **Format Penomoran Otomatis**: `REK-YYYY-XXXXX`, `NOTA-YYYYMMDD-XXXX`, `PRD-YYYY-XXX`, `PC-YYYY-XXXX`.
8. **Pembulatan Rupiah**: `ROUND_HALF_UP` 2 desimal di `App\Support\Money`.
9. **Auth Token**: Menggunakan Laravel Sanctum tanpa endpoint `/auth/refresh` (menggunakan masa berlaku token Sanctum dan login ulang).

---

## 4. Backup & Restore

- **Backup Otomatis**: Dijadwalkan harian pukul `02:00` via `routes/console.php` (`php artisan bss:backup`), menyimpan file `.sql` ke disk privat `storage/app/private/backups/`.
- **Restore Manual**:
  ```bash
  mysql -u root bss_uinsa < storage/app/private/backups/bss_YYYYMMDD_HHMMSS.sql
  ```

---

## 5. Pemetaan FR / NFR / BR → Endpoint & File

| Kebutuhan | Deskripsi | Endpoint `/api/v1` | Implementasi Utama |
|---|---|---|---|
| FR-01..04, BR-01..02 | Pendaftaran & Verifikasi | `POST /registrations`, `GET /registrations*`, `POST /registrations/{id}/verify\|reject` | `RegistrationController`, `RegistrationService` |
| FR-05..08, BR-03..05 | Setoran & Void | `GET /nasabah/search`, `GET/POST /setoran`, `POST /setoran/{id}/void` | `SetoranController`, `SetoranService` |
| FR-09..10, FR-35, BR-15 | Buku Tabungan & Riwayat | `GET /tabungan/me*` | `BukuTabunganController`, `BukuTabunganService` |
| FR-11..15, BR-06..07 | Periode Otomatis & Finalisasi | `GET /periode*`, `PUT /periode/{id}/tarif/{sandiId}`, `POST /periode/{id}/finalize` | `PeriodeController`, `PeriodeService` |
| FR-16..19, BR-08..09 | Pencairan & Serah Terima | `POST /pencairan`, `GET /pencairan*`, `POST /pencairan/{id}/approve\|reject`, `POST /pencairan/serah-terima/*` | `PencairanController`, `PencairanService` |
| FR-20..21, BR-10..11 | Sandi & Harga Sampah | `GET/POST /sandi`, `PATCH /sandi/{id}*` | `SandiController`, `SandiService` |
| FR-22..24, BR-16 | Kas BSS | `GET/POST /kas`, `PATCH/DELETE /kas/{id}`, `POST /kas/penyesuaian` | `KasController`, `KasService` |
| FR-36..37 | Dana Tabungan Nasabah | `GET /dana-tabungan/*` | `DanaTabunganController`, `DanaTabunganService` |
| FR-25..26 | Rekap, Laporan & Ekspor | `GET /laporan/rekap`, `GET /laporan/saldo-tabungan`, `GET /laporan/export` | `LaporanController`, `LaporanService`, `LaporanExport` |
| FR-27 | Impor Keanggotaan | `POST /imports/preview\|confirm`, `GET /imports/logs` | `ImportController`, `ImportKeanggotaanService` |
| FR-28..29, BR-12..13, NFR-05 | Pengguna & Pemisahan Tugas | `GET/POST /users`, `PATCH /users/{id}*`, `POST /users/{id}/reset-password` | `UserController`, `UserManagementService` |
| FR-30, BR-14 | Koreksi Buku Tabungan | `GET/POST /koreksi-tabungan` | `KoreksiController`, `KoreksiTabunganService` |
| FR-31..33, BR-17 | Auth & Reset OTP | `POST /auth/login\|logout\|forgot-password\|verify-otp\|reset-password`, `GET /auth/me` | `AuthController`, `AuthService`, `PasswordResetService` |
| NFR-03 | Audit Log Atomik | `GET /audit-logs` | `AuditLogger`, `AuditLogController` |
| NFR-04, NFR-13 | Integritas DB & Transaksi Atomik | Trigger MySQL/MariaDB + `DB::transaction` | Migrasi `2026_11_29_000004_*`, `Money` |
