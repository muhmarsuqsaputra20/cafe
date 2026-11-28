<<<<<<< HEAD
<?php
require "koneksi.php";
require "fungsi.php";

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id < 1) {
    header("Location: pilih_meja.php");
    exit;
}

$stmt = mysqli_prepare($koneksi, "SELECT * FROM pesanan WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$pesanan) {
    die("Pesanan tidak ditemukan.");
}

$stmt_detail = mysqli_prepare($koneksi, "SELECT m.nama, d.jumlah, d.harga FROM detail_pesanan d JOIN menu m ON m.id = d.menu_id WHERE d.pesanan_id = ?");
mysqli_stmt_bind_param($stmt_detail, "i", $id);
mysqli_stmt_execute($stmt_detail);
$detail = mysqli_fetch_all(mysqli_stmt_get_result($stmt_detail), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="refresh" content="5">
  <title>Status Pesanan #<?= $id ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; color: #0f172a; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
    .card { background: white; border-radius: 20px; padding: 30px; max-width: 450px; width: 100%; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1); text-align: center; }
    .ikon-status { font-size: 60px; margin-bottom: 16px; animation: float 3s ease-in-out infinite; }
    @keyframes float { 0% { transform: translateY(0px); } 50% { transform: translateY(-10px); } 100% { transform: translateY(0px); } }
    h1 { font-size: 22px; font-weight: 800; margin-bottom: 8px; }
    p.sub { color: #64748b; font-size: 14px; margin-bottom: 24px; }
    .status-badge { display: inline-block; padding: 10px 20px; border-radius: 30px; font-weight: 700; font-size: 16px; margin-bottom: 24px; }
    .status-baru { background: #fef3c7; color: #d97706; }
    .status-diproses { background: #dbeafe; color: #2563eb; }
    .status-selesai { background: #dcfce7; color: #16a34a; }
    .detail-pesanan { text-align: left; background: #f8fafc; padding: 16px; border-radius: 12px; margin-bottom: 24px; }
    .detail-pesanan .item { display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 8px; color: #334155; }
    .detail-pesanan .total { border-top: 1px dashed #cbd5e1; padding-top: 12px; margin-top: 12px; font-weight: 800; font-size: 16px; display: flex; justify-content: space-between; }
    .info-meja { font-size: 14px; color: #64748b; margin-bottom: 24px; }
    .btn-kembali { display: inline-block; padding: 12px 24px; background: #0f172a; color: white; text-decoration: none; border-radius: 12px; font-weight: 700; font-size: 14px; transition: background 0.2s; width: 100%; }
    .btn-kembali:hover { background: #1e293b; }
  </style>
</head>
<body>
  <div class="card">
    <?php if ($pesanan['status'] === 'baru') : ?>
      <div class="ikon-status">⏳</div>
      <h1>Pesanan Diterima!</h1>
      <p class="sub">Mohon tunggu sebentar, pesanan Anda sedang mengantre untuk diproses.</p>
      <div class="status-badge status-baru">Menunggu Konfirmasi Kasir</div>
    <?php elseif ($pesanan['status'] === 'diproses') : ?>
      <div class="ikon-status">👨‍🍳</div>
      <h1>Sedang Disiapkan!</h1>
      <p class="sub">Pesanan Anda sedang disiapkan oleh tim dapur kami.</p>
      <div class="status-badge status-diproses">Sedang Diproses</div>
    <?php else : ?>
      <div class="ikon-status">✅</div>
      <h1>Pesanan Siap!</h1>
      <p class="sub">Pesanan Anda sudah selesai dan siap diantar ke meja Anda.</p>
      <div class="status-badge status-selesai">Selesai</div>
    <?php endif; ?>

    <div class="info-meja">
      Nomor Pesanan: <strong>#<?= $id ?></strong> · Meja <strong><?= $pesanan['meja'] ?></strong>
    </div>

    <div class="detail-pesanan">
      <?php foreach ($detail as $d) : ?>
        <div class="item">
          <span><?= $d['jumlah'] ?>x <?= e($d['nama']) ?></span>
          <span>Rp <?= number_format($d['jumlah'] * $d['harga'], 0, ',', '.') ?></span>
        </div>
      <?php endforeach; ?>
      <div class="total">
        <span>Total</span>
        <span><?= rupiah($pesanan['total']) ?></span>
      </div>
    </div>

    <?php if ($pesanan['status'] === 'selesai') : ?>
      <a href="menu.php?meja=<?= $pesanan['meja'] ?>" class="btn-kembali">Pesan Lagi</a>
    <?php else : ?>
      <p style="font-size: 12px; color: #94a3b8; margin-top: 16px;">Halaman ini akan memperbarui otomatis setiap 5 detik.</p>
    <?php endif; ?>
  </div>
</body>
=======
<?php
require "koneksi.php";
require "fungsi.php";

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id < 1) {
    header("Location: pilih_meja.php");
    exit;
}

$stmt = mysqli_prepare($koneksi, "SELECT * FROM pesanan WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$pesanan) {
    die("Pesanan tidak ditemukan.");
}

$stmt_detail = mysqli_prepare($koneksi, "SELECT m.nama, d.jumlah, d.harga FROM detail_pesanan d JOIN menu m ON m.id = d.menu_id WHERE d.pesanan_id = ?");
mysqli_stmt_bind_param($stmt_detail, "i", $id);
mysqli_stmt_execute($stmt_detail);
$detail = mysqli_fetch_all(mysqli_stmt_get_result($stmt_detail), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="refresh" content="5">
  <title>Status Pesanan #<?= $id ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; color: #0f172a; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
    .card { background: white; border-radius: 20px; padding: 30px; max-width: 450px; width: 100%; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1); text-align: center; }
    .ikon-status { font-size: 60px; margin-bottom: 16px; animation: float 3s ease-in-out infinite; }
    @keyframes float { 0% { transform: translateY(0px); } 50% { transform: translateY(-10px); } 100% { transform: translateY(0px); } }
    h1 { font-size: 22px; font-weight: 800; margin-bottom: 8px; }
    p.sub { color: #64748b; font-size: 14px; margin-bottom: 24px; }
    .status-badge { display: inline-block; padding: 10px 20px; border-radius: 30px; font-weight: 700; font-size: 16px; margin-bottom: 24px; }
    .status-baru { background: #fef3c7; color: #d97706; }
    .status-diproses { background: #dbeafe; color: #2563eb; }
    .status-selesai { background: #dcfce7; color: #16a34a; }
    .detail-pesanan { text-align: left; background: #f8fafc; padding: 16px; border-radius: 12px; margin-bottom: 24px; }
    .detail-pesanan .item { display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 8px; color: #334155; }
    .detail-pesanan .total { border-top: 1px dashed #cbd5e1; padding-top: 12px; margin-top: 12px; font-weight: 800; font-size: 16px; display: flex; justify-content: space-between; }
    .info-meja { font-size: 14px; color: #64748b; margin-bottom: 24px; }
    .btn-kembali { display: inline-block; padding: 12px 24px; background: #0f172a; color: white; text-decoration: none; border-radius: 12px; font-weight: 700; font-size: 14px; transition: background 0.2s; width: 100%; }
    .btn-kembali:hover { background: #1e293b; }
  </style>
</head>
<body>
  <div class="card">
    <?php if ($pesanan['status'] === 'baru') : ?>
      <div class="ikon-status">⏳</div>
      <h1>Pesanan Diterima!</h1>
      <p class="sub">Mohon tunggu sebentar, pesanan Anda sedang mengantre untuk diproses.</p>
      <div class="status-badge status-baru">Menunggu Konfirmasi Kasir</div>
    <?php elseif ($pesanan['status'] === 'diproses') : ?>
      <div class="ikon-status">👨‍🍳</div>
      <h1>Sedang Disiapkan!</h1>
      <p class="sub">Pesanan Anda sedang disiapkan oleh tim dapur kami.</p>
      <div class="status-badge status-diproses">Sedang Diproses</div>
    <?php else : ?>
      <div class="ikon-status">✅</div>
      <h1>Pesanan Siap!</h1>
      <p class="sub">Pesanan Anda sudah selesai dan siap diantar ke meja Anda.</p>
      <div class="status-badge status-selesai">Selesai</div>
    <?php endif; ?>

    <div class="info-meja">
      Nomor Pesanan: <strong>#<?= $id ?></strong> · Meja <strong><?= $pesanan['meja'] ?></strong>
    </div>

    <div class="detail-pesanan">
      <?php foreach ($detail as $d) : ?>
        <div class="item">
          <span><?= $d['jumlah'] ?>x <?= e($d['nama']) ?></span>
          <span>Rp <?= number_format($d['jumlah'] * $d['harga'], 0, ',', '.') ?></span>
        </div>
      <?php endforeach; ?>
      <div class="total">
        <span>Total</span>
        <span><?= rupiah($pesanan['total']) ?></span>
      </div>
    </div>

    <?php if ($pesanan['status'] === 'selesai') : ?>
      <a href="menu.php?meja=<?= $pesanan['meja'] ?>" class="btn-kembali">Pesan Lagi</a>
    <?php else : ?>
      <p style="font-size: 12px; color: #94a3b8; margin-top: 16px;">Halaman ini akan memperbarui otomatis setiap 5 detik.</p>
    <?php endif; ?>
  </div>
</body>
>>>>>>> 85002a2d2793d06c79727209ed5d5756f46379c4
</html>