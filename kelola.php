<?php
require "cek_login.php";
require "koneksi.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = (int) ($_POST["id"] ?? 0);
    $nama = trim($_POST["nama"] ?? "");
    $kategori = ($_POST["kategori"] ?? "") === "Makanan" ? "Makanan" : "Minuman";
    $harga = (int) ($_POST["harga"] ?? 0);
    $aktif = isset($_POST["aktif"]) ? 1 : 0;

    if ($nama !== "" && $harga > 0) {
        if ($id > 0) {
            $p = mysqli_prepare($koneksi, "UPDATE menu SET nama=?, kategori=?, harga=?, aktif=? WHERE id=?");
            mysqli_stmt_bind_param($p, "ssiii", $nama, $kategori, $harga, $aktif, $id);
        } else {
            $p = mysqli_prepare($koneksi, "INSERT INTO menu (nama, kategori, harga, aktif) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($p, "ssii", $nama, $kategori, $harga, $aktif);
        }
        mysqli_stmt_execute($p);
    }
    header("Location: kelola.php");
    exit;
}

$data = mysqli_query($koneksi, "SELECT * FROM menu ORDER BY kategori DESC, nama");
$daftar = mysqli_fetch_all($data, MYSQLI_ASSOC);
// Formulir kosong untuk menu baru
array_unshift($daftar, ["id" => 0, "nama" => "", "kategori" => "Minuman", "harga" => "", "aktif" => 1]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Menu</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header>
    <h1>Kelola Menu</h1>
    <a class="meja" href="kasir.php">Kembali ke Kasir</a>
  </header>

  <?php foreach ($daftar as $m) : ?>
    <div class="pesanan">
      <h2><?= $m["id"] ? htmlspecialchars($m["nama"]) : "+ Menu Baru" ?></h2>
      <form method="post" class="form">
        <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">
        <input type="hidden" name="id" value="<?= $m["id"] ?>">
        <input type="text" name="nama" placeholder="Nama menu" value="<?= htmlspecialchars($m["nama"]) ?>" required>
        <select name="kategori">
          <option <?= $m["kategori"] === "Minuman" ? "selected" : "" ?>>Minuman</option>
          <option <?= $m["kategori"] === "Makanan" ? "selected" : "" ?>>Makanan</option>
        </select>
        <input type="number" name="harga" placeholder="Harga" min="1" value="<?= $m["harga"] ?>" required>
        <label><input type="checkbox" name="aktif" <?= $m["aktif"] ? "checked" : "" ?>> Tersedia</label>
        <button type="submit"><?= $m["id"] ? "Simpan" : "Tambah" ?></button>
      </form>
    </div>
  <?php endforeach; ?>
</body>
</html>