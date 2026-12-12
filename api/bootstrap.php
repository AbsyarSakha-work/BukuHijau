<?php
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
