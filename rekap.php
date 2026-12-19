<?php
// Memulai sesi login BukuHijau.
session_name('bukuhijau');
session_start();

// Jika belum login, arahkan ke halaman masuk.
if (!isset($_SESSION['uid'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Peminjaman - BukuHijau</title>
    <link rel="stylesheet" href="style.css">
  </head>
  <body>
    <div class="app-shell">
      <aside class="sidebar" id="sidebar">
        <div class="brand">
          <img src="buku_hijau_logo-removebg-preview.png" alt="Logo BukuHijau" class="brand-mark">
          <div>
            <div class="brand-name">BukuHijau</div>
            <small>Perpustakaan Digital</small>
          </div>
        </div>
        <div class="nav-label">Menu utama</div>
        <a href="dashboard.php" class="nav-link">▦ <span>Dashboard</span></a>
        <a href="daftar-buku.php" class="nav-link">▤ <span>Daftar Buku</span></a>
        <a href="peminjaman.php" class="nav-link">↗ <span>Peminjaman Buku</span></a>
        <a href="pengembalian.php" class="nav-link">↙ <span>Pengembalian</span></a>
        <a href="riwayat.php" class="nav-link">◷ <span>Riwayat Peminjaman</span></a>
        <div class="nav-label">Administrasi</div>
        <a href="kelola-buku.php" class="nav-link">⚙ <span>Kelola Buku</span></a>
        <a href="kelola-anggota.php" class="nav-link">♙ <span>Kelola Anggota</span></a>
        <a href="rekap.php" class="nav-link active">▥ <span>Rekap Peminjaman</span></a>
        <div class="sidebar-bottom">
          <strong>Perpustakaan Kelas</strong>
          Kelola buku dan nikmati pengalaman membaca.
        </div>
      </aside>

      <main class="main">
        <header class="topbar">
          <button class="menu-toggle" id="menuToggle" aria-label="Buka menu">☰</button>
          <div class="crumb">BukuHijau <span>/</span> <strong id="breadcrumb">Rekap Peminjaman</strong></div>
          <div class="top-actions">
            <span class="online-label"><i></i>Online</span>
            <div class="avatar">A</div>
            <div class="user-meta">
              <strong>Admin Perpustakaan</strong>
              <small>Administrator</small>
            </div>
            <button class="icon-btn" id="profileBtn" aria-label="Menu profil">⌄</button>
            <div class="profile-pop hidden" id="profilePop">
              <a href="dashboard.php" class="pop-link">Dashboard</a>
              <button id="aboutBtn">Tentang BukuHijau</button>
              <a href="index.php" id="logoutBtn">Keluar</a>
            </div>
          </div>
        </header>

        <div class="content">
          <section class="page active" id="page-recap" data-title="Rekap Peminjaman">
            <div class="page-heading">
              <div>
                <h1>Rekap Peminjaman</h1>
                <p>Ringkasan peminjaman aktif, pengembalian, dan buku paling sering dipinjam.</p>
              </div>
            </div>
            <div class="stats stats-5">
              <div class="stat-card">
                <div class="stat-icon">↗</div>
                <div class="stat-label">Peminjaman Aktif</div>
                <div class="stat-value" id="rcActive">0</div>
                <div class="stat-note">Belum dikembalikan</div>
              </div>
              <div class="stat-card">
                <div class="stat-icon">◷</div>
                <div class="stat-label">Terlambat</div>
                <div class="stat-value" id="rcLate">0</div>
                <div class="stat-note">Perlu ditindaklanjuti</div>
              </div>
              <div class="stat-card">
                <div class="stat-icon">✓</div>
                <div class="stat-label">Pengembalian</div>
                <div class="stat-value" id="rcReturned">0</div>
                <div class="stat-note">Sudah dikembalikan</div>
              </div>
              <div class="stat-card">
                <div class="stat-icon">▤</div>
                <div class="stat-label">Total Transaksi</div>
                <div class="stat-value" id="rcTotal">0</div>
                <div class="stat-note">Seluruh peminjaman</div>
              </div>
              <div class="stat-card">
                <div class="stat-icon">Rp</div>
                <div class="stat-label">Denda Terkumpul</div>
                <div class="stat-value" id="rcFine">Rp 0</div>
                <div class="stat-note" id="rcFineNote">Denda yang sudah dibayar</div>
              </div>
            </div>
            <div class="grid-main">
              <section class="panel">
                <div class="panel-head">
                  <h2>Buku Paling Sering Dipinjam</h2>
                  <span class="muted">Top 5</span>
                </div>
                <div class="rank-list" id="rankList"></div>
              </section>
              <section class="panel">
                <div class="panel-head">
                  <h2>Pengembalian Terakhir</h2>
                </div>
                <div class="activity-list" id="recentReturns"></div>
              </section>
            </div>
            <section class="panel">
              <div class="panel-head">
                <h2>Peminjaman Aktif</h2>
                <a class="text-btn" href="pengembalian.php">Ke pengembalian →</a>
              </div>
              <div class="table-wrap">
                <table>
                  <thead>
                    <tr><th>ANGGOTA</th><th>BUKU</th><th>TGL. PINJAM</th><th>BATAS KEMBALI</th><th>STATUS</th><th>DENDA BERJALAN</th></tr>
                  </thead>
                  <tbody id="recapActiveBody"></tbody>
                </table>
              </div>
            </section>
          </section>
        </div>
      </main>
    </div>

    <div class="modal-backdrop hidden" id="modal">
      <div class="modal">
        <button class="modal-close" id="modalClose" aria-label="Tutup">×</button>
        <div class="modal-icon">
          <img src="buku_hijau_logo-removebg-preview.png" alt="Icon" class="modal-icon-img">
        </div>
        <h2 id="modalTitle">Informasi</h2>
        <p id="modalText"></p>
        <div class="modal-actions">
          <button class="btn btn-outline hidden" id="modalCancel">Batal</button>
          <button class="btn btn-primary" id="modalOk">Mengerti</button>
        </div>
      </div>
    </div>

    <div class="modal-backdrop hidden" id="formModal">
      <div class="modal form-modal">
        <button class="modal-close" id="formClose" aria-label="Tutup">×</button>
        <h2 id="formTitle">Formulir</h2>
        <form id="modalForm" novalidate>
          <div class="form-grid" id="formFields"></div>
          <div class="form-error" id="formError" role="alert"></div>
          <div class="modal-actions">
            <button class="btn btn-outline" type="button" id="formCancel">Batal</button>
            <button class="btn btn-primary" type="submit" id="formSubmit">Simpan</button>
          </div>
        </form>
      </div>
    </div>

    <div class="toast hidden" id="toast"></div>
    <script src="script.js"></script>
  </body>
</html>
