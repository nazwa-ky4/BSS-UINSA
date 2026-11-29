<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return;
        }

        $this->dropTriggers();

        // 1. setoran_sampah: snapshot immutable & Terkunci tidak boleh diubah langsung kecuali jalur finalisasi sah
        DB::unprepared("
            CREATE TRIGGER trg_setoran_sampah_before_update
            BEFORE UPDATE ON setoran_sampah
            FOR EACH ROW
            BEGIN
                IF NEW.harga_acuan_snapshot <> OLD.harga_acuan_snapshot
                   OR NEW.estimasi_nilai <> OLD.estimasi_nilai
                   OR NEW.berat_kg <> OLD.berat_kg
                   OR NEW.kode_nota <> OLD.kode_nota THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Snapshot dan data dasar setoran tidak boleh diubah setelah tersimpan.';
                END IF;

                IF OLD.status = 'Terkunci' AND COALESCE(@bss_finalizing_periode, 0) <> 1 THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Setoran berstatus Terkunci tidak dapat diubah secara langsung.';
                END IF;
            END
        ");

        DB::unprepared("
            CREATE TRIGGER trg_setoran_sampah_before_delete
            BEFORE DELETE ON setoran_sampah
            FOR EACH ROW
            BEGIN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Hard delete pada setoran_sampah ditolak (gunakan status Void).';
            END
        ");

        // 2. periode_pengepulan: Final tidak boleh diubah atau dihapus
        DB::unprepared("
            CREATE TRIGGER trg_periode_pengepulan_before_update
            BEFORE UPDATE ON periode_pengepulan
            FOR EACH ROW
            BEGIN
                IF OLD.status = 'Final' THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Periode berstatus Final tidak dapat diubah.';
                END IF;
            END
        ");

        DB::unprepared("
            CREATE TRIGGER trg_periode_pengepulan_before_delete
            BEFORE DELETE ON periode_pengepulan
            FOR EACH ROW
            BEGIN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Hard delete pada periode_pengepulan ditolak.';
            END
        ");

        // 3. periode_tarif_sandi: periode Final tidak boleh diubah atau dihapus
        DB::unprepared("
            CREATE TRIGGER trg_periode_tarif_sandi_before_update
            BEFORE UPDATE ON periode_tarif_sandi
            FOR EACH ROW
            BEGIN
                DECLARE v_status VARCHAR(20);
                SELECT status INTO v_status FROM periode_pengepulan WHERE id = OLD.periode_id LIMIT 1;
                IF v_status = 'Final' THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Tarif sandi pada periode Final tidak dapat diubah.';
                END IF;
            END
        ");

        DB::unprepared("
            CREATE TRIGGER trg_periode_tarif_sandi_before_delete
            BEFORE DELETE ON periode_tarif_sandi
            FOR EACH ROW
            BEGIN
                DECLARE v_status VARCHAR(20);
                SELECT status INTO v_status FROM periode_pengepulan WHERE id = OLD.periode_id LIMIT 1;
                IF v_status = 'Final' THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Tarif sandi pada periode Final tidak dapat dihapus.';
                END IF;
            END
        ");
    }

    public function down(): void
    {
        $driver = DB::getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return;
        }

        $this->dropTriggers();
    }

    private function dropTriggers(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_setoran_sampah_before_update');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_setoran_sampah_before_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_periode_pengepulan_before_update');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_periode_pengepulan_before_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_periode_tarif_sandi_before_update');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_periode_tarif_sandi_before_delete');
    }
};
