<<<<<<< HEAD
<?php
require "cek_login.php";
require "koneksi.php";

// ── Unduh Excel ──────────────────────────────────────────────────────────────
if (isset($_GET['unduh'])) {
    $bulan_unduh = $_GET['bulan'] ?? date('Y-m');
    if (!preg_match('/^\d{4}-\d{2}$/', $bulan_unduh)) $bulan_unduh = date('Y-m');

    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan_' . $bulan_unduh . '.xls"');
    header('Cache-Control: max-age=0');

    $q = mysqli_prepare($koneksi,
        "SELECT p.id, p.meja, p.nama, p.pembayaran, p.pajak, p.total, p.dibuat,
                GROUP_CONCAT(CONCAT(dp.jumlah,'x ',m.nama) ORDER BY m.nama SEPARATOR ', ') AS item_list
         FROM pesanan p
         LEFT JOIN detail_pesanan dp ON p.id = dp.pesanan_id
         LEFT JOIN menu m ON dp.menu_id = m.id
         WHERE p.status = 'selesai' AND DATE_FORMAT(p.dibuat,'%Y-%m') = ?
         GROUP BY p.id ORDER BY p.id ASC");
    mysqli_stmt_bind_param($q, 's', $bulan_unduh);
    mysqli_stmt_execute($q);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($q), MYSQLI_ASSOC);

    echo '<!DOCTYPE html><html xmlns:o="urn:schemas-microsoft-com:office:office"
          xmlns:x="urn:schemas-microsoft-com:office:excel">
          <head><meta charset="UTF-8"></head><body>';
    echo '<table border="1" cellpadding="6" cellspacing="0">';
    echo '<tr style="background:#0f172a;color:white;font-weight:bold;">
            <th>No</th><th>ID</th><th>Meja</th><th>Nama</th>
            <th>Item Pesanan</th><th>Pembayaran</th>
            <th>Pajak (Rp)</th><th>Total (Rp)</th><th>Waktu</th>
          </tr>';
    $no = 1; $grand = 0;
    foreach ($rows as $r) {
        $grand += $r['total'];
        echo '<tr>';
        echo '<td>'.$no++.'</td>';
        echo '<td>#'.$r['id'].'</td>';
        echo '<td>Meja '.$r['meja'].'</td>';
        echo '<td>'.htmlspecialchars($r['nama'] ?? '-').'</td>';
        echo '<td>'.htmlspecialchars($r['item_list'] ?? '-').'</td>';
        echo '<td>'.htmlspecialchars($r['pembayaran'] ?? 'Tunai').'</td>';
        echo '<td>'.number_format($r['pajak'] ?? 0, 0, ',', '.').'</td>';
        echo '<td>'.number_format($r['total'], 0, ',', '.').'</td>';
        echo '<td>'.date('d/m/Y H:i', strtotime($r['dibuat'])).'</td>';
        echo '</tr>';
    }
    echo '<tr style="background:#f1f5f9;font-weight:bold;">
            <td colspan="7" align="right">TOTAL</td>
            <td>'.number_format($grand, 0, ',', '.').'</td><td></td>
          </tr>';
    echo '</table></body></html>';
    exit;
}

// ── Filter Tanggal ───────────────────────────────────────────────────────────
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) $tanggal = date('Y-m-d');

$bulan_unduh = date('Y-m', strtotime($tanggal));

// ── Riwayat Transaksi (tanggal dipilih) ──────────────────────────────────────
$p = mysqli_prepare($koneksi,
    "SELECT p.id, p.meja, p.nama, p.pembayaran, p.pajak, p.total, p.dibuat,
            GROUP_CONCAT(CONCAT(dp.jumlah,'× ',m.nama) ORDER BY m.nama SEPARATOR ', ') AS item_list
     FROM pesanan p
     LEFT JOIN detail_pesanan dp ON p.id = dp.pesanan_id
     LEFT JOIN menu m ON dp.menu_id = m.id
     WHERE p.status = 'selesai' AND DATE(p.dibuat) = ?
     GROUP BY p.id ORDER BY p.id DESC");
mysqli_stmt_bind_param($p, 's', $tanggal);
mysqli_stmt_execute($p);
$daftar = mysqli_fetch_all(mysqli_stmt_get_result($p), MYSQLI_ASSOC);
$total_hari = array_sum(array_column($daftar, 'total'));

// ── Data Grafik 7 Hari ───────────────────────────────────────────────────────
$gq = mysqli_query($koneksi,
    "SELECT DATE(dibuat) AS tgl, SUM(total) AS pendapatan, COUNT(*) AS jumlah
     FROM pesanan
     WHERE status = 'selesai' AND DATE(dibuat) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(dibuat) ORDER BY tgl ASC");

$chart_labels = $chart_pendapatan = $chart_jumlah = [];
for ($i = 6; $i >= 0; $i--) {
    $t = date('Y-m-d', strtotime("-{$i} days"));
    $chart_labels[$t]     = date('d/m', strtotime($t));
    $chart_pendapatan[$t] = 0;
    $chart_jumlah[$t]     = 0;
}
while ($row = mysqli_fetch_assoc($gq)) {
    if (isset($chart_pendapatan[$row['tgl']])) {
        $chart_pendapatan[$row['tgl']] = (int)$row['pendapatan'];
        $chart_jumlah[$row['tgl']]     = (int)$row['jumlah'];
    }
}

// ── Menu Terlaris (top 5 sepanjang waktu) ────────────────────────────────────
$tlq = mysqli_query($koneksi,
    "SELECT m.nama, SUM(dp.jumlah) AS total_terjual,
            SUM(dp.jumlah * dp.harga) AS total_pendapatan
     FROM detail_pesanan dp
     JOIN menu m ON dp.menu_id = m.id
     JOIN pesanan p ON dp.pesanan_id = p.id
     WHERE p.status = 'selesai'
     GROUP BY m.id, m.nama
     ORDER BY total_terjual DESC LIMIT 5");
$terlaris = mysqli_fetch_all($tlq, MYSQLI_ASSOC);

// ── Ringkasan ─────────────────────────────────────────────────────────────────
$stat_pesanan_hari = mysqli_fetch_row(mysqli_query($koneksi,
    "SELECT COUNT(*) FROM pesanan WHERE status='selesai' AND DATE(dibuat)=CURDATE()"))[0];
$stat_minggu = mysqli_fetch_row(mysqli_query($koneksi,
    "SELECT COALESCE(SUM(total),0) FROM pesanan
     WHERE status='selesai' AND YEARWEEK(dibuat,1)=YEARWEEK(CURDATE(),1)"))[0];
$stat_bulan = mysqli_fetch_row(mysqli_query($koneksi,
    "SELECT COALESCE(SUM(total),0) FROM pesanan
     WHERE status='selesai'
       AND MONTH(dibuat)=MONTH(CURDATE()) AND YEAR(dibuat)=YEAR(CURDATE())"))[0];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan Penjualan</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body { font-family:'Segoe UI',sans-serif; background:#f1f5f9; color:#334155; }

    /* ─── Navbar ─────────────────────────────────────────────────── */
    nav {
      background:#0f172a; padding:14px 24px;
      display:flex; align-items:center; justify-content:space-between;
      position:sticky; top:0; z-index:100;
    }
    .brand { color:#fff; font-size:1rem; font-weight:700; display:flex; align-items:center; gap:8px; }
    .nav-links { display:flex; gap:6px; flex-wrap:wrap; }
    .nav-links a {
      color:#94a3b8; text-decoration:none; padding:6px 14px;
      border-radius:7px; font-size:0.85rem; transition:.18s;
    }
    .nav-links a:hover { color:#fff; background:#1e293b; }
    .nav-links a.aktif { color:#fff; background:#3b82f6; }

    /* ─── Layout ─────────────────────────────────────────────────── */
    .wrap { max-width:1120px; margin:0 auto; padding:24px 16px; }

    /* ─── Toolbar ────────────────────────────────────────────────── */
    .toolbar { display:flex; gap:10px; flex-wrap:wrap; align-items:center; margin-bottom:24px; }
    .toolbar input[type=date] {
      padding:8px 12px; border:1px solid #e2e8f0; border-radius:8px;
      font-size:0.875rem; background:#fff; outline:none;
    }
    .btn { padding:8px 18px; border:none; border-radius:8px; cursor:pointer;
           font-size:0.85rem; font-weight:600; text-decoration:none;
           display:inline-flex; align-items:center; gap:6px; transition:.18s; }
    .btn-blue  { background:#3b82f6; color:#fff; }
    .btn-blue:hover  { background:#2563eb; }
    .btn-green { background:#22c55e; color:#fff; }
    .btn-green:hover { background:#16a34a; }

    /* ─── Stat Cards ─────────────────────────────────────────────── */
    .stats { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:24px; }
    .stat { background:#fff; border-radius:12px; padding:20px 18px;
            box-shadow:0 1px 4px rgba(0,0,0,.07); }
    .stat .lbl { color:#64748b; font-size:0.78rem; margin-bottom:8px; }
    .stat .val { font-size:1.45rem; font-weight:700; color:#0f172a; line-height:1.1; }
    .stat .sub { font-size:0.72rem; color:#94a3b8; margin-top:4px; }

    /* ─── Card ───────────────────────────────────────────────────── */
    .card { background:#fff; border-radius:12px; padding:22px;
            box-shadow:0 1px 4px rgba(0,0,0,.07); margin-bottom:24px; }
    .card-title { font-size:0.95rem; font-weight:600; color:#0f172a;
                  padding-bottom:12px; margin-bottom:16px;
                  border-bottom:1px solid #f1f5f9; }

    /* ─── Grid 2 col ─────────────────────────────────────────────── */
    .grid2 { display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-bottom:24px; }

    /* ─── Chart ──────────────────────────────────────────────────── */
    .chart-box { height:240px; }

    /* ─── Table ──────────────────────────────────────────────────── */
    table { width:100%; border-collapse:collapse; }
    thead th { text-align:left; padding:9px 12px; font-size:0.78rem;
               color:#64748b; border-bottom:2px solid #f1f5f9; }
    tbody td { padding:9px 12px; font-size:0.86rem; border-bottom:1px solid #f8fafc; }
    tbody tr:last-child td { border-bottom:none; }
    tbody tr:hover td { background:#f8fafc; }
    .tr { text-align:right; }

    /* ─── Badge ──────────────────────────────────────────────────── */
    .badge { font-size:0.72rem; padding:3px 9px; border-radius:999px;
             font-weight:600; white-space:nowrap; }
    .badge-tunai { background:#fef9c3; color:#ca8a04; }
    .badge-qris  { background:#dbeafe; color:#1d4ed8; }

    /* ─── Rank ───────────────────────────────────────────────────── */
    .rank { width:28px; height:28px; border-radius:50%; display:inline-flex;
            align-items:center; justify-content:center; font-weight:700; font-size:0.8rem; }
    .r1 { background:#fef3c7; color:#d97706; }
    .r2 { background:#e2e8f0; color:#475569; }
    .r3 { background:#fff7ed; color:#ea580c; }
    .rn { background:#f8fafc; color:#94a3b8; }

    /* ─── Kosong ─────────────────────────────────────────────────── */
    .empty { text-align:center; color:#94a3b8; padding:48px 0; }

    /* ─── Total row ──────────────────────────────────────────────── */
    .total-row td { font-weight:700; background:#f8fafc; border-top:2px solid #e2e8f0; }

    @media(max-width:768px){
      .stats { grid-template-columns:repeat(2,1fr); }
      .grid2  { grid-template-columns:1fr; }
    }
  </style>
</head>
<body>

<!-- Navbar -->
<nav>
  <div class="brand">☕ Kasir Cafe</div>
  <div class="nav-links">
    <a href="kasir.php">Kasir</a>
    <a href="kelola.php">Kelola Menu</a>
    <a href="qr.php">QR Meja</a>
    <a href="laporan.php" class="aktif">Laporan</a>
    <a href="logout.php">Keluar</a>
  </div>
</nav>

<div class="wrap">

  <!-- Toolbar -->
  <div class="toolbar">
    <form method="get" style="display:flex;gap:8px;align-items:center">
      <input type="date" name="tanggal" value="<?= htmlspecialchars($tanggal) ?>">
      <button class="btn btn-blue" type="submit">📅 Tampilkan</button>
    </form>
    <a class="btn btn-green"
       href="laporan.php?unduh=1&bulan=<?= htmlspecialchars($bulan_unduh) ?>">
      ⬇️ Unduh Excel — <?= date('M Y', strtotime($tanggal)) ?>
    </a>
  </div>

  <!-- Stat Cards -->
  <div class="stats">
    <div class="stat">
      <div class="lbl">Pesanan Selesai Hari Ini</div>
      <div class="val"><?= $stat_pesanan_hari ?></div>
      <div class="sub"><?= date('d F Y') ?></div>
    </div>
    <div class="stat">
      <div class="lbl">Pendapatan Hari Ini</div>
      <div class="val">Rp <?= number_format($total_hari, 0, ',', '.') ?></div>
      <div class="sub"><?= date('d/m/Y', strtotime($tanggal)) ?></div>
    </div>
    <div class="stat">
      <div class="lbl">Pendapatan Minggu Ini</div>
      <div class="val">Rp <?= number_format($stat_minggu, 0, ',', '.') ?></div>
      <div class="sub">Senin s.d. Minggu</div>
    </div>
    <div class="stat">
      <div class="lbl">Pendapatan Bulan Ini</div>
      <div class="val">Rp <?= number_format($stat_bulan, 0, ',', '.') ?></div>
      <div class="sub"><?= date('F Y') ?></div>
    </div>
  </div>

  <!-- Grafik + Terlaris -->
  <div class="grid2">

    <!-- Grafik 7 Hari -->
    <div class="card">
      <div class="card-title">📈 Grafik Penjualan 7 Hari Terakhir</div>
      <div class="chart-box">
        <canvas id="chartPenjualan"></canvas>
      </div>
    </div>

    <!-- Menu Terlaris -->
    <div class="card">
      <div class="card-title">🏆 Menu Terlaris</div>
      <?php if (empty($terlaris)): ?>
        <p class="empty">Belum ada data penjualan</p>
      <?php else: ?>
      <table>
        <thead>
          <tr><th>#</th><th>Menu</th><th class="tr">Terjual</th><th class="tr">Pendapatan</th></tr>
        </thead>
        <tbody>
        <?php foreach ($terlaris as $i => $t):
              $rankClass = ['r1','r2','r3'][$i] ?? 'rn'; ?>
          <tr>
            <td><span class="rank <?= $rankClass ?>"><?= $i+1 ?></span></td>
            <td><?= htmlspecialchars($t['nama']) ?></td>
            <td class="tr"><strong><?= $t['total_terjual'] ?>×</strong></td>
            <td class="tr">Rp <?= number_format($t['total_pendapatan'], 0, ',', '.') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

  </div>

  <!-- Riwayat Transaksi -->
  <div class="card">
    <div class="card-title">
      🧾 Riwayat Transaksi — <?= date('d F Y', strtotime($tanggal)) ?>
      <span style="font-weight:400;color:#64748b;font-size:0.85rem;margin-left:8px">
        (<?= count($daftar) ?> pesanan)
      </span>
    </div>

    <?php if (empty($daftar)): ?>
      <p class="empty">Tidak ada transaksi pada tanggal ini</p>
    <?php else: ?>
    <div style="overflow-x:auto">
      <table>
        <thead>
          <tr>
            <th>ID</th><th>Meja</th><th>Nama</th>
            <th>Item</th><th>Bayar</th>
            <th class="tr">Pajak</th><th class="tr">Total</th><th>Waktu</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($daftar as $d):
              $bayar = strtolower($d['pembayaran'] ?? 'tunai');
              $bClass = str_contains($bayar, 'qris') ? 'badge-qris' : 'badge-tunai'; ?>
          <tr>
            <td><strong>#<?= $d['id'] ?></strong></td>
            <td>Meja <?= $d['meja'] ?></td>
            <td><?= htmlspecialchars($d['nama'] ?? '-') ?></td>
            <td style="max-width:200px;font-size:0.78rem;color:#64748b">
              <?= htmlspecialchars($d['item_list'] ?? '-') ?>
            </td>
            <td><span class="badge <?= $bClass ?>"><?= htmlspecialchars($d['pembayaran'] ?? 'Tunai') ?></span></td>
            <td class="tr" style="color:#94a3b8;font-size:0.82rem">
              Rp <?= number_format($d['pajak'] ?? 0, 0, ',', '.') ?>
            </td>
            <td class="tr"><strong>Rp <?= number_format($d['total'], 0, ',', '.') ?></strong></td>
            <td><?= date('H:i', strtotime($d['dibuat'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr class="total-row">
            <td colspan="6" style="text-align:right;color:#0f172a">Total Pendapatan</td>
            <td class="tr" style="color:#3b82f6;font-size:1rem">
              Rp <?= number_format($total_hari, 0, ',', '.') ?>
            </td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>
    <?php endif; ?>
  </div>

</div><!-- /wrap -->

<script>
(function(){
  const labels  = <?= json_encode(array_values($chart_labels)) ?>;
  const dataPend = <?= json_encode(array_values($chart_pendapatan)) ?>;
  const dataJml  = <?= json_encode(array_values($chart_jumlah)) ?>;

  new Chart(document.getElementById('chartPenjualan'), {
    type: 'bar',
    data: {
      labels,
      datasets: [
        {
          label: 'Pendapatan (Rp)',
          data: dataPend,
          backgroundColor: 'rgba(59,130,246,0.85)',
          borderRadius: 7,
          borderSkipped: false,
          yAxisID: 'yPend',
        },
        {
          label: 'Jumlah Pesanan',
          data: dataJml,
          type: 'line',
          borderColor: '#f59e0b',
          backgroundColor: 'rgba(245,158,11,0.15)',
          borderWidth: 2,
          pointRadius: 4,
          pointBackgroundColor: '#f59e0b',
          tension: 0.3,
          yAxisID: 'yJml',
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { position: 'bottom', labels: { font: { size: 11 } } },
        tooltip: {
          callbacks: {
            label: ctx => ctx.dataset.label === 'Pendapatan (Rp)'
              ? ' Rp ' + ctx.raw.toLocaleString('id-ID')
              : ' ' + ctx.raw + ' pesanan'
          }
        }
      },
      scales: {
        yPend: {
          position: 'left',
          beginAtZero: true,
          ticks: { callback: v => 'Rp ' + (v/1000).toLocaleString('id-ID') + 'k', font:{size:10} },
          grid: { color: '#f1f5f9' }
        },
        yJml: {
          position: 'right',
          beginAtZero: true,
          ticks: { stepSize: 1, font:{size:10} },
          grid: { drawOnChartArea: false }
        },
        x: { grid: { display: false }, ticks: { font:{size:11} } }
      }
    }
  });
})();
</script>
</body>
</html>
=======
<?php
require "cek_login.php";
require "koneksi.php";

// ── Unduh Excel ──────────────────────────────────────────────────────────────
if (isset($_GET['unduh'])) {
    $bulan_unduh = $_GET['bulan'] ?? date('Y-m');
    if (!preg_match('/^\d{4}-\d{2}$/', $bulan_unduh)) $bulan_unduh = date('Y-m');

    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan_' . $bulan_unduh . '.xls"');
    header('Cache-Control: max-age=0');

    $q = mysqli_prepare($koneksi,
        "SELECT p.id, p.meja, p.nama, p.pembayaran, p.pajak, p.total, p.dibuat,
                GROUP_CONCAT(CONCAT(dp.jumlah,'x ',m.nama) ORDER BY m.nama SEPARATOR ', ') AS item_list
         FROM pesanan p
         LEFT JOIN detail_pesanan dp ON p.id = dp.pesanan_id
         LEFT JOIN menu m ON dp.menu_id = m.id
         WHERE p.status = 'selesai' AND DATE_FORMAT(p.dibuat,'%Y-%m') = ?
         GROUP BY p.id ORDER BY p.id ASC");
    mysqli_stmt_bind_param($q, 's', $bulan_unduh);
    mysqli_stmt_execute($q);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($q), MYSQLI_ASSOC);

    echo '<!DOCTYPE html><html xmlns:o="urn:schemas-microsoft-com:office:office"
          xmlns:x="urn:schemas-microsoft-com:office:excel">
          <head><meta charset="UTF-8"></head><body>';
    echo '<table border="1" cellpadding="6" cellspacing="0">';
    echo '<tr style="background:#0f172a;color:white;font-weight:bold;">
            <th>No</th><th>ID</th><th>Meja</th><th>Nama</th>
            <th>Item Pesanan</th><th>Pembayaran</th>
            <th>Pajak (Rp)</th><th>Total (Rp)</th><th>Waktu</th>
          </tr>';
    $no = 1; $grand = 0;
    foreach ($rows as $r) {
        $grand += $r['total'];
        echo '<tr>';
        echo '<td>'.$no++.'</td>';
        echo '<td>#'.$r['id'].'</td>';
        echo '<td>Meja '.$r['meja'].'</td>';
        echo '<td>'.htmlspecialchars($r['nama'] ?? '-').'</td>';
        echo '<td>'.htmlspecialchars($r['item_list'] ?? '-').'</td>';
        echo '<td>'.htmlspecialchars($r['pembayaran'] ?? 'Tunai').'</td>';
        echo '<td>'.number_format($r['pajak'] ?? 0, 0, ',', '.').'</td>';
        echo '<td>'.number_format($r['total'], 0, ',', '.').'</td>';
        echo '<td>'.date('d/m/Y H:i', strtotime($r['dibuat'])).'</td>';
        echo '</tr>';
    }
    echo '<tr style="background:#f1f5f9;font-weight:bold;">
            <td colspan="7" align="right">TOTAL</td>
            <td>'.number_format($grand, 0, ',', '.').'</td><td></td>
          </tr>';
    echo '</table></body></html>';
    exit;
}

// ── Filter Tanggal ───────────────────────────────────────────────────────────
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) $tanggal = date('Y-m-d');

$bulan_unduh = date('Y-m', strtotime($tanggal));

// ── Riwayat Transaksi (tanggal dipilih) ──────────────────────────────────────
$p = mysqli_prepare($koneksi,
    "SELECT p.id, p.meja, p.nama, p.pembayaran, p.pajak, p.total, p.dibuat,
            GROUP_CONCAT(CONCAT(dp.jumlah,'× ',m.nama) ORDER BY m.nama SEPARATOR ', ') AS item_list
     FROM pesanan p
     LEFT JOIN detail_pesanan dp ON p.id = dp.pesanan_id
     LEFT JOIN menu m ON dp.menu_id = m.id
     WHERE p.status = 'selesai' AND DATE(p.dibuat) = ?
     GROUP BY p.id ORDER BY p.id DESC");
mysqli_stmt_bind_param($p, 's', $tanggal);
mysqli_stmt_execute($p);
$daftar = mysqli_fetch_all(mysqli_stmt_get_result($p), MYSQLI_ASSOC);
$total_hari = array_sum(array_column($daftar, 'total'));

// ── Data Grafik 7 Hari ───────────────────────────────────────────────────────
$gq = mysqli_query($koneksi,
    "SELECT DATE(dibuat) AS tgl, SUM(total) AS pendapatan, COUNT(*) AS jumlah
     FROM pesanan
     WHERE status = 'selesai' AND DATE(dibuat) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(dibuat) ORDER BY tgl ASC");

$chart_labels = $chart_pendapatan = $chart_jumlah = [];
for ($i = 6; $i >= 0; $i--) {
    $t = date('Y-m-d', strtotime("-{$i} days"));
    $chart_labels[$t]     = date('d/m', strtotime($t));
    $chart_pendapatan[$t] = 0;
    $chart_jumlah[$t]     = 0;
}
while ($row = mysqli_fetch_assoc($gq)) {
    if (isset($chart_pendapatan[$row['tgl']])) {
        $chart_pendapatan[$row['tgl']] = (int)$row['pendapatan'];
        $chart_jumlah[$row['tgl']]     = (int)$row['jumlah'];
    }
}

// ── Menu Terlaris (top 5 sepanjang waktu) ────────────────────────────────────
$tlq = mysqli_query($koneksi,
    "SELECT m.nama, SUM(dp.jumlah) AS total_terjual,
            SUM(dp.jumlah * dp.harga) AS total_pendapatan
     FROM detail_pesanan dp
     JOIN menu m ON dp.menu_id = m.id
     JOIN pesanan p ON dp.pesanan_id = p.id
     WHERE p.status = 'selesai'
     GROUP BY m.id, m.nama
     ORDER BY total_terjual DESC LIMIT 5");
$terlaris = mysqli_fetch_all($tlq, MYSQLI_ASSOC);

// ── Ringkasan ─────────────────────────────────────────────────────────────────
$stat_pesanan_hari = mysqli_fetch_row(mysqli_query($koneksi,
    "SELECT COUNT(*) FROM pesanan WHERE status='selesai' AND DATE(dibuat)=CURDATE()"))[0];
$stat_minggu = mysqli_fetch_row(mysqli_query($koneksi,
    "SELECT COALESCE(SUM(total),0) FROM pesanan
     WHERE status='selesai' AND YEARWEEK(dibuat,1)=YEARWEEK(CURDATE(),1)"))[0];
$stat_bulan = mysqli_fetch_row(mysqli_query($koneksi,
    "SELECT COALESCE(SUM(total),0) FROM pesanan
     WHERE status='selesai'
       AND MONTH(dibuat)=MONTH(CURDATE()) AND YEAR(dibuat)=YEAR(CURDATE())"))[0];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan Penjualan</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body { font-family:'Segoe UI',sans-serif; background:#f1f5f9; color:#334155; }

    /* ─── Navbar ─────────────────────────────────────────────────── */
    nav {
      background:#0f172a; padding:14px 24px;
      display:flex; align-items:center; justify-content:space-between;
      position:sticky; top:0; z-index:100;
    }
    .brand { color:#fff; font-size:1rem; font-weight:700; display:flex; align-items:center; gap:8px; }
    .nav-links { display:flex; gap:6px; flex-wrap:wrap; }
    .nav-links a {
      color:#94a3b8; text-decoration:none; padding:6px 14px;
      border-radius:7px; font-size:0.85rem; transition:.18s;
    }
    .nav-links a:hover { color:#fff; background:#1e293b; }
    .nav-links a.aktif { color:#fff; background:#3b82f6; }

    /* ─── Layout ─────────────────────────────────────────────────── */
    .wrap { max-width:1120px; margin:0 auto; padding:24px 16px; }

    /* ─── Toolbar ────────────────────────────────────────────────── */
    .toolbar { display:flex; gap:10px; flex-wrap:wrap; align-items:center; margin-bottom:24px; }
    .toolbar input[type=date] {
      padding:8px 12px; border:1px solid #e2e8f0; border-radius:8px;
      font-size:0.875rem; background:#fff; outline:none;
    }
    .btn { padding:8px 18px; border:none; border-radius:8px; cursor:pointer;
           font-size:0.85rem; font-weight:600; text-decoration:none;
           display:inline-flex; align-items:center; gap:6px; transition:.18s; }
    .btn-blue  { background:#3b82f6; color:#fff; }
    .btn-blue:hover  { background:#2563eb; }
    .btn-green { background:#22c55e; color:#fff; }
    .btn-green:hover { background:#16a34a; }

    /* ─── Stat Cards ─────────────────────────────────────────────── */
    .stats { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:24px; }
    .stat { background:#fff; border-radius:12px; padding:20px 18px;
            box-shadow:0 1px 4px rgba(0,0,0,.07); }
    .stat .lbl { color:#64748b; font-size:0.78rem; margin-bottom:8px; }
    .stat .val { font-size:1.45rem; font-weight:700; color:#0f172a; line-height:1.1; }
    .stat .sub { font-size:0.72rem; color:#94a3b8; margin-top:4px; }

    /* ─── Card ───────────────────────────────────────────────────── */
    .card { background:#fff; border-radius:12px; padding:22px;
            box-shadow:0 1px 4px rgba(0,0,0,.07); margin-bottom:24px; }
    .card-title { font-size:0.95rem; font-weight:600; color:#0f172a;
                  padding-bottom:12px; margin-bottom:16px;
                  border-bottom:1px solid #f1f5f9; }

    /* ─── Grid 2 col ─────────────────────────────────────────────── */
    .grid2 { display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-bottom:24px; }

    /* ─── Chart ──────────────────────────────────────────────────── */
    .chart-box { height:240px; }

    /* ─── Table ──────────────────────────────────────────────────── */
    table { width:100%; border-collapse:collapse; }
    thead th { text-align:left; padding:9px 12px; font-size:0.78rem;
               color:#64748b; border-bottom:2px solid #f1f5f9; }
    tbody td { padding:9px 12px; font-size:0.86rem; border-bottom:1px solid #f8fafc; }
    tbody tr:last-child td { border-bottom:none; }
    tbody tr:hover td { background:#f8fafc; }
    .tr { text-align:right; }

    /* ─── Badge ──────────────────────────────────────────────────── */
    .badge { font-size:0.72rem; padding:3px 9px; border-radius:999px;
             font-weight:600; white-space:nowrap; }
    .badge-tunai { background:#fef9c3; color:#ca8a04; }
    .badge-qris  { background:#dbeafe; color:#1d4ed8; }

    /* ─── Rank ───────────────────────────────────────────────────── */
    .rank { width:28px; height:28px; border-radius:50%; display:inline-flex;
            align-items:center; justify-content:center; font-weight:700; font-size:0.8rem; }
    .r1 { background:#fef3c7; color:#d97706; }
    .r2 { background:#e2e8f0; color:#475569; }
    .r3 { background:#fff7ed; color:#ea580c; }
    .rn { background:#f8fafc; color:#94a3b8; }

    /* ─── Kosong ─────────────────────────────────────────────────── */
    .empty { text-align:center; color:#94a3b8; padding:48px 0; }

    /* ─── Total row ──────────────────────────────────────────────── */
    .total-row td { font-weight:700; background:#f8fafc; border-top:2px solid #e2e8f0; }

    @media(max-width:768px){
      .stats { grid-template-columns:repeat(2,1fr); }
      .grid2  { grid-template-columns:1fr; }
    }
  </style>
</head>
<body>

<!-- Navbar -->
<nav>
  <div class="brand">☕ Kasir Cafe</div>
  <div class="nav-links">
    <a href="kasir.php">Kasir</a>
    <a href="kelola.php">Kelola Menu</a>
    <a href="qr.php">QR Meja</a>
    <a href="laporan.php" class="aktif">Laporan</a>
    <a href="logout.php">Keluar</a>
  </div>
</nav>

<div class="wrap">

  <!-- Toolbar -->
  <div class="toolbar">
    <form method="get" style="display:flex;gap:8px;align-items:center">
      <input type="date" name="tanggal" value="<?= htmlspecialchars($tanggal) ?>">
      <button class="btn btn-blue" type="submit">📅 Tampilkan</button>
    </form>
    <a class="btn btn-green"
       href="laporan.php?unduh=1&bulan=<?= htmlspecialchars($bulan_unduh) ?>">
      ⬇️ Unduh Excel — <?= date('M Y', strtotime($tanggal)) ?>
    </a>
  </div>

  <!-- Stat Cards -->
  <div class="stats">
    <div class="stat">
      <div class="lbl">Pesanan Selesai Hari Ini</div>
      <div class="val"><?= $stat_pesanan_hari ?></div>
      <div class="sub"><?= date('d F Y') ?></div>
    </div>
    <div class="stat">
      <div class="lbl">Pendapatan Hari Ini</div>
      <div class="val">Rp <?= number_format($total_hari, 0, ',', '.') ?></div>
      <div class="sub"><?= date('d/m/Y', strtotime($tanggal)) ?></div>
    </div>
    <div class="stat">
      <div class="lbl">Pendapatan Minggu Ini</div>
      <div class="val">Rp <?= number_format($stat_minggu, 0, ',', '.') ?></div>
      <div class="sub">Senin s.d. Minggu</div>
    </div>
    <div class="stat">
      <div class="lbl">Pendapatan Bulan Ini</div>
      <div class="val">Rp <?= number_format($stat_bulan, 0, ',', '.') ?></div>
      <div class="sub"><?= date('F Y') ?></div>
    </div>
  </div>

  <!-- Grafik + Terlaris -->
  <div class="grid2">

    <!-- Grafik 7 Hari -->
    <div class="card">
      <div class="card-title">📈 Grafik Penjualan 7 Hari Terakhir</div>
      <div class="chart-box">
        <canvas id="chartPenjualan"></canvas>
      </div>
    </div>

    <!-- Menu Terlaris -->
    <div class="card">
      <div class="card-title">🏆 Menu Terlaris</div>
      <?php if (empty($terlaris)): ?>
        <p class="empty">Belum ada data penjualan</p>
      <?php else: ?>
      <table>
        <thead>
          <tr><th>#</th><th>Menu</th><th class="tr">Terjual</th><th class="tr">Pendapatan</th></tr>
        </thead>
        <tbody>
        <?php foreach ($terlaris as $i => $t):
              $rankClass = ['r1','r2','r3'][$i] ?? 'rn'; ?>
          <tr>
            <td><span class="rank <?= $rankClass ?>"><?= $i+1 ?></span></td>
            <td><?= htmlspecialchars($t['nama']) ?></td>
            <td class="tr"><strong><?= $t['total_terjual'] ?>×</strong></td>
            <td class="tr">Rp <?= number_format($t['total_pendapatan'], 0, ',', '.') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

  </div>

  <!-- Riwayat Transaksi -->
  <div class="card">
    <div class="card-title">
      🧾 Riwayat Transaksi — <?= date('d F Y', strtotime($tanggal)) ?>
      <span style="font-weight:400;color:#64748b;font-size:0.85rem;margin-left:8px">
        (<?= count($daftar) ?> pesanan)
      </span>
    </div>

    <?php if (empty($daftar)): ?>
      <p class="empty">Tidak ada transaksi pada tanggal ini</p>
    <?php else: ?>
    <div style="overflow-x:auto">
      <table>
        <thead>
          <tr>
            <th>ID</th><th>Meja</th><th>Nama</th>
            <th>Item</th><th>Bayar</th>
            <th class="tr">Pajak</th><th class="tr">Total</th><th>Waktu</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($daftar as $d):
              $bayar = strtolower($d['pembayaran'] ?? 'tunai');
              $bClass = str_contains($bayar, 'qris') ? 'badge-qris' : 'badge-tunai'; ?>
          <tr>
            <td><strong>#<?= $d['id'] ?></strong></td>
            <td>Meja <?= $d['meja'] ?></td>
            <td><?= htmlspecialchars($d['nama'] ?? '-') ?></td>
            <td style="max-width:200px;font-size:0.78rem;color:#64748b">
              <?= htmlspecialchars($d['item_list'] ?? '-') ?>
            </td>
            <td><span class="badge <?= $bClass ?>"><?= htmlspecialchars($d['pembayaran'] ?? 'Tunai') ?></span></td>
            <td class="tr" style="color:#94a3b8;font-size:0.82rem">
              Rp <?= number_format($d['pajak'] ?? 0, 0, ',', '.') ?>
            </td>
            <td class="tr"><strong>Rp <?= number_format($d['total'], 0, ',', '.') ?></strong></td>
            <td><?= date('H:i', strtotime($d['dibuat'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr class="total-row">
            <td colspan="6" style="text-align:right;color:#0f172a">Total Pendapatan</td>
            <td class="tr" style="color:#3b82f6;font-size:1rem">
              Rp <?= number_format($total_hari, 0, ',', '.') ?>
            </td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>
    <?php endif; ?>
  </div>

</div><!-- /wrap -->

<script>
(function(){
  const labels  = <?= json_encode(array_values($chart_labels)) ?>;
  const dataPend = <?= json_encode(array_values($chart_pendapatan)) ?>;
  const dataJml  = <?= json_encode(array_values($chart_jumlah)) ?>;

  new Chart(document.getElementById('chartPenjualan'), {
    type: 'bar',
    data: {
      labels,
      datasets: [
        {
          label: 'Pendapatan (Rp)',
          data: dataPend,
          backgroundColor: 'rgba(59,130,246,0.85)',
          borderRadius: 7,
          borderSkipped: false,
          yAxisID: 'yPend',
        },
        {
          label: 'Jumlah Pesanan',
          data: dataJml,
          type: 'line',
          borderColor: '#f59e0b',
          backgroundColor: 'rgba(245,158,11,0.15)',
          borderWidth: 2,
          pointRadius: 4,
          pointBackgroundColor: '#f59e0b',
          tension: 0.3,
          yAxisID: 'yJml',
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { position: 'bottom', labels: { font: { size: 11 } } },
        tooltip: {
          callbacks: {
            label: ctx => ctx.dataset.label === 'Pendapatan (Rp)'
              ? ' Rp ' + ctx.raw.toLocaleString('id-ID')
              : ' ' + ctx.raw + ' pesanan'
          }
        }
      },
      scales: {
        yPend: {
          position: 'left',
          beginAtZero: true,
          ticks: { callback: v => 'Rp ' + (v/1000).toLocaleString('id-ID') + 'k', font:{size:10} },
          grid: { color: '#f1f5f9' }
        },
        yJml: {
          position: 'right',
          beginAtZero: true,
          ticks: { stepSize: 1, font:{size:10} },
          grid: { drawOnChartArea: false }
        },
        x: { grid: { display: false }, ticks: { font:{size:11} } }
      }
    }
  });
})();
</script>
</body>
</html>
>>>>>>> 20d6956f6027e0854a7531c6ac73c928ec789dc7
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

// Data mingguan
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

// Data menu terlaris
$menu_terlaris = mysqli_query($koneksi,
    "SELECT m.nama, SUM(d.jumlah) AS terjual, SUM(d.jumlah * d.harga) AS pendapatan
     FROM detail_pesanan d JOIN menu m ON m.id = d.menu_id
     GROUP BY m.id ORDER BY terjual DESC LIMIT 5");

// Total minggu & bulan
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
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; color: #0f172a; padding-bottom: 50px; }
    
    /* HEADER NAVIGASI */
    header {
      background-color: #0f172a; color: white; padding: 16px 24px;
      display: flex; justify-content: space-between; align-items: center;
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    header h1 { font-size: 20px; font-weight: 700; display: flex; align-items: center; gap: 10px; }
    nav { display: flex; gap: 8px; }
    nav a {
      color: #cbd5e1; text-decoration: none; font-size: 14px; font-weight: 500;
      padding: 8px 16px; border-radius: 8px; transition: all 0.2s;
    }
    nav a:hover { background-color: rgba(255,255,255,0.1); color: white; }
    nav a.aktif { background-color: white; color: #0f172a; font-weight: 700; }

    .container { max-width: 1400px; margin: 0 auto; padding: 24px; }

    /* FILTER TANGGAL */
    .filter-box {
      background: white; padding: 16px; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
      display: flex; gap: 12px; align-items: center; margin-bottom: 24px; flex-wrap: wrap;
    }
    .filter-box input[type="date"] {
      padding: 10px 14px; border: 2px solid #e2e8f0; border-radius: 10px;
      font-family: inherit; font-size: 14px; font-weight: 600; color: #0f172a; outline: none;
    }
    .filter-box button {
      padding: 10px 20px; background: #3b82f6; color: white; border: none; border-radius: 10px;
      font-weight: 700; font-family: inherit; cursor: pointer; transition: background 0.2s;
    }
    .filter-box button:hover { background: #2563eb; }
    .filter-box a.btn-excel {
      padding: 10px 20px; background: #22c55e; color: white; border-radius: 10px;
      font-weight: 700; text-decoration: none; font-size: 14px; transition: background 0.2s; margin-left: auto;
    }
    .filter-box a.btn-excel:hover { background: #16a34a; }

    /* KARTU STATISTIK */
    .angka { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px; }
    .angka > div { background: white; padding: 20px; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
    .angka span { font-size: 13px; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
    .angka strong { display: block; font-size: 28px; font-weight: 800; color: #0f172a; margin-top: 8px; }

    /* GRID LAPORAN */
    .grid-laporan { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 24px; }
    @media (max-width: 900px) { .grid-laporan { grid-template-columns: 1fr; } }
    
    .card { background: white; border-radius: 16px; padding: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
    .card h3 { font-size: 16px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; }

    /* TABEL */
    table { width: 100%; border-collapse: collapse; }
    table th { text-align: left; padding: 12px; font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase; border-bottom: 2px solid #e2e8f0; }
    table td { padding: 14px 12px; font-size: 14px; border-bottom: 1px solid #f1f5f9; color: #334155; }
    table tbody tr:last-child td { border-bottom: none; }
    table tbody tr:hover { background-color: #f8fafc; }
    
    .peringkat { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 50%; font-weight: 700; font-size: 12px; }
    .p-1 { background: #fef3c7; color: #d97706; }
    .p-2 { background: #e2e8f0; color: #475569; }
    .p-3 { background: #ffedd5; color: #ea580c; }
    .p-lain { background: #f1f5f9; color: #64748b; }

    .sepi { text-align: center; padding: 40px; color: #94a3b8; font-style: italic; }
  </style>
</head>
<body>
  <header>
    <h1>☕ Kasir Cafe</h1>
    <nav>
      <a href="kasir.php">Kasir</a>
      <a href="kelola.php">Kelola Menu</a>
      <a href="qr.php">QR Meja</a>
      <a class="aktif" href="laporan.php">Laporan</a>
      <a href="logout.php" style="color:#f87171;">Keluar</a>
    </nav>
  </header>

  <div class="container">
    <div class="filter-box">
      <form method="get" style="display:flex; gap:12px; align-items:center;">
        <input type="date" name="tanggal" value="<?= $tanggal ?>">
        <button type="submit">Tampilkan</button>
      </form>
      <a href="export_excel.php?bulan=<?= date('Y-m') ?>" class="btn-excel">⬇️ Unduh Excel — <?= date('M Y') ?></a>
    </div>

    <div class="angka">
      <div><span>Pesanan Selesai Hari Ini</span><strong><?= count($daftar) ?></strong><small style="color:#64748b; font-size:12px;"><?= date('d F Y', strtotime($tanggal)) ?></small></div>
      <div><span>Pendapatan Hari Ini</span><strong><?= rupiah($total) ?></strong><small style="color:#64748b; font-size:12px;"><?= date('d/m/Y', strtotime($tanggal)) ?></small></div>
      <div><span>Pendapatan Minggu Ini</span><strong><?= rupiah($total_minggu) ?></strong><small style="color:#64748b; font-size:12px;">Senin s.d. Minggu</small></div>
      <div><span>Pendapatan Bulan Ini</span><strong><?= rupiah($total_bulan) ?></strong><small style="color:#64748b; font-size:12px;"><?= date('F Y') ?></small></div>
    </div>

    <div class="grid-laporan">
      <div class="card">
        <h3>📈 Grafik Penjualan 7 Hari Terakhir</h3>
        <div style="position: relative; height: 300px; width: 100%;">
          <canvas id="grafik"></canvas>
        </div>
      </div>
      
      <div class="card">
        <h3>🏆 Menu Terlaris</h3>
        <table>
          <thead><tr><th>#</th><th>Menu</th><th>Terjual</th><th>Pendapatan</th></tr></thead>
          <tbody>
            <?php
            $no = 1;
            while ($m = mysqli_fetch_assoc($menu_terlaris)) :
                $kelas_p = $no <= 3 ? "p-$no" : "p-lain";
            ?>
              <tr>
                <td><span class="peringkat <?= $kelas_p ?>"><?= $no ?></span></td>
                <td style="font-weight:600; color:#0f172a;"><?= e($m["nama"]) ?></td>
                <td><?= (int) $m["terjual"] ?>x</td>
                <td><?= rupiah($m["pendapatan"]) ?></td>
              </tr>
            <?php $no++; endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <h3>📋 Riwayat Transaksi (<?= date('d/m/Y', strtotime($tanggal)) ?>)</h3>
      <table>
        <thead>
          <tr><th>ID</th><th>Meja</th><th>Item</th><th>Bayar</th><th>Total</th><th>Waktu</th></tr>
        </thead>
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
              <td style="font-weight:700; color:#0f172a;"><?= rupiah($d["total"]) ?></td>
              <td><?= date("H:i", strtotime($d["dibuat"])) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!empty($daftar)) : ?>
            <tr style="background-color:#f8fafc; font-weight:bold;">
              <td colspan="4" style="text-align:right; padding:16px;">Total Pendapatan:</td>
              <td colspan="2" style="font-size:18px; color:#2563eb;"><?= rupiah($total) ?></td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <script>
    const ctx = document.getElementById('grafik').getContext('2d');
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: <?= json_encode($label_tgl) ?>,
        datasets: [
          {
            label: 'Pendapatan (Rp)',
            data: <?= json_encode($data_omzet) ?>,
            backgroundColor: 'rgba(59, 130, 246, 0.8)',
            borderRadius: 6,
            yAxisID: 'y'
          },
          {
            label: 'Jumlah Pesanan',
            data: <?= json_encode($data_jumlah) ?>,
            type: 'line',
            borderColor: '#f59e0b',
            backgroundColor: '#f59e0b',
            borderWidth: 3,
            tension: 0.4,
            yAxisID: 'y1'
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } },
        scales: {
          y: { beginAtZero: true, ticks: { callback: value => 'Rp ' + value.toLocaleString('id-ID') } },
          y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } }
        }
      }
    });
  </script>
</body>
</html>