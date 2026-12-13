<?php
<<<<<<< HEAD
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

session_name('bukuhijau');
session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();

function out(array $data, int $code = 200): never {
  http_response_code($code);
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
  exit;
}
function fail(string $msg, int $code = 400): never { out(['ok' => false, 'error' => $msg], $code); }

function db(): PDO {
  static $pdo = null;
  if ($pdo) return $pdo;
  $cfg = require __DIR__ . '/config.php';
  try {
    $pdo = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'], [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false,
    ]);
  } catch (PDOException $e) {
    fail('Tidak dapat terhubung ke database. Pastikan MySQL berjalan dan database "bukuhijau" sudah diimpor.', 500);
  }
  if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') $pdo->exec("SET time_zone = '+07:00'");
  return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $st = db()->prepare($sql); $st->execute($p); return $st; }
function isMysql(): bool { return db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'; }

/** Body JSON dari POST. Wajib Content-Type: application/json (perlindungan CSRF dasar). */
function body(): array {
  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fail('Metode tidak diizinkan.', 405);
  if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) fail('Permintaan tidak valid.', 415);
  $d = json_decode(file_get_contents('php://input') ?: '', true);
  return is_array($d) ? $d : [];
}

/** Pengguna yang sedang login (dibaca ulang dari DB), atau null. */
function currentUser(): ?array {
  if (empty($_SESSION['uid'])) return null;
  $u = q("SELECT p.id_pengguna, p.nama_lengkap, p.role, a.id_anggota
          FROM pengguna p
          LEFT JOIN anggota a ON a.id_pengguna = p.id_pengguna AND a.dihapus_pada IS NULL
          WHERE p.id_pengguna = ?", [$_SESSION['uid']])->fetch();
  if (!$u || ($u['role'] === 'anggota' && !$u['id_anggota'])) { $_SESSION = []; return null; }
  return $u;
}
/** Wajib login; $role membatasi ke 'admin' / 'anggota' bila diisi. */
function requireUser(?string $role = null): array {
  $u = currentUser();
  if (!$u) fail('Sesi berakhir. Silakan masuk kembali.', 401);
  if ($role && $u['role'] !== $role) fail('Akun ini tidak memiliki akses ke halaman tersebut.', 403);
  return $u;
}
function appRole(string $app): string { return $app === 'anggota' ? 'anggota' : 'admin'; }

function addLog(string $ikon, string $judul, string $ket): void {
  q("INSERT INTO log_aktivitas (waktu, ikon, judul, keterangan) VALUES (?,?,?,?)", [date('Y-m-d H:i:s'), $ikon, $judul, $ket]);
}
function ms(?string $dt): int { return $dt ? (int) strtotime($dt) * 1000 : 0; }
=======
/* Bootstrap bersama untuk semua endpoint API: koneksi PDO, sesi, helper JSON. */
declare(strict_types=1);

$CONFIG = require __DIR__ . '/config.php';
date_default_timezone_set($CONFIG['timezone']);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

session_name('bukuhijau');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

function respond($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function fail(string $message, int $code = 400): void {
    respond(['error' => $message], $code);
}

set_exception_handler(function (Throwable $e) {
    error_log('[BukuHijau] ' . $e->getMessage());
    fail('Terjadi kesalahan pada server. Periksa koneksi database di api/config.php.', 500);
});

function db(): PDO {
    global $CONFIG;
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $CONFIG['host'], $CONFIG['port'], $CONFIG['name']);
        $pdo = new PDO($dsn, $CONFIG['user'], $CONFIG['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

/* Body JSON dari POST. Mewajibkan Content-Type: application/json
   (tidak bisa dikirim lintas-situs tanpa preflight → perlindungan CSRF dasar). */
function json_input(): array {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fail('Metode harus POST.', 405);
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) fail('Content-Type harus application/json.', 415);
    $data = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($data)) fail('Data tidak valid.');
    return $data;
}

function current_user(): ?array {
    if (empty($_SESSION['uid'])) return null;
    $st = db()->prepare('SELECT id, nama, username, role FROM users WHERE id = ?');
    $st->execute([$_SESSION['uid']]);
    return $st->fetch() ?: null;
}
function require_login(): array {
    $u = current_user();
    if (!$u) fail('Silakan masuk terlebih dahulu.', 401);
    return $u;
}

function str_field(array $in, string $key, int $max = 255): string {
    $v = isset($in[$key]) ? trim((string)$in[$key]) : '';
    if (mb_strlen($v) > $max) fail("Isian \"$key\" terlalu panjang (maks $max karakter).");
    return $v;
}
function now_ms(): int { return (int)round(microtime(true) * 1000); }
function valid_date(string $s): bool {
    return (bool)preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}
function add_log(string $icon, string $title, string $sub): void {
    db()->prepare('INSERT INTO activity_log (at_ms, icon, title, sub) VALUES (?,?,?,?)')->execute([now_ms(), $icon, $title, $sub]);
}
>>>>>>> 07c4cb3e822d2166d1566b5ff0d93ef9ee358d0b
