<?php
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
