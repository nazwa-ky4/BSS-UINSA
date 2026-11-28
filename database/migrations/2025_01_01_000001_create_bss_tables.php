<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations based exactly on the SDD Physical Data Model (PDM) ERD.
     */
    public function up(): void
    {
        // 1. nasabah
        Schema::create('nasabah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('no_rekening', 25)->unique();
            $table->string('nim_nip_identitas', 40)->nullable();
            $table->string('no_hp', 25)->nullable();
            $table->text('alamat')->nullable();
            $table->date('tanggal_bergabung')->default(now()->toDateString());
            $table->timestamps();
        });

        // 2. buku_tabungan
        Schema::create('buku_tabungan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nasabah_id')->constrained('nasabah')->onDelete('cascade');
            $table->decimal('saldo_fix_total', 14, 2)->default(0);
            $table->decimal('saldo_tertahan_pencairan', 14, 2)->default(0);
            $table->decimal('saldo_tersedia', 14, 2)->default(0);
            $table->timestamp('updated_at')->nullable();
        });

        // 3. pendaftaran_nasabah
        Schema::create('pendaftaran_nasabah', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap', 120);
            $table->string('email', 120);
            $table->string('no_hp', 25);
            $table->string('nim_nip_identitas', 40)->nullable();
            $table->text('alamat')->nullable();
            $table->string('password_hash', 255);
            $table->string('bukti_bayar_path', 255)->nullable();
            $table->string('status_pendaftaran', 25)->default('Menunggu Verifikasi'); // Menunggu Verifikasi, Aktif, Ditolak
            $table->text('alasan_penolakan')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('diverifikasi_at')->nullable();
            $table->dateTime('created_at')->useCurrent();
        });

        // 4. password_reset_otps
        Schema::create('password_reset_otps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('otp_code_hash', 255);
            $table->dateTime('expires_at');
            $table->boolean('is_used')->default(false);
            $table->dateTime('created_at')->useCurrent();
        });

        // 5. log_impor_keanggotaan
        Schema::create('log_impor_keanggotaan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_file', 255);
            $table->integer('total_baris')->default(0);
            $table->integer('berhasil_disimpan')->default(0);
            $table->integer('gagal_duplikat')->default(0);
            $table->json('ringkasan_error')->nullable();
            $table->foreignId('diimpor_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('created_at')->useCurrent();
        });

        // 6. pengajuan_pencairan
        Schema::create('pengajuan_pencairan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nasabah_id')->constrained('nasabah')->onDelete('cascade');
            $table->decimal('nominal', 14, 2);
            $table->string('status', 15)->default('Diajukan'); // Diajukan, Disetujui, Ditolak, Dibayar, Selesai
            $table->string('kode_verifikasi', 12)->nullable()->unique();
            $table->text('alasan_penolakan')->nullable();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('disetujui_at')->nullable();
            $table->dateTime('selesai_at')->nullable();
            $table->dateTime('created_at')->useCurrent();
        });

        // 7. sandi_sampah
        Schema::create('sandi_sampah', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('jenis', 50);
            $table->string('kategori', 100);
            $table->decimal('harga_acuan', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 8. periode_pengepulan
        Schema::create('periode_pengepulan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_periode', 30)->unique();
            $table->dateTime('tanggal_mulai')->useCurrent();
            $table->dateTime('tanggal_terbentuk')->nullable();
            $table->dateTime('tanggal_final')->nullable();
            $table->decimal('total_berat_kg', 12, 3)->default(0);
            $table->decimal('total_nilai_kotor', 14, 2)->default(0);
            $table->decimal('total_hak_nasabah', 14, 2)->default(0);
            $table->decimal('total_margin_bss', 14, 2)->default(0);
            $table->string('status', 20)->default('Berjalan'); // Berjalan, Terbentuk, Diajukan, Final
            $table->foreignId('difinalisasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('created_at')->useCurrent();
        });

        // 9. periode_tarif_sandi
        Schema::create('periode_tarif_sandi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periode_pengepulan')->onDelete('cascade');
            $table->foreignId('sandi_id')->constrained('sandi_sampah')->onDelete('cascade');
            $table->decimal('total_berat_sandi_kg', 12, 3)->default(0);
            $table->decimal('harga_acuan_periode', 12, 2)->default(0);
            $table->decimal('tarif_margin_per_kg', 12, 2)->nullable();
            $table->decimal('harga_fix_per_kg', 12, 2)->nullable();

            $table->unique(['periode_id', 'sandi_id']);
        });

        // 10. setoran_sampah
        Schema::create('setoran_sampah', function (Blueprint $table) {
            $table->id();
            $table->string('kode_nota', 35)->unique();
            $table->foreignId('nasabah_id')->constrained('nasabah')->onDelete('cascade');
            $table->foreignId('petugas_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('sandi_id')->constrained('sandi_sampah')->onDelete('cascade');
            $table->foreignId('periode_id')->nullable()->constrained('periode_pengepulan')->nullOnDelete();
            $table->dateTime('tanggal_setor')->useCurrent();
            $table->decimal('berat_kg', 10, 3);
            $table->decimal('harga_acuan_snapshot', 12, 2);
            $table->decimal('estimasi_nilai', 14, 2);
            $table->decimal('harga_fix_snapshot', 12, 2)->nullable();
            $table->decimal('nilai_fix', 14, 2)->nullable();
            $table->string('status', 15)->default('Tercatat'); // Tercatat, Terkunci, Sudah Dikepulkan, Void
            $table->text('alasan_void')->nullable();
            $table->dateTime('void_at')->nullable();
            $table->dateTime('created_at')->useCurrent();
        });

        // 11. koreksi_tabungan
        Schema::create('koreksi_tabungan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nasabah_id')->constrained('nasabah')->onDelete('cascade');
            $table->foreignId('setoran_asal_id')->nullable()->constrained('setoran_sampah')->nullOnDelete();
            $table->foreignId('periode_asal_id')->nullable()->constrained('periode_pengepulan')->nullOnDelete();
            $table->string('jenis_koreksi', 30);
            $table->decimal('nominal_selisih', 14, 2)->default(0);
            $table->text('alasan');
            $table->string('bukti_pendukung_path', 255)->nullable();
            $table->foreignId('dibuat_oleh')->constrained('users')->onDelete('cascade');
            $table->dateTime('created_at')->useCurrent();
        });

        // 12. kas_bss
        Schema::create('kas_bss', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_transaksi')->useCurrent();
            $table->string('jenis_arus', 10); // Pemasukan, Pengeluaran
            $table->string('kategori_kas', 30);
            $table->decimal('nominal', 14, 2);
            $table->decimal('saldo_berjalan', 14, 2)->default(0);
            $table->text('keterangan');
            $table->string('referensi_tipe', 40)->nullable();
            $table->integer('referensi_id')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('created_at')->useCurrent();
        });

        // 13. audit_log
        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 80);
            $table->string('nama_tabel', 60);
            $table->integer('record_id')->nullable();
            $table->json('data_sebelum')->nullable();
            $table->json('data_sesudah')->nullable();
            $table->text('alasan')->nullable();
            $table->dateTime('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_log');
        Schema::dropIfExists('kas_bss');
        Schema::dropIfExists('koreksi_tabungan');
        Schema::dropIfExists('setoran_sampah');
        Schema::dropIfExists('periode_tarif_sandi');
        Schema::dropIfExists('periode_pengepulan');
        Schema::dropIfExists('sandi_sampah');
        Schema::dropIfExists('pengajuan_pencairan');
        Schema::dropIfExists('log_impor_keanggotaan');
        Schema::dropIfExists('password_reset_otps');
        Schema::dropIfExists('pendaftaran_nasabah');
        Schema::dropIfExists('buku_tabungan');
        Schema::dropIfExists('nasabah');
    }
};
