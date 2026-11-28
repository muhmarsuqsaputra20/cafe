<?php
require "cek_login.php";
require "koneksi.php";

$tanggal = $_GET["tanggal"] ?? "";
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    $tanggal = mysqli_fetch_row(mysqli_query($koneksi, "SELECT CURDATE()"))[0];
}

$p = mysqli_prepare($koneksi,
    "SELECT * FROM pesanan WHERE status = 'selesai' AND DATE(dibuat) = ? ORDER BY id");
mysqli_stmt_bind_param($p, "s", $tanggal);
mysqli_stmt_execute($p);
$daftar = mysqli_fetch_all(mysqli_stmt_get_result($p), MYSQLI_ASSOC);
$total = array_sum(array_column($daftar, "total"));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan Penjualan</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header>
    <h1>Laporan Penjualan</h1>
    <a class="meja" href="kasir.php">Kembali</a>
  </header>

  <form method="get" class="form" style="margin-top:16px">
    <input type="date" name="tanggal" value="<?= $tanggal ?>">
    <button type="submit">Tampilkan</button>
  </form>

  <div class="pesanan">
    <h2><?= count($daftar) ?> pesanan selesai</h2>
    <p>Total pendapatan: <strong>Rp <?= number_format($total, 0, ",", ".") ?></strong></p>
  </div>

  <?php foreach ($daftar as $d) : ?>
    <div class="pesanan">
      <h2>#<?= $d["id"] ?> · Meja <?= $d["meja"] ?></h2>
      <p>Jam <?= date("H:i", strtotime($d["dibuat"])) ?> · Rp <?= number_format($d["total"], 0, ",", ".") ?></p>
    </div>
  <?php endforeach; ?>
</body>
</html>