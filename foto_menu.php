<?php
require "cek_login.php";
require_once "koneksi.php";
require_once "fungsi.php";

$galat = "";
$jenis = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = (int) ($_POST["id"] ?? 0);
    $f = $_FILES["foto"] ?? null;
    $cari = mysqli_prepare($koneksi, "SELECT gambar FROM menu WHERE id = ?");
    mysqli_stmt_bind_param($cari, "i", $id);
    mysqli_stmt_execute($cari);
    $m = mysqli_fetch_assoc(mysqli_stmt_get_result($cari));

    if (!$m) {
        $galat = "Menu tidak ditemukan.";
    } elseif (!$f || $f["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($f["tmp_name"])) {
        $galat = "Foto belum dipilih atau terlalu besar.";
    } elseif ($f["size"] > 2 * 1024 * 1024) {
        $galat = "Ukuran foto maksimal 2 MB.";
    } else {
        // Isi file diperiksa, bukan hanya namanya
        $info = @getimagesize($f["tmp_name"]);
        $akhiran = $jenis[$info["mime"] ?? ""] ?? "";
        if ($akhiran === "") {
            $galat = "File harus berupa foto JPG, PNG, atau WEBP.";
        } else {
            if (!is_dir(__DIR__ . "/img")) mkdir(__DIR__ . "/img", 0755);
            $tujuan = "img/menu_" . $id . "_" . bin2hex(random_bytes(4)) . "." . $akhiran;
            if (!move_uploaded_file($f["tmp_name"], __DIR__ . "/" . $tujuan)) {
                $galat = "Foto gagal disimpan.";
            } else {
                $ubah = mysqli_prepare($koneksi, "UPDATE menu SET gambar = ? WHERE id = ?");
                mysqli_stmt_bind_param($ubah, "si", $tujuan, $id);
                mysqli_stmt_execute($ubah);
                // Hapus foto lama, hanya yang diunggah lewat halaman ini
                $lama = (string) ($m["gambar"] ?? "");
                if (preg_match('#^img/menu_\d+_[0-9a-f]{8}\.(jpg|png|webp)$#', $lama) && is_file(__DIR__ . "/" . $lama)) {
                    unlink(__DIR__ . "/" . $lama);
                }
                header("Location: foto_menu.php?ok=" . $id . "#m" . $id);
                exit;
            }
        }
    }
}
$ok = (int) ($_GET["ok"] ?? 0);
$daftar = mysqli_query($koneksi, "SELECT * FROM menu ORDER BY kategori, nama");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Foto Menu</title>
<style>
*{box-sizing:border-box}
body{margin:0;display:flex;min-height:100vh;font-family:'Plus Jakarta Sans',Roboto,sans-serif;background:#1c1410;color:#fbf3ea}
aside{padding:20px}aside a{color:#d9944a}
main{flex:1;min-width:0;padding:28px}
h1{margin:0 0 6px}
.ket{margin:0 0 20px;color:#bfa996;font-size:14px}
.pesan{padding:13px 16px;border-radius:12px;background:#14532d}.pesan.galat{background:#7f1d1d}
.daftar{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px}
.kartu{display:flex;flex-direction:column;gap:10px;padding:14px;background:#2a1f19;border:1px solid #4a382d;border-radius:18px}
.foto{display:grid;place-items:center;height:150px;overflow:hidden;font-size:13px;color:#bfa996;background:#1c1410;border-radius:12px}
.foto img{width:100%;height:100%;object-fit:cover}
small{color:#bfa996}
label,button{display:block;width:100%;padding:12px;text-align:center;font:inherit;font-size:14px;font-weight:800;border:0;border-radius:12px;cursor:pointer}
label{color:#fbf3ea;background:#4a382d}
button{color:#1c1410;background:#d9944a}
button:disabled{opacity:.45;cursor:default}
input[type=file]{position:absolute;width:1px;height:1px;opacity:0}
@media(max-width:700px){body{display:block}main{padding:16px}}
</style>
</head>
<body>
<aside><a href="kelola.php">← Kelola Menu</a></aside>
<main>
  <h1>Foto Menu</h1>
  <p class="ket">Tekan <b>Pilih Foto</b>, lalu <b>Simpan Foto</b>. Menu baru ditambahkan lewat Kelola Menu.</p>
  <?php if ($galat !== "") : ?><p class="pesan galat"><?= e($galat) ?></p><?php endif; ?>
  <?php if ($ok > 0 && $galat === "") : ?><p class="pesan">Foto berhasil disimpan.</p><?php endif; ?>
  <div class="daftar">
  <?php while ($m = mysqli_fetch_assoc($daftar)) : $id = (int) $m["id"]; $ada = !empty($m["gambar"]) && is_file(__DIR__ . "/" . $m["gambar"]); ?>
    <form method="post" enctype="multipart/form-data" class="kartu" id="m<?= $id ?>">
      <div class="foto"><?php if ($ada) : ?><img src="<?= e($m["gambar"]) ?>" alt="" loading="lazy"><?php else : ?>Belum ada foto<?php endif; ?></div>
      <div><b><?= e($m["nama"]) ?></b><br><small><?= e($m["kategori"]) ?></small></div>
      <input type="hidden" name="csrf" value="<?= e($_SESSION["csrf"]) ?>">
      <input type="hidden" name="id" value="<?= $id ?>">
      <input type="file" name="foto" id="f<?= $id ?>" accept="image/jpeg,image/png,image/webp">
      <label for="f<?= $id ?>">📷 Pilih Foto</label>
      <button type="submit" disabled>Simpan Foto</button>
    </form>
  <?php endwhile; ?>
  </div>
</main>
<script>
// Foto dari kamera diperkecil dulu agar cepat diunggah dan tidak melebihi batas
document.querySelectorAll('form.kartu').forEach(form => {
  const input = form.querySelector('input[type=file]'), tombol = form.querySelector('button'), kotak = form.querySelector('.foto');
  input.addEventListener('change', async () => {
    tombol.disabled = true;
    let berkas = input.files[0];
    if (!berkas) return;
    try {
      const gambar = await createImageBitmap(berkas);
      const skala = Math.min(1, 1000 / Math.max(gambar.width, gambar.height));
      const kanvas = document.createElement('canvas');
      kanvas.width = Math.round(gambar.width * skala);
      kanvas.height = Math.round(gambar.height * skala);
      const k = kanvas.getContext('2d');
      k.fillStyle = '#fff';
      k.fillRect(0, 0, kanvas.width, kanvas.height);
      k.drawImage(gambar, 0, 0, kanvas.width, kanvas.height);
      const kecil = await new Promise(r => kanvas.toBlob(r, 'image/jpeg', 0.85));
      const wadah = new DataTransfer();
      wadah.items.add(new File([kecil], 'foto.jpg', { type: 'image/jpeg' }));
      input.files = wadah.files;
      berkas = input.files[0];
    } catch (e) {}
    const img = new Image();
    img.src = URL.createObjectURL(berkas);
    img.alt = '';
    kotak.replaceChildren(img);
    tombol.disabled = false;
  });
});
</script>
</body>
</html>