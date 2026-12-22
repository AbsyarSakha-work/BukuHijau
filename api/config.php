<?php
/* Konfigurasi database BukuHijau.
   Nilai bawaan cocok untuk XAMPP/Laragon lokal. Untuk server/hosting,
   JANGAN ubah file ini — salin config.local.example.php menjadi
   config.local.php lalu isi kredensial di sana (file itu tidak ikut ke GitHub). */
$cfg = [
    'host'           => 'localhost',
    'port'           => 3306,
    'name'           => 'buku_hijau',
    'user'           => 'root',
    'pass'           => '',
    'timezone'       => 'Asia/Jakarta',
    'allow_register' => true,   // false = halaman registrasi dinonaktifkan
    'denda_per_hari' => 1000,   // denda keterlambatan (Rp) per hari per buku
    'denda_maks'     => 50000,  // batas maksimal denda per buku (Rp); 0 = tanpa batas
];
$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $cfg = array_merge($cfg, require $local);
}
return $cfg;
