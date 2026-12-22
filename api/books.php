<?php
require __DIR__ . '/bootstrap.php';
require_login();
$in = json_input();
$action = $in['action'] ?? '';
$pdo = db();

/* ---- Sampul buku: dikirim browser sebagai data URL (sudah diperkecil), divalidasi lalu disimpan sebagai file ---- */
const COVER_DIR = __DIR__ . '/../uploads/covers/';
const COVER_MAX_BYTES = 2 * 1024 * 1024;

function save_cover(string $dataUrl): string {
    if (!preg_match('#^data:image/(jpeg|png|webp);base64,([A-Za-z0-9+/=\s]+)$#', $dataUrl, $m)) fail('Format sampul harus JPG, PNG, atau WebP.');
    $bin = base64_decode($m[2], true);
    if ($bin === false || $bin === '') fail('File sampul rusak.');
    if (strlen($bin) > COVER_MAX_BYTES) fail('Ukuran sampul maksimal 2 MB.');
    $info = @getimagesizefromstring($bin);   // cek isi file benar-benar gambar, bukan sekadar ekstensi
    $ext  = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
    if (!$info || !$ext) fail('File sampul bukan gambar yang valid.');
    if (!is_dir(COVER_DIR) && !mkdir(COVER_DIR, 0755, true) && !is_dir(COVER_DIR)) fail('Folder uploads/covers tidak dapat dibuat.', 500);
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (file_put_contents(COVER_DIR . $name, $bin) === false) fail('Gagal menyimpan sampul.', 500);
    return 'uploads/covers/' . $name;
}
function delete_cover(?string $path): void {
    if ($path && preg_match('#^uploads/covers/[a-f0-9]+\.(jpg|png|webp)$#', $path) && is_file(__DIR__ . '/../' . $path)) {
        @unlink(__DIR__ . '/../' . $path);
    }
}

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
    $cover = !empty($in['coverData']) ? save_cover((string)$in['coverData']) : null;
    $pdo->prepare('INSERT INTO books (kode, judul, penulis, kategori, tahun, stok, cover) VALUES (?,?,?,?,?,?,?)')
        ->execute([$b['kode'], $b['judul'], $b['penulis'], $b['kategori'], $b['tahun'], $b['stok'], $cover]);
    add_log('＋', 'Buku baru ditambahkan', $b['judul']);
    respond(['ok' => true], 201);
}

if ($action === 'update') {
    $b = book_input($in);
    $st = $pdo->prepare('SELECT cover FROM books WHERE kode = ?');
    $st->execute([$b['kode']]);
    $row = $st->fetch();
    if (!$row) fail('Buku tidak ditemukan.', 404);
    $old = $row['cover'];
    $cover = $old;
    if (!empty($in['coverData'])) $cover = save_cover((string)$in['coverData']);   // sampul baru
    elseif (!empty($in['removeCover'])) $cover = null;                              // hapus sampul
    $pdo->prepare('UPDATE books SET judul=?, penulis=?, kategori=?, tahun=?, stok=?, cover=? WHERE kode=?')
        ->execute([$b['judul'], $b['penulis'], $b['kategori'], $b['tahun'], $b['stok'], $cover, $b['kode']]);
    if ($old && $old !== $cover) delete_cover($old);
    respond(['ok' => true]);
}

if ($action === 'delete') {
    $kode = strtoupper(str_field($in, 'kode', 20));
    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT judul, cover FROM books WHERE kode = ? FOR UPDATE');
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
    delete_cover($book['cover']);
    respond(['ok' => true]);
}

fail('Aksi tidak dikenal.');
