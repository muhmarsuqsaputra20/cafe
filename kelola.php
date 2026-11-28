<?php
require "cek_login.php";
require "koneksi.php";
require "fungsi.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = (int) ($_POST["id"] ?? 0);
    $nama = mb_substr(trim($_POST["nama"] ?? ""), 0, 100);
    $deskripsi = mb_substr(trim($_POST["deskripsi"] ?? ""), 0, 200);
    $kategori = ($_POST["kategori"] ?? "") === "Makanan" ? "Makanan" : "Minuman";
    $harga = (int) ($_POST["harga"] ?? 0);
    $aktif = isset($_POST["aktif"]) ? 1 : 0;
    $hasil = "gagal";

    if ($nama !== "" && $harga > 0) {
        if ($id > 0) {
            $p = mysqli_prepare($koneksi, "UPDATE menu SET nama=?, deskripsi=?, kategori=?, harga=?, aktif=? WHERE id=?");
            mysqli_stmt_bind_param($p, "sssiii", $nama, $deskripsi, $kategori, $harga, $aktif, $id);
            mysqli_stmt_execute($p);
        } else {
            $p = mysqli_prepare($koneksi, "INSERT INTO menu (nama, deskripsi, kategori, harga, aktif) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($p, "sssii", $nama, $deskripsi, $kategori, $harga, $aktif);
            mysqli_stmt_execute($p);
            $id = mysqli_insert_id($koneksi);
        }
        $hasil = "ok";

        // Unggah foto: hanya JPG asli, maksimal 2 MB, nama file ditentukan sistem
        $foto = $_FILES["foto"] ?? null;
        if ($foto && $foto["error"] !== UPLOAD_ERR_NO_FILE) {
            $info = $foto["error"] === UPLOAD_ERR_OK ? @getimagesize($foto["tmp_name"]) : false;
            if (!$info || $info[2] !== IMAGETYPE_JPEG || $foto["size"] > 2 * 1024 * 1024) {
                $hasil = "foto";
            } else {
                if (!is_dir(__DIR__ . "/img")) mkdir(__DIR__ . "/img");
                if (!move_uploaded_file($foto["tmp_name"], __DIR__ . "/img/" . $id . ".jpg")) $hasil = "foto";
            }
        }
    }
    header("Location: kelola.php?hasil=" . $hasil);
    exit;
}

$notif = [
    "ok" => "Menu tersimpan.",
    "foto" => "Menu tersimpan, tetapi foto ditolak. Gunakan file JPG maksimal 2 MB.",
    "gagal" => "Gagal. Isi nama dan harga dengan benar.",
][$_GET["hasil"] ?? ""] ?? "";

$data = mysqli_query($koneksi, "SELECT * FROM menu ORDER BY kategori DESC, nama");
$daftar = mysqli_fetch_all($data, MYSQLI_ASSOC);
// Formulir kosong untuk menu baru
array_unshift($daftar, ["id" => 0, "nama" => "", "deskripsi" => "", "kategori" => "Minuman", "harga" => "", "aktif" => 1]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Menu</title>
  <link rel="stylesheet" href="kasir.css">
</head>
<body>
  <header>
    <h1>☕ Kelola Menu</h1>
    <nav>
      <a href="kasir.php">Kasir</a>
      <a class="aktif" href="kelola.php">Kelola Menu</a>
      <a href="qr.php">QR Meja</a>
      <?php if (file_exists(__DIR__ . "/laporan.php")) : ?><a href="laporan.php">Laporan</a><?php endif; ?>
      <a href="logout.php">Keluar</a>
    </nav>
  </header>

  <?php if ($notif) : ?><p class="notif"><?= e($notif) ?></p><?php endif; ?>

  <div class="grid">
    <?php foreach ($daftar as $m) : $foto = $m["id"] ? gambar($m["id"]) : ""; ?>
      <article class="kotak">
        <div class="judul">
          <h2><?= $m["id"] ? e($m["nama"]) : "+ Menu Baru" ?></h2>
        </div>
        <?php if ($foto) : ?><img src="<?= e($foto) ?>" alt=""><?php endif; ?>
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">
          <input type="hidden" name="id" value="<?= (int) $m["id"] ?>">
          <input type="text" name="nama" placeholder="Nama menu" maxlength="100" value="<?= e($m["nama"]) ?>" required>
          <textarea name="deskripsi" placeholder="Deskripsi singkat" maxlength="200" rows="2"><?= e($m["deskripsi"]) ?></textarea>
          <select name="kategori">
            <option <?= $m["kategori"] === "Minuman" ? "selected" : "" ?>>Minuman</option>
            <option <?= $m["kategori"] === "Makanan" ? "selected" : "" ?>>Makanan</option>
          </select>
          <input type="number" name="harga" placeholder="Harga" min="1" value="<?= e($m["harga"]) ?>" required>
          <label>Foto (JPG, maks. 2 MB)<input type="file" name="foto" accept=".jpg,.jpeg,image/jpeg"></label>
          <label class="cek"><input type="checkbox" name="aktif" <?= $m["aktif"] ? "checked" : "" ?>> Tersedia</label>
          <button type="submit"><?= $m["id"] ? "Simpan" : "Tambah" ?></button>
        </form>
      </article>
    <?php endforeach; ?>
  </div>
</body>
</html>
