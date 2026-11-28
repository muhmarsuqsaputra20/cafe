<?php
require "cek_login.php";
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION["csrf"])) $_SESSION["csrf"] = bin2hex(random_bytes(32));
require "koneksi.php";
require "fungsi.php";

$sesi_aktif = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT kasir, nama_lengkap, id_pegawai FROM sesi_kasir WHERE status = 'buka' ORDER BY id DESC LIMIT 1"));
$nama_kasir = $sesi_aktif && $sesi_aktif['nama_lengkap'] ? $sesi_aktif['nama_lengkap'] : ($sesi_aktif ? $sesi_aktif['kasir'] : 'Belum Buka Sesi');
$id_kasir = $sesi_aktif && $sesi_aktif['id_pegawai'] ? $sesi_aktif['id_pegawai'] : '';

$data = mysqli_query($koneksi, "SELECT * FROM pesanan WHERE status != 'selesai' ORDER BY id");
$pesanan = mysqli_fetch_all($data, MYSQLI_ASSOC);
$hari = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(*) AS jumlah, COALESCE(SUM(total), 0) AS omzet FROM pesanan WHERE status = 'selesai' AND DATE(dibuat) = CURDATE()"));
$baru = count(array_filter($pesanan, fn($p) => $p["status"] === "baru"));

$detail = mysqli_prepare($koneksi,
    "SELECT m.nama, d.jumlah, d.harga FROM detail_pesanan d JOIN menu m ON m.id = d.menu_id WHERE d.pesanan_id = ?");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="refresh" content="15">
  <title>Kasir - Cafe</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg-body: #0f172a; --bg-card: #1e293b; --bg-hover: #334155;
      --primary: #6366f1; --primary-hover: #4f46e5; --success: #10b981;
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
    
    .user-info { display: flex; align-items: center; gap: 10px; font-size: 14px; color: var(--text-main); font-weight: 700; background: rgba(99, 102, 241, 0.15); padding: 8px 16px; border-radius: 20px; box-shadow: var(--shadow-sm); border: 1px solid rgba(99, 102, 241, 0.3); }
    .user-info span.status { width: 8px; height: 8px; background: var(--success); border-radius: 50%; display: inline-block; animation: pulse 2s infinite; }
    @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.4; } 100% { opacity: 1; } }

    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 32px; }
    .stat-card { background: var(--bg-card); padding: 24px; border-radius: 20px; box-shadow: var(--shadow-sm); border: 1px solid var(--border-color); position: relative; overflow: hidden; transition: transform 0.2s; }
    .stat-card:hover { transform: translateY(-2px); }
    .stat-card span { font-size: 13px; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
    .stat-card strong { display: block; font-size: 32px; font-weight: 800; color: var(--text-main); margin-top: 8px; }

    .menu-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 24px; }
    .kotak { background: var(--bg-card); border-radius: 20px; padding: 24px; box-shadow: var(--shadow-sm); border: 1px solid var(--border-color); transition: all 0.2s; }
    .kotak:hover { box-shadow: 0 10px 15px -3px rgba(0,0,0,0.3); transform: translateY(-2px); border-color: #475569; }
    .kotak.baru { border-left: 4px solid #f59e0b; }
    .kotak.diproses { border-left: 4px solid var(--primary); }

    .judul { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
    .judul h3 { font-size: 20px; font-weight: 800; color: var(--text-main); }
    .judul em { font-size: 11px; font-weight: 800; text-transform: uppercase; font-style: normal; padding: 6px 14px; border-radius: 20px; letter-spacing: 0.5px; }
    .kotak.baru .judul em { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }
    .kotak.diproses .judul em { background: rgba(99, 102, 241, 0.15); color: #818cf8; }

    .kecil { font-size: 13px; color: var(--text-muted); margin-bottom: 16px; padding-bottom: 16px; border-bottom: 1px dashed var(--border-color); font-weight: 500; }
    ul { list-style: none; margin-bottom: 16px; }
    ul li { display: flex; justify-content: space-between; font-size: 15px; margin-bottom: 10px; color: var(--text-main); font-weight: 500; }
    ul li.pajak { color: var(--text-muted); font-size: 13px; padding-top: 10px; border-top: 1px dashed var(--border-color); margin-top: 10px; }
    .catatan { background: rgba(245, 158, 11, 0.1); color: #fbbf24; padding: 12px; border-radius: 12px; font-size: 13px; margin-bottom: 16px; border: 1px solid rgba(245, 158, 11, 0.2); font-weight: 500; }
    .total { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
    .total span { font-size: 13px; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
    .total strong { font-size: 24px; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px; }

    form { display: flex; flex-direction: column; gap: 12px; }
    button { width: 100%; padding: 14px; border: none; border-radius: 12px; font-size: 15px; font-weight: 700; cursor: pointer; transition: all 0.2s; font-family: 'Plus Jakarta Sans', sans-serif; }
    .btn-proses { background: var(--primary); color: white; box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3); }
    .btn-proses:hover { background: var(--primary-hover); transform: translateY(-1px); }
    .btn-selesai { background: var(--success); color: white; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3); }
    .btn-selesai:hover { background: #059669; transform: translateY(-1px); }
    .btn-struk { display: block; text-align: center; width: 100%; padding: 14px; background-color: transparent; color: var(--text-main); border: 2px solid var(--border-color); border-radius: 12px; font-size: 15px; font-weight: 700; text-decoration: none; transition: all 0.2s; }
    .btn-struk:hover { background-color: var(--bg-hover); border-color: #475569; }
    .sepi { text-align: center; color: var(--text-muted); font-size: 16px; padding: 60px; font-style: italic; }

    .bottom-nav { display: none; }
    @media (max-width: 768px) {
      body { flex-direction: column; padding-bottom: 80px; }
      .sidebar { display: none; }
      .bottom-nav { display: flex; position: fixed; bottom: 0; left: 0; right: 0; background: rgba(30, 41, 59, 0.95); backdrop-filter: blur(10px); border-top: 1px solid var(--border-color); padding: 10px 16px; justify-content: space-around; align-items: center; z-index: 1000; box-shadow: 0 -4px 12px rgba(0,0,0,0.3); }
      .bottom-nav a { display: flex; flex-direction: column; align-items: center; gap: 4px; text-decoration: none; color: var(--text-muted); font-size: 11px; font-weight: 600; }
      .bottom-nav a.aktif { color: var(--primary); }
      .bottom-nav a span.icon { font-size: 20px; }
      .header-atas { flex-direction: column; align-items: flex-start; gap: 12px; margin-bottom: 24px; }
      .header-atas h2 { font-size: 24px; }
      .main-content { padding: 20px; }
      .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
      .stat-card { padding: 16px; border-radius: 16px; }
      .stat-card span { font-size: 11px; }
      .stat-card strong { font-size: 24px; }
      .menu-grid { grid-template-columns: 1fr; }
      .kotak { padding: 20px; border-radius: 16px; }
    }
  </style>
</head>
<body>
  <aside class="sidebar">
    <h1>☕ POS CAFE</h1>
    <a class="aktif" href="kasir.php">🏠 Kasir</a>
    <a href="pos.php">🛒 Order Kasir</a>
    <a href="kelola.php">📋 Kelola Menu</a>
    <a href="qr.php">📱 QR Meja</a>
    <a href="laporan.php">📊 Laporan</a>
    <a href="sesi_kasir.php">💼 Sesi Kasir</a>
    <a href="stok.php">📦 Manajemen Stok</a>
    <a href="pelanggan.php">👥 Data Pelanggan</a>
    <a href="profil.php">👤 Profil</a>
    <a href="logout.php" class="keluar">🚪 Keluar</a>
  </aside>

  <main class="main-content">
    <div class="header-atas">
      <h2>Pesanan Masuk</h2>
      <div class="user-info">
        <span class="status"></span>
        <?= e($nama_kasir) ?> <?= $id_kasir ? '(' . e($id_kasir) . ')' : '' ?>
      </div>
    </div>

    <div class="stats-grid">
      <div class="stat-card"><span>Pesanan Baru</span><strong style="color:#f59e0b;"><?= $baru ?></strong></div>
      <div class="stat-card"><span>Sedang Diproses</span><strong style="color:var(--primary);"><?= count($pesanan) - $baru ?></strong></div>
      <div class="stat-card"><span>Selesai Hari Ini</span><strong style="color:var(--success);"><?= (int) $hari["jumlah"] ?></strong></div>
      <div class="stat-card"><span>Pendapatan Hari Ini</span><strong><?= rupiah($hari["omzet"]) ?></strong></div>
    </div>

    <?php if (!$pesanan) : ?><p class="sepi">Belum ada pesanan aktif saat ini.</p><?php endif; ?>

    <div class="menu-grid">
      <?php foreach ($pesanan as $p) : ?>
        <article class="kotak <?= $p["status"] === "baru" ? "baru" : "diproses" ?>">
          <div class="judul">
            <h3>Meja <?= (int) $p["meja"] ?></h3>
            <em><?= e($p["status"]) ?></em>
          </div>
          <p class="kecil">#<?= (int) $p["id"] ?> · <?= date("H:i", strtotime($p["dibuat"])) ?><?= $p["nama"] !== "" ? " · " . e($p["nama"]) : "" ?></p>
          
          <div style="margin-bottom:12px;">
            <?php 
            $tipe = $p["tipe_order"] ?? "Dine In";
            $ikon = $tipe === "Take Away" ? "🛍️" : ($tipe === "Delivery" ? "🛵" : "🍽️");
            $warna = $tipe === "Take Away" ? "rgba(16,185,129,0.15); color:#34d399;" : ($tipe === "Delivery" ? "rgba(245,158,11,0.15); color:#fbbf24;" : "rgba(99,102,241,0.15); color:#818cf8;");
            ?>
            <span style="display:inline-block; padding:4px 10px; border-radius:20px; font-size:11px; font-weight:700; background:<?= $warna ?>">
              <?= $ikon ?> <?= e($tipe) ?>
            </span>
          </div>
          
          <ul>
            <?php
            mysqli_stmt_bind_param($detail, "i", $p["id"]);
            mysqli_stmt_execute($detail);
            $baris = mysqli_stmt_get_result($detail);
            while ($d = mysqli_fetch_assoc($baris)) : ?>
              <li><span><?= (int) $d["jumlah"] ?> × <?= e($d["nama"]) ?></span><span>Rp <?= number_format($d["jumlah"] * $d["harga"], 0, ",", ".") ?></span></li>
            <?php endwhile; ?>
            <?php if ($p["pajak"] > 0) : ?><li class="pajak"><span>Pajak</span><span>Rp <?= number_format($p["pajak"], 0, ",", ".") ?></span></li><?php endif; ?>
          </ul>

          <?php if ($p["catatan"] !== "") : ?><p class="catatan">📝 <?= e($p["catatan"]) ?></p><?php endif; ?>
          
          <div class="total">
            <span><?= e($p["pembayaran"]) ?></span>
            <strong><?= rupiah($p["total"]) ?></strong>
          </div>

          <form method="post" action="status.php">
            <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">
            <input type="hidden" name="id" value="<?= (int) $p["id"] ?>">
            <?php if ($p["status"] === "baru") : ?>
              <button class="btn-proses" name="status" value="diproses">Proses Pesanan ➔</button>
            <?php else : ?>
              <button class="btn-selesai" name="status" value="selesai">Selesai &amp; Dibayar ✓</button>
            <?php endif; ?>
          </form>
          
          <a href="struk.php?id=<?= (int) $p["id"] ?>" target="_blank" class="btn-struk" style="margin-top:12px;">🖨️ Cetak Struk</a>
        </article>
      <?php endforeach; ?>
    </div>
  </main>

  <nav class="bottom-nav">
    <a class="aktif" href="kasir.php"><span class="icon">🏠</span>Kasir</a>
    <a href="kelola.php"><span class="icon">📋</span>Menu</a>
    <a href="qr.php"><span class="icon">📱</span>QR</a>
    <a href="laporan.php"><span class="icon">📊</span>Laporan</a>
    <a href="sesi_kasir.php"><span class="icon">💼</span>Sesi</a>
  </nav>
</body>
</html>