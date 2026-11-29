<?php
require "cek_login.php";
require "koneksi.php";
require "fungsi.php";
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION["csrf"])) $_SESSION["csrf"] = bin2hex(random_bytes(32));

$sesi_aktif = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM sesi_kasir WHERE status = 'buka' ORDER BY id DESC LIMIT 1"));

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($_SESSION["csrf"], (string) ($_POST["csrf"] ?? ""))) {
        exit("Sesi tidak valid. Muat ulang halaman.");
    }

    // Buka sesi hanya jika belum ada sesi yang berjalan
    if (isset($_POST["buka_sesi"]) && !$sesi_aktif) {
        $kas_awal = max(0, (float) ($_POST["kas_awal"] ?? 0));
        $kasir = $_SESSION["kasir"] ?? "Kasir";
        $id_pegawai = $_SESSION["id_pegawai"] ?? "-";
        $nama_lengkap = $_SESSION["nama_lengkap"] ?? "-";

        $stmt = mysqli_prepare($koneksi, "INSERT INTO sesi_kasir (kasir, id_pegawai, nama_lengkap, kas_awal) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssd", $kasir, $id_pegawai, $nama_lengkap, $kas_awal);
        mysqli_stmt_execute($stmt);
        header("Location: sesi_kasir.php?sukses=buka");
        exit;
    }

    if (isset($_POST["tutup_sesi"]) && $sesi_aktif) {
        $kas_akhir = max(0, (float) ($_POST["kas_akhir"] ?? 0));
        $id_sesi = (int) $sesi_aktif["id"];
        $stmt = mysqli_prepare($koneksi, "UPDATE sesi_kasir SET kas_akhir = ?, waktu_tutup = NOW(), status = 'tutup' WHERE id = ? AND status = 'buka'");
        mysqli_stmt_bind_param($stmt, "di", $kas_akhir, $id_sesi);
        mysqli_stmt_execute($stmt);
        header("Location: sesi_kasir.php?sukses=tutup");
        exit;
    }

    header("Location: sesi_kasir.php");
    exit;
}

// Riwayat sesi beserta penjualan selama sesi tersebut
$hanya_saya = isset($_GET["saya"]);
$sql = "SELECT s.*, COUNT(p.id) AS transaksi,
    COALESCE(SUM(CASE WHEN p.pembayaran = 'Tunai' THEN p.total ELSE 0 END), 0) AS tunai,
    COALESCE(SUM(CASE WHEN p.pembayaran = 'QRIS' THEN p.total ELSE 0 END), 0) AS qris,
    COALESCE(SUM(CASE WHEN p.pembayaran NOT IN ('Tunai', 'QRIS') THEN p.total ELSE 0 END), 0) AS lain
  FROM sesi_kasir s
  LEFT JOIN pesanan p ON p.status = 'selesai' AND p.dibuat >= s.waktu_buka
    AND (s.waktu_tutup IS NULL OR s.status = 'buka' OR p.dibuat <= s.waktu_tutup)";
if ($hanya_saya) {
    $sql .= " WHERE s.kasir = ? OR (s.id_pegawai NOT IN ('', '-') AND s.id_pegawai = ?)";
}
$sql .= " GROUP BY s.id ORDER BY s.id DESC LIMIT 200";
$stmt = mysqli_prepare($koneksi, $sql);
if ($hanya_saya) {
    $kasir = $_SESSION["kasir"] ?? "";
    $id_pegawai = $_SESSION["id_pegawai"] ?? "-";
    mysqli_stmt_bind_param($stmt, "ss", $kasir, $id_pegawai);
}
mysqli_stmt_execute($stmt);
$riwayat = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$penjualan_tunai = 0;
if ($sesi_aktif) {
    $tgl_buka = $sesi_aktif["waktu_buka"];
    $stmt = mysqli_prepare($koneksi, "SELECT COALESCE(SUM(total), 0) AS total FROM pesanan WHERE status = 'selesai' AND pembayaran = 'Tunai' AND dibuat >= ?");
    mysqli_stmt_bind_param($stmt, "s", $tgl_buka);
    mysqli_stmt_execute($stmt);
    $penjualan_tunai = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))["total"];
}
$nama_user = $_SESSION["nama_lengkap"] ?? $_SESSION["kasir"] ?? "Kasir";
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sesi Kasir - Cafe</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg-body: #0f172a; --bg-card: #1e293b; --bg-hover: #334155;
      --primary: #6366f1; --primary-hover: #4f46e5; --success: #10b981; --danger: #ef4444;
      --text-main: #f8fafc; --text-muted: #94a3b8; --border-color: #334155;
      --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.3);
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg-body); color: var(--text-main); display: flex; min-height: 100vh; }
    
    .sidebar { width: 260px; background: var(--bg-card); border-right: 1px solid var(--border-color); padding: 24px; display: flex; flex-direction: column; gap: 8px; z-index: 100; }
    .sidebar h1 { font-size: 22px; font-weight: 800; margin-bottom: 32px; color: var(--primary); display: flex; align-items: center; gap: 10px; }
    .sidebar a { display: flex; align-items: center; gap: 12px; padding: 14px 16px; border-radius: 12px; color: var(--text-muted); text-decoration: none; font-weight: 600; font-size: 15px; transition: all 0.2s; }
    .sidebar a:hover { background-color: var(--bg-hover); color: var(--text-main); }
    .sidebar a.aktif { background-color: var(--primary); color: white; box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3); }
    .sidebar a.keluar { color: #f87171; margin-top: auto; }
    .sidebar a.keluar:hover { background-color: rgba(248, 113, 113, 0.1); }

    .main-content { flex: 1; min-width: 0; padding: 32px; }
    .header-atas { display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; }
    .header-atas h2 { font-size: 28px; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px; }
    .user-info { display: flex; align-items: center; gap: 10px; font-size: 14px; color: var(--text-main); font-weight: 700; background: rgba(99, 102, 241, 0.15); padding: 8px 16px; border-radius: 20px; border: 1px solid rgba(99, 102, 241, 0.3); }

    .container { max-width: 1100px; margin: 0 auto; }
    .dua { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 0 24px; align-items: start; }
    .akun { position: relative; }
    .akun summary { list-style: none; cursor: pointer; }
    .akun summary::-webkit-details-marker { display: none; }
    .akun div { position: absolute; right: 0; z-index: 200; width: 220px; margin-top: 8px; padding: 8px; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 14px; box-shadow: 0 16px 32px rgba(0,0,0,.4); }
    .akun a { display: block; padding: 11px 12px; border-radius: 10px; font-size: 14px; color: var(--text-main); text-decoration: none; }
    .akun a:hover { background: var(--bg-hover); }
    .akun a.merah { color: #f87171; }
    .petunjuk { padding: 16px 20px 16px 38px; margin-bottom: 24px; font-size: 13px; line-height: 1.8; color: var(--text-muted); background: rgba(99,102,241,.08); border-left: 4px solid var(--primary); border-radius: 12px; }
    .alat { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
    .tab { display: flex; gap: 8px; }
    .tab a { padding: 9px 14px; border-radius: 10px; background: var(--bg-body); color: var(--text-muted); font-size: 13px; font-weight: 700; text-decoration: none; }
    .tab a.aktif { background: var(--primary); color: #fff; }
    #cari { padding: 9px 14px; font: inherit; font-size: 13px; color: var(--text-main); background: var(--bg-body); border: 2px solid var(--border-color); border-radius: 10px; outline: none; }
    .gulir { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; white-space: nowrap; }
    th, td { padding: 12px 10px; text-align: left; border-bottom: 1px solid var(--border-color); }
    th { font-size: 11px; text-transform: uppercase; letter-spacing: .5px; color: var(--text-muted); }
    td small { display: block; color: var(--text-muted); }
    .label { padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 800; background: var(--bg-hover); color: #cbd5e1; }
    .label.jalan { background: rgba(16,185,129,.2); color: #34d399; }
    .pas { color: #34d399; font-weight: 700; }
    .kurang { color: #f87171; font-weight: 700; }
    .lebih { color: #fbbf24; font-weight: 700; }
    .halaman { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin-top: 16px; font-size: 13px; color: var(--text-muted); }
    .halaman button { padding: 9px 14px; margin-left: 6px; font: inherit; font-weight: 700; color: var(--text-main); background: var(--bg-hover); border: 0; border-radius: 10px; cursor: pointer; }
    .halaman button:disabled { opacity: .4; cursor: default; }
    [hidden] { display: none !important; }
    .card { background: var(--bg-card); border-radius: 20px; padding: 24px; box-shadow: var(--shadow-sm); margin-bottom: 24px; border: 1px solid var(--border-color); }
    .card h2 { font-size: 18px; font-weight: 800; margin-bottom: 16px; border-bottom: 2px solid var(--border-color); padding-bottom: 12px; color: var(--text-main); }
    
    .form-group { display: flex; flex-direction: column; gap: 6px; margin-bottom: 16px; }
    .form-group label { font-size: 13px; font-weight: 600; color: var(--text-muted); }
    .form-group input { padding: 12px; border: 2px solid var(--border-color); background: var(--bg-body); color: var(--text-main); border-radius: 10px; font-family: inherit; font-size: 14px; outline: none; }
    .form-group input:focus { border-color: var(--primary); }
    
    .btn { padding: 14px 24px; border: none; border-radius: 12px; font-weight: 700; font-size: 14px; cursor: pointer; transition: background 0.2s; font-family: inherit; width: 100%; color: white; }
    .btn-buka { background: var(--success); }
    .btn-buka:hover { background: #059669; }
    .btn-tutup { background: var(--danger); }
    .btn-tutup:hover { background: #dc2626; }
    
    .info-sesi { display: flex; justify-content: space-between; padding: 14px; background: var(--bg-body); border-radius: 12px; margin-bottom: 12px; font-size: 14px; border: 1px solid var(--border-color); }
    .info-sesi span:first-child { color: var(--text-muted); }
    .info-sesi span:last-child { font-weight: 700; color: var(--text-main); }
    .info-sesi.highlight { background: rgba(99, 102, 241, 0.1); border-color: rgba(99, 102, 241, 0.3); }
    .info-sesi.highlight span:last-child { color: var(--primary); }
    
    .alert { padding: 16px; border-radius: 12px; margin-bottom: 24px; font-weight: 600; background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3); }

    .bottom-nav { display: none; }
    @media (max-width: 768px) {
      body { flex-direction: column; padding-bottom: 80px; }
      .sidebar { display: none; }
      .bottom-nav { display: flex; position: fixed; bottom: 0; left: 0; right: 0; background: rgba(30, 41, 59, 0.95); backdrop-filter: blur(10px); border-top: 1px solid var(--border-color); padding: 10px 16px; justify-content: space-around; align-items: center; z-index: 1000; box-shadow: 0 -4px 12px rgba(0,0,0,0.3); }
      .bottom-nav a { display: flex; flex-direction: column; align-items: center; gap: 4px; text-decoration: none; color: var(--text-muted); font-size: 11px; font-weight: 600; }
      .bottom-nav a.aktif { color: var(--primary); }
      .bottom-nav a span.icon { font-size: 20px; }
      .header-atas { flex-direction: column; align-items: flex-start; gap: 12px; margin-bottom: 24px; }
      .main-content { padding: 20px; }
      .card { padding: 20px; border-radius: 16px; }
    }
  </style>
</head>
<body>
    <aside class="sidebar">
    <h1>☕ POS CAFE</h1>
    <a href="kasir.php">🏠 Kasir</a>
    <a href="kelola.php">📋 Kelola Menu</a>
    <a href="qr.php">📱 QR Meja</a>
    <a href="laporan.php">📊 Laporan</a>
    <a href="sesi_kasir.php" class="aktif">💼 Sesi Kasir</a>
    <a href="stok.php">📦 Manajemen Stok</a>
    <a href="pelanggan.php">👥 Data Pelanggan</a>
    <a href="profil.php">👤 Profil</a>
    <a href="logout.php" class="keluar">🚪 Keluar</a>
  </aside>

  <main class="main-content">
    <div class="header-atas">
      <h2>Sesi Kasir</h2>
      <details class="akun">
        <summary class="user-info">👤 <?= e($nama_user) ?> ▾</summary>
        <div>
          <a href="profil.php">✏️ Profil</a>
          <a href="sesi_kasir.php?saya=1#riwayat">🕘 Riwayat Sesi Saya</a>
          <?php if ($sesi_aktif) : ?><a class="merah" href="sesi_kasir.php#tutup">🔒 Tutup Sesi Kasir</a><?php endif; ?>
          <a href="logout.php">🚪 Keluar</a>
        </div>
      </details>
    </div>

    <div class="container">
      <?php if (($_GET['sukses'] ?? '') === 'buka') : ?>
        <div class="alert">✅ Sesi kasir berhasil dibuka!</div>
      <?php endif; ?>
      <?php if (($_GET['sukses'] ?? '') === 'tutup') : ?>
        <div class="alert">✅ Sesi kasir berhasil ditutup!</div>
      <?php endif; ?>

      <ul class="petunjuk">
        <li>Hanya satu sesi yang bisa berjalan. Buka sesi dengan mengisi kas awal.</li>
        <li>Keluar dari akun tidak menutup sesi.</li>
        <li>Tutup sesi dengan menghitung uang fisik di laci. Selisih dihitung otomatis.</li>
      </ul>

      <?php if (!$sesi_aktif) : ?>
        <div class="card">
          <h2>🔓 Buka Sesi Kasir Baru</h2>
          <p style="font-size: 14px; color: var(--text-muted); margin-bottom: 20px;">Masukkan modal awal (uang kembalian) di laci kasir.</p>
          <form method="post">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <div class="form-group">
              <label>Kas Awal (Rp)</label>
              <input type="number" name="kas_awal" placeholder="Contoh: 100000" required min="0">
            </div>
            <button type="submit" name="buka_sesi" class="btn btn-buka">Buka Sesi Sekarang</button>
          </form>
        </div>
      <?php else : ?>
        <div class="dua">
        <div class="card">
          <h2>🟢 Sesi Kasir Sedang Berjalan</h2>
          <div class="info-sesi"><span>Nama Kasir</span><span><?= e($sesi_aktif['nama_lengkap'] ?? $sesi_aktif['kasir']) ?></span></div>
          <div class="info-sesi"><span>ID Pegawai</span><span><?= e($sesi_aktif['id_pegawai'] ?? '-') ?></span></div>
          <div class="info-sesi"><span>Waktu Buka</span><span><?= date('d M Y, H:i', strtotime($sesi_aktif['waktu_buka'])) ?></span></div>
          <div class="info-sesi"><span>Kas Awal</span><span><?= rupiah($sesi_aktif['kas_awal']) ?></span></div>
          <div class="info-sesi"><span>Penjualan Tunai</span><span><?= rupiah($penjualan_tunai) ?></span></div>
          <div class="info-sesi highlight">
            <span>Total Uang di Laci (Seharusnya)</span>
            <span><?= rupiah($sesi_aktif['kas_awal'] + $penjualan_tunai) ?></span>
          </div>
        </div>

        <div class="card" id="tutup">
          <h2>🔒 Tutup Sesi & Hitung Kas</h2>
          <p style="font-size: 14px; color: var(--text-muted); margin-bottom: 20px;">Hitung uang fisik di laci, lalu masukkan jumlahnya di bawah ini.</p>
          <form method="post" onsubmit="return confirm('Tutup sesi kasir sekarang?')">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <div class="form-group">
              <label>Kas Akhir / Uang Fisik di Laci (Rp)</label>
              <input type="number" name="kas_akhir" placeholder="Contoh: 250000" required min="0">
            </div>
            <button type="submit" name="tutup_sesi" class="btn btn-tutup">Tutup Sesi Sekarang</button>
          </form>
        </div>
        </div>
      <?php endif; ?>

      <div class="card" id="riwayat">
        <h2>🕘 Riwayat Sesi Kasir</h2>
        <div class="alat">
          <div class="tab">
            <a href="sesi_kasir.php#riwayat" class="<?= $hanya_saya ? '' : 'aktif' ?>">Semua sesi</a>
            <a href="sesi_kasir.php?saya=1#riwayat" class="<?= $hanya_saya ? 'aktif' : '' ?>">Sesi saya</a>
          </div>
          <input type="search" id="cari" placeholder="Cari nama atau tanggal..." aria-label="Cari sesi">
        </div>
        <div class="gulir">
          <table>
            <thead><tr><th>Kasir</th><th>Waktu</th><th>Status</th><th>Kas Awal</th><th>Transaksi</th><th>QRIS</th><th>Tunai</th><th>Lain</th><th>Kas Akhir</th><th>Selisih</th></tr></thead>
            <tbody>
              <?php foreach ($riwayat as $r) :
                  $buka = $r['status'] === 'buka';
                  $selisih = $buka ? 0 : (float) $r['kas_akhir'] - ((float) $r['kas_awal'] + (float) $r['tunai']);
                  $kelas = abs($selisih) < 1 ? 'pas' : ($selisih < 0 ? 'kurang' : 'lebih');
              ?>
                <tr>
                  <td><strong><?= e($r['nama_lengkap'] ?: $r['kasir']) ?></strong><small>Akun: <?= e($r['kasir']) ?></small></td>
                  <td>Buka: <?= date('d/m/Y H:i', strtotime($r['waktu_buka'])) ?><small>Tutup: <?= !$buka && $r['waktu_tutup'] ? date('d/m/Y H:i', strtotime($r['waktu_tutup'])) : '-' ?></small></td>
                  <td><span class="label <?= $buka ? 'jalan' : '' ?>"><?= $buka ? 'Berjalan' : 'Ditutup' ?></span></td>
                  <td><?= rupiah($r['kas_awal']) ?></td>
                  <td><?= (int) $r['transaksi'] ?></td>
                  <td><?= rupiah($r['qris']) ?></td>
                  <td><?= rupiah($r['tunai']) ?></td>
                  <td><?= rupiah($r['lain']) ?></td>
                  <td><?= $buka ? '-' : rupiah($r['kas_akhir']) ?></td>
                  <td>
                    <?php if ($buka) : ?>-<?php else : ?>
                      <span class="<?= $kelas ?>"><?= $kelas === 'kurang' ? '−' : ($kelas === 'lebih' ? '+' : '') ?><?= rupiah(abs($selisih)) ?></span>
                      <small><?= $kelas === 'pas' ? 'Pas' : ($kelas === 'kurang' ? 'Kurang' : 'Lebih') ?></small>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="halaman">
          <span id="info"></span>
          <span><button type="button" id="lalu">Sebelumnya</button><button type="button" id="lanjut">Berikutnya</button></span>
        </div>
      </div>
    </div>
  </main>

  <nav class="bottom-nav">
    <a href="kasir.php"><span class="icon">🏠</span>Kasir</a>
    <a href="kelola.php"><span class="icon">📋</span>Menu</a>
    <a href="qr.php"><span class="icon">📱</span>QR</a>
    <a href="laporan.php"><span class="icon">📊</span>Laporan</a>
    <a href="sesi_kasir.php" class="aktif"><span class="icon">💼</span>Sesi</a>
    <a href="pelanggan.php"><span class="icon">👥</span>Pelanggan</a>
  </nav>
  <script>
    const baris = Array.from(document.querySelectorAll('tbody tr'));
    const cari = document.getElementById('cari');
    let halaman = 0;

    function tampilkan() {
      const kata = cari.value.trim().toLowerCase();
      const cocok = baris.filter(b => b.textContent.toLowerCase().includes(kata));
      const jumlahHalaman = Math.max(1, Math.ceil(cocok.length / 10));
      halaman = Math.min(halaman, jumlahHalaman - 1);
      const tampil = cocok.slice(halaman * 10, halaman * 10 + 10);
      baris.forEach(b => b.hidden = !tampil.includes(b));
      document.getElementById('info').textContent = cocok.length
        ? `Menampilkan ${halaman * 10 + 1} sampai ${halaman * 10 + tampil.length} dari ${cocok.length} sesi`
        : 'Belum ada sesi yang cocok.';
      document.getElementById('lalu').disabled = halaman === 0;
      document.getElementById('lanjut').disabled = halaman >= jumlahHalaman - 1;
    }

    cari.addEventListener('input', () => { halaman = 0; tampilkan(); });
    document.getElementById('lalu').addEventListener('click', () => { halaman--; tampilkan(); });
    document.getElementById('lanjut').addEventListener('click', () => { halaman++; tampilkan(); });
    tampilkan();
  </script>
 <script src="tampilan.js?v=<?= filemtime(__DIR__ . '/tampilan.js') ?>"></script>
</body>
</html>