<?php
// Konfigurasi koneksi database (default XAMPP). Bisa diganti lewat environment variable.
return [
  'dsn'  => getenv('DB_DSN')  ?: 'mysql:host=127.0.0.1;port=3306;dbname=bukuhijau;charset=utf8mb4',
  'user' => getenv('DB_USER') !== false ? getenv('DB_USER') : 'root',
  'pass' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
];
