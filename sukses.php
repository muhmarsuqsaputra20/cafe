<?php
session_start();
$p = $_SESSION["pesanan"] ?? null;
if (!$p) {
    header("Location: meja.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pesanan Terkirim</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header>
    <h1>Pesanan Terkirim ✅</h1>
    <p>Nomor pesanan #<?= $p["id"] ?></p>
    <span class="meja">Meja <?= $p["meja"] ?></span>
  </header>

  <h2>Rincian</h2>
  <?php foreach ($p["items"] as $i) : ?>
    <div class="item">
      <div class="info">
        <strong><?= htmlspecialchars($i["nama"]) ?></strong>
        <span><?= $i["qty"] ?> × Rp <?= number_format($i["harga"], 0, ",", ".") ?></span>
      </div>
    </div>
  <?php endforeach; ?>

  <div class="bawah">
    <span>Total, bayar di kasir</span>
    <strong>Rp <?= number_format($p["total"], 0, ",", ".") ?></strong>
  </div>

  <p><a href="menu.php?meja=<?= $p["meja"] ?>">Pesan lagi</a></p>
</body>
</html>