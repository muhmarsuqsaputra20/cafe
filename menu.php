<?php
require "koneksi.php";

$meja = (int) ($_GET["meja"] ?? 0);

if ($meja < 1 || $meja > 10) {
    exit("Nomor meja tidak valid. Silakan scan QR di meja Anda.");
}
$data = mysqli_query($koneksi, "SELECT * FROM menu WHERE aktif = 1 ORDER BY kategori DESC, nama");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Menu Cafe</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header>
    <h1>Menu Cafe</h1>
    <p>Pilih pesananmu, kami siapkan</p>
    <span class="meja">Meja <?= $meja ?></span>
  </header>

  <form method="post" action="pesan.php">
    <input type="hidden" name="meja" value="<?= $meja ?>">

    <?php $kategori = ""; while ($m = mysqli_fetch_assoc($data)) : ?>
      <?php if ($m["kategori"] !== $kategori) : $kategori = $m["kategori"]; ?>
        <h2><?= htmlspecialchars($kategori) ?></h2>
      <?php endif; ?>

      <div class="item" data-harga="<?= (int) $m["harga"] ?>">
        <div class="ikon"><?= $m["kategori"] === "Minuman" ? "🥤" : "🍽️" ?></div>
        <div class="info">
          <strong><?= htmlspecialchars($m["nama"]) ?></strong>
          <span>Rp <?= number_format($m["harga"], 0, ",", ".") ?></span>
        </div>
        <div class="jumlah">
          <button type="button" data-ubah="-1" aria-label="Kurangi">−</button>
          <input type="number" name="jumlah[<?= $m["id"] ?>]" value="0" min="0" max="20" readonly>
          <button type="button" data-ubah="1" aria-label="Tambah">+</button>
        </div>
      </div>
    <?php endwhile; ?>

    <div class="bawah">
      <div>
        <small id="banyak">0 item</small>
        <strong id="total">Rp 0</strong>
      </div>
      <button type="submit" id="kirim" disabled>Kirim Pesanan</button>
    </div>
  </form>

  <script src="menu.js"></script>
</body>
</html>