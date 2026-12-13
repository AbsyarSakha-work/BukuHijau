<?php
<<<<<<< HEAD
// Mengembalikan seluruh data yang dibutuhkan halaman (sesuai hak akses pengguna).
require __DIR__ . '/bootstrap.php';
$u = requireUser(appRole((string)($_GET['app'] ?? 'admin')));
$isAdmin = $u['role'] === 'admin';

$books = q("SELECT b.kode_buku AS kode, b.judul, b.penulis, k.nama_kategori AS kategori, b.tahun, b.stok
            FROM buku b JOIN kategori k ON k.id_kategori = b.id_kategori
            WHERE b.dihapus_pada IS NULL ORDER BY b.kode_buku")->fetchAll();
foreach ($books as &$b) { $b['tahun'] = (int)$b['tahun']; $b['stok'] = (int)$b['stok']; } unset($b);

$members = $isAdmin
  ? q("SELECT id_anggota AS id, nama, kelas, kontak FROM anggota WHERE dihapus_pada IS NULL ORDER BY id_anggota")->fetchAll()
  : q("SELECT id_anggota AS id, nama, kelas, kontak FROM anggota WHERE id_anggota = ?", [$u['id_anggota']])->fetchAll();

$sql = "SELECT p.id_peminjaman, p.id_anggota, p.kode_buku, a.nama, b.judul, p.tgl_pinjam, p.tgl_batas, p.tgl_kembali,
               p.status, p.dibuat_pada, p.dikembalikan_pada
        FROM peminjaman p JOIN anggota a ON a.id_anggota = p.id_anggota JOIN buku b ON b.kode_buku = p.kode_buku";
$st = $isAdmin ? q("$sql ORDER BY p.id_peminjaman") : q("$sql WHERE p.id_anggota = ? ORDER BY p.id_peminjaman", [$u['id_anggota']]);
$loans = array_map(fn($r) => [
  'id' => 'P' . str_pad((string)$r['id_peminjaman'], 3, '0', STR_PAD_LEFT),
  'memberId' => $r['id_anggota'], 'kode' => $r['kode_buku'], 'nama' => $r['nama'], 'judul' => $r['judul'],
  'tglPinjam' => $r['tgl_pinjam'], 'batas' => $r['tgl_batas'], 'tglKembali' => $r['tgl_kembali'],
  'status' => $r['status'], 'createdAt' => ms($r['dibuat_pada']), 'returnedAt' => ms($r['dikembalikan_pada']),
], $st->fetchAll());

$counts = [];
foreach (q("SELECT kode_buku, COUNT(*) n FROM peminjaman GROUP BY kode_buku")->fetchAll() as $r) $counts[$r['kode_buku']] = (int)$r['n'];

$log = $isAdmin ? array_map(fn($r) => ['at' => ms($r['waktu']), 'icon' => $r['ikon'], 'title' => $r['judul'], 'sub' => $r['keterangan'] ?? ''],
  q("SELECT waktu, ikon, judul, keterangan FROM log_aktivitas ORDER BY waktu DESC, id_log DESC LIMIT 50")->fetchAll()) : [];

$stats = [
  'memberCount' => (int)q("SELECT COUNT(*) FROM anggota WHERE dihapus_pada IS NULL")->fetchColumn(),
  'nextMemberId' => (string)((int)q("SELECT COALESCE(MAX(CAST(id_anggota AS UNSIGNED)), 23000) FROM anggota")->fetchColumn() + 1),
  'categories' => array_column(q("SELECT nama_kategori FROM kategori ORDER BY nama_kategori")->fetchAll(), 'nama_kategori'),
];
out(['ok' => true, 'me' => ['nama' => $u['nama_lengkap'], 'role' => $u['role'], 'id' => $u['id_anggota']],
     'books' => $books, 'members' => $members, 'loans' => $loans, 'counts' => $counts, 'log' => $log, 'stats' => $stats]);
=======
require __DIR__ . '/bootstrap.php';
$user = require_login();
$pdo = db();

$books = array_map(fn($r) => [
    'kode' => $r['kode'], 'judul' => $r['judul'], 'penulis' => $r['penulis'],
    'kategori' => $r['kategori'], 'tahun' => (int)$r['tahun'], 'stok' => (int)$r['stok'],
], $pdo->query('SELECT kode, judul, penulis, kategori, tahun, stok FROM books ORDER BY kode')->fetchAll());

$members = $pdo->query('SELECT id, nama, kelas, kontak FROM members ORDER BY id')->fetchAll();

$loans = array_map(fn($r) => [
    'id'         => 'P' . str_pad((string)$r['id'], 3, '0', STR_PAD_LEFT),
    'memberId'   => $r['member_id'],
    'kode'       => $r['kode'],
    'nama'       => $r['nama_anggota'],   // salinan nama, dipakai jika anggota dihapus
    'judul'      => $r['judul_buku'],     // salinan judul, dipakai jika buku dihapus
    'tglPinjam'  => $r['tgl_pinjam'],
    'batas'      => $r['batas'],
    'tglKembali' => $r['tgl_kembali'],
    'status'     => $r['status'],
    'createdAt'  => (int)$r['created_at'],
    'returnedAt' => $r['returned_at'] === null ? null : (int)$r['returned_at'],
], $pdo->query('SELECT id, member_id, kode, nama_anggota, judul_buku, tgl_pinjam, batas, tgl_kembali, status, created_at, returned_at FROM loans ORDER BY id')->fetchAll());

$log = array_map(fn($r) => [
    'at' => (int)$r['at_ms'], 'icon' => $r['icon'], 'title' => $r['title'], 'sub' => $r['sub'],
], array_reverse($pdo->query('SELECT at_ms, icon, title, sub FROM activity_log ORDER BY id DESC LIMIT 50')->fetchAll()));

respond(['user' => $user, 'books' => $books, 'members' => $members, 'loans' => $loans, 'log' => $log]);
>>>>>>> 07c4cb3e822d2166d1566b5ff0d93ef9ee358d0b
