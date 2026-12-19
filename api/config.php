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
    'allow_register' => false,   
    'denda_per_hari' => 1000,  
    'denda_maks'     => 50000,  
];
$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $cfg = array_merge($cfg, require $local);
}
return $cfg;
