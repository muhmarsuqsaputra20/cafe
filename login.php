<?php
session_start();
require "koneksi.php";
$pesan = "";
$username = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim((string) ($_POST["username"] ?? ""));
    $password = (string) ($_POST["password"] ?? "");

    $p = mysqli_prepare($koneksi, "SELECT * FROM pengguna WHERE username = ?");
    mysqli_stmt_bind_param($p, "s", $username);
    mysqli_stmt_execute($p);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($p));

    if ($user && password_verify($password, $user["password"])) {
        session_regenerate_id(true);
        $_SESSION["kasir"] = $user["username"];
        $_SESSION["id_pegawai"] = $user["id_pegawai"];
        $_SESSION["nama_lengkap"] = $user["nama_lengkap"];
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
        header("Location: kasir.php");
        exit;
    }
    $pesan = "Username atau password salah";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login Kasir</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{min-height:100vh;display:grid;place-items:center;padding:20px;font-family:'Plus Jakarta Sans',sans-serif;color:#fbf3ea;background:radial-gradient(circle at 12% 15%,#4d3018 0,transparent 38%),radial-gradient(circle at 88% 90%,#3a2a14 0,transparent 35%),#16100c}
.bungkus{display:grid;grid-template-columns:1.1fr 1fr;width:100%;max-width:940px;overflow:hidden;background:#2a1f19;border:1px solid #4a382d;border-radius:28px;box-shadow:0 30px 60px rgba(0,0,0,.45)}
.promo{display:flex;flex-direction:column;justify-content:space-between;gap:32px;padding:42px;background:linear-gradient(145deg,#b8742f,#8a5423 55%,#4d3018)}
.merek{display:flex;align-items:center;gap:12px;font-size:20px;font-weight:800}
.logo{display:grid;place-items:center;width:46px;height:46px;border-radius:14px;background:#fff}
.promo h2{font-size:31px;line-height:1.25;margin-bottom:12px}
.promo p{color:#f8e8d4;font-size:15px;line-height:1.6}
ul{list-style:none;display:grid;gap:10px}
li{padding:12px 16px;border-radius:14px;background:rgba(255,255,255,.12);font-size:14px;font-weight:600}
form{display:flex;flex-direction:column;justify-content:center;padding:48px 42px}
h1{font-size:26px;margin-bottom:6px}
.sub{color:#bfa996;font-size:14px;margin-bottom:28px}
label{font-size:13px;font-weight:700;color:#e0d0c0;margin-bottom:8px}
.isian{position:relative;margin-bottom:18px}
input{width:100%;padding:14px 16px;font:inherit;font-size:15px;color:#fbf3ea;background:#1c1410;border:2px solid #4a382d;border-radius:14px;outline:none}
input:focus{border-color:#e8ac6a;box-shadow:0 0 0 4px rgba(232,172,106,.2)}
.isian button{position:absolute;right:8px;top:50%;transform:translateY(-50%);padding:6px 10px;font:inherit;font-size:12px;font-weight:700;color:#f0c490;background:none;border:0;cursor:pointer}
#pass{padding-right:96px}
.masuk{margin-top:8px;padding:15px;font:inherit;font-size:16px;font-weight:800;color:#fff;background:linear-gradient(90deg,#b8742f,#d9944a);border:0;border-radius:14px;cursor:pointer}
.kaki{margin-top:28px;text-align:center;font-size:12px;color:#a08976}
.pesan{margin-bottom:18px;padding:12px 14px;font-size:14px;font-weight:600;color:#fecaca;background:rgba(239,68,68,.15);border:1px solid #ef4444;border-radius:12px}
.masuk:disabled{opacity:.6;cursor:wait}
@media(max-width:720px){.bungkus{grid-template-columns:1fr;max-width:420px}.promo{padding:24px}.promo div:nth-child(2),.promo ul{display:none}form{padding:30px 24px}}
</style>
<meta name="theme-color" content="#1c1410">
<link rel="icon" href="icon-192.png">
<link rel="apple-touch-icon" href="icon-192.png">

<script>
// 1. BUAT MANIFEST
(() => {
  const dasar = new URL('./', location.href).href;
  const manifest = {
    id: dasar + 'login.php',
    name: 'Kasir Cafe',
    short_name: 'Kasir Cafe',
    start_url: dasar + 'login.php',
    scope: dasar,
    display: 'standalone',
    background_color: '#1c1410',
    theme_color: '#1c1410',
    icons: [192, 512].flatMap(n => ['any', 'maskable'].map(guna => ({ src: dasar + 'icon-' + n + '.png', sizes: n + 'x' + n, type: 'image/png', purpose: guna })))
  };
  const link = document.createElement('link');
  link.rel = 'manifest';
  link.href = URL.createObjectURL(new Blob([JSON.stringify(manifest)], { type: 'application/manifest+json' }));
  document.head.appendChild(link);
})();

// 2. DAFTARKAN SERVICE WORKER (Dipindah ke atas agar langsung dieksekusi)
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    navigator.serviceWorker.register('/sw.js')
      .then(reg => console.log('SW berhasil didaftarkan:', reg.scope))
      .catch(err => console.log('SW gagal didaftarkan:', err));
  });
}
</script>
</head>
<body>
<div class="bungkus">
  <section class="promo">
    <div class="merek"><span class="logo"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#8a5423" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h13v5a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5zM17 11h1a3 3 0 0 1 0 6h-1.5M8 3v3M12.5 3v3"/></svg></span>POS CAFE</div>
    <div><h2>Kelola cafe dari satu tempat.</h2><p>Terima pesanan dari meja, proses di kasir, dan pantau penjualan setiap hari.</p></div>
    <ul><li>📱 Pesan lewat QR meja</li><li>🧾 Dasbor kasir dan cetak struk</li><li>📊 Laporan penjualan</li></ul>
  </section>
  <form method="post" id="form-login">
    <h1>Selamat datang 👋</h1>
    <p class="sub">Masuk untuk membuka halaman kasir.</p>
    <?php if ($pesan) : ?><div class="pesan" role="alert">⚠️ <?= htmlspecialchars($pesan) ?></div><?php endif; ?>
    <label for="user">Username</label>
    <div class="isian"><input id="user" type="text" name="username" value="<?= htmlspecialchars($username) ?>" placeholder="Masukkan username" autocomplete="username" required></div>
    <label for="pass">Password</label>
    <div class="isian"><input id="pass" type="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required><button type="button" id="lihat">Lihat</button></div>
    <button type="submit" class="masuk" id="masuk">Masuk →</button>
    <p class="kaki">© 2026 POS Cafe</p>
  </form>
</div>
<script>
const pass = document.getElementById("pass");
const lihat = document.getElementById("lihat");
const masuk = document.getElementById("masuk");

lihat.addEventListener("click", function () {
  const tersembunyi = pass.type === "password";
  pass.type = tersembunyi ? "text" : "password";
  lihat.textContent = tersembunyi ? "Sembunyi" : "Lihat";
});

document.getElementById("form-login").addEventListener("submit", function () {
  masuk.disabled = true;
  masuk.textContent = "Memproses...";
});

window.addEventListener("pageshow", function () {
  masuk.disabled = false;
  masuk.textContent = "Masuk →";
});
</script>
<button type="button" id="pasang" hidden style="position:fixed;left:50%;bottom:18px;transform:translateX(-50%);z-index:10;padding:13px 22px;font:700 14px 'Plus Jakarta Sans',sans-serif;white-space:nowrap;color:#1c1410;background:#fbf3ea;border:0;border-radius:999px;box-shadow:0 8px 24px rgba(0,0,0,.45);cursor:pointer">📲 Pasang Aplikasi Kasir</button>
<script>
// Tombol instal (hanya muncul jika syarat PWA terpenuhi)
(() => {
  const tombol = document.getElementById('pasang');
  let ajakan = null;
  window.addEventListener('beforeinstallprompt', e => { e.preventDefault(); ajakan = e; tombol.hidden = false; });
  tombol.addEventListener('click', async () => {
    if (!ajakan) return;
    ajakan.prompt();
    await ajakan.userChoice;
    ajakan = null;
    tombol.hidden = true;
  });
  window.addEventListener('appinstalled', () => { tombol.hidden = true; });
})();
</script>
</body>
</html>