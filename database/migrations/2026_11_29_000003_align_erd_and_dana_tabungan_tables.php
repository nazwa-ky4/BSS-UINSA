<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'no_hp')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('no_hp', 25)->nullable()->after('password_hash');
            });
        }

        if (! Schema::hasTable('dana_tabungan_nasabah')) {
            Schema::create('dana_tabungan_nasabah', function (Blueprint $table) {
                $table->id();
                $table->decimal('total_dana', 14, 2)->default(0);
                $table->timestamp('updated_at')->nullable();
            });
        }

        if (! Schema::hasTable('mutasi_dana_tabungan')) {
            Schema::create('mutasi_dana_tabungan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nasabah_id')->constrained('nasabah')->onDelete('cascade');
                $table->string('jenis', 10); // Tambah / Kurang
                $table->decimal('nominal', 14, 2);
                $table->decimal('saldo_dana_setelah', 14, 2);
                $table->string('referensi_tipe', 40); // periode_final / pencairan / koreksi
                $table->unsignedBigInteger('referensi_id')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['nasabah_id', 'created_at'], 'idx_mutasi_dana_nasabah_created');
            });
        }

        Schema::table('setoran_sampah', function (Blueprint $table) {
            $table->index(['nasabah_id', 'tanggal_setor'], 'idx_setoran_nasabah_tanggal');
        });

        Schema::table('audit_log', function (Blueprint $table) {
            $table->index(['nama_tabel', 'record_id'], 'idx_audit_tabel_record');
        });
    }

    public function down(): void
    {
        Schema::table('audit_log', function (Blueprint $table) {
            $table->dropIndex('idx_audit_tabel_record');
        });

        Schema::table('setoran_sampah', function (Blueprint $table) {
            $table->dropIndex('idx_setoran_nasabah_tanggal');
        });

        Schema::dropIfExists('mutasi_dana_tabungan');
        Schema::dropIfExists('dana_tabungan_nasabah');

        if (Schema::hasColumn('users', 'no_hp')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('no_hp');
            });
        }
    }
};
