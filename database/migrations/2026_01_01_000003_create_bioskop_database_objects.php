<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ===== 1. STORED FUNCTIONS (Minimal 3) =====
        DB::unprepared('DROP FUNCTION IF EXISTS fn_okupansi_jadwal');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_total_bayar');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_total_makanan');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_total_tiket');

        DB::unprepared('
            CREATE FUNCTION fn_total_tiket(p_id_pesanan INT) RETURNS INT
                READS SQL DATA
            BEGIN
                DECLARE v_total INT;
                SELECT COALESCE(SUM(
                    CASE WHEN t.harga_kursi > 0 THEN t.harga_kursi ELSE j.harga_tiket END
                ), 0) INTO v_total
                FROM tiket t
                JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal
                WHERE t.id_pesanan = p_id_pesanan AND t.status != "cancelled";
                RETURN v_total;
            END
        ');

        DB::unprepared('
            CREATE FUNCTION fn_total_makanan(p_id_pesanan INT) RETURNS INT
                READS SQL DATA
            BEGIN
                DECLARE v_total INT;
                SELECT COALESCE(SUM(
                    d.jumlah * (CASE WHEN d.harga_satuan > 0 THEN d.harga_satuan ELSE mm.harga END)
                ), 0) INTO v_total
                FROM detail_pesanan_makanan d
                JOIN makanan_minuman mm ON mm.id_makanan = d.id_makanan
                WHERE d.id_pesanan = p_id_pesanan;
                RETURN v_total;
            END
        ');

        DB::unprepared('
            CREATE FUNCTION fn_total_bayar(p_id_pesanan INT) RETURNS INT
                READS SQL DATA
            BEGIN
                DECLARE v_diskon INT DEFAULT 0;
                DECLARE v_pajak INT DEFAULT 0;
                SELECT COALESCE(diskon, 0), COALESCE(pajak, 0) INTO v_diskon, v_pajak
                FROM pesanan WHERE id_pesanan = p_id_pesanan;
                RETURN GREATEST(0, fn_total_tiket(p_id_pesanan) + fn_total_makanan(p_id_pesanan) - v_diskon + v_pajak);
            END
        ');

        DB::unprepared('
            CREATE FUNCTION fn_okupansi_jadwal(p_id_jadwal INT) RETURNS DECIMAL(5,2)
                READS SQL DATA
            BEGIN
                DECLARE v_terjual INT DEFAULT 0;
                DECLARE v_sisa INT DEFAULT 0;
                SELECT COUNT(*) INTO v_terjual FROM tiket WHERE id_jadwal = p_id_jadwal AND status != "cancelled";
                SELECT COALESCE(stok_kursi, 0) INTO v_sisa FROM jadwal_tayang WHERE id_jadwal = p_id_jadwal;
                IF (v_terjual + v_sisa) = 0 THEN
                    RETURN 0.00;
                END IF;
                RETURN ROUND((v_terjual / (v_terjual + v_sisa)) * 100, 2);
            END
        ');

        // ===== 2. VIEWS (Anti-duplikasi N x M) =====
        DB::unprepared('
            CREATE OR REPLACE VIEW v_rekap_pesanan_bioskop AS
            SELECT
                ps.id_pesanan,
                ps.tenant_id,
                ps.order_code,
                p.nama,
                ps.tanggal_pesan,
                COALESCE((
                    SELECT GROUP_CONCAT(DISTINCT m2.judul SEPARATOR ", ")
                    FROM tiket t2
                    JOIN jadwal_tayang j2 ON t2.id_jadwal = j2.id_jadwal
                    JOIN movie m2 ON j2.id_movie = m2.id_movie
                    WHERE t2.id_pesanan = ps.id_pesanan
                ), "-") AS judul,
                COALESCE((
                    SELECT GROUP_CONCAT(t3.kursi ORDER BY t3.kursi SEPARATOR ", ")
                    FROM tiket t3
                    WHERE t3.id_pesanan = ps.id_pesanan
                ), "-") AS daftar_kursi,
                COALESCE((
                    SELECT GROUP_CONCAT(CONCAT(mm2.nama, " x", d2.jumlah) SEPARATOR ", ")
                    FROM detail_pesanan_makanan d2
                    JOIN makanan_minuman mm2 ON d2.id_makanan = mm2.id_makanan
                    WHERE d2.id_pesanan = ps.id_pesanan
                ), "-") AS daftar_makanan,
                fn_total_tiket(ps.id_pesanan) AS total_tiket,
                fn_total_makanan(ps.id_pesanan) AS total_makanan,
                fn_total_bayar(ps.id_pesanan) AS total_bayar,
                ps.metode_bayar,
                ps.status_bayar
            FROM pesanan ps
            JOIN pelanggan p ON ps.id_pelanggan = p.id_pelanggan
        ');

        DB::unprepared('
            CREATE OR REPLACE VIEW v_laporan_penjualan AS
            SELECT
                DATE(ps.tanggal_pesan) AS tanggal_penjualan,
                ps.tenant_id,
                COUNT(ps.id_pesanan) AS jumlah_pesanan,
                SUM(CASE WHEN ps.status_bayar = "Lunas" THEN 1 ELSE 0 END) AS pesanan_lunas,
                SUM(CASE WHEN ps.status_bayar = "Pending" THEN 1 ELSE 0 END) AS pesanan_pending,
                COALESCE(SUM(CASE WHEN ps.status_bayar = "Lunas" THEN fn_total_tiket(ps.id_pesanan) ELSE 0 END), 0) AS total_tiket,
                COALESCE(SUM(CASE WHEN ps.status_bayar = "Lunas" THEN fn_total_makanan(ps.id_pesanan) ELSE 0 END), 0) AS total_makanan,
                COALESCE(SUM(CASE WHEN ps.status_bayar = "Lunas" THEN fn_total_bayar(ps.id_pesanan) ELSE 0 END), 0) AS total_pendapatan
            FROM pesanan ps
            WHERE ps.status_bayar NOT IN ("Dibatalkan", "Refund")
            GROUP BY DATE(ps.tanggal_pesan), ps.tenant_id
            ORDER BY tanggal_penjualan DESC
        ');

        DB::unprepared('
            CREATE OR REPLACE VIEW v_stok_kritis AS
            SELECT
                "Jadwal Kursi" AS jenis_item,
                j.tenant_id,
                j.id_jadwal AS id_item,
                CONCAT(m.judul, " (", j.studio, ")") AS nama_item,
                j.harga_tiket AS harga,
                j.stok_kursi AS sisa_stok,
                CASE
                    WHEN j.stok_kursi < 5 THEN "KRITIS (<5)"
                    ELSE "MENIPIS (<=20)"
                END AS status_stok
            FROM jadwal_tayang j
            JOIN movie m ON m.id_movie = j.id_movie
            WHERE j.stok_kursi <= 20 AND j.status = "scheduled"
            UNION ALL
            SELECT
                CONCAT("F&B ", mm.kategori) AS jenis_item,
                mm.tenant_id,
                mm.id_makanan AS id_item,
                mm.nama AS nama_item,
                mm.harga AS harga,
                mm.stok AS sisa_stok,
                CASE
                    WHEN mm.stok < 5 THEN "KRITIS (<5)"
                    ELSE "MENIPIS (<=15)"
                END AS status_stok
            FROM makanan_minuman mm
            WHERE mm.stok <= 15
            ORDER BY sisa_stok ASC
        ');

        // ===== 3. STORED PROCEDURES (Minimal 3) =====
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_selesaikan_pesanan');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_tambah_makanan');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_pesan_tiket');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_buat_pesanan');

        DB::unprepared("
            CREATE PROCEDURE sp_buat_pesanan(
                IN p_tenant_id BIGINT,
                IN p_cinema_id BIGINT,
                IN p_id_pelanggan INT,
                IN p_cashier_user_id BIGINT,
                IN p_metode VARCHAR(20),
                IN p_status VARCHAR(20),
                IN p_order_code VARCHAR(32)
            )
            BEGIN
                INSERT INTO pesanan (
                    tenant_id, cinema_id, order_code, id_pelanggan, cashier_user_id,
                    tanggal_pesan, metode_bayar, status_bayar, created_at, updated_at
                ) VALUES (
                    p_tenant_id, p_cinema_id, p_order_code, p_id_pelanggan, p_cashier_user_id,
                    NOW(), p_metode, p_status, NOW(), NOW()
                );
                SELECT LAST_INSERT_ID() AS id_pesanan_baru;
            END
        ");

        DB::unprepared('
            CREATE PROCEDURE sp_pesan_tiket(
                IN p_tenant_id BIGINT,
                IN p_id_pesanan INT,
                IN p_id_jadwal INT,
                IN p_studio_seat_id BIGINT,
                IN p_kursi VARCHAR(10),
                IN p_harga_kursi INT,
                IN p_ticket_code VARCHAR(36)
            )
            BEGIN
                INSERT INTO tiket (
                    tenant_id, id_pesanan, id_jadwal, studio_seat_id, kursi, harga_kursi, ticket_code, status
                ) VALUES (
                    p_tenant_id, p_id_pesanan, p_id_jadwal, p_studio_seat_id, p_kursi, p_harga_kursi, p_ticket_code, "active"
                );
            END
        ');

        DB::unprepared('
            CREATE PROCEDURE sp_tambah_makanan(
                IN p_id_pesanan INT,
                IN p_id_makanan INT,
                IN p_jumlah INT
            )
            BEGIN
                DECLARE v_harga INT DEFAULT 0;
                SELECT harga INTO v_harga FROM makanan_minuman WHERE id_makanan = p_id_makanan;
                INSERT INTO detail_pesanan_makanan (id_pesanan, id_makanan, jumlah, harga_satuan, subtotal)
                VALUES (p_id_pesanan, p_id_makanan, p_jumlah, v_harga, v_harga * p_jumlah);
            END
        ');

        DB::unprepared('
            CREATE PROCEDURE sp_selesaikan_pesanan(
                IN p_id_pesanan INT,
                IN p_diskon INT,
                IN p_pajak INT,
                IN p_uang_dibayar INT
            )
            BEGIN
                DECLARE v_sub_tiket INT;
                DECLARE v_sub_makanan INT;
                DECLARE v_total INT;
                SET v_sub_tiket = fn_total_tiket(p_id_pesanan);
                SET v_sub_makanan = fn_total_makanan(p_id_pesanan);
                SET v_total = GREATEST(0, v_sub_tiket + v_sub_makanan - p_diskon + p_pajak);
                UPDATE pesanan
                SET
                    subtotal_tiket = v_sub_tiket,
                    subtotal_makanan = v_sub_makanan,
                    diskon = p_diskon,
                    pajak = p_pajak,
                    total_bayar = v_total,
                    uang_dibayar = GREATEST(p_uang_dibayar, v_total),
                    kembalian = GREATEST(0, p_uang_dibayar - v_total),
                    status_bayar = "Lunas",
                    paid_at = NOW(),
                    updated_at = NOW()
                WHERE id_pesanan = p_id_pesanan;
            END
        ');

        // ===== 4. TRIGGERS (BEFORE & AFTER) =====
        DB::unprepared('DROP TRIGGER IF EXISTS trg_tiket_before_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_tiket_after_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_tiket_after_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_before_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_after_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_after_delete');

        DB::unprepared("
            CREATE TRIGGER trg_tiket_before_insert
            BEFORE INSERT ON tiket
            FOR EACH ROW
            BEGIN
                IF COALESCE((SELECT stok_kursi FROM jadwal_tayang WHERE id_jadwal = NEW.id_jadwal), 0) <= 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok kursi jadwal sudah habis';
                END IF;
            END
        ");

        DB::unprepared('
            CREATE TRIGGER trg_tiket_after_insert
            AFTER INSERT ON tiket
            FOR EACH ROW
            BEGIN
                UPDATE jadwal_tayang
                SET stok_kursi = GREATEST(0, stok_kursi - 1)
                WHERE id_jadwal = NEW.id_jadwal;
            END
        ');

        DB::unprepared('
            CREATE TRIGGER trg_tiket_after_delete
            AFTER DELETE ON tiket
            FOR EACH ROW
            BEGIN
                IF COALESCE(@bioskop_archiving, 0) = 0 AND OLD.status != "cancelled" THEN
                    UPDATE jadwal_tayang
                    SET stok_kursi = stok_kursi + 1
                    WHERE id_jadwal = OLD.id_jadwal;
                END IF;
            END
        ');

        DB::unprepared("
            CREATE TRIGGER trg_detail_before_insert
            BEFORE INSERT ON detail_pesanan_makanan
            FOR EACH ROW
            BEGIN
                IF NEW.jumlah <= 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah makanan/minuman harus lebih dari 0';
                END IF;
                IF COALESCE((SELECT stok FROM makanan_minuman WHERE id_makanan = NEW.id_makanan), 0) < NEW.jumlah THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok makanan/minuman tidak mencukupi';
                END IF;
            END
        ");

        DB::unprepared('
            CREATE TRIGGER trg_detail_after_insert
            AFTER INSERT ON detail_pesanan_makanan
            FOR EACH ROW
            BEGIN
                UPDATE makanan_minuman
                SET stok = stok - NEW.jumlah
                WHERE id_makanan = NEW.id_makanan;
            END
        ');

        DB::unprepared('
            CREATE TRIGGER trg_detail_after_delete
            AFTER DELETE ON detail_pesanan_makanan
            FOR EACH ROW
            BEGIN
                IF COALESCE(@bioskop_archiving, 0) = 0 THEN
                    UPDATE makanan_minuman
                    SET stok = stok + OLD.jumlah
                    WHERE id_makanan = OLD.id_makanan;
                END IF;
            END
        ');

        // ===== 5. EVENTS (Milestone 4: Rekap 23:59 & Arsip > 30 Hari) =====
        try {
            DB::unprepared('SET GLOBAL event_scheduler = ON');
        } catch (\Throwable) {
            // Abaikan bila hak SUPER/SYSTEM_VARIABLES_ADMIN terbatas
        }

        DB::unprepared('DROP EVENT IF EXISTS evt_arsip_pesanan_lama');
        DB::unprepared('DROP EVENT IF EXISTS evt_rekap_harian_2359');

        DB::unprepared("
            CREATE EVENT evt_arsip_pesanan_lama
            ON SCHEDULE EVERY 1 DAY STARTS '2026-11-22 23:59:30'
            ON COMPLETION NOT PRESERVE ENABLE
            DO
            BEGIN
                START TRANSACTION;
                SET @bioskop_archiving = 1;

                INSERT IGNORE INTO arsip_pesanan (
                    id_pesanan, tenant_id, order_code, id_pelanggan,
                    tanggal_pesan, metode_bayar, status_bayar, total_bayar, diarsipkan_pada
                )
                SELECT
                    id_pesanan, tenant_id, order_code, id_pelanggan,
                    tanggal_pesan, metode_bayar, status_bayar, total_bayar, NOW()
                FROM pesanan
                WHERE tanggal_pesan < (NOW() - INTERVAL 30 DAY);

                DELETE dpm FROM detail_pesanan_makanan dpm
                JOIN pesanan p ON dpm.id_pesanan = p.id_pesanan
                WHERE p.tanggal_pesan < (NOW() - INTERVAL 30 DAY);

                DELETE t FROM tiket t
                JOIN pesanan p ON t.id_pesanan = p.id_pesanan
                WHERE p.tanggal_pesan < (NOW() - INTERVAL 30 DAY);

                DELETE FROM pesanan
                WHERE tanggal_pesan < (NOW() - INTERVAL 30 DAY);

                SET @bioskop_archiving = NULL;
                COMMIT;
            END
        ");

        DB::unprepared("
            CREATE EVENT evt_rekap_harian_2359
            ON SCHEDULE EVERY 1 DAY STARTS '2026-11-22 23:59:00'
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
                WHERE DATE(tanggal_pesan) = CURDATE()
                  AND status_bayar NOT IN ('Dibatalkan', 'Refund')
                ON DUPLICATE KEY UPDATE
                    jumlah_pesanan = VALUES(jumlah_pesanan),
                    total_tiket = VALUES(total_tiket),
                    total_makanan = VALUES(total_makanan),
                    total_pendapatan = VALUES(total_pendapatan),
                    dibuat_pada = NOW();
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP EVENT IF EXISTS evt_rekap_harian_2359');
        DB::unprepared('DROP EVENT IF EXISTS evt_arsip_pesanan_lama');

        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_after_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_after_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_detail_before_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_tiket_after_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_tiket_after_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_tiket_before_insert');

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_selesaikan_pesanan');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_tambah_makanan');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_pesan_tiket');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_buat_pesanan');

        DB::unprepared('DROP VIEW IF EXISTS v_stok_kritis');
        DB::unprepared('DROP VIEW IF EXISTS v_laporan_penjualan');
        DB::unprepared('DROP VIEW IF EXISTS v_rekap_pesanan_bioskop');

        DB::unprepared('DROP FUNCTION IF EXISTS fn_okupansi_jadwal');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_total_bayar');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_total_makanan');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_total_tiket');
    }
};
