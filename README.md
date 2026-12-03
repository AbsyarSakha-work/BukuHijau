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
