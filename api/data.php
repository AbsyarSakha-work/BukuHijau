<?php
require __DIR__ . '/bootstrap.php';
$user = require_login();
$pdo = db();

$books = array_map(fn($r) => [
    'kode' => $r['kode'], 'judul' => $r['judul'], 'penulis' => $r['penulis'],
    'kategori' => $r['kategori'], 'tahun' => (int)$r['tahun'], 'stok' => (int)$r['stok'],
    'cover' => $r['cover'],
], $pdo->query('SELECT kode, judul, penulis, kategori, tahun, stok, cover FROM books ORDER BY kode')->fetchAll());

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
    'denda'      => (int)$r['denda'],
    'dendaLunas' => (bool)$r['denda_lunas'],
    'createdAt'  => (int)$r['created_at'],
    'returnedAt' => $r['returned_at'] === null ? null : (int)$r['returned_at'],
], $pdo->query('SELECT id, member_id, kode, nama_anggota, judul_buku, tgl_pinjam, batas, tgl_kembali, status, denda, denda_lunas, created_at, returned_at FROM loans ORDER BY id')->fetchAll());

$log = array_map(fn($r) => [
    'at' => (int)$r['at_ms'], 'icon' => $r['icon'], 'title' => $r['title'], 'sub' => $r['sub'],
], array_reverse($pdo->query('SELECT at_ms, icon, title, sub FROM activity_log ORDER BY id DESC LIMIT 50')->fetchAll()));

respond(['user' => $user, 'books' => $books, 'members' => $members, 'loans' => $loans, 'log' => $log,
         'dendaPerHari' => (int)$CONFIG['denda_per_hari'], 'dendaMaks' => (int)$CONFIG['denda_maks']]);
