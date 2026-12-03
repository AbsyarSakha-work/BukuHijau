<?php
require __DIR__ . '/bootstrap.php';
require_login();
$in = json_input();
$action = $in['action'] ?? '';
$pdo = db();

function member_input(array $in): array {
    $m = [
        'id'     => str_field($in, 'id', 20),
        'nama'   => str_field($in, 'nama', 100),
        'kelas'  => str_field($in, 'kelas', 50),
        'kontak' => str_field($in, 'kontak', 100),
    ];
    if ($m['id'] === '' || $m['nama'] === '' || $m['kelas'] === '' || $m['kontak'] === '') fail('Semua kolom wajib diisi.');
    return $m;
}

if ($action === 'create') {
    $m = member_input($in);
    $st = $pdo->prepare('SELECT 1 FROM members WHERE id = ?');
    $st->execute([$m['id']]);
    if ($st->fetch()) fail("No. anggota {$m['id']} sudah terdaftar.", 409);
    $pdo->prepare('INSERT INTO members (id, nama, kelas, kontak) VALUES (?,?,?,?)')
        ->execute([$m['id'], $m['nama'], $m['kelas'], $m['kontak']]);
    add_log('♙', 'Anggota baru terdaftar', $m['nama']);
    respond(['ok' => true], 201);
}

if ($action === 'update') {
    $m = member_input($in);
    $pdo->prepare('UPDATE members SET nama=?, kelas=?, kontak=? WHERE id=?')
        ->execute([$m['nama'], $m['kelas'], $m['kontak'], $m['id']]);
    respond(['ok' => true]);
}

if ($action === 'delete') {
    $id = str_field($in, 'id', 20);
    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT nama FROM members WHERE id = ? FOR UPDATE');
    $st->execute([$id]);
    $m = $st->fetch();
    if (!$m) { $pdo->rollBack(); fail('Anggota tidak ditemukan.', 404); }
    $st = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE member_id = ? AND status <> 'Dikembalikan'");
    $st->execute([$id]);
    $n = (int)$st->fetchColumn();
    if ($n > 0) { $pdo->rollBack(); fail("{$m['nama']} masih memiliki $n buku yang belum dikembalikan.", 409); }
    $pdo->prepare('UPDATE loans SET nama_anggota = ? WHERE member_id = ?')->execute([$m['nama'], $id]);
    $pdo->prepare('DELETE FROM members WHERE id = ?')->execute([$id]);
    add_log('✕', 'Anggota dihapus', $m['nama']);
    $pdo->commit();
    respond(['ok' => true]);
}

fail('Aksi tidak dikenal.');
