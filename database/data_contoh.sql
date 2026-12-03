-- OPSIONAL: data contoh (pengganti data dummy yang dulu ada di script.js).
-- Impor SETELAH buku_hijau.sql, hanya jika ingin mencoba aplikasi dengan data terisi.
USE buku_hijau;

INSERT INTO books (kode, judul, penulis, kategori, tahun, stok) VALUES
('BK001','Laskar Pelangi','Andrea Hirata','Novel',2005,7),
('BK002','Bumi','Tere Liye','Fiksi',2014,5),
('BK003','Atomic Habits','James Clear','Pengembangan Diri',2018,3),
('BK004','Negeri 5 Menara','Ahmad Fuadi','Novel',2009,5),
('BK005','Filosofi Teras','Henry Manampiring','Filsafat',2018,3),
('BK006','Bicara Itu Ada Seninya','Oh Su Hyang','Pengembangan Diri',2018,7),
('BK007','Pulang','Tere Liye','Fiksi',2015,4),
('BK008','Sapiens','Yuval Noah Harari','Sejarah',2011,0);

INSERT INTO members (id, nama, kelas, kontak) VALUES
('23001','Alya Putri','XI IPA 1','0812-1111-0001'),
('23002','Rizky Pratama','XI IPA 2','0812-1111-0002'),
('23003','Nadia Safitri','XI IPS 1','0812-1111-0003'),
('23004','Dimas Saputra','XII IPA 1','0812-1111-0004'),
('23005','Salsa Maharani','XII IPS 2','0812-1111-0005');
