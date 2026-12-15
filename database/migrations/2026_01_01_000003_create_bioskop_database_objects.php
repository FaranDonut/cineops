<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ===== 1. STORED FUNCTIONS =====
        DB::unprepared('DROP FUNCTION IF EXISTS fn_total_bayar');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_total_makanan');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_total_tiket');

        DB::unprepared('
            CREATE FUNCTION fn_total_tiket(p_id_pesanan INT) RETURNS INT
                READS SQL DATA
            BEGIN
                DECLARE v_total INT;
                SELECT COALESCE(SUM(j.harga_tiket), 0) INTO v_total
                FROM tiket t
                JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal
                WHERE t.id_pesanan = p_id_pesanan;
                RETURN v_total;
            END
        ');

        DB::unprepared('
            CREATE FUNCTION fn_total_makanan(p_id_pesanan INT) RETURNS INT
                READS SQL DATA
            BEGIN
                DECLARE v_total INT;
                SELECT COALESCE(SUM(d.jumlah * m.harga), 0) INTO v_total
                FROM detail_pesanan_makanan d
                JOIN makanan_minuman m ON m.id_makanan = d.id_makanan
                WHERE d.id_pesanan = p_id_pesanan;
                RETURN v_total;
            END
        ');

        DB::unprepared('
            CREATE FUNCTION fn_total_bayar(p_id_pesanan INT) RETURNS INT
                READS SQL DATA
            BEGIN
                RETURN fn_total_tiket(p_id_pesanan) + fn_total_makanan(p_id_pesanan);
            END
        ');

        // ===== 2. TRIGGERS (BEFORE & AFTER) =====
        DB::unprepared('DROP TRIGGER IF EXISTS trg_tiket_before_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_tiket_after_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_tiket_after_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_before_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_after_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_after_delete');

        DB::unprepared("
            CREATE TRIGGER trg_tiket_before_insert BEFORE INSERT ON tiket FOR EACH ROW
            BEGIN
                IF COALESCE((SELECT stok_kursi FROM jadwal_tayang WHERE id_jadwal = NEW.id_jadwal), 0) <= 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok kursi habis';
                END IF;
            END
        ");

        DB::unprepared('
            CREATE TRIGGER trg_tiket_after_insert AFTER INSERT ON tiket FOR EACH ROW
            BEGIN
                UPDATE jadwal_tayang SET stok_kursi = stok_kursi - 1 WHERE id_jadwal = NEW.id_jadwal;
            END
        ');

        DB::unprepared('
            CREATE TRIGGER trg_tiket_after_delete AFTER DELETE ON tiket FOR EACH ROW
            BEGIN
                IF COALESCE(@bioskop_archiving, 0) = 0 THEN
                    UPDATE jadwal_tayang SET stok_kursi = stok_kursi + 1 WHERE id_jadwal = OLD.id_jadwal;
                END IF;
            END
        ');

        DB::unprepared("
            CREATE TRIGGER trg_detail_before_insert BEFORE INSERT ON detail_pesanan_makanan FOR EACH ROW
            BEGIN
                IF NEW.jumlah <= 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah harus lebih dari 0';
                END IF;
                IF COALESCE((SELECT stok FROM makanan_minuman WHERE id_makanan = NEW.id_makanan), 0) < NEW.jumlah THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok makanan/minuman tidak mencukupi';
                END IF;
            END
        ");

        DB::unprepared('
            CREATE TRIGGER trg_detail_after_insert AFTER INSERT ON detail_pesanan_makanan FOR EACH ROW
            BEGIN
                UPDATE makanan_minuman SET stok = stok - NEW.jumlah WHERE id_makanan = NEW.id_makanan;
            END
        ');

        DB::unprepared('
            CREATE TRIGGER trg_detail_after_delete AFTER DELETE ON detail_pesanan_makanan FOR EACH ROW
            BEGIN
                IF COALESCE(@bioskop_archiving, 0) = 0 THEN
                    UPDATE makanan_minuman SET stok = stok + OLD.jumlah WHERE id_makanan = OLD.id_makanan;
                END IF;
            END
        ');

        // ===== 3. STORED PROCEDURES =====
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_batalkan_pesanan');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_tambah_makanan');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_pesan_tiket');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_buat_pesanan');

        DB::unprepared('
            CREATE PROCEDURE sp_buat_pesanan(IN p_id_pelanggan INT, IN p_metode VARCHAR(30), IN p_status VARCHAR(30))
            BEGIN
                INSERT INTO pesanan (id_pelanggan, tanggal_pesan, metode_bayar, status_bayar)
                VALUES (p_id_pelanggan, NOW(), p_metode, p_status);
                SELECT LAST_INSERT_ID() AS id_pesanan_baru;
            END
        ');

        DB::unprepared('
            CREATE PROCEDURE sp_pesan_tiket(IN p_id_pesanan INT, IN p_id_jadwal INT, IN p_kursi VARCHAR(10))
            BEGIN
                INSERT INTO tiket (id_jadwal, id_pesanan, kursi) VALUES (p_id_jadwal, p_id_pesanan, p_kursi);
            END
        ');

        DB::unprepared('
            CREATE PROCEDURE sp_tambah_makanan(IN p_id_pesanan INT, IN p_id_makanan INT, IN p_jumlah INT)
            BEGIN
                INSERT INTO detail_pesanan_makanan (id_pesanan, id_makanan, jumlah)
                VALUES (p_id_pesanan, p_id_makanan, p_jumlah);
            END
        ');

        DB::unprepared("
            CREATE PROCEDURE sp_batalkan_pesanan(IN p_id_pesanan INT)
            BEGIN
                DELETE FROM tiket WHERE id_pesanan = p_id_pesanan;
                DELETE FROM detail_pesanan_makanan WHERE id_pesanan = p_id_pesanan;
                UPDATE pesanan SET status_bayar = 'Dibatalkan' WHERE id_pesanan = p_id_pesanan;
            END
        ");

        // ===== 4. VIEWS =====
        DB::unprepared('
            CREATE OR REPLACE VIEW v_rekap_pesanan_bioskop AS
            SELECT
                ps.id_pesanan,
                p.nama,
                ps.tanggal_pesan,
                COALESCE((
                    SELECT GROUP_CONCAT(DISTINCT m.judul SEPARATOR ", ")
                    FROM tiket t
                    JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal
                    JOIN movie m ON m.id_movie = j.id_movie
                    WHERE t.id_pesanan = ps.id_pesanan
                ), "-") AS judul,
                COALESCE((
                    SELECT GROUP_CONCAT(t.kursi ORDER BY t.kursi SEPARATOR ", ")
                    FROM tiket t
                    WHERE t.id_pesanan = ps.id_pesanan
                ), "-") AS kursi,
                COALESCE((
                    SELECT GROUP_CONCAT(CONCAT(mm.nama, " x", d.jumlah) SEPARATOR ", ")
                    FROM detail_pesanan_makanan d
                    JOIN makanan_minuman mm ON mm.id_makanan = d.id_makanan
                    WHERE d.id_pesanan = ps.id_pesanan
                ), "-") AS makanan,
                fn_total_tiket(ps.id_pesanan) AS total_tiket,
                fn_total_makanan(ps.id_pesanan) AS total_makanan,
                fn_total_bayar(ps.id_pesanan) AS total_bayar,
                ps.metode_bayar,
                ps.status_bayar
            FROM pesanan ps
            JOIN pelanggan p ON p.id_pelanggan = ps.id_pelanggan
        ');

        DB::unprepared('
            CREATE OR REPLACE VIEW v_laporan_penjualan AS
            SELECT
                DATE(tanggal_pesan) AS tanggal,
                COUNT(*) AS jumlah_pesanan,
                SUM(status_bayar = "Lunas") AS pesanan_lunas,
                SUM(status_bayar = "Pending") AS pesanan_pending,
                COALESCE(SUM(CASE WHEN status_bayar = "Lunas" THEN fn_total_bayar(id_pesanan) END), 0) AS total_pendapatan
            FROM pesanan
            WHERE status_bayar <> "Dibatalkan"
            GROUP BY DATE(tanggal_pesan)
        ');

        DB::unprepared('
            CREATE OR REPLACE VIEW v_stok_kritis AS
            SELECT
                "Kursi" AS jenis,
                CONCAT(m.judul, " (", j.studio, ")") AS nama_item,
                j.stok_kursi AS sisa_stok,
                CASE WHEN j.stok_kursi < 5 THEN "KRITIS (<5)" ELSE "MENIPIS" END AS status_stok
            FROM jadwal_tayang j
            JOIN movie m ON m.id_movie = j.id_movie
            WHERE j.stok_kursi <= 20
            UNION ALL
            SELECT
                CONCAT("F&B ", kategori) AS jenis,
                nama AS nama_item,
                stok AS sisa_stok,
                CASE WHEN stok < 5 THEN "KRITIS (<5)" ELSE "MENIPIS" END AS status_stok
            FROM makanan_minuman
            WHERE stok <= 15
        ');

        // ===== 5. EVENT SCHEDULER (Milestone 4: Rekap Harian 23:59 & Arsip > 30 Hari) =====
        try {
            DB::unprepared('SET GLOBAL event_scheduler = ON');
        } catch (\Throwable) {
        }

        DB::unprepared('DROP EVENT IF EXISTS evt_batalkan_pesanan_pending');
        DB::unprepared('DROP EVENT IF EXISTS evt_rekap_harian_2359');
        DB::unprepared('DROP EVENT IF EXISTS evt_arsip_pesanan_lama');

        DB::unprepared("
            CREATE EVENT evt_rekap_harian_2359
            ON SCHEDULE EVERY 1 DAY STARTS '2026-12-15 23:59:00'
            ON COMPLETION NOT PRESERVE ENABLE
            DO
            BEGIN
                INSERT INTO rekap_harian_bioskop (
                    tanggal_rekap, jumlah_pesanan, total_tiket, total_makanan, total_pendapatan, dibuat_pada
                )
                SELECT
                    CURDATE(),
                    COUNT(*),
                    COALESCE(SUM(fn_total_tiket(id_pesanan)), 0),
                    COALESCE(SUM(fn_total_makanan(id_pesanan)), 0),
                    COALESCE(SUM(fn_total_bayar(id_pesanan)), 0),
                    NOW()
                FROM pesanan
                WHERE DATE(tanggal_pesan) = CURDATE() AND status_bayar <> 'Dibatalkan'
                ON DUPLICATE KEY UPDATE
                    jumlah_pesanan = VALUES(jumlah_pesanan),
                    total_tiket = VALUES(total_tiket),
                    total_makanan = VALUES(total_makanan),
                    total_pendapatan = VALUES(total_pendapatan),
                    dibuat_pada = NOW();
            END
        ");

        DB::unprepared("
            CREATE EVENT evt_arsip_pesanan_lama
            ON SCHEDULE EVERY 1 DAY STARTS '2026-12-15 23:59:30'
            ON COMPLETION NOT PRESERVE ENABLE
            DO
            BEGIN
                START TRANSACTION;
                SET @bioskop_archiving = 1;

                INSERT IGNORE INTO arsip_pesanan (
                    id_pesanan, id_pelanggan, tanggal_pesan, metode_bayar, status_bayar, total_bayar, diarsipkan_pada
                )
                SELECT
                    id_pesanan, id_pelanggan, tanggal_pesan, metode_bayar, status_bayar, fn_total_bayar(id_pesanan), NOW()
                FROM pesanan
                WHERE tanggal_pesan < (NOW() - INTERVAL 30 DAY);

                DELETE d FROM detail_pesanan_makanan d
                JOIN pesanan p ON p.id_pesanan = d.id_pesanan
                WHERE p.tanggal_pesan < (NOW() - INTERVAL 30 DAY);

                DELETE t FROM tiket t
                JOIN pesanan p ON p.id_pesanan = t.id_pesanan
                WHERE p.tanggal_pesan < (NOW() - INTERVAL 30 DAY);

                DELETE FROM pesanan
                WHERE tanggal_pesan < (NOW() - INTERVAL 30 DAY);

                SET @bioskop_archiving = NULL;
                COMMIT;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP EVENT IF EXISTS evt_arsip_pesanan_lama');
        DB::unprepared('DROP EVENT IF EXISTS evt_rekap_harian_2359');
        DB::unprepared('DROP EVENT IF EXISTS evt_batalkan_pesanan_pending');
        DB::unprepared('DROP VIEW IF EXISTS v_stok_kritis');
        DB::unprepared('DROP VIEW IF EXISTS v_laporan_penjualan');
        DB::unprepared('DROP VIEW IF EXISTS v_rekap_pesanan_bioskop');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_batalkan_pesanan');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_tambah_makanan');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_pesan_tiket');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_buat_pesanan');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_after_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_after_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_before_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_tiket_after_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_tiket_after_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_tiket_before_insert');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_total_bayar');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_total_makanan');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_total_tiket');
    }
};
