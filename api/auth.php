<?php
require __DIR__ . '/bootstrap.php';
<<<<<<< HEAD
$in = body();
$a = $in['a'] ?? '';

if ($a === 'login') {
  $user = trim((string)($in['username'] ?? '')); $pass = (string)($in['password'] ?? '');
  $role = appRole((string)($in['app'] ?? 'admin'));
  if ($user === '' || $pass === '') fail('Username dan password wajib diisi.');
  $u = q("SELECT * FROM pengguna WHERE username = ? OR email = ?", [$user, strtolower($user)])->fetch();
  if (!$u || !password_verify($pass, $u['password_hash'])) fail('Username atau password salah.', 401);
  if ($u['role'] !== $role) fail($role === 'admin' ? 'Akun ini bukan akun admin. Gunakan aplikasi mahasiswa.' : 'Akun admin tidak dapat masuk di sini. Gunakan aplikasi admin.', 403);
  if ($role === 'anggota' && !q("SELECT 1 FROM anggota WHERE id_pengguna = ? AND dihapus_pada IS NULL", [$u['id_pengguna']])->fetch())
    fail('Keanggotaan akun ini sudah dinonaktifkan.', 403);
  session_regenerate_id(true);
  $_SESSION['uid'] = (int)$u['id_pengguna'];
  out(['ok' => true, 'nama' => $u['nama_lengkap'], 'role' => $u['role']]);
}

if ($a === 'register') {
  $nama = trim((string)($in['nama'] ?? '')); $email = strtolower(trim((string)($in['email'] ?? ''))); $pass = (string)($in['password'] ?? '');
  if ($nama === '' || mb_strlen($nama) > 100) fail('Nama lengkap wajib diisi (maks. 100 karakter).');
  if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) fail('Format email tidak valid.');
  if (strlen($pass) < 8) fail('Kata sandi minimal 8 karakter.');
  if (q("SELECT 1 FROM pengguna WHERE email = ? OR username = ?", [$email, $email])->fetch()) fail('Email sudah terdaftar.', 409);
  $pdo = db(); $pdo->beginTransaction();
  try {
    q("INSERT INTO pengguna (nama_lengkap, email, password_hash, role) VALUES (?,?,?, 'anggota')", [$nama, $email, password_hash($pass, PASSWORD_DEFAULT)]);
    $uid = (int)$pdo->lastInsertId();
    $max = (int)q("SELECT COALESCE(MAX(CAST(id_anggota AS UNSIGNED)), 23000) FROM anggota")->fetchColumn();
    $idAng = (string)($max + 1);
    q("INSERT INTO anggota (id_anggota, nama, kelas, kontak, id_pengguna) VALUES (?,?,?,?,?)", [$idAng, $nama, '-', $email, $uid]);
    addLog('♙', 'Anggota baru terdaftar', $nama);
    $pdo->commit();
  } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); fail('Pendaftaran gagal, coba lagi.', 500); }
  out(['ok' => true, 'id_anggota' => $idAng]);
}

if ($a === 'logout') { $_SESSION = []; session_destroy(); out(['ok' => true]); }
fail('Aksi tidak dikenal.', 404);
=======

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
>>>>>>> 07c4cb3e822d2166d1566b5ff0d93ef9ee358d0b
