<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add UI-aligned columns to existing BSS tables.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dateTime('last_activity_at')->nullable()->after('status_akun');
        });

        Schema::table('pendaftaran_nasabah', function (Blueprint $table) {
            $table->string('kategori', 30)->default('Mahasiswa')->after('nim_nip_identitas');
            $table->string('metode_pembayaran', 30)->default('Tunai di loket')->after('password_hash');
        });

        Schema::table('nasabah', function (Blueprint $table) {
            $table->string('kategori', 30)->default('Mahasiswa')->after('nim_nip_identitas');
        });

        Schema::table('buku_tabungan', function (Blueprint $table) {
            $table->string('status', 20)->default('Aktif')->after('saldo_tersedia');
        });

        Schema::table('pengajuan_pencairan', function (Blueprint $table) {
            $table->string('no_pengajuan', 25)->nullable()->unique()->after('id');
            $table->string('metode_pencairan', 30)->default('Tunai')->after('nominal');
            $table->string('tujuan_transfer', 120)->nullable()->after('metode_pencairan');
        });

        Schema::table('kas_bss', function (Blueprint $table) {
            $table->string('kode_referensi', 40)->nullable()->after('id');
            $table->string('status', 20)->default('Tercatat')->after('is_locked');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kas_bss', function (Blueprint $table) {
            $table->dropColumn(['kode_referensi', 'status']);
        });

        Schema::table('pengajuan_pencairan', function (Blueprint $table) {
            $table->dropUnique(['no_pengajuan']);
            $table->dropColumn(['no_pengajuan', 'metode_pencairan', 'tujuan_transfer']);
        });

        Schema::table('buku_tabungan', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('nasabah', function (Blueprint $table) {
            $table->dropColumn('kategori');
        });

        Schema::table('pendaftaran_nasabah', function (Blueprint $table) {
            $table->dropColumn(['kategori', 'metode_pembayaran']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('last_activity_at');
        });
    }
};
