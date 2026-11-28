<?php
require "cek_login.php";
require "koneksi.php";
require "fungsi.php";

// Proses Tambah Menu
if (isset($_POST['tambah'])) {
    $nama = trim($_POST['nama']);
    $harga = (int) $_POST['harga'];
    $kategori = $_POST['kategori'];
    $deskripsi = trim($_POST['deskripsi']);
    
    if ($nama !== "" && $harga > 0) {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO menu (nama, harga, kategori, deskripsi) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "siss", $nama, $harga, $kategori, $deskripsi);
        mysqli_stmt_execute($stmt);
        header("Location: kelola.php?sukses=tambah");
        exit;
    }
}

// Proses Hapus Menu
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM menu WHERE id = $id");
    header("Location: kelola.php?sukses=hapus");
    exit;
}

$daftar_menu = mysqli_query($koneksi, "SELECT * FROM menu ORDER BY kategori, nama");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Menu - Cafe</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; color: #0f172a; padding-bottom: 50px; }
    
    /* HEADER */
    header {
      background-color: #0f172a; color: white; padding: 16px 24px;
      display: flex; justify-content: space-between; align-items: center;
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    header h1 { font-size: 20px; font-weight: 700; display: flex; align-items: center; gap: 10px; }
    nav { display: flex; gap: 8px; }
    nav a {
      color: #cbd5e1; text-decoration: none; font-size: 14px; font-weight: 500;
      padding: 8px 16px; border-radius: 8px; transition: all 0.2s;
    }
    nav a:hover { background-color: rgba(255,255,255,0.1); color: white; }
    nav a.aktif { background-color: white; color: #0f172a; font-weight: 700; }

    .container { max-width: 1000px; margin: 24px auto; padding: 0 16px; }

    /* NOTIFIKASI */
    .alert {
      padding: 16px; border-radius: 12px; margin-bottom: 24px; font-weight: 600;
      display: flex; align-items: center; gap: 8px;
    }
    .alert-sukses { background: #dcfce7; color: #16a34a; border: 1px solid #bbf7d0; }

    /* FORM TAMBAH */
    .card { background: white; border-radius: 16px; padding: 24px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom: 24px; border: 1px solid #e2e8f0; }
    .card h2 { font-size: 18px; font-weight: 800; margin-bottom: 16px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px; }
    
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    @media (max-width: 600px) { .form-grid { grid-template-columns: 1fr; } }
    
    .form-group { display: flex; flex-direction: column; gap: 6px; }
    .form-group label { font-size: 13px; font-weight: 600; color: #475569; }
    .form-group input, .form-group select {
      padding: 12px; border: 2px solid #e2e8f0; border-radius: 10px; font-family: inherit; font-size: 14px; outline: none; transition: border 0.2s;
    }
    .form-group input:focus, .form-group select:focus { border-color: #3b82f6; }
    
    .btn-tambah {
      background: #0f172a; color: white; border: none; padding: 12px 24px; border-radius: 10px;
      font-weight: 700; font-size: 14px; cursor: pointer; transition: background 0.2s; margin-top: 16px; grid-column: 1 / -1;
    }
    .btn-tambah:hover { background: #2563eb; }

    /* TABEL MENU */
    table { width: 100%; border-collapse: collapse; }
    table th { text-align: left; padding: 12px; font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase; border-bottom: 2px solid #e2e8f0; }
    table td { padding: 16px 12px; font-size: 14px; border-bottom: 1px solid #f1f5f9; color: #334155; vertical-align: middle; }
    table tbody tr:hover { background-color: #f8fafc; }
    
    .badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; }
    .badge-makanan { background: #fef3c7; color: #d97706; }
    .badge-minuman { background: #dbeafe; color: #2563eb; }
    
    .btn-aksi {
      text-decoration: none; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 700; transition: all 0.2s;
    }
    .btn-hapus { background: #fee2e2; color: #ef4444; }
    .btn-hapus:hover { background: #fecaca; }
    
    .sepi { text-align: center; padding: 40px; color: #94a3b8; font-style: italic; }
  </style>
</head>
<body>
  <header>
    <h1>☕ Kasir Cafe</h1>
    <nav>
      <a href="kasir.php">Kasir</a>
      <a class="aktif" href="kelola.php">Kelola Menu</a>
      <a href="qr.php">QR Meja</a>
      <a href="laporan.php">Laporan</a>
      <a href="logout.php" style="color:#f87171;">Keluar</a>
    </nav>
  </header>

  <div class="container">
    <?php if (isset($_GET['sukses'])) : ?>
      <div class="alert alert-sukses">
        ✅ Berhasil! Perubahan pada menu telah disimpan.
      </div>
    <?php endif; ?>

    <div class="card">
      <h2>➕ Tambah Menu Baru</h2>
      <form method="post">
        <div class="form-grid">
          <div class="form-group">
            <label>Nama Menu</label>
            <input type="text" name="nama" placeholder="Contoh: Es Kopi Susu" required>
          </div>
          <div class="form-group">
            <label>Harga (Rp)</label>
            <input type="number" name="harga" placeholder="Contoh: 18000" required min="1000">
          </div>
          <div class="form-group">
            <label>Kategori</label>
            <select name="kategori" required>
              <option value="Minuman">Minuman</option>
              <option value="Makanan">Makanan</option>
            </select>
          </div>
          <div class="form-group">
            <label>Deskripsi (Opsional)</label>
            <input type="text" name="deskripsi" placeholder="Deskripsi singkat menu">
          </div>
          <button type="submit" name="tambah" class="btn-tambah">Simpan Menu Baru</button>
        </div>
      </form>
    </div>

    <div class="card">
      <h2>📋 Daftar Menu Saat Ini</h2>
      <table>
        <thead>
          <tr>
            <th>No</th>
            <th>Nama Menu</th>
            <th>Kategori</th>
            <th>Harga</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (mysqli_num_rows($daftar_menu) === 0) : ?>
            <tr><td colspan="5" class="sepi">Belum ada menu yang terdaftar.</td></tr>
          <?php endif; ?>
          <?php $no = 1; while ($m = mysqli_fetch_assoc($daftar_menu)) : ?>
            <tr>
              <td><?= $no++ ?></td>
              <td style="font-weight: 700; color: #0f172a;"><?= e($m['nama']) ?></td>
              <td>
                <span class="badge <?= $m['kategori'] === 'Makanan' ? 'badge-makanan' : 'badge-minuman' ?>">
                  <?= e($m['kategori']) ?>
                </span>
              </td>
              <td style="font-weight: 600;"><?= rupiah($m['harga']) ?></td>
              <td>
                <a href="kelola.php?hapus=<?= $m['id'] ?>" class="btn-aksi btn-hapus" onclick="return confirm('Yakin ingin menghapus menu ini?')">Hapus</a>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>