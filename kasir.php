<?php
require "cek_login.php";
require "koneksi.php";
require "fungsi.php";

$data   = mysqli_query($koneksi, "SELECT * FROM pesanan WHERE status != 'selesai' ORDER BY id");
$pesanan = mysqli_fetch_all($data, MYSQLI_ASSOC);
$hari   = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(*) AS jumlah, COALESCE(SUM(total),0) AS omzet
     FROM pesanan WHERE status = 'selesai' AND DATE(dibuat) = CURDATE()"));
$baru   = count(array_filter($pesanan, fn($p) => $p["status"] === "baru"));
$maxId  = (int) mysqli_fetch_row(mysqli_query($koneksi,
    "SELECT COALESCE(MAX(id),0) FROM pesanan"))[0];

$detail = mysqli_prepare($koneksi,
    "SELECT m.nama, d.jumlah, d.harga
     FROM detail_pesanan d JOIN menu m ON m.id = d.menu_id
     WHERE d.pesanan_id = ?");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kasir</title>
  <link rel="stylesheet" href="kasir.css">
  <style>
    /* ── Titik hijau "live" di judul ── */
    #live-dot {
      display: inline-block;
      width: 9px; height: 9px;
      background: #22c55e;
      border-radius: 50%;
      margin-left: 6px;
      vertical-align: middle;
      animation: livePulse 2s infinite;
    }
    @keyframes livePulse {
      0%,100% { opacity:1; transform:scale(1); }
      50%      { opacity:.35; transform:scale(.8); }
    }

    /* ── Banner notifikasi pesanan baru ── */
    #notif-banner {
      display: none;
      position: fixed;
      top: 72px; left: 50%;
      transform: translateX(-50%);
      background: #f59e0b;
      color: #fff;
      padding: 11px 30px;
      border-radius: 999px;
      font-weight: 700;
      font-size: .97rem;
      z-index: 9999;
      box-shadow: 0 6px 24px rgba(0,0,0,.22);
      white-space: nowrap;
    }
    #notif-banner.show {
      display: block;
      animation: slideDown .3s ease;
    }
    @keyframes slideDown {
      from { opacity:0; top:52px; }
      to   { opacity:1; top:72px; }
    }

    /* ── Tombol Cetak Struk ── */
    .btn-struk {
      display: block; width: 100%; margin-top: 8px;
      padding: 7px 0; border: 1.5px solid #cbd5e1;
      border-radius: 7px; background: #fff; color: #475569;
      font-size: .82rem; font-weight: 600; text-align: center;
      text-decoration: none; cursor: pointer; transition: .18s;
    }
    .btn-struk:hover { background: #f1f5f9; border-color: #94a3b8; color: #0f172a; }
  </style>
</head>
<body>

  <!-- Banner notifikasi (muncul di tengah atas saat ada pesanan baru) -->
  <div id="notif-banner">🔔 Pesanan baru masuk!</div>

  <header>
    <h1>☕ Pesanan Masuk <span id="live-dot" title="Auto-refresh aktif"></span></h1>
    <nav>
      <a class="aktif" href="kasir.php">Kasir</a>
      <a href="kelola.php">Kelola Menu</a>
      <a href="qr.php">QR Meja</a>
      <?php if (file_exists(__DIR__ . "/laporan.php")) : ?>
        <a href="laporan.php">Laporan</a>
      <?php endif; ?>
      <a href="logout.php">Keluar</a>
    </nav>
  </header>

  <!-- Konten utama (di-refresh otomatis via AJAX) -->
  <div id="konten-utama">
    <div class="angka">
      <div><span>Pesanan baru</span><strong><?= $baru ?></strong></div>
      <div><span>Sedang diproses</span><strong><?= count($pesanan) - $baru ?></strong></div>
      <div><span>Selesai hari ini</span><strong><?= (int) $hari["jumlah"] ?></strong></div>
      <div><span>Pendapatan hari ini</span><strong><?= rupiah($hari["omzet"]) ?></strong></div>
    </div>

    <?php if (!$pesanan) : ?>
      <p class="sepi">Belum ada pesanan aktif.</p>
    <?php endif; ?>

    <div class="grid">
      <?php foreach ($pesanan as $p) : ?>
        <article class="kotak <?= $p["status"] === "baru" ? "baru" : "diproses" ?>">
          <div class="judul">
            <h2>Meja <?= (int) $p["meja"] ?></h2>
            <em><?= e($p["status"]) ?></em>
          </div>
          <p class="kecil">
            #<?= (int) $p["id"] ?> · <?= date("H:i", strtotime($p["dibuat"])) ?>
            <?= $p["nama"] !== "" ? " · " . e($p["nama"]) : "" ?>
          </p>
          <ul>
            <?php
            mysqli_stmt_bind_param($detail, "i", $p["id"]);
            mysqli_stmt_execute($detail);
            $baris = mysqli_stmt_get_result($detail);
            while ($d = mysqli_fetch_assoc($baris)) : ?>
              <li>
                <span><?= (int) $d["jumlah"] ?> × <?= e($d["nama"]) ?></span>
                <span><?= rupiah($d["jumlah"] * $d["harga"]) ?></span>
              </li>
            <?php endwhile; ?>
            <?php if ($p["pajak"] > 0) : ?>
              <li class="pajak"><span>Pajak</span><span><?= rupiah($p["pajak"]) ?></span></li>
            <?php endif; ?>
          </ul>
          <?php if ($p["catatan"] !== "") : ?>
            <p class="catatan">📝 <?= e($p["catatan"]) ?></p>
          <?php endif; ?>
          <p class="total">
            <span><?= e($p["pembayaran"]) ?></span>
            <strong><?= rupiah($p["total"]) ?></strong>
          </p>
          <form method="post" action="status.php">
            <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">
            <input type="hidden" name="id"   value="<?= (int) $p["id"] ?>">
            <?php if ($p["status"] === "baru") : ?>
              <button name="status" value="diproses">Proses</button>
            <?php else : ?>
              <button name="status" value="selesai">Selesai &amp; Dibayar</button>
            <?php endif; ?>
          </form>
          <a class="btn-struk"
             href="struk.php?id=<?= (int) $p["id"] ?>"
             target="_blank">🖨️ Cetak Struk</a>
        </article>
      <?php endforeach; ?>
    </div>
  </div><!-- /#konten-utama -->

  <script>
  (function () {
    // ID pesanan tertinggi saat halaman pertama dimuat
    let maxId = <?= $maxId ?>;
    let sedangRefresh = false;
    let bannerTimer   = null;

    // ── 1. Suara notifikasi (Web Audio API, tanpa file audio) ───────────────
    function bunyikanNotif() {
      try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        function nada(freq, mulai, durasi) {
          const osc  = ctx.createOscillator();
          const gain = ctx.createGain();
          osc.connect(gain);
          gain.connect(ctx.destination);
          osc.type = 'sine';
          osc.frequency.value = freq;
          gain.gain.setValueAtTime(0.35, ctx.currentTime + mulai);
          gain.gain.exponentialRampToValueAtTime(
            0.001, ctx.currentTime + mulai + durasi);
          osc.start(ctx.currentTime + mulai);
          osc.stop(ctx.currentTime + mulai + durasi + 0.05);
        }
        // Pola: ding-dong-ding-DONG
        nada(880,  0.00, 0.12);
        nada(1100, 0.16, 0.12);
        nada(880,  0.32, 0.12);
        nada(1320, 0.48, 0.28);
      } catch (_) {}
    }

    // ── 2. Banner notifikasi ─────────────────────────────────────────────────
    function tampilkanBanner(jumlahBaru) {
      const el = document.getElementById('notif-banner');
      el.textContent = '🔔 ' + jumlahBaru + ' pesanan baru masuk!';
      el.classList.add('show');
      clearTimeout(bannerTimer);
      bannerTimer = setTimeout(() => el.classList.remove('show'), 5000);
    }

    // ── 3. Refresh konten tanpa muat ulang halaman ───────────────────────────
    async function refreshKonten() {
      if (sedangRefresh) return;
      sedangRefresh = true;
      try {
        const res  = await fetch('kasir_data.php', { cache: 'no-store' });
        const html = await res.text();
        document.getElementById('konten-utama').innerHTML = html;
      } catch (_) {
      } finally {
        sedangRefresh = false;
      }
    }

    // ── 4. Polling cek_baru.php setiap 8 detik ──────────────────────────────
    setInterval(async () => {
      try {
        const res  = await fetch('cek_baru.php', { cache: 'no-store' });
        const data = await res.json();

        if (data.max_id > maxId) {
          // Ada pesanan baru!
          maxId = data.max_id;
          bunyikanNotif();
          tampilkanBanner(data.baru);
          await refreshKonten();
        }
      } catch (_) {}
    }, 8000);

    // ── 5. Sinkronisasi status otomatis setiap 30 detik ─────────────────────
    setInterval(refreshKonten, 30000);

  })();
  </script>
</body>
</html>
