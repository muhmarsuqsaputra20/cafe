<?php
require "cek_login.php";
require "koneksi.php";
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION["csrf"])) $_SESSION["csrf"] = bin2hex(random_bytes(32));

function aman($teks) {
    return htmlspecialchars((string) $teks);
}
function ambilUser($koneksi, $username) {
    $p = mysqli_prepare($koneksi, "SELECT * FROM pengguna WHERE username = ?");
    mysqli_stmt_bind_param($p, "s", $username);
    mysqli_stmt_execute($p);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($p));
}

$user = ambilUser($koneksi, $_SESSION["kasir"] ?? "");
if (!$user) {
    header("Location: logout.php");
    exit;
}
$id = (int) $user["id"];
$galat = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($_SESSION["csrf"], (string) ($_POST["csrf"] ?? ""))) {
        exit("Sesi tidak valid. Muat ulang halaman.");
    }
    $isi = [];
    foreach (["nama_lengkap" => 100, "email" => 100, "telepon" => 20, "alamat" => 255, "username" => 50] as $kolom => $batas) {
        $isi[$kolom] = mb_substr(trim((string) ($_POST[$kolom] ?? "")), 0, $batas);
    }
    $lama = (string) ($_POST["password_lama"] ?? "");
    $baru = (string) ($_POST["password_baru"] ?? "");

    if ($isi["nama_lengkap"] === "") $galat[] = "Nama lengkap wajib diisi.";
    if ($isi["username"] === "") $galat[] = "Username wajib diisi.";
    if ($isi["email"] !== "" && !filter_var($isi["email"], FILTER_VALIDATE_EMAIL)) $galat[] = "Format e-mail salah.";
    if ($isi["telepon"] !== "" && !preg_match('/^\+?[0-9 \-]{6,20}$/D', $isi["telepon"])) $galat[] = "Nomor telepon hanya boleh angka.";

    $lain = ambilUser($koneksi, $isi["username"]);
    if ($lain && (int) $lain["id"] !== $id) $galat[] = "Username sudah dipakai.";

    // Ganti username atau password harus memakai password saat ini
    if (($baru !== "" || $isi["username"] !== $user["username"]) && !password_verify($lama, $user["password"])) {
        $galat[] = "Isi password saat ini dengan benar.";
    }
    if ($baru !== "" && strlen($baru) < 8) $galat[] = "Password baru minimal 8 karakter.";

    // Foto: hanya JPG atau PNG asli, maksimal 2 MB
    $foto = $_FILES["foto"] ?? null;
    $akhiran = "";
    if ($foto && $foto["error"] !== UPLOAD_ERR_NO_FILE) {
        $info = $foto["error"] === UPLOAD_ERR_OK ? @getimagesize($foto["tmp_name"]) : false;
        $akhiran = $info ? ([IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png"][$info[2]] ?? "") : "";
        if ($akhiran === "" || $foto["size"] > 2 * 1024 * 1024) $galat[] = "Foto harus JPG atau PNG, maksimal 2 MB.";
    }

    if (!$galat) {
        $hash = $baru !== "" ? password_hash($baru, PASSWORD_DEFAULT) : $user["password"];
        $p = mysqli_prepare($koneksi,
            "UPDATE pengguna SET nama_lengkap=?, email=?, telepon=?, alamat=?, username=?, password=? WHERE id=?");
        mysqli_stmt_bind_param($p, "ssssssi", $isi["nama_lengkap"], $isi["email"], $isi["telepon"],
            $isi["alamat"], $isi["username"], $hash, $id);
        mysqli_stmt_execute($p);

        $pesan = "ok";
        if ($akhiran !== "") {
            $folder = __DIR__ . "/foto_profil";
            if (!is_dir($folder)) mkdir($folder);
            if (move_uploaded_file($foto["tmp_name"], "$folder/$id.$akhiran")) {
                $buang = "$folder/$id." . ($akhiran === "jpg" ? "png" : "jpg");
                if (file_exists($buang)) unlink($buang);
            } else {
                $pesan = "foto";
            }
        }
        $_SESSION["kasir"] = $isi["username"];
        $_SESSION["nama_lengkap"] = $isi["nama_lengkap"];
        header("Location: profil.php?hasil=" . $pesan);
        exit;
    }
    $user = array_merge($user, $isi);
}

$gambar = "";
foreach (["jpg", "png"] as $x) {
    $file = "foto_profil/$id.$x";
    if (file_exists(__DIR__ . "/" . $file)) $gambar = $file . "?v=" . filemtime(__DIR__ . "/" . $file);
}
$nama = ($user["nama_lengkap"] ?? "") ?: $user["username"];
$inisial = strtoupper(mb_substr($nama, 0, 1));
$sukses = $galat ? "" : (["ok" => "Profil tersimpan.", "foto" => "Profil tersimpan, tetapi foto gagal diunggah."][$_GET["hasil"] ?? ""] ?? "");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profil Kasir</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { display: flex; min-height: 100vh; font-family: 'Plus Jakarta Sans', sans-serif; background: #0f172a; color: #f8fafc; }
    aside { flex: 0 0 240px; padding: 24px; background: #1e293b; border-right: 1px solid #334155; }
    .merek { margin-bottom: 28px; font-size: 22px; font-weight: 800; color: #818cf8; }
    aside a { display: block; margin-bottom: 6px; padding: 14px 18px; border-radius: 12px; font-weight: 600; color: #94a3b8; text-decoration: none; }
    aside a:hover { background: #334155; color: #fff; }
    aside a.aktif { background: #6366f1; color: #fff; }
    main { flex: 1; min-width: 0; padding: 28px 32px; }
    .atas { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 24px; }
    h1 { font-size: 26px; }
    details { position: relative; }
    summary { display: flex; align-items: center; gap: 10px; padding: 6px 16px 6px 6px; border: 1px solid #334155; border-radius: 40px; background: #1e293b; font-size: 14px; font-weight: 700; list-style: none; cursor: pointer; }
    summary::-webkit-details-marker { display: none; }
    .menu { position: absolute; right: 0; z-index: 5; width: 210px; margin-top: 8px; padding: 8px; border: 1px solid #334155; border-radius: 14px; background: #1e293b; box-shadow: 0 16px 32px rgba(0,0,0,.4); }
    .menu a { display: block; padding: 11px 12px; border-radius: 10px; font-size: 14px; color: #f8fafc; text-decoration: none; }
    .menu a:hover { background: #334155; }
    .menu a.keluar { color: #f87171; border-top: 1px solid #334155; border-radius: 0; margin-top: 4px; }
    .bulat { display: grid; place-items: center; width: 34px; height: 34px; overflow: hidden; border-radius: 50%; background: #6366f1; }
    img { width: 100%; height: 100%; object-fit: cover; }
    form { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 20px; align-items: start; }
    .kartu { padding: 24px; border: 1px solid #334155; border-radius: 20px; background: #1e293b; }
    .kartu h2 { margin-bottom: 18px; font-size: 18px; }
    .dua { display: grid; grid-template-columns: 1fr 1fr; gap: 0 16px; }
    label { display: block; margin-bottom: 16px; font-size: 13px; font-weight: 700; color: #94a3b8; }
    input, textarea { display: block; width: 100%; margin-top: 6px; padding: 12px 14px; font: inherit; font-weight: 400; font-size: 14px; color: #f8fafc; background: #0f172a; border: 2px solid #334155; border-radius: 12px; outline: none; }
    input:focus, textarea:focus { border-color: #6366f1; }
    textarea { resize: vertical; }
    .samping { text-align: center; }
    .besar { width: 160px; height: 160px; margin: 0 auto 14px; font-size: 64px; font-weight: 800; }
    .samping h3 { font-size: 19px; }
    .samping p { margin: 4px 0 20px; font-size: 13px; color: #94a3b8; }
    .simpan { padding: 14px 24px; font: inherit; font-weight: 800; color: #fff; background: #6366f1; border: 0; border-radius: 12px; cursor: pointer; }
    .notif { margin-bottom: 18px; padding: 13px 16px; border: 1px solid #10b981; border-radius: 12px; background: rgba(16,185,129,.15); font-size: 14px; }
    .notif.salah { border-color: #ef4444; background: rgba(239,68,68,.15); }
    @media (max-width: 1000px) { form { grid-template-columns: 1fr; } }
    @media (max-width: 760px) {
      body { display: block; }
      aside { display: flex; gap: 4px; overflow-x: auto; padding: 10px; }
      .merek { display: none; }
      aside a { margin: 0; padding: 10px 14px; white-space: nowrap; }
      main { padding: 18px; }
      .dua { grid-template-columns: 1fr; }
      summary .nama { display: none; }
      summary { padding-right: 6px; }
    }
  </style>
</head>
<body>
  <aside>
    <div class="merek">☕ POS CAFE</div>
    <a href="kasir.php">🏠 Kasir</a>
    <a href="kelola.php">📋 Kelola Menu</a>
    <a href="qr.php">🔳 QR Meja</a>
    <a href="laporan.php">📊 Laporan</a>
    <a class="aktif" href="profil.php">👤 Profil</a>
  </aside>

  <main>
    <div class="atas">
      <h1>Profil Saya</h1>
      <details>
        <summary>
          <span class="bulat"><?php if ($gambar) : ?><img src="<?= aman($gambar) ?>" alt=""><?php else : ?><?= aman($inisial) ?><?php endif; ?></span>
          <span class="nama"><?= aman($nama) ?></span> ▾
        </summary>
        <div class="menu">
          <a href="profil.php">✏️ Profil</a>
          <a href="kasir.php">🏠 Halaman Kasir</a>
          <a class="keluar" href="logout.php">🚪 Keluar</a>
        </div>
      </details>
    </div>

    <?php if ($sukses) : ?><div class="notif"><?= $sukses ?></div><?php endif; ?>
    <?php if ($galat) : ?><div class="notif salah"><?= implode("<br>", array_map("aman", $galat)) ?></div><?php endif; ?>

    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= aman($_SESSION["csrf"]) ?>">
      <div class="kartu">
        <h2>Data diri</h2>
        <div class="dua">
          <label>Nama lengkap<input type="text" name="nama_lengkap" maxlength="100" value="<?= aman($user["nama_lengkap"] ?? "") ?>" required></label>
          <label>Username<input type="text" name="username" maxlength="50" value="<?= aman($user["username"]) ?>" required></label>
          <label>E-mail<input type="email" name="email" maxlength="100" value="<?= aman($user["email"] ?? "") ?>"></label>
          <label>Telepon<input type="tel" name="telepon" maxlength="20" value="<?= aman($user["telepon"] ?? "") ?>"></label>
        </div>
        <label>Alamat<textarea name="alamat" rows="2" maxlength="255"><?= aman($user["alamat"] ?? "") ?></textarea></label>
        <label>Upload foto (opsional, JPG/PNG maks. 2 MB)<input type="file" name="foto" accept="image/jpeg,image/png"></label>
        <div class="dua">
          <label>Password baru (opsional)<input type="password" name="password_baru" minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter"></label>
          <label>Password saat ini<input type="password" name="password_lama" autocomplete="current-password" placeholder="Jika ganti username/password"></label>
        </div>
        <button type="submit" class="simpan">💾 Simpan Profil</button>
      </div>

      <div class="kartu samping">
        <div class="bulat besar"><?php if ($gambar) : ?><img src="<?= aman($gambar) ?>" alt="Foto profil"><?php else : ?><?= aman($inisial) ?><?php endif; ?></div>
        <h3><?= aman($nama) ?></h3>
        <p><?= aman($user["id_pegawai"] ?? "") ?></p>
      </div>
    </form>
  </main>
 <script src="tampilan.js?v=<?= filemtime(__DIR__ . '/tampilan.js') ?>"></script>
</body>
</html>