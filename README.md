# BukuHijau

Versi halaman PHP: file tampilan yang sebelumnya `.html` sudah diubah menjadi `.php`, sehingga PHP dapat ditulis bersama HTML dalam satu file.

## Cara menjalankan
1. Ekstrak folder `BukuHijau-1` ke `C:\xampp\htdocs\`.
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buka phpMyAdmin, buat/import database menggunakan file `database/buku_hijau.sql`.
4. Buka `http://localhost/BukuHijau-1/index.php`.

## Catatan belajar PHP
- `<?php ... ?>` digunakan untuk menulis kode PHP di dalam dokumen HTML.
- `session_name('bukuhijau')` dan `session_start()` mengakses sesi login.
- `isset($_SESSION['uid'])` memeriksa apakah pengguna sudah login.
- `header('Location: index.php')` mengarahkan pengguna ke halaman login.
- `exit` menghentikan proses setelah pengalihan.

## Struktur
- `index.php`: halaman login.
- `registrasi.php`: halaman pendaftaran.
- `dashboard.php`, `daftar-buku.php`, dan halaman lain: halaman aplikasi.
- `api/`: proses login, data buku, anggota, dan peminjaman.
- `database/`: file SQL untuk membuat database.
- `style.css` dan `cc_login.css`: tampilan.
- `script.js` dan file JS lainnya: interaksi halaman.

## Penting
Bagian tampilan menggunakan PHP dasar untuk sesi dan pengalihan halaman. Bagian proses data yang sudah ada di folder `api/` tetap menggunakan API PHP dan PDO agar fitur aplikasi yang sudah dibuat tidak rusak. Jadi ini belum merupakan versi yang seluruh proses databasenya ditulis ulang menggunakan `mysqli` dasar.
