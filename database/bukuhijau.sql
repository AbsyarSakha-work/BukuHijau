-- =====================================================================
--  BukuHijau - Sistem Informasi Perpustakaan
--  Database : MySQL 5.7+ / MariaDB 10.4+ (kompatibel XAMPP)
--  Cara pakai: phpMyAdmin > Import, atau  mysql -u root -p < bukuhijau.sql
--
--  Pemetaan ke fitur aplikasi:
--   FR-01 CRUD anggota        -> tabel anggota
--   FR-02 CRUD buku           -> tabel buku, kategori
--   FR-03 pinjam/kembali      -> tabel peminjaman (+ trigger & procedure)
--   FR-04 pencarian buku      -> index pada buku + view v_buku
--   FR-05 validasi stok       -> CHECK stok >= 0 + trigger trg_pinjam_cek_stok
--   FR-06 status berubah      -> trigger trg_kembali_tambah_stok
--   FR-07 rekap               -> view v_rekap_ringkas, v_buku_populer
--   Login & registrasi        -> tabel pengguna
--   Aktivitas Terbaru         -> tabel log_aktivitas (ditulis oleh backend PHP)
--   Akun demo: admin / admin12345  (Admin)   |   alya / alya12345  (Mahasiswa)
-- =====================================================================

DROP DATABASE IF EXISTS bukuhijau;
CREATE DATABASE bukuhijau CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bukuhijau;

-- ---------------------------------------------------------------------
-- 1. PENGGUNA  (halaman login1.html & registrasi.html)
-- ---------------------------------------------------------------------
CREATE TABLE pengguna (
  id_pengguna   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  nama_lengkap  VARCHAR(100)  NOT NULL,
  username      VARCHAR(50)   NULL,
  email         VARCHAR(100)  NULL,
  password_hash VARCHAR(255)  NOT NULL,           -- simpan hasil password_hash(), BUKAN password asli
  role          ENUM('admin','anggota') NOT NULL DEFAULT 'anggota',
  dibuat_pada   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pengguna),
  UNIQUE KEY uq_pengguna_username (username),
  UNIQUE KEY uq_pengguna_email (email),
  CONSTRAINT ck_pengguna_kontak CHECK (username IS NOT NULL OR email IS NOT NULL)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. KATEGORI
-- ---------------------------------------------------------------------
CREATE TABLE kategori (
  id_kategori   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_kategori VARCHAR(50)  NOT NULL,
  PRIMARY KEY (id_kategori),
  UNIQUE KEY uq_kategori_nama (nama_kategori)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. BUKU  (Daftar Buku & Kelola Buku)
-- ---------------------------------------------------------------------
CREATE TABLE buku (
  kode_buku   VARCHAR(10)  NOT NULL,              -- contoh: BK001
  judul       VARCHAR(150) NOT NULL,
  penulis     VARCHAR(100) NOT NULL,
  id_kategori INT UNSIGNED NOT NULL,
  tahun       SMALLINT UNSIGNED NOT NULL,
  stok        INT          NOT NULL DEFAULT 0,
  dibuat_pada DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (kode_buku),
  KEY idx_buku_judul (judul),
  KEY idx_buku_penulis (penulis),
  KEY idx_buku_kategori (id_kategori),
  CONSTRAINT ck_buku_stok  CHECK (stok >= 0),
  CONSTRAINT ck_buku_tahun CHECK (tahun BETWEEN 1000 AND 2100),
  CONSTRAINT fk_buku_kategori FOREIGN KEY (id_kategori)
    REFERENCES kategori (id_kategori) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. ANGGOTA  (Kelola Anggota)
-- ---------------------------------------------------------------------
CREATE TABLE anggota (
  id_anggota  VARCHAR(10)  NOT NULL,              -- No. anggota, contoh: 23001
  nama        VARCHAR(100) NOT NULL,
  kelas       VARCHAR(20)  NOT NULL,
  kontak      VARCHAR(20)  NOT NULL,
  id_pengguna INT UNSIGNED NULL,                  -- opsional: tautan ke akun login
  dibuat_pada DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_anggota),
  UNIQUE KEY uq_anggota_pengguna (id_pengguna),
  KEY idx_anggota_nama (nama),
  CONSTRAINT fk_anggota_pengguna FOREIGN KEY (id_pengguna)
    REFERENCES pengguna (id_pengguna) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. PEMINJAMAN  (Peminjaman, Pengembalian, Riwayat, Rekap)
--    Status "Terlambat" tidak disimpan: dihitung di view dari tgl_batas.
-- ---------------------------------------------------------------------
CREATE TABLE peminjaman (
  id_peminjaman INT UNSIGNED NOT NULL AUTO_INCREMENT,   -- tampil sebagai P001, P002, ...
  id_anggota    VARCHAR(10)  NOT NULL,
  kode_buku     VARCHAR(10)  NOT NULL,
  tgl_pinjam    DATE         NOT NULL,
  tgl_batas     DATE         NOT NULL,                  -- tanggal pengembalian seharusnya
  tgl_kembali   DATE         NULL,                      -- NULL = belum dikembalikan
  status        ENUM('Dipinjam','Dikembalikan') NOT NULL DEFAULT 'Dipinjam',
  dibuat_pada   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  dikembalikan_pada DATETIME NULL,
  PRIMARY KEY (id_peminjaman),
  KEY idx_pinjam_anggota (id_anggota),
  KEY idx_pinjam_buku (kode_buku),
  KEY idx_pinjam_status (status, tgl_batas),
  CONSTRAINT ck_pinjam_durasi CHECK (tgl_batas >= tgl_pinjam AND tgl_batas <= DATE_ADD(tgl_pinjam, INTERVAL 14 DAY)),
  CONSTRAINT ck_pinjam_kembali CHECK (
        (status = 'Dipinjam'     AND tgl_kembali IS NULL)
     OR (status = 'Dikembalikan' AND tgl_kembali IS NOT NULL)),
  CONSTRAINT fk_pinjam_anggota FOREIGN KEY (id_anggota)
    REFERENCES anggota (id_anggota) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pinjam_buku FOREIGN KEY (kode_buku)
    REFERENCES buku (kode_buku) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. LOG AKTIVITAS  (panel "Aktivitas Terbaru" di dashboard)
-- ---------------------------------------------------------------------
CREATE TABLE log_aktivitas (
  id_log     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  waktu      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ikon       VARCHAR(5)   NOT NULL DEFAULT '•',
  judul      VARCHAR(100) NOT NULL,
  keterangan VARCHAR(255) NULL,
  PRIMARY KEY (id_log),
  KEY idx_log_waktu (waktu)
) ENGINE=InnoDB;

-- =====================================================================
--  DATA CONTOH  (sama dengan data contoh di script.js)
--  Tanggal dibuat relatif terhadap hari ini, seperti di aplikasi.
-- =====================================================================

INSERT INTO pengguna (nama_lengkap, username, email, password_hash, role) VALUES
-- password demo: admin12345  (ganti sebelum dipakai sungguhan)
('Admin Perpustakaan', 'admin', 'admin@bukuhijau.local',
 '$2y$10$G1lPuz9Wr3lLSai589hK5OF/Gv0u7SqopTWWHBkYiPFAvDObzts1K', 'admin'),
-- password demo: alya12345  (akun mahasiswa/anggota, tertaut ke anggota 23001)
('Alya Putri', 'alya', 'alya@bukuhijau.local',
 '$2y$10$r.6OHIMgxCDHLoVzU9sHKuJljP4gUi1x98NO1YzcNbaND4D1tuFgS', 'anggota');

INSERT INTO kategori (nama_kategori) VALUES
('Novel'), ('Fiksi'), ('Pengembangan Diri'), ('Filsafat'), ('Sejarah');

INSERT INTO buku (kode_buku, judul, penulis, id_kategori, tahun, stok) VALUES
('BK001', 'Laskar Pelangi',         'Andrea Hirata',     (SELECT id_kategori FROM kategori WHERE nama_kategori='Novel'),             2005, 7),
('BK002', 'Bumi',                   'Tere Liye',         (SELECT id_kategori FROM kategori WHERE nama_kategori='Fiksi'),             2014, 5),
('BK003', 'Atomic Habits',          'James Clear',       (SELECT id_kategori FROM kategori WHERE nama_kategori='Pengembangan Diri'), 2018, 3),
('BK004', 'Negeri 5 Menara',        'Ahmad Fuadi',       (SELECT id_kategori FROM kategori WHERE nama_kategori='Novel'),             2009, 5),
('BK005', 'Filosofi Teras',         'Henry Manampiring', (SELECT id_kategori FROM kategori WHERE nama_kategori='Filsafat'),          2018, 3),
('BK006', 'Bicara Itu Ada Seninya', 'Oh Su Hyang',       (SELECT id_kategori FROM kategori WHERE nama_kategori='Pengembangan Diri'), 2018, 7),
('BK007', 'Pulang',                 'Tere Liye',         (SELECT id_kategori FROM kategori WHERE nama_kategori='Fiksi'),             2015, 4),
('BK008', 'Sapiens',                'Yuval Noah Harari', (SELECT id_kategori FROM kategori WHERE nama_kategori='Sejarah'),           2011, 0);

INSERT INTO anggota (id_anggota, nama, kelas, kontak, id_pengguna) VALUES
('23001', 'Alya Putri',      'XI IPA 1',  '0812-1111-0001', (SELECT id_pengguna FROM pengguna WHERE username='alya')),
('23002', 'Rizky Pratama',   'XI IPA 2',  '0812-1111-0002', NULL),
('23003', 'Nadia Safitri',   'XI IPS 1',  '0812-1111-0003', NULL),
('23004', 'Dimas Saputra',   'XII IPA 1', '0812-1111-0004', NULL),
('23005', 'Salsa Maharani',  'XII IPS 2', '0812-1111-0005', NULL);

INSERT INTO peminjaman (id_peminjaman, id_anggota, kode_buku, tgl_pinjam, tgl_batas, tgl_kembali, status) VALUES
(1, '23001', 'BK001', CURDATE() - INTERVAL 3  DAY, CURDATE() + INTERVAL 4  DAY, NULL,                         'Dipinjam'),
(2, '23002', 'BK002', CURDATE() - INTERVAL 4  DAY, CURDATE() + INTERVAL 3  DAY, CURDATE() - INTERVAL 1  DAY, 'Dikembalikan'),
(3, '23003', 'BK003', CURDATE() - INTERVAL 8  DAY, CURDATE() - INTERVAL 1  DAY, NULL,                         'Dipinjam'),   -- terlambat
(4, '23004', 'BK004', CURDATE() - INTERVAL 5  DAY, CURDATE() + INTERVAL 2  DAY, NULL,                         'Dipinjam'),
(5, '23001', 'BK002', CURDATE() - INTERVAL 20 DAY, CURDATE() - INTERVAL 13 DAY, CURDATE() - INTERVAL 14 DAY, 'Dikembalikan'),
(6, '23005', 'BK001', CURDATE() - INTERVAL 18 DAY, CURDATE() - INTERVAL 11 DAY, CURDATE() - INTERVAL 12 DAY, 'Dikembalikan'),
(7, '23003', 'BK001', CURDATE() - INTERVAL 15 DAY, CURDATE() - INTERVAL 8  DAY, CURDATE() - INTERVAL 9  DAY, 'Dikembalikan'),
(8, '23002', 'BK003', CURDATE() - INTERVAL 12 DAY, CURDATE() - INTERVAL 5  DAY, CURDATE() - INTERVAL 6  DAY, 'Dikembalikan'),
(9, '23004', 'BK005', CURDATE() - INTERVAL 10 DAY, CURDATE() - INTERVAL 3  DAY, CURDATE() - INTERVAL 4  DAY, 'Dikembalikan');

-- waktu transaksi contoh: pinjam jam 09:00, kembali jam 15:00 (seperti data contoh aplikasi)
UPDATE peminjaman SET dibuat_pada = TIMESTAMP(tgl_pinjam, '09:00:00'),
                      dikembalikan_pada = IF(tgl_kembali IS NULL, NULL, TIMESTAMP(tgl_kembali, '15:00:00'));

INSERT INTO log_aktivitas (waktu, ikon, judul, keterangan) VALUES
(NOW() - INTERVAL 5 DAY, '＋', 'Buku baru ditambahkan', 'Pulang');

-- =====================================================================
--  TRIGGER  (dibuat SETELAH data contoh, agar stok contoh tidak berubah)
-- =====================================================================
DELIMITER $$

-- FR-05: tolak peminjaman bila stok habis
CREATE TRIGGER trg_pinjam_cek_stok
BEFORE INSERT ON peminjaman
FOR EACH ROW
BEGIN
  IF (SELECT stok FROM buku WHERE kode_buku = NEW.kode_buku) <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok buku habis, tidak dapat dipinjam';
  END IF;
END$$

-- Peminjaman baru: stok berkurang 1
CREATE TRIGGER trg_pinjam_kurangi_stok
AFTER INSERT ON peminjaman
FOR EACH ROW
BEGIN
  IF NEW.status = 'Dipinjam' THEN
    UPDATE buku SET stok = stok - 1 WHERE kode_buku = NEW.kode_buku;
  END IF;
END$$

-- FR-06: saat dikembalikan, stok bertambah 1
CREATE TRIGGER trg_kembali_tambah_stok
AFTER UPDATE ON peminjaman
FOR EACH ROW
BEGIN
  IF OLD.status = 'Dipinjam' AND NEW.status = 'Dikembalikan' THEN
    UPDATE buku SET stok = stok + 1 WHERE kode_buku = NEW.kode_buku;
  END IF;
END$$

DELIMITER ;

-- =====================================================================
--  VIEW  (siap dipakai langsung oleh halaman)
-- =====================================================================

-- Riwayat / Pengembalian / Rekap: status "Terlambat" dihitung otomatis
CREATE VIEW v_peminjaman AS
SELECT
  p.id_peminjaman,
  CONCAT('P', LPAD(p.id_peminjaman, 3, '0')) AS kode_pinjam,
  p.id_anggota,
  a.nama                                     AS nama_anggota,
  p.kode_buku,
  b.judul,
  p.tgl_pinjam,
  p.tgl_batas,
  p.tgl_kembali,
  CASE
    WHEN p.status = 'Dikembalikan' THEN 'Dikembalikan'
    WHEN p.tgl_batas < CURDATE()   THEN 'Terlambat'
    ELSE 'Dipinjam'
  END                                        AS status_tampil,
  CASE WHEN p.status = 'Dipinjam' AND p.tgl_batas < CURDATE()
       THEN DATEDIFF(CURDATE(), p.tgl_batas) ELSE 0 END AS hari_terlambat
FROM peminjaman p
JOIN anggota a ON a.id_anggota = p.id_anggota
JOIN buku    b ON b.kode_buku  = p.kode_buku;

-- Daftar Buku & Kelola Buku (pencarian: judul, penulis, kategori, kode)
CREATE VIEW v_buku AS
SELECT b.kode_buku, b.judul, b.penulis, k.nama_kategori AS kategori, b.tahun, b.stok,
       CASE WHEN b.stok > 0 THEN 'Tersedia' ELSE 'Habis' END AS status_stok
FROM buku b
JOIN kategori k ON k.id_kategori = b.id_kategori
WHERE b.dihapus_pada IS NULL;

-- Kelola Anggota: kolom "Pinjaman Aktif"
CREATE VIEW v_anggota AS
SELECT a.id_anggota, a.nama, a.kelas, a.kontak,
       COUNT(p.id_peminjaman) AS pinjaman_aktif
FROM anggota a
LEFT JOIN peminjaman p ON p.id_anggota = a.id_anggota AND p.status = 'Dipinjam'
WHERE a.dihapus_pada IS NULL
GROUP BY a.id_anggota, a.nama, a.kelas, a.kontak;

-- Rekap: Top buku paling sering dipinjam (ambil LIMIT 5 untuk "Top 5")
CREATE VIEW v_buku_populer AS
SELECT b.kode_buku, b.judul, b.penulis, COUNT(p.id_peminjaman) AS jumlah_pinjam
FROM buku b
LEFT JOIN peminjaman p ON p.kode_buku = b.kode_buku
WHERE b.dihapus_pada IS NULL
GROUP BY b.kode_buku, b.judul, b.penulis
ORDER BY jumlah_pinjam DESC, b.judul;

-- Dashboard & Rekap: kartu statistik
CREATE VIEW v_rekap_ringkas AS
SELECT
  (SELECT COUNT(*)  FROM buku WHERE dihapus_pada IS NULL)                                                   AS total_judul,
  (SELECT COALESCE(SUM(stok),0) FROM buku WHERE dihapus_pada IS NULL)                                       AS stok_tersedia,
  (SELECT COUNT(*)  FROM anggota WHERE dihapus_pada IS NULL)                                                AS total_anggota,
  (SELECT COUNT(*)  FROM peminjaman WHERE status = 'Dipinjam')                   AS sedang_dipinjam,
  (SELECT COUNT(*)  FROM peminjaman WHERE status = 'Dipinjam' AND tgl_batas < CURDATE()) AS terlambat,
  (SELECT COUNT(*)  FROM peminjaman WHERE status = 'Dikembalikan')               AS sudah_kembali,
  (SELECT COUNT(*)  FROM peminjaman)                                             AS total_transaksi;

-- =====================================================================
--  CONTOH QUERY UNTUK BACKEND
-- =====================================================================
-- Pinjam buku (stok dicek & dikurangi otomatis oleh trigger):
--   INSERT INTO peminjaman (id_anggota, kode_buku, tgl_pinjam, tgl_batas)
--   VALUES ('23001', 'BK006', CURDATE(), CURDATE() + INTERVAL 7 DAY);
-- Kembalikan buku (stok bertambah otomatis):
--   UPDATE peminjaman SET status='Dikembalikan', tgl_kembali=CURDATE() WHERE id_peminjaman = 1;
-- Cari buku:
--   SELECT * FROM v_buku WHERE judul LIKE '%atomic%' OR penulis LIKE '%atomic%'
--      OR kategori LIKE '%atomic%' OR kode_buku LIKE '%atomic%';
-- Login:
--   SELECT * FROM pengguna WHERE username = ? OR email = ?;   -- lalu password_verify() di PHP
