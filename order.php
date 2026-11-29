<?php
require "cek_login.php";
require "koneksi.php";
require "fungsi.php";
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION["csrf"])) $_SESSION["csrf"] = bin2hex(random_bytes(32));

$daftarFilter = ["semua" => "Semua Order", "tempat" => "Di Tempat", "bungkus" => "Take Away", "antar" => "Delivery", "belum" => "Belum Lunas"];
$daftarPeriode = ["1" => "Hari ini", "7" => "7 hari", "30" => "30 hari"];
$filter = isset($daftarFilter[$_GET["filter"] ?? ""]) ? $_GET["filter"] : "semua";
$periode = isset($daftarPeriode[$_GET["periode"] ?? ""]) ? (string) $_GET["periode"] : "1";

// Tanggal diambil dari database agar sama dengan waktu pesanan
$hariIni = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT CURDATE() AS tgl"))["tgl"];
$awal = (new DateTime($hariIni))->modify("-" . ((int) $periode - 1) . " days")->format("Y-m-d");

// Pesanan dalam periode, ditambah semua yang belum lunas
$p = mysqli_prepare($koneksi, "SELECT * FROM pesanan WHERE DATE(dibuat) >= ? OR status <> 'selesai' ORDER BY id DESC LIMIT 500");
mysqli_stmt_bind_param($p, "s", $awal);
mysqli_stmt_execute($p);
$semua = mysqli_fetch_all(mysqli_stmt_get_result($p), MYSQLI_ASSOC);

$kelompok = array_fill_keys(array_keys($daftarFilter), []);
foreach ($semua as $o) {
    if ($o["status"] !== "selesai") $kelompok["belum"][] = $o;
    if (substr($o["dibuat"], 0, 10) < $awal) continue;
    $kelompok["semua"][] = $o;
    $jenis = ["Take Away" => "bungkus", "Delivery" => "antar"][$o["tipe_order"] ?? ""] ?? "tempat";
    $kelompok[$jenis][] = $o;
}
$tampil = $kelompok[$filter];

// Rincian menu untuk pesanan yang ditampilkan
$rincian = [];
if ($tampil) {
    $ids = implode(",", array_map("intval", array_column($tampil, "id")));
    $hasil = mysqli_query($koneksi, "SELECT d.pesanan_id, d.jumlah, d.harga, m.nama FROM detail_pesanan d LEFT JOIN menu m ON m.id = d.menu_id WHERE d.pesanan_id IN ($ids) ORDER BY d.id");
    while ($d = mysqli_fetch_assoc($hasil)) $rincian[$d["pesanan_id"]][] = $d;
}
$nilai = array_sum(array_column($tampil, "total"));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Order</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    [hidden] { display: none !important; }
    body { display: flex; min-height: 100vh; font-family: 'Plus Jakarta Sans', sans-serif; background: #0f172a; color: #f8fafc; }
    button, input, select { font: inherit; }
    button { cursor: pointer; }
    button:disabled { opacity: .4; cursor: not-allowed; }
    aside.sisi { flex: 0 0 220px; padding: 20px; background: #1e293b; border-right: 1px solid #334155; }
    .merek { margin-bottom: 24px; font-size: 20px; font-weight: 800; color: #818cf8; }
    .sisi a { display: block; margin-bottom: 4px; padding: 12px 14px; border-radius: 12px; font-size: 14px; font-weight: 600; color: #94a3b8; text-decoration: none; }
    .sisi a:hover { background: #334155; color: #fff; }
    .sisi a.aktif { background: #6366f1; color: #fff; }
    .sisi a.keluar { color: #f87171; }
    .sub { margin: 0 0 8px 12px; padding-left: 8px; border-left: 2px solid #334155; }
    .sisi .sub a { display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 8px 10px; font-size: 13px; }
    .sisi .sub a.pilih { background: #334155; color: #fff; }
    b.semua, b.tempat, b.bungkus, b.antar, b.belum { min-width: 24px; padding: 1px 7px; font-size: 11px; text-align: center; color: #fff; border-radius: 20px; background: #64748b; }
    b.tempat { background: #6366f1; } b.bungkus { background: #d97706; } b.antar { background: #059669; } b.belum { background: #dc2626; }
    main { flex: 1; min-width: 0; padding: 24px; }
    .kepala { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px; }
    h1 { font-size: 24px; }
    .tab { display: flex; flex-wrap: wrap; gap: 8px; }
    .kepala.tab { justify-content: flex-start; gap: 8px; }
    .tab a { display: flex; align-items: center; gap: 8px; padding: 9px 14px; font-size: 13px; font-weight: 700; color: #94a3b8; text-decoration: none; background: #1e293b; border: 1px solid #334155; border-radius: 30px; }
    .tab a.aktif { color: #fff; background: #6366f1; border-color: #6366f1; }
    .kartu { padding: 18px; background: #1e293b; border: 1px solid #334155; border-radius: 18px; }
    #cari { max-width: 280px; padding: 10px 13px; font-size: 13px; color: #f8fafc; background: #0f172a; border: 2px solid #334155; border-radius: 12px; outline: none; width: 100%; }
    .ringkas { font-size: 13px; color: #94a3b8; }
    .gulir { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { padding: 12px 10px; text-align: left; vertical-align: top; border-bottom: 1px solid #334155; white-space: nowrap; }
    th { font-size: 11px; text-transform: uppercase; color: #94a3b8; }
    td small { display: block; color: #94a3b8; }
    summary { color: #a5b4fc; font-weight: 700; cursor: pointer; }
    .isi { min-width: 220px; max-width: 280px; margin-top: 8px; white-space: normal; overflow-wrap: anywhere; line-height: 1.7; }
    .isi p { margin-top: 6px; padding: 8px 10px; background: #0f172a; border-radius: 8px; }
    .label { display: inline-block; padding: 3px 11px; font-size: 11px; font-weight: 800; border-radius: 20px; background: rgba(16,185,129,.2); color: #34d399; }
    .label.baru { background: rgba(245,158,11,.2); color: #fbbf24; }
    .label.diproses { background: rgba(99,102,241,.25); color: #a5b4fc; }
    .aksi { display: flex; gap: 6px; }
    .aksi form { display: contents; }
    .aksi button, .aksi a { padding: 7px 11px; font-size: 12px; font-weight: 700; color: #fff; text-decoration: none; background: #6366f1; border: 0; border-radius: 9px; }
    .aksi button.hijau { background: #059669; }
    .aksi a { background: #334155; }
    .kosong { padding: 40px; text-align: center; color: #94a3b8; }
    @media (max-width: 760px) {
      body { display: block; }
      aside.sisi { display: flex; gap: 4px; overflow-x: auto; padding: 8px; }
      .merek, .sub { display: none; }
      .sisi a { margin: 0; white-space: nowrap; }
      main { padding: 12px; }
    }
  </style>
</head>
<body>
  <aside class="sisi">
    <div class="merek">☕ POS CAFE</div>
    <a href="kasir.php">🏠 Pesanan Masuk</a>
    <a href="pos.php">🛒 Order Kasir</a>
    <a class="aktif" href="order.php">🧾 Order</a>
    <div class="sub">
      <?php foreach ($daftarFilter as $kunci => $label) : ?>
        <a class="<?= $filter === $kunci ? "pilih" : "" ?>" href="order.php?filter=<?= $kunci ?>&amp;periode=<?= $periode ?>"><span><?= $label ?></span><b class="<?= $kunci ?>"><?= count($kelompok[$kunci]) ?></b></a>
      <?php endforeach; ?>
    </div>
    <a href="kelola.php">📋 Kelola Menu</a>
    <a href="qr.php">📱 QR Meja</a>
    <a href="laporan.php">📊 Laporan</a>
    <a href="sesi_kasir.php">💼 Sesi Kasir</a>
    <a href="stok.php">📦 Manajemen Stok</a>
    <a href="pelanggan.php">👥 Data Pelanggan</a>
    <a href="profil.php">👤 Profil</a>
    <a href="logout.php" class="keluar">🚪 Keluar</a>
  </aside>

  <main>
    <div class="kepala">
      <h1><?= $daftarFilter[$filter] ?></h1>
      <div class="tab">
        <?php foreach ($daftarPeriode as $n => $label) : ?>
          <a class="<?= (string) $n === $periode ? "aktif" : "" ?>" href="order.php?filter=<?= $filter ?>&amp;periode=<?= $n ?>"><?= $label ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="kepala tab">
      <?php foreach ($daftarFilter as $kunci => $label) : ?>
        <a class="<?= $filter === $kunci ? "aktif" : "" ?>" href="order.php?filter=<?= $kunci ?>&amp;periode=<?= $periode ?>"><?= $label ?> <b class="<?= $kunci ?>"><?= count($kelompok[$kunci]) ?></b></a>
      <?php endforeach; ?>
    </div>

    <div class="kartu">
      <div class="kepala">
        <input type="search" id="cari" placeholder="🔍 Cari nomor, nama, atau meja" aria-label="Cari order">
        <span class="ringkas"><?= count($tampil) ?> order · <?= rupiah($nilai) ?><?= $filter === "belum" ? " · semua tanggal" : "" ?></span>
      </div>
      <?php if (!$tampil) : ?>
        <p class="kosong">Tidak ada order.</p>
      <?php else : ?>
        <div class="gulir">
          <table>
            <thead><tr><th>Order</th><th>Pelanggan</th><th>Tipe</th><th>Total</th><th>Status</th><th>Rincian</th><th>Aksi</th></tr></thead>
            <tbody>
              <?php foreach ($tampil as $o) :
                  $status = in_array($o["status"], ["baru", "diproses"], true) ? $o["status"] : "selesai";
                  $meja = (int) $o["meja"] > 0 ? "Meja " . (int) $o["meja"] : "Tanpa meja";
              ?>
                <tr data-cari="<?= e(mb_strtolower("#" . $o["id"] . " " . ($o["nama"] ?? "") . " " . $meja)) ?>">
                  <td><strong>#<?= (int) $o["id"] ?></strong><small><?= date("d/m H:i", strtotime($o["dibuat"])) ?></small></td>
                  <td><?= !empty($o["nama"]) ? e($o["nama"]) : "-" ?><small><?= $meja ?></small></td>
                  <td><?= e(($o["tipe_order"] ?? "") ?: "Dine In") ?><small><?= e($o["pembayaran"]) ?></small></td>
                  <td><strong><?= rupiah($o["total"]) ?></strong></td>
                  <td><span class="label <?= $status ?>"><?= $status === "selesai" ? "Lunas" : ucfirst($status) ?></span></td>
                  <td>
                    <details>
                      <summary>Lihat</summary>
                      <div class="isi">
                        <?php foreach ($rincian[$o["id"]] ?? [] as $d) : ?>
                          <div><?= (int) $d["jumlah"] ?> × <?= e($d["nama"] ?? "Menu terhapus") ?> — <?= rupiah($d["jumlah"] * $d["harga"]) ?></div>
                        <?php endforeach; ?>
                        <div>Pajak — <?= rupiah($o["pajak"] ?? 0) ?></div>
                        <?php if (!empty($o["catatan"])) : ?><p>📝 <?= e($o["catatan"]) ?></p><?php endif; ?>
                        <?php if (!empty($o["alamat"])) : ?><p>📞 <?= e($o["no_hp"] ?? "") ?><br>📍 <?= e($o["alamat"]) ?></p><?php endif; ?>
                      </div>
                    </details>
                  </td>
                  <td>
                    <div class="aksi">
                      <?php if ($status !== "selesai") : ?>
                        <form method="post" action="status.php">
                          <input type="hidden" name="csrf" value="<?= e($_SESSION["csrf"]) ?>">
                          <input type="hidden" name="id" value="<?= (int) $o["id"] ?>">
                          <?php if ($status === "baru") : ?>
                            <button name="status" value="diproses">Proses</button>
                          <?php else : ?>
                            <button class="hijau" name="status" value="selesai">Selesai &amp; Dibayar</button>
                          <?php endif; ?>
                        </form>
                      <?php endif; ?>
                      <a href="struk.php?id=<?= (int) $o["id"] ?>" target="_blank">🖨 Struk</a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <script>
    document.getElementById('cari').addEventListener('input', function () {
      const kata = this.value.trim().toLowerCase();
      document.querySelectorAll('tbody tr').forEach((b) => (b.hidden = !b.dataset.cari.includes(kata)));
    });
  </script>
 <script src="tampilan.js?v=<?= filemtime(__DIR__ . '/tampilan.js') ?>"></script>
</body>
</html>