<?php
// Semua operasi tulis: CRUD buku/anggota (admin), pinjam & kembali (admin atau anggota sendiri).
require __DIR__ . '/bootstrap.php';
$in = body();
$a = (string)($in['a'] ?? '');
$u = requireUser();
$isAdmin = $u['role'] === 'admin';
const MAX_LOAN_DAYS = 14;

function adminOnly(array $u): void { if ($u['role'] !== 'admin') fail('Hanya admin yang dapat melakukan aksi ini.', 403); }
function s(array $in, string $k): string { return trim((string)($in[$k] ?? '')); }
function validDate(string $d): bool { $x = DateTime::createFromFormat('Y-m-d', $d); return $x && $x->format('Y-m-d') === $d; }
function daysBetween(string $a, string $b): int { return (int)((strtotime($b . ' UTC') - strtotime($a . ' UTC')) / 86400); }

function bookInput(array $in): array {
  $b = ['judul' => s($in, 'judul'), 'penulis' => s($in, 'penulis'), 'kategori' => s($in, 'kategori'),
        'tahun' => s($in, 'tahun'), 'stok' => s($in, 'stok')];
  if (in_array('', $b, true)) fail('Semua kolom wajib diisi.');
  if (!ctype_digit($b['tahun']) || (int)$b['tahun'] < 1000 || (int)$b['tahun'] > (int)date('Y') + 1) fail('Tahun terbit tidak valid.');
  if (!ctype_digit($b['stok'])) fail('Stok harus bilangan bulat 0 atau lebih.');
  if (mb_strlen($b['judul']) > 150 || mb_strlen($b['penulis']) > 100 || mb_strlen($b['kategori']) > 50) fail('Teks terlalu panjang.');
  return $b;
}
function kategoriId(string $nama): int {
  $id = q("SELECT id_kategori FROM kategori WHERE LOWER(nama_kategori) = LOWER(?)", [$nama])->fetchColumn();
  if ($id) return (int)$id;
  q("INSERT INTO kategori (nama_kategori) VALUES (?)", [$nama]);
  return (int)db()->lastInsertId();
}

try {
  switch ($a) {
    /* ---------- FR-02 buku ---------- */
    case 'book_add':
      adminOnly($u);
      $kode = strtoupper(s($in, 'kode'));
      if ($kode === '' || !preg_match('/^[A-Z0-9_-]{1,10}$/', $kode)) fail('Kode buku wajib diisi (maks. 10 huruf/angka).');
      $b = bookInput($in);
      if (q("SELECT 1 FROM buku WHERE kode_buku = ?", [$kode])->fetch()) fail("Kode $kode sudah dipakai.");
      q("INSERT INTO buku (kode_buku, judul, penulis, id_kategori, tahun, stok) VALUES (?,?,?,?,?,?)",
        [$kode, $b['judul'], $b['penulis'], kategoriId($b['kategori']), (int)$b['tahun'], (int)$b['stok']]);
      addLog('＋', 'Buku baru ditambahkan', $b['judul']);
      out(['ok' => true]);

    case 'book_edit':
      adminOnly($u);
      $kode = s($in, 'kode'); $b = bookInput($in);
      if (!q("SELECT 1 FROM buku WHERE kode_buku = ? AND dihapus_pada IS NULL", [$kode])->fetch()) fail('Buku tidak ditemukan.', 404);
      q("UPDATE buku SET judul=?, penulis=?, id_kategori=?, tahun=?, stok=? WHERE kode_buku=?",
        [$b['judul'], $b['penulis'], kategoriId($b['kategori']), (int)$b['tahun'], (int)$b['stok'], $kode]);
      out(['ok' => true]);

    case 'book_delete':
      adminOnly($u);
      $kode = s($in, 'kode');
      $bk = q("SELECT judul FROM buku WHERE kode_buku = ? AND dihapus_pada IS NULL", [$kode])->fetch();
      if (!$bk) fail('Buku tidak ditemukan.', 404);
      $n = (int)q("SELECT COUNT(*) FROM peminjaman WHERE kode_buku = ? AND status = 'Dipinjam'", [$kode])->fetchColumn();
      if ($n) fail("Buku \"{$bk['judul']}\" masih dipinjam ($n transaksi aktif). Selesaikan pengembaliannya terlebih dahulu.");
      q("UPDATE buku SET dihapus_pada = ? WHERE kode_buku = ?", [date('Y-m-d H:i:s'), $kode]);   // soft delete: riwayat tetap utuh
      addLog('✕', 'Buku dihapus', $bk['judul']);
      out(['ok' => true]);

    /* ---------- FR-01 anggota ---------- */
    case 'member_add':
    case 'member_edit':
      adminOnly($u);
      $id = s($in, 'id'); $nama = s($in, 'nama'); $kelas = s($in, 'kelas'); $kontak = s($in, 'kontak');
      if ($id === '' || $nama === '' || $kelas === '' || $kontak === '') fail('Semua kolom wajib diisi.');
      if (!preg_match('/^[0-9A-Za-z_-]{1,10}$/', $id)) fail('No. anggota maksimal 10 karakter (huruf/angka).');
      if (mb_strlen($nama) > 100 || mb_strlen($kelas) > 20 || mb_strlen($kontak) > 20) fail('Teks terlalu panjang (kontak/kelas maks. 20 karakter).');
      if ($a === 'member_add') {
        if (q("SELECT 1 FROM anggota WHERE id_anggota = ?", [$id])->fetch()) fail("No. anggota $id sudah terdaftar.");
        q("INSERT INTO anggota (id_anggota, nama, kelas, kontak) VALUES (?,?,?,?)", [$id, $nama, $kelas, $kontak]);
        addLog('♙', 'Anggota baru terdaftar', $nama);
      } else {
        if (!q("SELECT 1 FROM anggota WHERE id_anggota = ? AND dihapus_pada IS NULL", [$id])->fetch()) fail('Anggota tidak ditemukan.', 404);
        q("UPDATE anggota SET nama=?, kelas=?, kontak=? WHERE id_anggota=?", [$nama, $kelas, $kontak, $id]);
      }
      out(['ok' => true]);

    case 'member_delete':
      adminOnly($u);
      $id = s($in, 'id');
      $m = q("SELECT nama FROM anggota WHERE id_anggota = ? AND dihapus_pada IS NULL", [$id])->fetch();
      if (!$m) fail('Anggota tidak ditemukan.', 404);
      $n = (int)q("SELECT COUNT(*) FROM peminjaman WHERE id_anggota = ? AND status = 'Dipinjam'", [$id])->fetchColumn();
      if ($n) fail("{$m['nama']} masih memiliki $n buku yang belum dikembalikan.");
      q("UPDATE anggota SET dihapus_pada = ? WHERE id_anggota = ?", [date('Y-m-d H:i:s'), $id]);
      addLog('✕', 'Anggota dihapus', $m['nama']);
      out(['ok' => true]);

    /* ---------- FR-03 + FR-05: peminjaman ---------- */
    case 'loan_create':
      $idAng = $isAdmin ? s($in, 'memberId') : (string)$u['id_anggota'];   // anggota hanya boleh meminjam untuk dirinya
      $kode = s($in, 'kode'); $tgl = s($in, 'tglPinjam'); $due = s($in, 'batas');
      $pdo = db(); $pdo->beginTransaction();
      try {
        $lock = isMysql() ? ' FOR UPDATE' : '';
        $m = q("SELECT nama FROM anggota WHERE id_anggota = ? AND dihapus_pada IS NULL", [$idAng])->fetch();
        $bk = q("SELECT judul, stok FROM buku WHERE kode_buku = ? AND dihapus_pada IS NULL$lock", [$kode])->fetch();
        if (!$m) fail('Pilih anggota terlebih dahulu.');
        if (!$bk) fail('Pilih buku terlebih dahulu.');
        if (!validDate($tgl) || !validDate($due)) fail('Tanggal pinjam dan tanggal pengembalian wajib diisi.');
        if ($due < $tgl) fail('Tanggal pengembalian tidak boleh sebelum tanggal pinjam.');
        if (daysBetween($tgl, $due) > MAX_LOAN_DAYS) fail('Durasi peminjaman maksimal ' . MAX_LOAN_DAYS . ' hari.');
        if ((int)$bk['stok'] <= 0) fail("Stok buku \"{$bk['judul']}\" habis, peminjaman tidak dapat dilakukan.");   // FR-05
        if (q("SELECT 1 FROM peminjaman WHERE id_anggota=? AND kode_buku=? AND status='Dipinjam'", [$idAng, $kode])->fetch())
          fail("{$m['nama']} masih meminjam \"{$bk['judul']}\" dan belum mengembalikannya.");
        $now = date('Y-m-d H:i:s');
        // stok dikurangi otomatis oleh trigger trg_pinjam_kurangi_stok
        q("INSERT INTO peminjaman (id_anggota, kode_buku, tgl_pinjam, tgl_batas, status, dibuat_pada) VALUES (?,?,?,?, 'Dipinjam', ?)", [$idAng, $kode, $tgl, $due, $now]);
        $sisa = (int)q("SELECT stok FROM buku WHERE kode_buku = ?", [$kode])->fetchColumn();
        $pdo->commit();
      } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
      out(['ok' => true, 'nama' => $m['nama'], 'judul' => $bk['judul'], 'sisa' => $sisa]);

    /* ---------- FR-03 + FR-06: pengembalian ---------- */
    case 'loan_return':
      $pid = (int)ltrim(substr(s($in, 'id'), 1), '0');
      $pdo = db(); $pdo->beginTransaction();
      try {
        $l = q("SELECT id_anggota, tgl_batas, status FROM peminjaman WHERE id_peminjaman = ?", [$pid])->fetch();
        if (!$l || (!$isAdmin && $l['id_anggota'] !== $u['id_anggota'])) fail('Data peminjaman tidak ditemukan.', 404);
        if ($l['status'] === 'Dikembalikan') fail('Buku ini sudah dikembalikan.');
        // status berubah; stok bertambah otomatis oleh trigger trg_kembali_tambah_stok
        q("UPDATE peminjaman SET status='Dikembalikan', tgl_kembali=?, dikembalikan_pada=? WHERE id_peminjaman=?",
          [date('Y-m-d'), date('Y-m-d H:i:s'), $pid]);
        $pdo->commit();
      } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
      out(['ok' => true, 'terlambat' => max(0, daysBetween($l['tgl_batas'], date('Y-m-d')))]);

    default: fail('Aksi tidak dikenal.', 404);
  }
} catch (PDOException $e) {
  error_log('BukuHijau DB error: ' . $e->getMessage());
  // pesan trigger (SQLSTATE 45000) aman ditampilkan; error lain disamarkan
  fail(str_contains($e->getMessage(), 'Stok buku habis') ? 'Stok buku habis, tidak dapat dipinjam.' : 'Terjadi kesalahan pada database.', 500);
}
