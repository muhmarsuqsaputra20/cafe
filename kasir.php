<?php
require "cek_login.php";
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION["csrf"])) $_SESSION["csrf"] = bin2hex(random_bytes(32));
require "koneksi.php";
require "fungsi.php";

$sesi_aktif = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT kasir, nama_lengkap, id_pegawai FROM sesi_kasir WHERE status = 'buka' ORDER BY id DESC LIMIT 1"));
$nama_kasir = $sesi_aktif && $sesi_aktif['nama_lengkap'] ? $sesi_aktif['nama_lengkap'] : ($sesi_aktif ? $sesi_aktif['kasir'] : 'Belum Buka Sesi');
$id_kasir = $sesi_aktif && $sesi_aktif['id_pegawai'] ? $sesi_aktif['id_pegawai'] : '';

$data = mysqli_query($koneksi, "SELECT * FROM pesanan WHERE status != 'selesai' ORDER BY id");
$pesanan = mysqli_fetch_all($data, MYSQLI_ASSOC);
$hari = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(*) AS jumlah, COALESCE(SUM(total), 0) AS omzet FROM pesanan WHERE status = 'selesai' AND DATE(dibuat) = CURDATE()"));
$baru = count(array_filter($pesanan, fn($p) => $p["status"] === "baru"));

$detail = mysqli_prepare($koneksi,
    "SELECT m.nama, d.jumlah, d.harga FROM detail_pesanan d JOIN menu m ON m.id = d.menu_id WHERE d.pesanan_id = ?");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kasir - Cafe</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg-body: #1c1410; --bg-card: #2a1f19; --bg-hover: #4a382d;
      --primary: #d9944a; --primary-hover: #c4823c; --success: #10b981;
      --text-main: #fbf3ea; --text-muted: #bfa996; --border-color: #4a382d;
      --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.3);
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg-body); color: var(--text-main); display: flex; min-height: 100vh; }
    
    .sidebar { width: 260px; background: var(--bg-card); border-right: 1px solid var(--border-color); padding: 24px; display: flex; flex-direction: column; gap: 8px; z-index: 100; }
    .sidebar h1 { font-size: 22px; font-weight: 800; margin-bottom: 32px; color: var(--primary); display: flex; align-items: center; gap: 10px; }
    .sidebar a { display: flex; align-items: center; gap: 12px; padding: 14px 16px; border-radius: 12px; color: var(--text-muted); text-decoration: none; font-weight: 600; font-size: 15px; transition: all 0.2s; }
    .sidebar a:hover { background-color: var(--bg-hover); color: var(--text-main); }
    .sidebar a.aktif { background-color: var(--primary); color: white; box-shadow: 0 4px 12px rgba(217,148,74, 0.3); }
    .sidebar a.keluar { color: #f87171; margin-top: auto; }
    .sidebar a.keluar:hover { background-color: rgba(248, 113, 113, 0.1); }

    .main-content { flex: 1; padding: 32px; overflow-y: auto; }
    .header-atas { display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; }
    .header-atas h2 { font-size: 28px; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px; }
    
    .user-info { display: flex; align-items: center; gap: 10px; font-size: 14px; color: var(--text-main); font-weight: 700; background: rgba(217,148,74, 0.15); padding: 8px 16px; border-radius: 20px; box-shadow: var(--shadow-sm); border: 1px solid rgba(217,148,74, 0.3); }
    .user-info span.status { width: 8px; height: 8px; background: var(--success); border-radius: 50%; display: inline-block; animation: pulse 2s infinite; }
    @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.4; } 100% { opacity: 1; } }

    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 32px; }
    .stat-card { background: var(--bg-card); padding: 24px; border-radius: 20px; box-shadow: var(--shadow-sm); border: 1px solid var(--border-color); position: relative; overflow: hidden; transition: transform 0.2s; }
    .stat-card:hover { transform: translateY(-2px); }
    .stat-card span { font-size: 13px; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
    .stat-card strong { display: block; font-size: 32px; font-weight: 800; color: var(--text-main); margin-top: 8px; }

    .menu-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 24px; }
    .kotak { background: var(--bg-card); border-radius: 20px; padding: 24px; box-shadow: var(--shadow-sm); border: 1px solid var(--border-color); transition: all 0.2s; }
    .kotak:hover { box-shadow: 0 10px 15px -3px rgba(0,0,0,0.3); transform: translateY(-2px); border-color: #7a6252; }
    .kotak.baru { border-left: 4px solid #f2bd3a; }
    .kotak.diproses { border-left: 4px solid var(--primary); }

    .judul { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
    .judul h3 { font-size: 20px; font-weight: 800; color: var(--text-main); }
    .judul em { font-size: 11px; font-weight: 800; text-transform: uppercase; font-style: normal; padding: 6px 14px; border-radius: 20px; letter-spacing: 0.5px; }
    .kotak.baru .judul em { background: rgba(242,189,58, 0.15); color: #fbbf24; }
    .kotak.diproses .judul em { background: rgba(217,148,74, 0.15); color: #e8ac6a; }

    .kecil { font-size: 13px; color: var(--text-muted); margin-bottom: 16px; padding-bottom: 16px; border-bottom: 1px dashed var(--border-color); font-weight: 500; }
    ul { list-style: none; margin-bottom: 16px; }
    ul li { display: flex; justify-content: space-between; font-size: 15px; margin-bottom: 10px; color: var(--text-main); font-weight: 500; }
    ul li.pajak { color: var(--text-muted); font-size: 13px; padding-top: 10px; border-top: 1px dashed var(--border-color); margin-top: 10px; }
    .catatan { background: rgba(242,189,58, 0.1); color: #fbbf24; padding: 12px; border-radius: 12px; font-size: 13px; margin-bottom: 16px; border: 1px solid rgba(242,189,58, 0.2); font-weight: 500; }
    .total { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
    .total span { font-size: 13px; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
    .total strong { font-size: 24px; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px; }

    form { display: flex; flex-direction: column; gap: 12px; }
    button { width: 100%; padding: 14px; border: none; border-radius: 12px; font-size: 15px; font-weight: 700; cursor: pointer; transition: all 0.2s; font-family: 'Plus Jakarta Sans', sans-serif; }
    .btn-proses { background: var(--primary); color: white; box-shadow: 0 4px 12px rgba(217,148,74, 0.3); }
    .btn-proses:hover { background: var(--primary-hover); transform: translateY(-1px); }
    .btn-selesai { background: var(--success); color: white; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3); }
    .btn-selesai:hover { background: #059669; transform: translateY(-1px); }
    .btn-struk { display: block; text-align: center; width: 100%; padding: 14px; background-color: transparent; color: var(--text-main); border: 2px solid var(--border-color); border-radius: 12px; font-size: 15px; font-weight: 700; text-decoration: none; transition: all 0.2s; }
    .btn-struk:hover { background-color: var(--bg-hover); border-color: #7a6252; }
    .sepi { text-align: center; color: var(--text-muted); font-size: 16px; padding: 60px; font-style: italic; }

    .bottom-nav { display: none; }
    @media (max-width: 768px) {
      body { flex-direction: column; padding-bottom: 80px; }
      .sidebar { display: none; }
      .bottom-nav { display: flex; position: fixed; bottom: 0; left: 0; right: 0; background: rgba(42,31,25, 0.95); backdrop-filter: blur(10px); border-top: 1px solid var(--border-color); padding: 10px 16px; justify-content: space-around; align-items: center; z-index: 1000; box-shadow: 0 -4px 12px rgba(0,0,0,0.3); }
      .bottom-nav a { display: flex; flex-direction: column; align-items: center; gap: 4px; text-decoration: none; color: var(--text-muted); font-size: 11px; font-weight: 600; }
      .bottom-nav a.aktif { color: var(--primary); }
      .bottom-nav a span.icon { font-size: 20px; }
      .header-atas { flex-direction: column; align-items: flex-start; gap: 12px; margin-bottom: 24px; }
      .header-atas h2 { font-size: 24px; }
      .main-content { padding: 20px; }
      .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
      .stat-card { padding: 16px; border-radius: 16px; }
      .stat-card span { font-size: 11px; }
      .stat-card strong { font-size: 24px; }
      .menu-grid { grid-template-columns: 1fr; }
      .kotak { padding: 20px; border-radius: 16px; }
    }
    .btn-proses, .sidebar a.aktif { color: #1c1410; }
  </style>
</head>
<body>
  <aside class="sidebar">
    <h1>☕ POS CAFE</h1>
    <a class="aktif" href="kasir.php">🏠 Kasir</a>
    <a href="pos.php">🛒 Order Kasir</a>
    <a href="kelola.php">📋 Kelola Menu</a>
    <a href="order.php">🧾 Order</a>
    <a href="qr.php">📱 QR Pesan</a>
    <a href="laporan.php">📊 Laporan</a>
    <a href="sesi_kasir.php">💼 Sesi Kasir</a>
    <a href="stok.php">📦 Manajemen Stok</a>
    <a href="menu_habis.php">🚫 Menu Habis</a>
    <a href="pelanggan.php">👥 Data Pelanggan</a>
    <a href="profil.php">👤 Profil</a>
    <a href="logout.php" class="keluar">🚪 Keluar</a>
  </aside>

  <main class="main-content">
    <div class="header-atas">
      <h2>Pesanan Masuk</h2>
      <div class="user-info">
        <span class="status"></span>
        <?= e($nama_kasir) ?> <?= $id_kasir ? '(' . e($id_kasir) . ')' : '' ?>
      </div>
    </div>

    <div class="stats-grid">
      <div class="stat-card"><span>Pesanan Baru</span><strong style="color:#f2bd3a;"><?= $baru ?></strong></div>
      <div class="stat-card"><span>Sedang Diproses</span><strong style="color:var(--primary);"><?= count($pesanan) - $baru ?></strong></div>
      <div class="stat-card"><span>Selesai Hari Ini</span><strong style="color:var(--success);"><?= (int) $hari["jumlah"] ?></strong></div>
      <div class="stat-card"><span>Pendapatan Hari Ini</span><strong><?= rupiah($hari["omzet"]) ?></strong></div>
    </div>

    <?php if (!$pesanan) : ?><p class="sepi">Belum ada pesanan aktif saat ini.</p><?php endif; ?>

    <div class="menu-grid">
      <?php foreach ($pesanan as $p) : ?>
        <article class="kotak <?= $p["status"] === "baru" ? "baru" : "diproses" ?>">
          <div class="judul">
            <h3><?= e(["Dine In" => "Makan di Sini", "Take Away" => "Dibungkus"][$p["tipe_order"] ?? "Dine In"] ?? ($p["tipe_order"] ?? "")) ?></h3>
            <em><?= e($p["status"]) ?></em>
          </div>
          <p class="kecil">#<?= (int) $p["id"] ?> · <?= date("H:i", strtotime($p["dibuat"])) ?><?= $p["nama"] !== "" ? " · " . e($p["nama"]) : "" ?></p>
          
          <div style="margin-bottom:12px;">
            <?php 
            $tipe = $p["tipe_order"] ?? "Dine In";
            $ikon = $tipe === "Take Away" ? "🛍️" : ($tipe === "Delivery" ? "🛵" : "🍽️");
            $warna = $tipe === "Take Away" ? "rgba(16,185,129,0.15); color:#34d399;" : ($tipe === "Delivery" ? "rgba(242,189,58,0.15); color:#fbbf24;" : "rgba(217,148,74,0.15); color:#e8ac6a;");
            ?>
            <span style="display:inline-block; padding:4px 10px; border-radius:20px; font-size:11px; font-weight:700; background:<?= $warna ?>">
              <?= $ikon ?> <?= e($tipe) ?>
            </span>
          </div>
          
          <ul>
            <?php
            mysqli_stmt_bind_param($detail, "i", $p["id"]);
            mysqli_stmt_execute($detail);
            $baris = mysqli_stmt_get_result($detail);
            while ($d = mysqli_fetch_assoc($baris)) : ?>
              <li><span><?= (int) $d["jumlah"] ?> × <?= e($d["nama"]) ?></span><span>Rp <?= number_format($d["jumlah"] * $d["harga"], 0, ",", ".") ?></span></li>
            <?php endwhile; ?>
            <?php if ($p["pajak"] > 0) : ?><li class="pajak"><span>Pajak</span><span>Rp <?= number_format($p["pajak"], 0, ",", ".") ?></span></li><?php endif; ?>
            <?php if (!empty($p["ongkir"])) : ?><li class="pajak"><span>Ongkos kirim</span><span><?= rupiah($p["ongkir"]) ?></span></li><?php endif; ?>
          </ul>

          <?php if ($p["catatan"] !== "") : ?><p class="catatan">📝 <?= e($p["catatan"]) ?></p><?php endif; ?>
          
          <div class="total">
            <span><?= e($p["pembayaran"]) ?></span>
            <strong><?= rupiah($p["total"]) ?></strong>
          </div>

          <?php if (($p["tipe_order"] ?? "") === "Delivery" && !empty($p["alamat"])) : ?>
            <p class="catatan">📍 <?= e($p["nama"]) ?> · <?= e($p["no_hp"] ?? "") ?><br><?= e($p["alamat"]) ?></p>
          <?php endif; ?>

          <form method="post" action="status.php">
            <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">
            <input type="hidden" name="id" value="<?= (int) $p["id"] ?>">
            <?php if ($p["status"] === "baru") : ?>
              <button class="btn-proses" name="status" value="diproses">Proses Pesanan ➔</button>
            <?php else : ?>
              <button class="btn-selesai" name="status" value="selesai">Selesai &amp; Dibayar ✓</button>
            <?php endif; ?>
          </form>
          
          <a href="struk.php?id=<?= (int) $p["id"] ?>" target="_blank" class="btn-struk" style="margin-top:12px;">🖨️ Cetak Struk</a>
          <a href="label.php?id=<?= (int) $p["id"] ?>" target="_blank" class="btn-struk" style="margin-top:12px;">🏷️ Stiker Gelas</a>
        </article>
      <?php endforeach; ?>
    </div>
  </main>

  <nav class="bottom-nav">
    <a class="aktif" href="kasir.php"><span class="icon">🏠</span>Kasir</a>
    <a href="kelola.php"><span class="icon">📋</span>Menu</a>
    <a href="qr.php"><span class="icon">📱</span>QR</a>
    <a href="laporan.php"><span class="icon">📊</span>Laporan</a>
    <a href="sesi_kasir.php"><span class="icon">💼</span>Sesi</a>
  </nav>
  <script src="tampilan.js?v=<?= filemtime(__DIR__ . '/tampilan.js') ?>"></script>
  <script>
  // Pesanan masuk otomatis + bunyi notifikasi
  (() => {
    const JEDA = 5000; // cek setiap 5 detik
    const judulAsli = document.title;
    const simpan = v => { try { localStorage.setItem('pesananTerakhir', v); } catch (e) {} };
    let dilihat = null;
    try { const v = localStorage.getItem('pesananTerakhir'); if (v !== null) dilihat = Number(v); } catch (e) {}

    // Ringkasan "nomor:tombol" tiap pesanan, untuk mendeteksi perubahan
    const sidik = dok => [...dok.querySelectorAll('.menu-grid form')]
      .map(f => f.querySelector('[name="id"]').value + ':' + f.querySelector('button[name="status"]').value);
    const nomorBaru = daftar => Math.max(0, ...daftar.filter(x => x.endsWith(':diproses')).map(x => parseInt(x, 10)));
    let daftarLama = sidik(document).join();

    const gaya = document.createElement('style');
    gaya.textContent = `
      .nt { position: fixed; right: 18px; bottom: 18px; z-index: 2000; display: flex; flex-direction: column; align-items: flex-end; gap: 10px; }
      .nt button { width: auto; padding: 11px 16px; font-size: 13px; color: #fff; background: #4a382d; border-radius: 999px; box-shadow: 0 8px 20px rgba(0,0,0,.35); }
      .nt button.aktif { background: #15803d; }
      .nt .info { width: 270px; max-width: calc(100vw - 36px); padding: 16px; background: #2a1f19; border: 2px solid #f2bd3a; border-radius: 16px; box-shadow: 0 12px 30px rgba(0,0,0,.45); }
      .nt .info strong { display: block; margin-bottom: 4px; }
      .nt .info p { margin-bottom: 12px; font-size: 13px; color: #e0d0c0; }
      .nt .info button { color: #1c1410; width: 100%; background: #d9944a; border-radius: 10px; }
      .nt .jam { padding: 5px 10px; font-size: 11px; color: #e0d0c0; background: rgba(28,20,16,.9); border-radius: 999px; }
      .nt .jam.galat { color: #fff; background: #b91c1c; }
      .nt [hidden] { display: none; }
      @media (max-width: 768px) { .nt { bottom: 92px; } }
      @media print { .nt { display: none; } }`;
    document.head.appendChild(gaya);

    const wadah = document.createElement('div');
    wadah.className = 'nt';
    wadah.innerHTML = `
      <div class="info" role="alert" hidden><strong>🔔 Pesanan baru masuk!</strong><p></p><button type="button">Oke, sudah dilihat</button></div>
      <button type="button" class="suara">🔕 Aktifkan suara</button>
      <span class="jam">Otomatis aktif...</span>`;
    document.body.appendChild(wadah);
    const info = wadah.querySelector('.info');
    const tombol = wadah.querySelector('.suara');
    const jam = wadah.querySelector('.jam');
    let audio = null;
    let terbaru = 0;

    function tandai() {
      const hidup = audio !== null && audio.state === 'running';
      tombol.textContent = hidup ? '🔔 Suara aktif' : '🔕 Aktifkan suara';
      tombol.classList.toggle('aktif', hidup);
    }
    // Browser hanya mengizinkan suara setelah halaman diklik
    async function hidupkan() {
      const Audio = window.AudioContext || window.webkitAudioContext;
      if (!Audio) return;
      if (!audio) { audio = new Audio(); audio.onstatechange = tandai; }
      await audio.resume();
      tandai();
    }
    function bunyi() {
      if (!audio || audio.state !== 'running') return;
      [880, 1100, 1320].forEach((frekuensi, i) => {
        const nada = audio.createOscillator();
        const volume = audio.createGain();
        const t = audio.currentTime + i * 0.25;
        nada.frequency.value = frekuensi;
        volume.gain.setValueAtTime(0.5, t);
        volume.gain.exponentialRampToValueAtTime(0.001, t + 0.22);
        nada.connect(volume).connect(audio.destination);
        nada.start(t);
        nada.stop(t + 0.23);
      });
    }
    tombol.addEventListener('click', () => hidupkan().then(bunyi));
    document.addEventListener('click', e => {
      if (!wadah.contains(e.target)) hidupkan().then(() => { if (!info.hidden) bunyi(); });
    });
    info.querySelector('button').addEventListener('click', () => {
      dilihat = terbaru;
      simpan(dilihat);
      info.hidden = true;
      document.title = judulAsli;
    });

    // Warna kartu angka mengikuti tampilan.js
    function warnaiKartu() {
      if (!document.getElementById('premium')) return;
      document.querySelectorAll('.stat-card').forEach((kartu, i) => kartu.classList.add('pm-angka', 'pm-warna' + i));
    }

    async function cek() {
      try {
        const jawab = await fetch('kasir.php?t=' + Date.now(), { cache: 'no-store' });
        if (!jawab.ok) throw new Error('server menjawab ' + jawab.status);
        const halaman = new DOMParser().parseFromString(await jawab.text(), 'text/html');
        const isiBaru = halaman.querySelector('.main-content');
        if (!isiBaru) throw new Error('muat ulang halaman atau login lagi');

        const daftar = sidik(halaman);
        if (daftar.join() !== daftarLama) {
          document.querySelector('.main-content').innerHTML = isiBaru.innerHTML;
          warnaiKartu();
          daftarLama = daftar.join();
        }

        terbaru = nomorBaru(daftar);
        if (dilihat === null) { dilihat = terbaru; simpan(dilihat); }
        if (terbaru > dilihat) {
          // Bunyi diulang sampai kasir menekan "Oke, sudah dilihat"
          const antre = daftar.filter(x => x.endsWith(':diproses')).length;
          info.querySelector('p').textContent = `Ada ${antre} pesanan yang belum diproses.`;
          info.hidden = false;
          document.title = '🔔 Pesanan baru! ' + judulAsli;
          bunyi();
        } else {
          info.hidden = true;
          document.title = judulAsli;
        }
        jam.textContent = 'Otomatis ✓ ' + new Date().toLocaleTimeString('id-ID');
        jam.classList.remove('galat');
      } catch (e) {
        jam.textContent = 'Gagal memperbarui: ' + e.message;
        jam.classList.add('galat');
      }
      setTimeout(cek, JEDA);
    }
    hidupkan(); // langsung aktif bila browser mengizinkan
    cek();
  })();
  </script>
</body>
</html>