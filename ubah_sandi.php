<?php
require "cek_login.php";
require "koneksi.php";
require "fungsi.php";

// Selalu akun yang sedang masuk, tidak bisa mengubah sandi akun lain
$p = mysqli_prepare($koneksi, "SELECT id, username, password FROM pengguna WHERE username = ?");
mysqli_stmt_bind_param($p, "s", $_SESSION["kasir"]);
mysqli_stmt_execute($p);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($p));
if (!$user) {
    header("Location: logout.php");
    exit;
}

$galat = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $lama = (string) ($_POST["sandi_lama"] ?? "");
    $baru = (string) ($_POST["sandi_baru"] ?? "");
    $ulang = (string) ($_POST["sandi_ulang"] ?? "");

    if (!password_verify($lama, $user["password"])) {
        $galat = "Sandi lama salah.";
    } elseif (strlen($baru) < 8 || strlen($baru) > 72) {
        $galat = "Sandi baru harus 8 sampai 72 karakter.";
    } elseif ($baru !== $ulang) {
        $galat = "Ulangi sandi baru tidak sama.";
    } elseif ($baru === $lama) {
        $galat = "Sandi baru harus berbeda dari sandi lama.";
    } else {
        $hash = password_hash($baru, PASSWORD_DEFAULT);
        $p = mysqli_prepare($koneksi, "UPDATE pengguna SET password = ? WHERE id = ?");
        mysqli_stmt_bind_param($p, "si", $hash, $user["id"]);
        if (mysqli_stmt_execute($p)) {
            session_regenerate_id(true);
            header("Location: ubah_sandi.php?ok=1");
            exit;
        }
        $galat = "Sandi gagal disimpan. Coba lagi.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ubah Sandi</title>
<style>
*{box-sizing:border-box}
body{margin:0;display:flex;min-height:100vh;font-family:'Plus Jakarta Sans',Roboto,sans-serif;background:#1c1410;color:#fbf3ea}
aside{padding:20px}aside a{color:#d9944a}
main{flex:1;min-width:0;padding:28px}
h1{margin:0 0 6px}
.ket{margin:0 0 20px;color:#bfa996;overflow-wrap:anywhere}
form,.pesan{max-width:480px}
form{padding:22px;background:#2a1f19;border:1px solid #4a382d;border-radius:18px}
label{display:block;margin-bottom:14px;font-size:13px;font-weight:700;color:#e0d0c0}
input[type=password],input[type=text]{display:block;width:100%;margin-top:6px;padding:13px;font:inherit;font-size:15px;color:#fbf3ea;background:#1c1410;border:1px solid #4a382d;border-radius:12px}
.lihat{display:flex;align-items:center;gap:8px;font-weight:600}
button{width:100%;padding:14px;font:inherit;font-weight:800;color:#1c1410;background:#d9944a;border:0;border-radius:12px;cursor:pointer}
.pesan{padding:13px 16px;border-radius:12px;background:#14532d}.pesan.galat{background:#7f1d1d}
@media(max-width:700px){body{display:block}main{padding:16px}}
</style>
</head>
<body>
<aside><a href="kasir.php">← Kasir</a></aside>
<main>
  <h1>Ubah Sandi</h1>
  <p class="ket">Akun yang sedang masuk: <b><?= e($user["username"]) ?></b></p>
  <?php if (isset($_GET["ok"]) && $galat === "") : ?><p class="pesan" role="status">Sandi berhasil diubah. Gunakan sandi baru saat login berikutnya.</p><?php endif; ?>
  <?php if ($galat !== "") : ?><p class="pesan galat" role="alert"><?= e($galat) ?></p><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($_SESSION["csrf"]) ?>">
    <label>Sandi lama<input type="password" name="sandi_lama" required autocomplete="current-password"></label>
    <label>Sandi baru (minimal 8 karakter)<input type="password" name="sandi_baru" minlength="8" maxlength="72" required autocomplete="new-password"></label>
    <label>Ulangi sandi baru<input type="password" name="sandi_ulang" minlength="8" maxlength="72" required autocomplete="new-password"></label>
    <label class="lihat"><input type="checkbox" id="lihat"> Tampilkan sandi</label>
    <button type="submit">Simpan Sandi Baru</button>
  </form>
</main>
<script>
const isian = [...document.querySelectorAll('input[type=password]')];
document.getElementById('lihat').addEventListener('change', e => isian.forEach(i => i.type = e.target.checked ? 'text' : 'password'));
</script>
</body>
</html>