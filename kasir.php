<?php
require "cek_login.php";
require "koneksi.php";

$data = mysqli_query($koneksi, "SELECT * FROM pesanan WHERE status != 'selesai' ORDER BY id");
$detail = mysqli_prepare($koneksi,
    "SELECT m.nama, d.jumlah FROM detail_pesanan d JOIN menu m ON m.id = d.menu_id WHERE d.pesanan_id = ?");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="refresh" content="15">
  <title>Kasir</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
      <header>
    <h1>Pesanan Masuk</h1>
    <p><?= mysqli_num_rows($data) ?> pesanan aktif</p>
    <a class="meja" href="kelola.php">Kelola Menu</a>
    <a class="meja" href="qr.php">QR Meja</a>
    <a class="meja" href="logout.php">Keluar</a>
  </header>

  <?php while ($p = mysqli_fetch_assoc($data)) : ?>
    <div class="pesanan">
      <h2>Meja <?= $p["meja"] ?> · #<?= $p["id"] ?></h2>
      <p>Status: <strong><?= htmlspecialchars($p["status"]) ?></strong></p>
      <ul>
        <?php
        mysqli_stmt_bind_param($detail, "i", $p["id"]);
        mysqli_stmt_execute($detail);
        $baris = mysqli_stmt_get_result($detail);
        while ($d = mysqli_fetch_assoc($baris)) : ?>
          <li><?= $d["jumlah"] ?> × <?= htmlspecialchars($d["nama"]) ?></li>
        <?php endwhile; ?>
      </ul>
      <p><strong>Rp <?= number_format($p["total"], 0, ",", ".") ?></strong></p>

      <form method="post" action="status.php" class="form">
        <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">
        <input type="hidden" name="id" value="<?= $p["id"] ?>">
        <?php if ($p["status"] === "baru") : ?>
          <button name="status" value="diproses">Proses</button>
        <?php else : ?>
          <button name="status" value="selesai">Selesai &amp; Dibayar</button>
        <?php endif; ?>
      </form>
    </div>
  <?php endwhile; ?>
</body>
</html>