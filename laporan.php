<?php
require "cek_login.php";
require "koneksi.php";
require "fungsi.php";

$tanggal = $_GET["tanggal"] ?? "";
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    $tanggal = mysqli_fetch_row(mysqli_query($koneksi, "SELECT CURDATE()"))[0];
}

$p = mysqli_prepare($koneksi,
    "SELECT * FROM pesanan WHERE status = 'selesai' AND DATE(dibuat) = ? ORDER BY id");
mysqli_stmt_bind_param($p, "s", $tanggal);
mysqli_stmt_execute($p);
$daftar = mysqli_fetch_all(mysqli_stmt_get_result($p), MYSQLI_ASSOC);
$total = array_sum(array_column($daftar, "total"));

$mingguan = mysqli_query($koneksi,
    "SELECT DATE(dibuat) AS tgl, COUNT(*) AS jumlah, COALESCE(SUM(total), 0) AS omzet 
     FROM pesanan WHERE status = 'selesai' AND dibuat >= CURDATE() - INTERVAL 6 DAY 
     GROUP BY DATE(dibuat) ORDER BY tgl");
$data_minggu = [];
while ($m = mysqli_fetch_assoc($mingguan)) {
    $data_minggu[$m["tgl"]] = $m;
}
$label_tgl = [];
$data_omzet = [];
$data_jumlah = [];
for ($i = 6; $i >= 0; $i--) {
    $tgl = date("Y-m-d", strtotime("-$i days"));
    $label_tgl[] = date("d/m", strtotime($tgl));
    $data_omzet[] = $data_minggu[$tgl]["omzet"] ?? 0;
    $data_jumlah[] = $data_minggu[$tgl]["jumlah"] ?? 0;
}

$menu_terlaris = mysqli_query($koneksi,
    "SELECT m.nama, SUM(d.jumlah) AS terjual, SUM(d.jumlah * d.harga) AS pendapatan
     FROM detail_pesanan d JOIN menu m ON m.id = d.menu_id
     GROUP BY m.id ORDER BY terjual DESC LIMIT 5");

$total_minggu = array_sum($data_omzet);
$total_bulan = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COALESCE(SUM(total), 0) AS t FROM pesanan WHERE status = 'selesai' AND MONTH(dibuat) = MONTH(CURDATE()) AND YEAR(dibuat) = YEAR(CURDATE())"))["t"];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan Penjualan - Cafe</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    :root {
      --bg-body: #0f172a; --bg-card: #1e293b; --bg-hover: #334155;
      --primary: #6366f1; --primary-hover: #4f46e5; --success: #10b981;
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

    .main-content { flex: 1; padding: 32px; overflow-y: auto; }
    .header-atas { display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; }
    .header-atas h2 { font-size: 28px; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px; }
    .user-info { display: flex; align-items: center; gap: 10px; font-size: 14px; color: var(--text-muted); font-weight: 600; background: var(--bg-card); padding: 8px 16px; border-radius: 20px; box-shadow: var(--shadow-sm); border: 1px solid var(--border-color); }

    .filter-box { background: var(--bg-card); padding: 16px; border-radius: 16px; box-shadow: var(--shadow-sm); display: flex; gap: 12px; align-items: center; margin-bottom: 24px; flex-wrap: wrap; border: 1px solid var(--border-color); }
    .filter-box input[type="date"] { padding: 10px 14px; border: 2px solid var(--border-color); background: var(--bg-body); color: var(--text-main); border-radius: 10px; font-family: inherit; font-size: 14px; font-weight: 600; outline: none; }
    .filter-box button { padding: 10px 20px; background: var(--primary); color: white; border: none; border-radius: 10px; font-weight: 700; font-family: inherit; cursor: pointer; transition: background 0.2s; }
    .filter-box button:hover { background: var(--primary-hover); }
    .filter-box a.btn-excel { padding: 10px 20px; background: var(--success); color: white; border-radius: 10px; font-weight: 700; text-decoration: none; font-size: 14px; transition: background 0.2s; margin-left: auto; }
    .filter-box a.btn-excel:hover { background: #059669; }

    .angka { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px; }
    .angka > div { background: var(--bg-card); padding: 20px; border-radius: 16px; box-shadow: var(--shadow-sm); border: 1px solid var(--border-color); }
    .angka span { font-size: 13px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
    .angka strong { display: block; font-size: 28px; font-weight: 800; color: var(--text-main); margin-top: 8px; }

    .grid-laporan { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 24px; }
    @media (max-width: 900px) { .grid-laporan { grid-template-columns: 1fr; } }
    
    .card { background: var(--bg-card); border-radius: 16px; padding: 20px; box-shadow: var(--shadow-sm); border: 1px solid var(--border-color); }
    .card h3 { font-size: 16px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; color: var(--text-main); }

    .table-wrapper { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
    table { width: 100%; border-collapse: collapse; min-width: 600px; }
    table th { text-align: left; padding: 12px; font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; border-bottom: 2px solid var(--border-color); }
    table td { padding: 14px 12px; font-size: 14px; border-bottom: 1px solid var(--border-color); color: var(--text-main); }
    table tbody tr:hover { background-color: rgba(255,255,255,0.02); }
    
    .peringkat { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 50%; font-weight: 700; font-size: 12px; }
    .p-1 { background: rgba(245, 158, 11, 0.2); color: #fbbf24; }
    .p-2 { background: rgba(148, 163, 184, 0.2); color: #cbd5e1; }
    .p-3 { background: rgba(251, 146, 60, 0.2); color: #fdba74; }
    .p-lain { background: rgba(100, 116, 139, 0.2); color: #94a3b8; }

    .sepi { text-align: center; padding: 40px; color: var(--text-muted); font-style: italic; }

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
    <a href="sesi_kasir.php">💼 Sesi Kasir</a>
    <a href="stok.php">📦 Manajemen Stok</a>
    <a href="pelanggan.php">👥 Data Pelanggan</a>
    <a href="logout.php" class="keluar">🚪 Keluar</a>
  </aside>

  <main class="main-content">
    <div class="header-atas">
      <h2>Laporan Penjualan</h2>
      <div class="user-info">👤 Kasir</div>
    </div>

    <div class="filter-box">
      <form method="get" style="display:flex; gap:12px; align-items:center;">
        <input type="date" name="tanggal" value="<?= $tanggal ?>">
        <button type="submit">Tampilkan</button>
      </form>
      <a href="export_excel.php?bulan=<?= date('Y-m') ?>" class="btn-excel">⬇️ Unduh Excel</a>
    </div>

    <div class="angka">
      <div><span>Pesanan Selesai Hari Ini</span><strong><?= count($daftar) ?></strong><small style="color:var(--text-muted); font-size:12px;"><?= date('d F Y', strtotime($tanggal)) ?></small></div>
      <div><span>Pendapatan Hari Ini</span><strong><?= rupiah($total) ?></strong><small style="color:var(--text-muted); font-size:12px;"><?= date('d/m/Y', strtotime($tanggal)) ?></small></div>
      <div><span>Pendapatan Minggu Ini</span><strong><?= rupiah($total_minggu) ?></strong><small style="color:var(--text-muted); font-size:12px;">Senin s.d. Minggu</small></div>
      <div><span>Pendapatan Bulan Ini</span><strong><?= rupiah($total_bulan) ?></strong><small style="color:var(--text-muted); font-size:12px;"><?= date('F Y') ?></small></div>
    </div>

    <div class="grid-laporan">
      <div class="card">
        <h3>📈 Grafik Penjualan 7 Hari Terakhir</h3>
        <div style="position: relative; height: 300px; width: 100%;"><canvas id="grafik"></canvas></div>
      </div>
      
      <div class="card">
        <h3>🏆 Menu Terlaris</h3>
        <div class="table-wrapper">
          <table>
            <thead><tr><th>#</th><th>Menu</th><th>Terjual</th><th>Pendapatan</th></tr></thead>
            <tbody>
              <?php $no = 1; while ($m = mysqli_fetch_assoc($menu_terlaris)) : $kelas_p = $no <= 3 ? "p-$no" : "p-lain"; ?>
                <tr>
                  <td><span class="peringkat <?= $kelas_p ?>"><?= $no ?></span></td>
                  <td style="font-weight:600;"><?= e($m["nama"]) ?></td>
                  <td><?= (int) $m["terjual"] ?>x</td>
                  <td><?= rupiah($m["pendapatan"]) ?></td>
                </tr>
              <?php $no++; endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card">
      <h3>📋 Riwayat Transaksi (<?= date('d/m/Y', strtotime($tanggal)) ?>)</h3>
      <div class="table-wrapper">
        <table>
          <thead><tr><th>ID</th><th>Meja</th><th>Item</th><th>Bayar</th><th>Total</th><th>Waktu</th></tr></thead>
          <tbody>
            <?php if (empty($daftar)) : ?>
              <tr><td colspan="6" class="sepi">Tidak ada transaksi pada tanggal ini.</td></tr>
            <?php endif; ?>
            <?php
            $detail = mysqli_prepare($koneksi, "SELECT m.nama, d.jumlah FROM detail_pesanan d JOIN menu m ON m.id = d.menu_id WHERE d.pesanan_id = ?");
            foreach ($daftar as $d) :
                mysqli_stmt_bind_param($detail, "i", $d["id"]);
                mysqli_stmt_execute($detail);
                $items = mysqli_fetch_all(mysqli_stmt_get_result($detail), MYSQLI_ASSOC);
                $nama_item = implode(", ", array_map(fn($i) => $i["jumlah"] . "x " . $i["nama"], $items));
            ?>
              <tr>
                <td>#<?= $d["id"] ?></td>
                <td>Meja <?= $d["meja"] ?></td>
                <td><?= e($nama_item) ?></td>
                <td><?= e($d["pembayaran"]) ?></td>
                <td style="font-weight:700;"><?= rupiah($d["total"]) ?></td>
                <td><?= date("H:i", strtotime($d["dibuat"])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

   <nav class="bottom-nav">
    <a href="kasir.php"><span class="icon">🏠</span>Kasir</a>
    <a href="kelola.php"><span class="icon">📋</span>Menu</a>
    <a href="qr.php"><span class="icon">📱</span>QR</a>
    <a href="laporan.php"><span class="icon">📊</span>Laporan</a>
    <a href="pelanggan.php"><span class="icon">👥</span>Pelanggan</a>
  </nav>

  <script>
    const ctx = document.getElementById('grafik').getContext('2d');
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: <?= json_encode($label_tgl) ?>,
        datasets: [
          { label: 'Pendapatan (Rp)', data: <?= json_encode($data_omzet) ?>, backgroundColor: 'rgba(99, 102, 241, 0.8)', borderRadius: 6, yAxisID: 'y' },
          { label: 'Jumlah Pesanan', data: <?= json_encode($data_jumlah) ?>, type: 'line', borderColor: '#f59e0b', backgroundColor: '#f59e0b', borderWidth: 3, tension: 0.4, yAxisID: 'y1' }
        ]
      },
      options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { labels: { color: '#94a3b8' } } },
        scales: {
          y: { beginAtZero: true, ticks: { color: '#94a3b8', callback: value => 'Rp ' + value.toLocaleString('id-ID') }, grid: { color: '#334155' } },
          y1: { beginAtZero: true, position: 'right', ticks: { color: '#94a3b8' }, grid: { drawOnChartArea: false } },
          x: { ticks: { color: '#94a3b8' }, grid: { display: false } }
        }
      }
    });
  </script>
 <script src="tampilan.js?v=<?= filemtime(__DIR__ . '/tampilan.js') ?>"></script>
</body>
</html>