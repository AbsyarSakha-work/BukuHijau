<?php
<<<<<<< HEAD
// Konfigurasi koneksi database (default XAMPP). Bisa diganti lewat environment variable.
return [
  'dsn'  => getenv('DB_DSN')  ?: 'mysql:host=127.0.0.1;port=3306;dbname=bukuhijau;charset=utf8mb4',
  'user' => getenv('DB_USER') !== false ? getenv('DB_USER') : 'root',
  'pass' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
];
=======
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
];
$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $cfg = array_merge($cfg, require $local);
}
return $cfg;
>>>>>>> 07c4cb3e822d2166d1566b5ff0d93ef9ee358d0b
