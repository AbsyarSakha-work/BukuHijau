<?php
require __DIR__ . '/bootstrap.php';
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
