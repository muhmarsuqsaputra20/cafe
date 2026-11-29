<?php
require "cek_login.php";
require "koneksi.php";
require "fungsi.php";
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION["csrf"])) $_SESSION["csrf"] = bin2hex(random_bytes(32));

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($_SESSION["csrf"], (string) ($_POST["csrf"] ?? ""))) {
        exit("Sesi tidak valid. Muat ulang halaman.");
    }
    $id = (int) ($_POST["id"] ?? 0);
    $habis = ($_POST["habis"] ?? "") === "1" ? 1 : 0;
    $ubah = mysqli_prepare($koneksi, "UPDATE menu SET habis = ? WHERE id = ?");
    mysqli_stmt_bind_param($ubah, "ii", $habis, $id);
    mysqli_stmt_execute($ubah);
    header("Location: menu_habis.php#menu-" . $id);
    exit;
}

$menu = mysqli_fetch_all(mysqli_query($koneksi, "SELECT * FROM menu ORDER BY kategori, nama"), MYSQLI_ASSOC);
$jumlah_habis = count(array_filter($menu, fn($m) => !empty($m["habis"])));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Menu Habis</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    [hidden] { display: none !important; }
    body { display: flex; min-height: 100vh; font-family: 'Plus Jakarta Sans', sans-serif; background: #1c1410; color: #fbf3ea; }
    aside.sisi { flex: 0 0 248px; padding: 20px; background: #2a1f19; }
    .sisi a { display: block; padding: 10px; color: #bfa996; text-decoration: none; }
    main { flex: 1; min-width: 0; padding: 32px 24px; }
    h1 { font-size: 26px; }
    .ket { margin: 6px 0 20px; color: #bfa996; font-size: 14px; }
    input[type=search] { width: 100%; max-width: 380px; margin-bottom: 18px; padding: 12px 14px; font: inherit; font-size: 14px; color: #fff; background: #2a1f19; border: 2px solid #4a382d; border-radius: 12px; }
    .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 14px; }
    .kartu { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 16px; background: #2a1f19; border: 1px solid #4a382d; border-radius: 16px; scroll-margin: 20px; }
    .kartu.habis { border-color: #ef4444; }
    .kartu strong { display: block; font-size: 15px; }
    .kartu small { display: block; margin: 3px 0 8px; color: #bfa996; }
    .tanda { display: inline-block; padding: 3px 10px; font-size: 11px; font-weight: 800; color: #34d399; background: rgba(16,185,129,.15); border-radius: 20px; }
    .habis .tanda { color: #f87171; background: rgba(239,68,68,.15); }
    .kartu button { padding: 10px 14px; font: inherit; font-size: 13px; font-weight: 700; color: #fff; white-space: nowrap; background: #dc2626; border: 0; border-radius: 10px; cursor: pointer; }
    .kartu.habis button { background: #059669; }
    @media (max-width: 768px) { body { display: block; } aside.sisi { display: flex; overflow-x: auto; padding: 8px; } .sisi a { white-space: nowrap; } main { padding: 16px; } }
  </style>
</head>
<body>
  <aside class="sisi"><a href="kasir.php">← Kasir</a></aside>
  <main>
    <h1>Menu Habis</h1>
    <p class="ket">Tandai menu yang stoknya kosong. Saat ini <?= $jumlah_habis ?> menu ditandai habis.</p>
    <input type="search" id="cari" placeholder="🔍 Cari menu" aria-label="Cari menu">
    <div class="grid">
      <?php foreach ($menu as $m) : $habis = !empty($m["habis"]); ?>
        <div class="kartu <?= $habis ? "habis" : "" ?>" id="menu-<?= (int) $m["id"] ?>" data-nama="<?= e($m["nama"]) ?>">
          <div>
            <strong><?= e($m["nama"]) ?></strong>
            <small><?= e($m["kategori"]) ?> · <?= rupiah($m["harga"]) ?></small>
            <span class="tanda"><?= $habis ? "HABIS" : "TERSEDIA" ?></span>
          </div>
          <form method="post">
            <input type="hidden" name="csrf" value="<?= e($_SESSION["csrf"]) ?>">
            <input type="hidden" name="id" value="<?= (int) $m["id"] ?>">
            <button name="habis" value="<?= $habis ? 0 : 1 ?>"><?= $habis ? "Tersedia lagi" : "Tandai habis" ?></button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </main>
  <script>
    document.getElementById('cari').addEventListener('input', e => {
      const kata = e.target.value.toLowerCase();
      document.querySelectorAll('.kartu').forEach(k => k.hidden = !k.dataset.nama.toLowerCase().includes(kata));
    });
  </script>
 <script src="tampilan.js?v=<?= filemtime(__DIR__ . '/tampilan.js') ?>"></script>
</html>