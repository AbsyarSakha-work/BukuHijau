<?php
require __DIR__ . '/bootstrap.php';
require_login();
$in = json_input();
$action = $in['action'] ?? '';
$pdo = db();

function book_input(array $in): array {
    $b = [
        'kode'     => strtoupper(str_field($in, 'kode', 20)),
        'judul'    => str_field($in, 'judul', 200),
        'penulis'  => str_field($in, 'penulis', 150),
        'kategori' => str_field($in, 'kategori', 80),
        'tahun'    => $in['tahun'] ?? '',
        'stok'     => $in['stok'] ?? '',
    ];
    if ($b['kode'] === '' || $b['judul'] === '' || $b['penulis'] === '' || $b['kategori'] === '' || $b['tahun'] === '' || $b['stok'] === '') {
        fail('Semua kolom wajib diisi.');
    }
    $tahun = filter_var($b['tahun'], FILTER_VALIDATE_INT);
    $stok  = filter_var($b['stok'], FILTER_VALIDATE_INT);
    if ($tahun === false || $tahun < 1000 || $tahun > (int)date('Y') + 1) fail('Tahun terbit tidak valid.');
    if ($stok === false || $stok < 0) fail('Stok harus bilangan bulat 0 atau lebih.');
    $b['tahun'] = $tahun; $b['stok'] = $stok;
    return $b;
}

if ($action === 'create') {
    $b = book_input($in);
    $st = $pdo->prepare('SELECT 1 FROM books WHERE kode = ?');
    $st->execute([$b['kode']]);
    if ($st->fetch()) fail("Kode {$b['kode']} sudah dipakai.", 409);
    $pdo->prepare('INSERT INTO books (kode, judul, penulis, kategori, tahun, stok) VALUES (?,?,?,?,?,?)')
        ->execute([$b['kode'], $b['judul'], $b['penulis'], $b['kategori'], $b['tahun'], $b['stok']]);
    add_log('＋', 'Buku baru ditambahkan', $b['judul']);
    respond(['ok' => true], 201);
}

if ($action === 'update') {
    $b = book_input($in);
    $st = $pdo->prepare('UPDATE books SET judul=?, penulis=?, kategori=?, tahun=?, stok=? WHERE kode=?');
    $st->execute([$b['judul'], $b['penulis'], $b['kategori'], $b['tahun'], $b['stok'], $b['kode']]);
    respond(['ok' => true]);
}

if ($action === 'delete') {
    $kode = strtoupper(str_field($in, 'kode', 20));
    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT judul FROM books WHERE kode = ? FOR UPDATE');
    $st->execute([$kode]);
    $book = $st->fetch();
    if (!$book) { $pdo->rollBack(); fail('Buku tidak ditemukan.', 404); }
    $st = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE kode = ? AND status <> 'Dikembalikan'");
    $st->execute([$kode]);
    $n = (int)$st->fetchColumn();
    if ($n > 0) { $pdo->rollBack(); fail("Buku \"{$book['judul']}\" masih dipinjam ($n transaksi aktif). Selesaikan pengembaliannya terlebih dahulu.", 409); }
    // riwayat tetap terbaca: judul sudah tersimpan di loans.judul_buku, kode di-NULL-kan oleh FK
    $pdo->prepare('UPDATE loans SET judul_buku = ? WHERE kode = ?')->execute([$book['judul'], $kode]);
    $pdo->prepare('DELETE FROM books WHERE kode = ?')->execute([$kode]);
    add_log('✕', 'Buku dihapus', $book['judul']);
    $pdo->commit();
    respond(['ok' => true]);
}

fail('Aksi tidak dikenal.');
