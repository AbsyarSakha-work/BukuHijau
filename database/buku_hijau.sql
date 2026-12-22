-- BukuHijau — skema database MySQL / MariaDB
-- Cara pakai: impor file ini lewat phpMyAdmin (tab Import) atau:
--   mysql -u root -p < database/buku_hijau.sql
-- Akun awal:  username "admin"  /  password "admin123"  (SEGERA GANTI)

CREATE DATABASE IF NOT EXISTS buku_hijau CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE buku_hijau;

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama          VARCHAR(100) NOT NULL,
  username      VARCHAR(150) NOT NULL UNIQUE,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          VARCHAR(20)  NOT NULL DEFAULT 'petugas',
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS books (
  kode      VARCHAR(20)  NOT NULL PRIMARY KEY,
  judul     VARCHAR(200) NOT NULL,
  penulis   VARCHAR(150) NOT NULL,
  kategori  VARCHAR(80)  NOT NULL,
  tahun     SMALLINT UNSIGNED NOT NULL,
  stok      INT UNSIGNED NOT NULL DEFAULT 0,
  cover     VARCHAR(255) NULL            -- path file sampul, mis. uploads/covers/abc.jpg
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS members (
  id      VARCHAR(20)  NOT NULL PRIMARY KEY,
  nama    VARCHAR(100) NOT NULL,
  kelas   VARCHAR(50)  NOT NULL,
  kontak  VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- Riwayat tetap utuh walau buku/anggota dihapus (FK diubah jadi NULL, nama & judul disalin).
CREATE TABLE IF NOT EXISTS loans (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id     VARCHAR(20)  NULL,
  kode          VARCHAR(20)  NULL,
  nama_anggota  VARCHAR(100) NOT NULL,
  judul_buku    VARCHAR(200) NOT NULL,
  tgl_pinjam    DATE NOT NULL,
  batas         DATE NOT NULL,
  tgl_kembali   DATE NULL,
  status        ENUM('Dipinjam','Dikembalikan') NOT NULL DEFAULT 'Dipinjam',
  denda         INT UNSIGNED NOT NULL DEFAULT 0,   -- denda (Rp) yang dihitung saat pengembalian
  denda_lunas   TINYINT(1) NOT NULL DEFAULT 1,     -- 0 = denda belum dibayar, 1 = lunas / tidak ada denda
  created_at    BIGINT UNSIGNED NOT NULL,
  returned_at   BIGINT UNSIGNED NULL,
  KEY idx_status (status),
  KEY idx_member (member_id),
  KEY idx_kode (kode),
  CONSTRAINT fk_loans_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_loans_book   FOREIGN KEY (kode)      REFERENCES books(kode) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_log (
  id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  at_ms  BIGINT UNSIGNED NOT NULL,
  icon   VARCHAR(8)   NOT NULL,
  title  VARCHAR(200) NOT NULL,
  sub    VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

INSERT INTO users (nama, username, email, password_hash, role)
SELECT 'Admin Perpustakaan', 'admin', 'admin@bukuhijau.local', '$2y$10$bnErAjgixlkVlcCrxAJjL.DrfSe/BNTD691vjo8G8iZUxeQdySFVe', 'admin'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'admin');
