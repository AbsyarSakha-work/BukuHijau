<?php
require __DIR__ . '/bootstrap.php';
require_login();
$in = json_input();
$action = $in['action'] ?? '';
$pdo = db();
const MAX_LOAN_DAYS = 14;

/* FR-03 + FR-05: peminjaman — hanya jika stok tersedia */
if ($action === 'borrow') {
    $memberId = str_field($in, 'memberId', 20);
    $kode     = strtoupper(str_field($in, 'kode', 20));
    $tgl      = str_field($in, 'tglPinjam', 10);
    $due      = str_field($in, 'batas', 10);

    if ($memberId === '') fail('Pilih anggota terlebih dahulu.');
    if ($kode === '') fail('Pilih buku terlebih dahulu.');
    if (!valid_date($tgl) || !valid_date($due)) fail('Tanggal pinjam dan tanggal pengembalian wajib diisi dengan benar.');
    if ($due < $tgl) fail('Tanggal pengembalian tidak boleh sebelum tanggal pinjam.');
    $days = (int)((strtotime($due . ' UTC') - strtotime($tgl . ' UTC')) / 86400);
    if ($days > MAX_LOAN_DAYS) fail('Durasi peminjaman maksimal ' . MAX_LOAN_DAYS . ' hari.');

    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT nama FROM members WHERE id = ?');
    $st->execute([$memberId]);
    $member = $st->fetch();
    if (!$member) { $pdo->rollBack(); fail('Anggota tidak ditemukan.', 404); }

    $st = $pdo->prepare('SELECT judul, stok FROM books WHERE kode = ? FOR UPDATE'); // kunci baris → cegah stok minus
    $st->execute([$kode]);
    $book = $st->fetch();
    if (!$book) { $pdo->rollBack(); fail('Buku tidak ditemukan.', 404); }
    if ((int)$book['stok'] <= 0) { $pdo->rollBack(); fail("Stok buku \"{$book['judul']}\" habis, peminjaman tidak dapat dilakukan.", 409); }

    $st = $pdo->prepare("SELECT 1 FROM loans WHERE member_id = ? AND kode = ? AND status <> 'Dikembalikan'");
    $st->execute([$memberId, $kode]);
    if ($st->fetch()) { $pdo->rollBack(); fail("{$member['nama']} masih meminjam \"{$book['judul']}\" dan belum mengembalikannya.", 409); }

    $pdo->prepare("INSERT INTO loans (member_id, kode, nama_anggota, judul_buku, tgl_pinjam, batas, status, created_at) VALUES (?,?,?,?,?,?,'Dipinjam',?)")
        ->execute([$memberId, $kode, $member['nama'], $book['judul'], $tgl, $due, now_ms()]);
    $pdo->prepare('UPDATE books SET stok = stok - 1 WHERE kode = ?')->execute([$kode]);
    $pdo->commit();
    respond(['ok' => true, 'nama' => $member['nama'], 'judul' => $book['judul'], 'sisaStok' => (int)$book['stok'] - 1], 201);
}

/* FR-03 + FR-06: pengembalian — status berubah, stok bertambah */
if ($action === 'return') {
    $id = (int)preg_replace('/\D/', '', (string)($in['id'] ?? ''));
    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT id, kode, status, batas FROM loans WHERE id = ? FOR UPDATE');
    $st->execute([$id]);
    $loan = $st->fetch();
    if (!$loan) { $pdo->rollBack(); fail('Transaksi tidak ditemukan.', 404); }
    if ($loan['status'] === 'Dikembalikan') { $pdo->rollBack(); fail('Buku ini sudah dikembalikan.', 409); }

    $tgl  = date('Y-m-d');
    $late = max(0, (int)((strtotime($tgl . ' UTC') - strtotime($loan['batas'] . ' UTC')) / 86400));
    $denda = $late * (int)$CONFIG['denda_per_hari'];   // denda otomatis: hari terlambat × tarif per hari
    if ((int)$CONFIG['denda_maks'] > 0) $denda = min($denda, (int)$CONFIG['denda_maks']);   // batas maksimal
    $pdo->prepare("UPDATE loans SET status = 'Dikembalikan', tgl_kembali = ?, denda = ?, denda_lunas = ?, returned_at = ? WHERE id = ?")
        ->execute([$tgl, $denda, $denda > 0 ? 0 : 1, now_ms(), $id]);
    if ($loan['kode'] !== null) {
        $pdo->prepare('UPDATE books SET stok = stok + 1 WHERE kode = ?')->execute([$loan['kode']]);
    }
    $pdo->commit();
    respond(['ok' => true, 'terlambat' => $late, 'denda' => $denda]);
}

/* Tandai denda sudah dibayar (atau batalkan tanda jika salah klik) */
if ($action === 'pay_fine') {
    $id = (int)preg_replace('/\D/', '', (string)($in['id'] ?? ''));
    $paid = !empty($in['lunas']) ? 1 : 0;
    $st = $pdo->prepare("SELECT denda, nama_anggota, judul_buku FROM loans WHERE id = ? AND status = 'Dikembalikan'");
    $st->execute([$id]);
    $loan = $st->fetch();
    if (!$loan) fail('Transaksi tidak ditemukan atau belum dikembalikan.', 404);
    if ((int)$loan['denda'] <= 0) fail('Transaksi ini tidak memiliki denda.', 409);
    $pdo->prepare('UPDATE loans SET denda_lunas = ? WHERE id = ?')->execute([$paid, $id]);
    add_log($paid ? '✓' : '↺', $paid ? 'Denda dilunasi' : 'Pelunasan denda dibatalkan', $loan['nama_anggota'] . ' · ' . $loan['judul_buku'] . ' · Rp ' . number_format((int)$loan['denda'], 0, ',', '.'));
    respond(['ok' => true]);
}

fail('Aksi tidak dikenal.');
