<?php
require "cek_login.php";
require "koneksi.php";
require "fungsi.php";

// Hanya akun pertama (pemilik) yang boleh menambah akun kasir
$pemilik = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pengguna ORDER BY id LIMIT 1"));
$boleh = $pemilik && $pemilik["username"] === $_SESSION["kasir"];

$galat = "";
$sukses = isset($_GET["ok"]);
$isi = ["nama_lengkap" => "", "id_pegawai" => "", "username" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST" && $boleh) {
    foreach ($isi as $kolom => $nilai) {
        $isi[$kolom] = trim((string) ($_POST[$kolom] ?? ""));
    }
    $baru = (string) ($_POST["password_baru"] ?? "");

    if ($isi["nama_lengkap"] === "" || $isi["id_pegawai"] === "" || $isi["username"] === "") {
        $galat = "Semua kolom wajib diisi.";
    } elseif (mb_strlen($isi["nama_lengkap"]) > 100 || mb_strlen($isi["id_pegawai"]) > 20 || mb_strlen($isi["username"]) > 50) {
        $galat = "Isian terlalu panjang.";
    } elseif (strlen($baru) < 8) {
        $galat = "Password kasir baru minimal 8 karakter.";
    } elseif (!password_verify((string) ($_POST["password_saya"] ?? ""), $pemilik["password"])) {
        $galat = "Password Anda (pemilik) salah.";
    } else {
        try {
            $p = mysqli_prepare($koneksi, "SELECT id FROM pengguna WHERE username = ? OR id_pegawai = ?");
            mysqli_stmt_bind_param($p, "ss", $isi["username"], $isi["id_pegawai"]);
            mysqli_stmt_execute($p);
            if (mysqli_fetch_assoc(mysqli_stmt_get_result($p))) {
                $galat = "Username atau ID pegawai sudah dipakai.";
            } else {
                $hash = password_hash($baru, PASSWORD_DEFAULT);
                $p = mysqli_prepare($koneksi, "INSERT INTO pengguna (username, password, id_pegawai, nama_lengkap) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($p, "ssss", $isi["username"], $hash, $isi["id_pegawai"], $isi["nama_lengkap"]);
                if (mysqli_stmt_execute($p)) {
                    header("Location: akun_kasir.php?ok=1");
                    exit;
                }
                $galat = "Akun gagal disimpan.";
            }
        } catch (Throwable $x) {
            error_log($x->getMessage());
            $galat = "Akun gagal disimpan. Kirim screenshot ini untuk diperiksa.";
        }
    }
}
$daftar = mysqli_query($koneksi, "SELECT username, id_pegawai, nama_lengkap FROM pengguna ORDER BY id");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Akun Kasir</title>
<style>
*{box-sizing:border-box}
body{margin:0;display:flex;min-height:100vh;font-family:'Plus Jakarta Sans',Roboto,sans-serif;background:#1c1410;color:#fbf3ea}
aside{padding:20px}aside a{color:#d9944a}
main{flex:1;min-width:0;padding:28px}
h1{margin:0 0 20px}
.kotak{max-width:720px;margin-bottom:20px;padding:22px;background:#2a1f19;border:1px solid #4a382d;border-radius:18px}
.kotak h2{margin:0 0 14px;font-size:18px}
label{display:block;margin-bottom:14px;font-size:13px;font-weight:700;color:#e0d0c0}
input{display:block;width:100%;margin-top:6px;padding:13px;font:inherit;font-size:15px;color:#fbf3ea;background:#1c1410;border:1px solid #4a382d;border-radius:12px}
button{width:100%;padding:14px;font:inherit;font-weight:800;color:#1c1410;background:#d9944a;border:0;border-radius:12px;cursor:pointer}
.pesan{max-width:720px;padding:13px 16px;border-radius:12px;background:#14532d}.pesan.galat{background:#7f1d1d}
.baris{display:flex;justify-content:space-between;gap:12px;padding:11px 0;border-top:1px solid #4a382d;overflow-wrap:anywhere}
small{color:#bfa996}
@media(max-width:700px){body{display:block}main{padding:16px}}
</style>
</head>
<body>
<aside><a href="kasir.php">← Kasir</a></aside>
<main>
  <h1>Akun Kasir</h1>
  <?php if ($sukses) : ?><p class="pesan">Akun kasir baru berhasil dibuat.</p><?php endif; ?>
  <?php if ($galat !== "") : ?><p class="pesan galat"><?= e($galat) ?></p><?php endif; ?>

  <?php if ($boleh) : ?>
  <form method="post" class="kotak" autocomplete="off">
    <h2>Tambah Kasir</h2>
    <input type="hidden" name="csrf" value="<?= e($_SESSION["csrf"]) ?>">
    <label>Nama lengkap<input name="nama_lengkap" maxlength="100" required value="<?= e($isi["nama_lengkap"]) ?>"></label>
    <label>ID pegawai (contoh: KSR-003)<input name="id_pegawai" maxlength="20" required value="<?= e($isi["id_pegawai"]) ?>"></label>
    <label>Username<input name="username" maxlength="50" required autocapitalize="none" value="<?= e($isi["username"]) ?>"></label>
    <label>Password kasir baru (minimal 8 karakter)<input type="password" name="password_baru" minlength="8" required autocomplete="new-password"></label>
    <label>Password Anda sendiri (untuk konfirmasi)<input type="password" name="password_saya" required autocomplete="current-password"></label>
    <button type="submit">Simpan Akun</button>
  </form>
  <?php else : ?>
  <p class="kotak">Hanya akun pemilik (<b><?= e($pemilik["username"] ?? "-") ?></b>) yang bisa menambah kasir.</p>
  <?php endif; ?>

  <div class="kotak">
    <h2>Daftar Kasir</h2>
    <?php while ($r = mysqli_fetch_assoc($daftar)) : ?>
      <div class="baris"><span><?= e($r["nama_lengkap"] ?: $r["username"]) ?><br><small>Username: <?= e($r["username"]) ?></small></span><small><?= e($r["id_pegawai"]) ?></small></div>
    <?php endwhile; ?>
  </div>
</main>
</body>
</html>