<?php

namespace Database\Seeders;

use App\Models\BukuTabungan;
use App\Models\KasBss;
use App\Models\Nasabah;
use App\Models\PeriodePengepulan;
use App\Models\PeriodeTarifSandi;
use App\Models\SandiSampah;
use App\Models\SetoranSampah;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $defaultPassword = Hash::make((string) env('BSS_SEED_PASSWORD', 'demobss'));

        // 1. Admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@bss.uinsa.ac.id'],
            [
                'nama_lengkap' => 'Dimas Akbar',
                'password_hash' => $defaultPassword,
                'role' => 'admin',
                'status_akun' => 'Aktif',
            ]
        );

        // 2. Ketua BSS
        $ketua = User::firstOrCreate(
            ['email' => 'ketua@bss.uinsa.ac.id'],
            [
                'nama_lengkap' => 'Dr. Ahmad Fauzan',
                'password_hash' => $defaultPassword,
                'role' => 'ketua',
                'status_akun' => 'Aktif',
            ]
        );

        // 3. Bendahara
        $bendahara = User::firstOrCreate(
            ['email' => 'bendahara@bss.uinsa.ac.id'],
            [
                'nama_lengkap' => 'Nabila Putri',
                'password_hash' => $defaultPassword,
                'role' => 'bendahara',
                'status_akun' => 'Aktif',
            ]
        );

        // 4. Petugas Piket
        $petugas = User::firstOrCreate(
            ['email' => 'petugas@bss.uinsa.ac.id'],
            [
                'nama_lengkap' => 'Fikri Ramadhan',
                'password_hash' => $defaultPassword,
                'role' => 'petugas_piket',
                'status_akun' => 'Aktif',
            ]
        );

        // 5. Nasabah 1 (Alya Rahma)
        $userNasabah1 = User::firstOrCreate(
            ['email' => 'nasabah@bss.uinsa.ac.id'],
            [
                'nama_lengkap' => 'Alya Rahma',
                'password_hash' => $defaultPassword,
                'role' => 'nasabah',
                'status_akun' => 'Aktif',
            ]
        );

        $nasabah1 = Nasabah::firstOrCreate(
            ['user_id' => $userNasabah1->id],
            [
                'no_rekening' => 'BSS-2025-0182',
                'nim_nip_identitas' => '09010625001',
                'no_hp' => '081234567890',
                'alamat' => 'Kampus UINSA Jl. A. Yani No. 117 Surabaya',
                'tanggal_bergabung' => '2025-01-10',
            ]
        );

        BukuTabungan::firstOrCreate(
            ['nasabah_id' => $nasabah1->id],
            [
                'saldo_fix_total' => 125000.00,
                'saldo_tertahan_pencairan' => 25000.00,
                'saldo_tersedia' => 100000.00,
                'updated_at' => now(),
            ]
        );

        // Nasabah 2 (M. Iqbal)
        $userNasabah2 = User::firstOrCreate(
            ['email' => 'iqbal@bss.uinsa.ac.id'],
            [
                'nama_lengkap' => 'M. Iqbal',
                'password_hash' => $defaultPassword,
                'role' => 'nasabah',
                'status_akun' => 'Aktif',
            ]
        );

        $nasabah2 = Nasabah::firstOrCreate(
            ['user_id' => $userNasabah2->id],
            [
                'no_rekening' => 'BSS-2024-0141',
                'nim_nip_identitas' => '09010624002',
                'no_hp' => '081234567891',
                'alamat' => 'Surabaya',
                'tanggal_bergabung' => '2024-08-15',
            ]
        );

        BukuTabungan::firstOrCreate(
            ['nasabah_id' => $nasabah2->id],
            [
                'saldo_fix_total' => 210500.00,
                'saldo_tertahan_pencairan' => 75000.00,
                'saldo_tersedia' => 135500.00,
                'updated_at' => now(),
            ]
        );

        // 6. Master Sandi Sampah
        $sandis = [
            ['kode' => 'A01', 'jenis' => 'Kardus', 'kategori' => 'Kertas', 'harga_acuan' => 1000.00],
            ['kode' => 'A04', 'jenis' => 'Kertas HVS', 'kategori' => 'Kertas', 'harga_acuan' => 1500.00],
            ['kode' => 'B03', 'jenis' => 'Botol PET', 'kategori' => 'Plastik', 'harga_acuan' => 2500.00],
            ['kode' => 'C02', 'jenis' => 'Kaleng Aluminium', 'kategori' => 'Logam', 'harga_acuan' => 8000.00],
        ];

        foreach ($sandis as $s) {
            SandiSampah::firstOrCreate(
                ['kode' => $s['kode']],
                [
                    'jenis' => $s['jenis'],
                    'kategori' => $s['kategori'],
                    'harga_acuan' => $s['harga_acuan'],
                    'is_active' => true,
                    'updated_by' => $admin->id,
                ]
            );
        }

        // 7. Periode Pengepulan
        $periodeBerjalan = PeriodePengepulan::firstOrCreate(
            ['kode_periode' => 'PG-2025-06-II'],
            [
                'tanggal_mulai' => now()->startOfMonth(),
                'total_berat_kg' => 42.800,
                'total_nilai_kotor' => 0,
                'total_hak_nasabah' => 0,
                'total_margin_bss' => 0,
                'status' => 'Berjalan',
            ]
        );

        // Periode Tarif Sandi
        $sandiKardus = SandiSampah::where('kode', 'A01')->first();
        if ($sandiKardus) {
            PeriodeTarifSandi::firstOrCreate(
                ['periode_id' => $periodeBerjalan->id, 'sandi_id' => $sandiKardus->id],
                [
                    'total_berat_sandi_kg' => 42.800,
                    'harga_acuan_periode' => 1000.00,
                    'tarif_margin_per_kg' => null,
                    'harga_fix_per_kg' => null,
                ]
            );
        }

        // 8. Kas BSS Awal
        KasBss::firstOrCreate(
            ['keterangan' => 'Saldo awal Kas BSS'],
            [
                'tanggal_transaksi' => now()->toDateString(),
                'jenis_arus' => 'Pemasukan',
                'kategori_kas' => 'Saldo Awal',
                'nominal' => 3385000.00,
                'saldo_berjalan' => 3385000.00,
                'referensi_tipe' => 'MANUAL',
                'referensi_id' => null,
                'is_locked' => true,
                'dicatat_oleh' => $bendahara->id,
            ]
        );
    }
}
