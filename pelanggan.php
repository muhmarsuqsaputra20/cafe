<?php
require "cek_login.php";
require "koneksi.php";
require "fungsi.php";

// Proses Tambah Pelanggan
if (isset($_POST['tambah'])) {
    $nama = trim($_POST['nama']);
    $no_hp = trim($_POST['no_hp']);
    $alamat = trim($_POST['alamat']);
    
    if ($nama !== "") {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO pelanggan (nama, no_hp, alamat) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sss", $nama, $no_hp, $alamat);
        mysqli_stmt_execute($stmt);
        header("Location: pelanggan.php?sukses=tambah");
        exit;
    }
}

// Proses Edit Pelanggan
if (isset($_POST['edit'])) {
    $id = (int) $_POST['id'];
    $nama = trim($_POST['nama']);
    $no_hp = trim($_POST['no_hp']);
    $alamat = trim($_POST['alamat']);
    
    $stmt = mysqli_prepare($koneksi, "UPDATE pelanggan SET nama = ?, no_hp = ?, alamat = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "sssi", $nama, $no_hp, $alamat, $id);
    mysqli_stmt_execute($stmt);
    header("Location: pelanggan.php?sukses=edit");
    exit;
}

// Proses Hapus Pelanggan
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM pelanggan WHERE id = $id");
    header("Location: pelanggan.php?sukses=hapus");
    exit;
}

$daftar_pelanggan = mysqli_query($koneksi, "SELECT * FROM pelanggan ORDER BY nama");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Pelanggan - Cafe</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg-body: #0f172a; --bg-card: #1e293b; --bg-hover: #334155;
      --primary: #6366f1; --primary-hover: #4f46e5; --success: #10b981; --danger: #ef4444;
      --text-main: #f8fafc; --text-muted: #94a3b8; --border-color: #334155;
      --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.3);
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg-body); color: var(--text-main); display: flex; min-height: 100vh; }
    
    .sidebar { width: 260px; background: var(--bg-card); border-right: 1px solid var(--border-color); padding: 24px; display: flex; flex-direction: column; gap: 8px; z-index: 100; }
    .sidebar h1 { font-size: 22px; font-weight: 800; margin-bottom: 32px; color: var(--primary); display: flex; align-items: center; gap: 10px; }
    .sidebar a { display: flex; align-items: center; gap: 12px; padding: 14px 16px; border-radius: 12px; color: var(--text-muted); text-decoration: none; font-weight: 600; font-size: 15px; transition: all 0.2s; }
    .sidebar a:hover { background-color: var(--bg-hover); color: var(--text-main); }
    .sidebar a.aktif { background-color: var(--primary); color: white; box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3); }
    .sidebar a.keluar { color: #f87171; margin-top: auto; }
    .sidebar a.keluar:hover { background-color: rgba(248, 113, 113, 0.1); }

    .main-content { flex: 1; padding: 32px; overflow-y: auto; }
    .header-atas { display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; }
    .header-atas h2 { font-size: 28px; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px; }
    .user-info { display: flex; align-items: center; gap: 10px; font-size: 14px; color: var(--text-main); font-weight: 700; background: rgba(99, 102, 241, 0.15); padding: 8px 16px; border-radius: 20px; border: 1px solid rgba(99, 102, 241, 0.3); }

    .card { background: var(--bg-card); border-radius: 20px; padding: 24px; box-shadow: var(--shadow-sm); margin-bottom: 24px; border: 1px solid var(--border-color); }
    .card h3 { font-size: 18px; font-weight: 800; margin-bottom: 16px; border-bottom: 2px solid var(--border-color); padding-bottom: 12px; color: var(--text-main); }
    
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    @media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } }
    
    .form-group { display: flex; flex-direction: column; gap: 6px; }
    .form-group label { font-size: 13px; font-weight: 600; color: var(--text-muted); }
    .form-group input, .form-group textarea {
      padding: 12px; border: 2px solid var(--border-color); background: var(--bg-body); color: var(--text-main);
      border-radius: 10px; font-family: inherit; font-size: 14px; outline: none; transition: border 0.2s;
    }
    .form-group input:focus, .form-group textarea:focus { border-color: var(--primary); }
    .form-group textarea { resize: vertical; min-height: 80px; }
    
    .btn-tambah {
      background: var(--primary); color: white; border: none; padding: 14px 24px; border-radius: 10px;
      font-weight: 700; font-size: 14px; cursor: pointer; transition: background 0.2s; grid-column: 1 / -1;
    }
    .btn-tambah:hover { background: var(--primary-hover); }

    .table-wrapper { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
    table { width: 100%; border-collapse: collapse; min-width: 600px; }
    table th { text-align: left; padding: 12px; font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; border-bottom: 2px solid var(--border-color); }
    table td { padding: 16px 12px; font-size: 14px; border-bottom: 1px solid var(--border-color); color: var(--text-main); vertical-align: middle; }
    table tbody tr:hover { background-color: rgba(255,255,255,0.02); }
    
    .btn-aksi { text-decoration: none; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 700; transition: all 0.2s; display: inline-block; }
    .btn-hapus { background: rgba(239, 68, 68, 0.15); color: #f87171; }
    .btn-hapus:hover { background: rgba(239, 68, 68, 0.3); }
    
    .alert { padding: 16px; border-radius: 12px; margin-bottom: 24px; font-weight: 600; background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3); }
    .sepi { text-align: center; padding: 40px; color: var(--text-muted); font-style: italic; }

    .bottom-nav { display: none; }
    @media (max-width: 768px) {
      body { flex-direction: column; padding-bottom: 80px; }
      .sidebar { display: none; }
      .bottom-nav { display: flex; position: fixed; bottom: 0; left: 0; right: 0; background: rgba(30, 41, 59, 0.95); backdrop-filter: blur(10px); border-top: 1px solid var(--border-color); padding: 10px 16px; justify-content: space-around; align-items: center; z-index: 1000; box-shadow: 0 -4px 12px rgba(0,0,0,0.3); }
      .bottom-nav a { display: flex; flex-direction: column; align-items: center; gap: 4px; text-decoration: none; color: var(--text-muted); font-size: 11px; font-weight: 600; }
      .bottom-nav a.aktif { color: var(--primary); }
      .bottom-nav a span.icon { font-size: 20px; }
      .header-atas { flex-direction: column; align-items: flex-start; gap: 12px; margin-bottom: 24px; }
      .main-content { padding: 20px; }
      .card { padding: 20px; border-radius: 16px; }
    }
  </style>
</head>
<body>
  <aside class="sidebar">
    <h1>☕ POS CAFE</h1>
    <a href="kasir.php">🏠 Kasir</a>
    <a href="kelola.php">📋 Kelola Menu</a>
    <a href="qr.php">📱 QR Meja</a>
    <a href="laporan.php">📊 Laporan</a>
    <a href="sesi_kasir.php">💼 Sesi Kasir</a>
    <a href="stok.php">📦 Manajemen Stok</a>
    <a class="aktif" href="pelanggan.php">👥 Data Pelanggan</a>
    <a href="logout.php" class="keluar">🚪 Keluar</a>
  </aside>

  <main class="main-content">
    <div class="header-atas">
      <h2>Data Pelanggan</h2>
      <div class="user-info">👤 Kasir</div>
    </div>

    <?php if (isset($_GET['sukses'])) : ?>
      <div class="alert">✅ Berhasil! Data pelanggan telah diperbarui.</div>
    <?php endif; ?>

    <div class="card">
      <h3>➕ Tambah Pelanggan Baru</h3>
      <form method="post" class="form-grid">
        <div class="form-group">
          <label>Nama Lengkap</label>
          <input type="text" name="nama" placeholder="Contoh: Budi Santoso" required>
        </div>
        <div class="form-group">
          <label>No. HP / WhatsApp</label>
          <input type="text" name="no_hp" placeholder="Contoh: 081234567890">
        </div>
        <div class="form-group" style="grid-column: 1 / -1;">
          <label>Alamat (Opsional)</label>
          <textarea name="alamat" placeholder="Contoh: Jl. Merdeka No. 10"></textarea>
        </div>
        <button type="submit" name="tambah" class="btn-tambah">Simpan Pelanggan</button>
      </form>
    </div>

    <div class="card">
      <h3>📋 Daftar Pelanggan</h3>
      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>No</th>
              <th>Nama</th>
              <th>No. HP</th>
              <th>Alamat</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (mysqli_num_rows($daftar_pelanggan) === 0) : ?>
              <tr><td colspan="5" class="sepi">Belum ada data pelanggan.</td></tr>
            <?php endif; ?>
            <?php $no = 1; while ($p = mysqli_fetch_assoc($daftar_pelanggan)) : ?>
              <tr>
                <td><?= $no++ ?></td>
                <td style="font-weight: 700;"><?= e($p['nama']) ?></td>
                <td><?= e($p['no_hp'] ?? '-') ?></td>
                <td><?= e($p['alamat'] ?? '-') ?></td>
                <td>
                  <a href="pelanggan.php?hapus=<?= $p['id'] ?>" class="btn-aksi btn-hapus" onclick="return confirm('Yakin ingin menghapus pelanggan ini?')">Hapus</a>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <nav class="bottom-nav">
    <a href="kasir.php"><span class="icon">🏠</span>Kasir</a>
    <a href="kelola.php"><span class="icon">📋</span>Menu</a>
    <a href="qr.php"><span class="icon">📱</span>QR</a>
    <a href="laporan.php"><span class="icon">📊</span>Laporan</a>
    <a href="sesi_kasir.php"><span class="icon">💼</span>Sesi</a>
  </nav>
<script src="tampilan.js?v=<?= filemtime(__DIR__ . '/tampilan.js') ?>"></script>
</body>
</html>