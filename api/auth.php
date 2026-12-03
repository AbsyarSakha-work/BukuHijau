<?php
require __DIR__ . '/bootstrap.php';

/* GET  auth.php          → data pengguna yang sedang login (401 jika belum)
   POST auth.php {action: login|register|logout} */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    respond(['user' => require_login()]);
}

$in = json_input();
$action = $in['action'] ?? '';
$pdo = db();

if ($action === 'login') {
    $login = str_field($in, 'username', 150);
    $pass  = (string)($in['password'] ?? '');
    if ($login === '' || $pass === '') fail('Username dan password wajib diisi.');
    $st = $pdo->prepare('SELECT id, password_hash FROM users WHERE username = ? OR email = ? LIMIT 1');
    $st->execute([$login, $login]);
    $u = $st->fetch();
    if (!$u || !password_verify($pass, $u['password_hash'])) {
        usleep(400000); // perlambat tebak-tebakan password
        fail('Username atau password salah.', 401);
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    respond(['ok' => true, 'user' => current_user()]);
}

if ($action === 'register') {
    if (!$CONFIG['allow_register']) fail('Registrasi dinonaktifkan.', 403);
    $nama  = str_field($in, 'nama', 100);
    $email = str_field($in, 'email', 150);
    $pass  = (string)($in['password'] ?? '');
    if ($nama === '' || $email === '' || $pass === '') fail('Semua kolom wajib diisi.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Format email tidak valid.');
    if (strlen($pass) < 8) fail('Kata sandi minimal 8 karakter.');
    $st = $pdo->prepare('SELECT 1 FROM users WHERE email = ? OR username = ?');
    $st->execute([$email, $email]);
    if ($st->fetch()) fail('Email sudah terdaftar.', 409);
    // username = email, agar form registrasi tidak perlu kolom tambahan
    $pdo->prepare('INSERT INTO users (nama, username, email, password_hash, role) VALUES (?,?,?,?,?)')
        ->execute([$nama, $email, $email, password_hash($pass, PASSWORD_DEFAULT), 'petugas']);
    respond(['ok' => true], 201);
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
    respond(['ok' => true]);
}

fail('Aksi tidak dikenal.');
