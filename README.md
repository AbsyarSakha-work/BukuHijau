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
