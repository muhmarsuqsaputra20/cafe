<?php
require "cek_login.php";
require "koneksi.php";
require "fungsi.php";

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
  <!-- Auto refresh setiap 15 detik -->
  <meta http-equiv="refresh" content="15">
  <title>Kasir - Cafe</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background-color: #f1f5f9;
      color: #0f172a;
      padding-bottom: 50px;
    }
    
    /* HEADER NAVIGASI */
    header {
      background-color: #0f172a;
      color: white;
      padding: 16px 24px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    header h1 { font-size: 20px; font-weight: 700; display: flex; align-items: center; gap: 10px; }
    .dot-live { width: 10px; height: 10px; background-color: #22c55e; border-radius: 50%; display: inline-block; animation: pulse 2s infinite; }
    @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.5; } 100% { opacity: 1; } }
    
    nav { display: flex; gap: 8px; }
    nav a {
      color: #cbd5e1;
      text-decoration: none;
      font-size: 14px;
      font-weight: 500;
      padding: 8px 16px;
      border-radius: 8px;
      transition: all 0.2s;
    }
    nav a:hover { background-color: rgba(255,255,255,0.1); color: white; }
    nav a.aktif { background-color: white; color: #0f172a; font-weight: 700; }

    /* STATISTIK KARTU */
    .angka {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 16px;
      padding: 24px;
      max-width: 1400px;
      margin: 0 auto;
    }
    .angka > div {
      background: white;
      padding: 20px;
      border-radius: 16px;
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
      border: 1px solid #e2e8f0;
    }
    .angka span { font-size: 13px; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
    .angka strong { display: block; font-size: 28px; font-weight: 800; color: #0f172a; margin-top: 8px; }

    /* GRID PESANAN */
    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
      gap: 20px;
      padding: 0 24px;
      max-width: 1400px;
      margin: 0 auto;
    }
    .kotak {
      background: white;
      border-radius: 16px;
      padding: 20px;
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
      border: 1px solid #e2e8f0;
      position: relative;
      transition: transform 0.2s, box-shadow 0.2s;
    }
    .kotak:hover { transform: translateY(-2px); box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); }
    
    /* Warna Aksen Berdasarkan Status */
    .kotak.baru { border-left: 6px solid #f59e0b; }
    .kotak.diproses { border-left: 6px solid #3b82f6; }

    .judul { display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px; }
    .judul h2 { font-size: 20px; font-weight: 800; color: #0f172a; }
    .judul em { 
      font-size: 11px; font-weight: 700; text-transform: uppercase; font-style: normal;
      padding: 4px 10px; border-radius: 20px; letter-spacing: 0.5px;
    }
    .kotak.baru .judul em { background: #fef3c7; color: #d97706; }
    .kotak.diproses .judul em { background: #dbeafe; color: #2563eb; }

    .kecil { font-size: 13px; color: #64748b; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px dashed #cbd5e1; }
    
    ul { list-style: none; margin-bottom: 12px; }
    ul li { display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 6px; color: #334155; }
    ul li.pajak { color: #64748b; font-size: 13px; padding-top: 6px; border-top: 1px dashed #cbd5e1; margin-top: 6px; }
    
    .catatan {
      background: #fffbeb; color: #b45309; padding: 8px 12px; border-radius: 8px;
      font-size: 13px; margin-bottom: 12px; border: 1px solid #fde68a;
    }

    .total { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; margin-top: 12px; }
    .total span { font-size: 13px; color: #64748b; font-weight: 600; text-transform: uppercase; }
    .total strong { font-size: 22px; font-weight: 800; color: #0f172a; }

    /* TOMBOL AKSI */
    form { display: flex; flex-direction: column; gap: 8px; }
    button {
      width: 100%; padding: 12px; border: none; border-radius: 10px; font-size: 14px;
      font-weight: 700; cursor: pointer; transition: all 0.2s; font-family: 'Plus Jakarta Sans', sans-serif;
    }
    .btn-proses { background-color: #0f172a; color: white; }
    .btn-proses:hover { background-color: #1e293b; }
    .btn-selesai { background-color: #22c55e; color: white; }
    .btn-selesai:hover { background-color: #16a34a; }
    
    .btn-struk {
      display: block; text-align: center; width: 100%; padding: 12px;
      background-color: white; color: #0f172a; border: 2px solid #e2e8f0;
      border-radius: 10px; font-size: 14px; font-weight: 700; text-decoration: none;
      transition: all 0.2s;
    }
    .btn-struk:hover { background-color: #f8fafc; border-color: #cbd5e1; }

    .sepi { text-align: center; color: #94a3b8; font-size: 16px; padding: 50px; font-style: italic; }
  </style>
</head>
<body>
  <header>
    <h1>☕ Pesanan Masuk <span class="dot-live"></span></h1>
    <nav>
      <a class="aktif" href="kasir.php">Kasir</a>
      <a href="kelola.php">Kelola Menu</a>
      <a href="qr.php">QR Meja</a>
      <?php if (file_exists(__DIR__ . "/laporan.php")) : ?><a href="laporan.php">Laporan</a><?php endif; ?>
      <a href="logout.php" style="color:#f87171;">Keluar</a>
    </nav>
  </header>

  <div class="angka">
    <div><span>Pesanan Baru</span><strong style="color:#d97706;"><?= $baru ?></strong></div>
    <div><span>Sedang Diproses</span><strong style="color:#2563eb;"><?= count($pesanan) - $baru ?></strong></div>
    <div><span>Selesai Hari Ini</span><strong style="color:#16a34a;"><?= (int) $hari["jumlah"] ?></strong></div>
    <div><span>Pendapatan Hari Ini</span><strong><?= rupiah($hari["omzet"]) ?></strong></div>
  </div>

  <?php if (!$pesanan) : ?><p class="sepi">Belum ada pesanan aktif saat ini.</p><?php endif; ?>

  <div class="grid">
    <?php foreach ($pesanan as $p) : ?>
      <article class="kotak <?= $p["status"] === "baru" ? "baru" : "diproses" ?>">
        <div class="judul">
          <h2>Meja <?= (int) $p["meja"] ?></h2>
          <em><?= e($p["status"]) ?></em>
        </div>
        <p class="kecil">#<?= (int) $p["id"] ?> · <?= date("H:i", strtotime($p["dibuat"])) ?><?= $p["nama"] !== "" ? " · " . e($p["nama"]) : "" ?></p>
        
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
        
        <!-- Tombol Cetak Struk -->
        <a href="struk.php?id=<?= (int) $p["id"] ?>" target="_blank" class="btn-struk" style="margin-top:8px;">
          🖨️ Cetak Struk
        </a>
      </article>
    <?php endforeach; ?>
  </div>
</body>
</html>