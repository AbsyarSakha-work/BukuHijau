<<<<<<< HEAD
# BukuHijau – Perpustakaan Digital (HTML + PHP + MySQL)

## Struktur
- `Admin/`      aplikasi admin (dashboard, kelola buku/anggota, peminjaman, pengembalian, riwayat, rekap)
- `Mahasiswa/`  aplikasi mahasiswa/anggota (dashboard, daftar buku, pinjam, kembali) – hanya melihat data miliknya
- `api/`        backend PHP (PDO) – `auth.php`, `data.php`, `action.php`, `config.php`
- `database/bukuhijau.sql`  skema + data contoh + trigger + view

## Cara menjalankan (XAMPP)
1. Start **Apache** dan **MySQL** di XAMPP.
2. Salin folder `PBL` ke `C:\xampp\htdocs\PBL`.
3. Buka phpMyAdmin → **Import** → pilih `database/bukuhijau.sql` (otomatis membuat database `bukuhijau`).
4. Bila user/password MySQL bukan `root` / kosong, ubah `api/config.php`.
5. Buka `http://localhost/PBL/Admin/login1.html` atau `http://localhost/PBL/Mahasiswa/login1.html`.

> Jangan membuka file lewat `file:///` – harus lewat `http://localhost/`.

## Akun contoh
| Aplikasi  | Username / Email | Password    |
|-----------|------------------|-------------|
| Admin     | `admin`          | `admin12345`|
| Mahasiswa | `alya`           | `alya12345` |

Mahasiswa baru bisa mendaftar di halaman Registrasi (otomatis menjadi anggota). Akun admin dibuat lewat database.

## Catatan teknis
- Stok dikurangi/ditambah otomatis oleh trigger MySQL; peminjaman ditolak bila stok 0.
- Status "Terlambat" dihitung dari tanggal batas, tidak disimpan.
- Hapus buku/anggota bersifat *soft delete* agar riwayat tetap terbaca.
- Password disimpan sebagai hash (`password_hash`).
=======
# BukuHijau — Sistem Informasi Perpustakaan

Front-end HTML/CSS/JS + backend **PHP** + database **MySQL**.

## Struktur
```
api/        endpoint PHP (auth, data, books, members, loans) + config
database/   buku_hijau.sql (skema + akun admin), data_contoh.sql (opsional)
*.html      halaman aplikasi     script.js  logika UI (memanggil api/)
```

## Menjalankan di komputer sendiri (XAMPP / Laragon)
1. Taruh folder proyek di `htdocs/BukuHijau` (XAMPP) atau `www/` (Laragon).
2. Nyalakan **Apache** dan **MySQL**.
3. Buka phpMyAdmin → tab **Import** → pilih `database/buku_hijau.sql`.
   (Opsional: impor juga `database/data_contoh.sql` untuk data contoh.)
4. Jika user MySQL bukan `root` tanpa password, salin `api/config.local.example.php`
   menjadi `api/config.local.php` lalu isi host/nama db/user/password.
5. Buka `http://localhost/BukuHijau/login1.html`
   Login awal: **admin / admin123** (segera ganti!).

## Deploy / GitHub
- GitHub Pages **tidak bisa** menjalankan PHP/MySQL. Pakai hosting yang mendukung PHP+MySQL
  (hosting cPanel, VPS, dsb.): upload semua file, impor `buku_hijau.sql`, buat `api/config.local.php`.
- `api/config.local.php` sudah ada di `.gitignore` sehingga password database tidak ikut ter-push.

## Catatan
- Halaman registrasi membuat akun role `petugas`. Matikan dengan `'allow_register' => false` di config.
- Semua endpoint API butuh login (sesi PHP); validasi stok/durasi/duplikat dilakukan di server.
>>>>>>> 07c4cb3e822d2166d1566b5ff0d93ef9ee358d0b
