-- project_bioskop: skema murni sesuai ERD (7 tabel) + index, view, function,
-- stored procedure, trigger, event, dan hak akses 2 peran.
-- Jalankan ulang kapan saja: mysql -u root < database/project_bioskop_erd.sql

DROP DATABASE IF EXISTS project_bioskop;
CREATE DATABASE project_bioskop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE project_bioskop;

-- ===== TABEL (tepat sesuai ERD) =====
CREATE TABLE movie (
    id_movie INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(100) NOT NULL,
    genre VARCHAR(50) NOT NULL,
    INDEX idx_movie_judul (judul)
) ENGINE=InnoDB;

CREATE TABLE pelanggan (
    id_pelanggan INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    UNIQUE KEY uq_pelanggan_email (email),
    INDEX idx_pelanggan_nama (nama)
) ENGINE=InnoDB;

CREATE TABLE jadwal_tayang (
    id_jadwal INT AUTO_INCREMENT PRIMARY KEY,
    id_movie INT NOT NULL,
    studio VARCHAR(50) NOT NULL,
    jam_tayang DATETIME NOT NULL,
    harga_tiket INT NOT NULL,
    stok_kursi INT NOT NULL,
    UNIQUE KEY uq_jadwal_studio_jam (studio, jam_tayang),
    CONSTRAINT fk_jadwal_movie FOREIGN KEY (id_movie) REFERENCES movie(id_movie)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE pesanan (
    id_pesanan INT AUTO_INCREMENT PRIMARY KEY,
    id_pelanggan INT NOT NULL,
    tanggal_pesan DATETIME NOT NULL,
    metode_bayar VARCHAR(30) NOT NULL,
    status_bayar VARCHAR(30) NOT NULL,
    INDEX idx_pesanan_tanggal (tanggal_pesan),
    CONSTRAINT fk_pesanan_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE makanan_minuman (
    id_makanan INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    kategori VARCHAR(50) NOT NULL,
    harga INT NOT NULL,
    stok INT NOT NULL,
    INDEX idx_makanan_nama (nama)
) ENGINE=InnoDB;

CREATE TABLE tiket (
    id_tiket INT AUTO_INCREMENT PRIMARY KEY,
    id_jadwal INT NOT NULL,
    id_pesanan INT NOT NULL,
    kursi VARCHAR(10) NOT NULL,
    UNIQUE KEY uq_tiket_jadwal_kursi (id_jadwal, kursi),
    CONSTRAINT fk_tiket_jadwal FOREIGN KEY (id_jadwal) REFERENCES jadwal_tayang(id_jadwal)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tiket_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE detail_pesanan_makanan (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL,
    id_makanan INT NOT NULL,
    jumlah INT NOT NULL,
    CONSTRAINT fk_detail_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detail_makanan FOREIGN KEY (id_makanan) REFERENCES makanan_minuman(id_makanan)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

DELIMITER $$

-- ===== FUNCTION =====
CREATE FUNCTION fn_total_tiket(p_id_pesanan INT) RETURNS INT
    READS SQL DATA
BEGIN
    DECLARE v_total INT;
    SELECT COALESCE(SUM(j.harga_tiket), 0) INTO v_total
    FROM tiket t JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal
    WHERE t.id_pesanan = p_id_pesanan;
    RETURN v_total;
END$$

CREATE FUNCTION fn_total_makanan(p_id_pesanan INT) RETURNS INT
    READS SQL DATA
BEGIN
    DECLARE v_total INT;
    SELECT COALESCE(SUM(d.jumlah * m.harga), 0) INTO v_total
    FROM detail_pesanan_makanan d JOIN makanan_minuman m ON m.id_makanan = d.id_makanan
    WHERE d.id_pesanan = p_id_pesanan;
    RETURN v_total;
END$$

CREATE FUNCTION fn_total_bayar(p_id_pesanan INT) RETURNS INT
    READS SQL DATA
BEGIN
    RETURN fn_total_tiket(p_id_pesanan) + fn_total_makanan(p_id_pesanan);
END$$

-- ===== TRIGGER =====
CREATE TRIGGER trg_tiket_before_insert BEFORE INSERT ON tiket FOR EACH ROW
BEGIN
    IF COALESCE((SELECT stok_kursi FROM jadwal_tayang WHERE id_jadwal = NEW.id_jadwal), 0) <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok kursi habis';
    END IF;
END$$

CREATE TRIGGER trg_tiket_after_insert AFTER INSERT ON tiket FOR EACH ROW
BEGIN
    UPDATE jadwal_tayang SET stok_kursi = stok_kursi - 1 WHERE id_jadwal = NEW.id_jadwal;
END$$

CREATE TRIGGER trg_tiket_after_delete AFTER DELETE ON tiket FOR EACH ROW
BEGIN
    UPDATE jadwal_tayang SET stok_kursi = stok_kursi + 1 WHERE id_jadwal = OLD.id_jadwal;
END$$

CREATE TRIGGER trg_detail_before_insert BEFORE INSERT ON detail_pesanan_makanan FOR EACH ROW
BEGIN
    IF NEW.jumlah <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah harus lebih dari 0';
    END IF;
    IF COALESCE((SELECT stok FROM makanan_minuman WHERE id_makanan = NEW.id_makanan), 0) < NEW.jumlah THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok makanan/minuman tidak mencukupi';
    END IF;
END$$

CREATE TRIGGER trg_detail_after_insert AFTER INSERT ON detail_pesanan_makanan FOR EACH ROW
BEGIN
    UPDATE makanan_minuman SET stok = stok - NEW.jumlah WHERE id_makanan = NEW.id_makanan;
END$$

CREATE TRIGGER trg_detail_after_delete AFTER DELETE ON detail_pesanan_makanan FOR EACH ROW
BEGIN
    UPDATE makanan_minuman SET stok = stok + OLD.jumlah WHERE id_makanan = OLD.id_makanan;
END$$

-- ===== STORED PROCEDURE =====
CREATE PROCEDURE sp_buat_pesanan(IN p_id_pelanggan INT, IN p_metode VARCHAR(30), IN p_status VARCHAR(30))
BEGIN
    INSERT INTO pesanan (id_pelanggan, tanggal_pesan, metode_bayar, status_bayar)
    VALUES (p_id_pelanggan, NOW(), p_metode, p_status);
    SELECT LAST_INSERT_ID() AS id_pesanan_baru;
END$$

CREATE PROCEDURE sp_pesan_tiket(IN p_id_pesanan INT, IN p_id_jadwal INT, IN p_kursi VARCHAR(10))
BEGIN
    INSERT INTO tiket (id_jadwal, id_pesanan, kursi) VALUES (p_id_jadwal, p_id_pesanan, p_kursi);
END$$

CREATE PROCEDURE sp_tambah_makanan(IN p_id_pesanan INT, IN p_id_makanan INT, IN p_jumlah INT)
BEGIN
    INSERT INTO detail_pesanan_makanan (id_pesanan, id_makanan, jumlah)
    VALUES (p_id_pesanan, p_id_makanan, p_jumlah);
END$$

CREATE PROCEDURE sp_batalkan_pesanan(IN p_id_pesanan INT)
BEGIN
    DELETE FROM tiket WHERE id_pesanan = p_id_pesanan;
    DELETE FROM detail_pesanan_makanan WHERE id_pesanan = p_id_pesanan;
    UPDATE pesanan SET status_bayar = 'Dibatalkan' WHERE id_pesanan = p_id_pesanan;
END$$

DELIMITER ;

-- ===== VIEW =====
CREATE VIEW v_rekap_pesanan_bioskop AS
SELECT
    ps.id_pesanan,
    p.nama,
    ps.tanggal_pesan,
    COALESCE((SELECT GROUP_CONCAT(DISTINCT m.judul SEPARATOR ', ')
              FROM tiket t JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal
              JOIN movie m ON m.id_movie = j.id_movie
              WHERE t.id_pesanan = ps.id_pesanan), '-') AS judul,
    COALESCE((SELECT GROUP_CONCAT(t.kursi ORDER BY t.kursi SEPARATOR ', ')
              FROM tiket t WHERE t.id_pesanan = ps.id_pesanan), '-') AS kursi,
    COALESCE((SELECT GROUP_CONCAT(CONCAT(mm.nama, ' x', d.jumlah) SEPARATOR ', ')
              FROM detail_pesanan_makanan d JOIN makanan_minuman mm ON mm.id_makanan = d.id_makanan
              WHERE d.id_pesanan = ps.id_pesanan), '-') AS makanan,
    fn_total_tiket(ps.id_pesanan) AS total_tiket,
    fn_total_makanan(ps.id_pesanan) AS total_makanan,
    fn_total_bayar(ps.id_pesanan) AS total_bayar,
    ps.metode_bayar,
    ps.status_bayar
FROM pesanan ps
JOIN pelanggan p ON p.id_pelanggan = ps.id_pelanggan;

CREATE VIEW v_laporan_penjualan AS
SELECT
    DATE(tanggal_pesan) AS tanggal,
    COUNT(*) AS jumlah_pesanan,
    SUM(status_bayar = 'Lunas') AS pesanan_lunas,
    SUM(status_bayar = 'Pending') AS pesanan_pending,
    COALESCE(SUM(CASE WHEN status_bayar = 'Lunas' THEN fn_total_bayar(id_pesanan) END), 0) AS total_pendapatan
FROM pesanan
WHERE status_bayar <> 'Dibatalkan'
GROUP BY DATE(tanggal_pesan);

CREATE VIEW v_stok_kritis AS
SELECT 'Kursi' AS jenis, CONCAT(m.judul, ' (', j.studio, ')') AS nama_item, j.stok_kursi AS sisa_stok
FROM jadwal_tayang j JOIN movie m ON m.id_movie = j.id_movie
WHERE j.stok_kursi <= 20
UNION ALL
SELECT CONCAT('F&B ', kategori), nama, stok FROM makanan_minuman WHERE stok <= 15;

-- ===== EVENT (hanya memakai tabel ERD) =====
SET GLOBAL event_scheduler = ON;

DELIMITER $$
CREATE EVENT evt_batalkan_pesanan_pending
ON SCHEDULE EVERY 1 HOUR
DO
BEGIN
    DELETE t FROM tiket t JOIN pesanan p ON p.id_pesanan = t.id_pesanan
    WHERE p.status_bayar = 'Pending' AND p.tanggal_pesan < NOW() - INTERVAL 1 DAY;
    DELETE d FROM detail_pesanan_makanan d JOIN pesanan p ON p.id_pesanan = d.id_pesanan
    WHERE p.status_bayar = 'Pending' AND p.tanggal_pesan < NOW() - INTERVAL 1 DAY;
    UPDATE pesanan SET status_bayar = 'Dibatalkan'
    WHERE status_bayar = 'Pending' AND tanggal_pesan < NOW() - INTERVAL 1 DAY;
END$$
DELIMITER ;

-- ===== DATA AWAL (lewat SP agar trigger menyesuaikan stok) =====
INSERT INTO movie (judul, genre) VALUES
('Dune: Part Two', 'Sci-Fi'), ('Interstellar', 'Sci-Fi / Drama'), ('Jumbo', 'Animation');

INSERT INTO pelanggan (nama, no_hp, email) VALUES
('Budi Santoso', '081234567890', 'budi@example.com'),
('Siti Aminah', '081298765432', 'siti@example.com'),
('Andi Pratama', '081345678901', 'andi@example.com');

INSERT INTO jadwal_tayang (id_movie, studio, jam_tayang, harga_tiket, stok_kursi) VALUES
(1, 'Studio 1', TIMESTAMP(CURDATE() + INTERVAL 1 DAY, '13:00:00'), 55000, 48),
(2, 'Studio 2', TIMESTAMP(CURDATE() + INTERVAL 1 DAY, '15:00:00'), 65000, 60),
(3, 'Studio 1', TIMESTAMP(CURDATE() + INTERVAL 1 DAY, '17:00:00'), 45000, 48);

INSERT INTO makanan_minuman (nama, kategori, harga, stok) VALUES
('Caramel Popcorn Large', 'Makanan', 45000, 40),
('Iced Lemon Tea', 'Minuman', 25000, 60),
('Combo Duo', 'Combo', 95000, 12),
('Nachos Cheese', 'Snack', 38000, 15);

CALL sp_buat_pesanan(1, 'QRIS', 'Lunas');
CALL sp_pesan_tiket(1, 1, 'C3');
CALL sp_pesan_tiket(1, 1, 'C4');
CALL sp_tambah_makanan(1, 1, 1);
CALL sp_tambah_makanan(1, 2, 2);

-- ===== HAK AKSES 2 PERAN =====
DROP USER IF EXISTS 'kasir_bioskop'@'%';
DROP USER IF EXISTS 'kasir_bioskop'@'localhost';
DROP USER IF EXISTS 'pembeli_bioskop'@'%';
DROP USER IF EXISTS 'pembeli_bioskop'@'localhost';
CREATE USER 'kasir_bioskop'@'%' IDENTIFIED BY 'KasirPass123!';
CREATE USER 'kasir_bioskop'@'localhost' IDENTIFIED BY 'KasirPass123!';
CREATE USER 'pembeli_bioskop'@'%' IDENTIFIED BY 'PembeliPass123!';
CREATE USER 'pembeli_bioskop'@'localhost' IDENTIFIED BY 'PembeliPass123!';

GRANT ALL PRIVILEGES ON project_bioskop.* TO 'kasir_bioskop'@'%', 'kasir_bioskop'@'localhost';
GRANT SELECT ON project_bioskop.* TO 'pembeli_bioskop'@'%', 'pembeli_bioskop'@'localhost';
GRANT INSERT ON project_bioskop.pelanggan TO 'pembeli_bioskop'@'%', 'pembeli_bioskop'@'localhost';
GRANT INSERT ON project_bioskop.pesanan TO 'pembeli_bioskop'@'%', 'pembeli_bioskop'@'localhost';
GRANT INSERT ON project_bioskop.tiket TO 'pembeli_bioskop'@'%', 'pembeli_bioskop'@'localhost';
GRANT INSERT ON project_bioskop.detail_pesanan_makanan TO 'pembeli_bioskop'@'%', 'pembeli_bioskop'@'localhost';
GRANT UPDATE (stok_kursi) ON project_bioskop.jadwal_tayang TO 'pembeli_bioskop'@'%', 'pembeli_bioskop'@'localhost';
GRANT UPDATE (stok) ON project_bioskop.makanan_minuman TO 'pembeli_bioskop'@'%', 'pembeli_bioskop'@'localhost';
GRANT EXECUTE ON PROCEDURE project_bioskop.sp_buat_pesanan TO 'pembeli_bioskop'@'%', 'pembeli_bioskop'@'localhost';
GRANT EXECUTE ON PROCEDURE project_bioskop.sp_pesan_tiket TO 'pembeli_bioskop'@'%', 'pembeli_bioskop'@'localhost';
GRANT EXECUTE ON PROCEDURE project_bioskop.sp_tambah_makanan TO 'pembeli_bioskop'@'%', 'pembeli_bioskop'@'localhost';
GRANT EXECUTE ON FUNCTION project_bioskop.fn_total_tiket TO 'pembeli_bioskop'@'%', 'pembeli_bioskop'@'localhost';
GRANT EXECUTE ON FUNCTION project_bioskop.fn_total_makanan TO 'pembeli_bioskop'@'%', 'pembeli_bioskop'@'localhost';
GRANT EXECUTE ON FUNCTION project_bioskop.fn_total_bayar TO 'pembeli_bioskop'@'%', 'pembeli_bioskop'@'localhost';
FLUSH PRIVILEGES;
