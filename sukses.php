<?php
session_start();
require "koneksi.php";
require "fungsi.php";

$id = (int) ($_SESSION["pesanan"]["id"] ?? 0);
$q = mysqli_prepare($koneksi, "SELECT * FROM pesanan WHERE id = ?");
mysqli_stmt_bind_param($q, "i", $id);
mysqli_stmt_execute($q);
$p = mysqli_fetch_assoc(mysqli_stmt_get_result($q));
if (!$p) {
    header("Location: meja.php");
    exit;
}

$q = mysqli_prepare($koneksi,
    "SELECT d.menu_id, d.jumlah, d.harga, m.nama FROM detail_pesanan d JOIN menu m ON m.id = d.menu_id WHERE d.pesanan_id = ?");
mysqli_stmt_bind_param($q, "i", $id);
mysqli_stmt_execute($q);
$items = mysqli_fetch_all(mysqli_stmt_get_result($q), MYSQLI_ASSOC);

$tahap = ["baru" => 1, "diproses" => 2, "selesai" => 3][$p["status"]] ?? 1;
$pesan = [1 => "Pesanan diterima, menunggu diproses.", 2 => "Pesananmu sedang disiapkan.", 3 => "Pesanan selesai. Terima kasih!"][$tahap];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php if ($tahap < 3) : ?><meta http-equiv="refresh" content="10;url=sukses.php"><?php endif; ?>
  <title>Status Pesanan</title>
  <link rel="stylesheet" href="menu.css">
  <link rel="stylesheet" href="sukses.css">
</head>
<body>
  <div class="struk">
    <div class="atas">
      <span><?= $tahap === 3 ? "🎉" : ($tahap === 2 ? "👨‍🍳" : "✅") ?></span>
      <h1>Pesanan #<?= (int) $p["id"] ?></h1>
      <p><?= $pesan ?></p>
    </div>

    <ol>
      <?php foreach (["Diterima", "Diproses", "Selesai"] as $n => $label) : ?>
        <li class="<?= $n < $tahap ? "lewat" : "" ?>"><b><?= $n + 1 ?></b><?= $label ?></li>
      <?php endforeach; ?>
    </ol>

    <div class="badan">
      <p class="info">Meja <?= (int) $p["meja"] ?><?= $p["nama"] !== "" ? " · " . e($p["nama"]) : "" ?> · Bayar <?= e($p["pembayaran"]) ?></p>

      <?php foreach ($items as $i) : $foto = gambar($i["menu_id"]); ?>
        <div class="baris">
          <div class="kecil"><?php if ($foto) : ?><img src="<?= e($foto) ?>" alt=""><?php else : ?>🍽️<?php endif; ?></div>
          <div class="teks-baris">
            <strong><?= e($i["nama"]) ?></strong>
            <small><?= (int) $i["jumlah"] ?> × <?= rupiah($i["harga"]) ?></small>
          </div>
          <b><?= rupiah($i["jumlah"] * $i["harga"]) ?></b>
        </div>
      <?php endforeach; ?>

      <?php if ($p["catatan"] !== "") : ?><p class="catatan">📝 <?= e($p["catatan"]) ?></p><?php endif; ?>

      <dl>
        <div><dt>Subtotal</dt><dd><?= rupiah($p["total"] - $p["pajak"]) ?></dd></div>
        <div><dt>Pajak</dt><dd><?= rupiah($p["pajak"]) ?></dd></div>
        <div class="total"><dt>Total</dt><dd><?= rupiah($p["total"]) ?></dd></div>
      </dl>

      <a class="utama" href="menu.php?meja=<?= (int) $p["meja"] ?>">Pesan lagi</a>
    </div>
  </div>

  <?php if (isset($_GET["baru"])) : ?>
    <script>
      try { localStorage.removeItem("keranjang-meja-<?= (int) $p["meja"] ?>"); } catch (e) {}
      history.replaceState(null, "", "sukses.php");
    </script>
  <?php endif; ?>
</body>
</html>
