<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require "koneksi.php";
require "fungsi.php";

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id < 1) {
    header("Location: pilih_meja.php");
    exit;
}

$stmt = mysqli_prepare($koneksi, "SELECT * FROM pesanan WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Hanya pemesan (atau kasir yang sedang login) yang boleh melihat
$milik_saya = in_array($id, $_SESSION['pesanan_saya'] ?? [], true) || isset($_SESSION['kasir']);
if (!$pesanan || !$milik_saya) {
    http_response_code(404);
    die('Pesanan tidak ditemukan. <a href="pilih_meja.php">Buat pesanan</a>');
}

$stmt_detail = mysqli_prepare($koneksi, "SELECT m.nama, d.jumlah, d.harga FROM detail_pesanan d JOIN menu m ON m.id = d.menu_id WHERE d.pesanan_id = ?");
mysqli_stmt_bind_param($stmt_detail, "i", $id);
mysqli_stmt_execute($stmt_detail);
$detail = mysqli_fetch_all(mysqli_stmt_get_result($stmt_detail), MYSQLI_ASSOC);

$meja = (int) $pesanan['meja'];
$tipe = $pesanan['tipe_order'] ?? 'Dine In';
$pajak = (int) ($pesanan['pajak'] ?? 0);
$ongkir = (int) ($pesanan['ongkir'] ?? 0);
$pesan_selesai = ['Take Away' => 'Pesanan Anda sudah siap. Silakan ambil di kasir.', 'Delivery' => 'Pesanan Anda sudah selesai.'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php if ($pesanan['status'] !== 'selesai') : ?><meta http-equiv="refresh" content="5"><?php endif; ?>
  <title>Status Pesanan #<?= $id ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f6efe4; color: #2a1c13; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
    .card { background: white; border-radius: 20px; padding: 30px; max-width: 450px; width: 100%; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1); text-align: center; }
    .ikon-status { font-size: 60px; margin-bottom: 16px; animation: float 3s ease-in-out infinite; }
    @keyframes float { 0% { transform: translateY(0px); } 50% { transform: translateY(-10px); } 100% { transform: translateY(0px); } }
    h1 { font-size: 22px; font-weight: 800; margin-bottom: 8px; }
    p.sub { color: #7d685a; font-size: 14px; margin-bottom: 24px; }
    .status-badge { display: inline-block; padding: 10px 20px; border-radius: 30px; font-weight: 700; font-size: 16px; margin-bottom: 24px; }
    .status-baru { background: #fef3c7; color: #d97706; }
    .status-diproses { background: #f6e3cc; color: #9a5b22; }
    .status-selesai { background: #dcfce7; color: #16a34a; }
    .detail-pesanan { text-align: left; background: #fbf6ee; padding: 16px; border-radius: 12px; margin-bottom: 24px; }
    .detail-pesanan .item { display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 8px; color: #4f3b2e; }
    .detail-pesanan .total { border-top: 1px dashed #dccbb8; padding-top: 12px; margin-top: 12px; font-weight: 800; font-size: 16px; display: flex; justify-content: space-between; }
    .info-meja { font-size: 14px; color: #7d685a; margin-bottom: 24px; }
    .btn-kembali { display: inline-block; padding: 12px 24px; background: #2a1c13; color: white; text-decoration: none; border-radius: 12px; font-weight: 700; font-size: 14px; transition: background 0.2s; width: 100%; }
    .btn-kembali:hover { background: #3d2a1d; }
  </style>
</head>
<body>
  <div class="card">
    <?php if ($pesanan['status'] === 'baru') : ?>
      <div class="ikon-status">⏳</div>
      <h1>Pesanan Diterima!</h1>
      <p class="sub">Mohon tunggu sebentar, pesanan Anda sedang mengantre untuk diproses.</p>
      <div class="status-badge status-baru">Menunggu Konfirmasi Kasir</div>
    <?php elseif ($pesanan['status'] === 'diproses') : ?>
      <div class="ikon-status">👨‍🍳</div>
      <h1>Sedang Disiapkan!</h1>
      <p class="sub">Pesanan Anda sedang disiapkan oleh tim dapur kami.</p>
      <div class="status-badge status-diproses">Sedang Diproses</div>
    <?php else : ?>
      <div class="ikon-status">✅</div>
      <h1>Pesanan Siap!</h1>
      <p class="sub"><?= $pesan_selesai[$tipe] ?? 'Pesanan Anda sudah selesai. Selamat menikmati!' ?></p>
      <div class="status-badge status-selesai">Selesai</div>
    <?php endif; ?>

    <div class="info-meja">
      Nomor Pesanan: <strong>#<?= $id ?></strong> · <strong><?= $meja > 0 ? "Meja $meja" : e($tipe === 'Take Away' ? 'Dibungkus' : $tipe) ?></strong><br>
      Pembayaran: <strong><?= e($pesanan['pembayaran'] ?? 'Tunai') ?></strong>
    </div>

    <div class="detail-pesanan">
      <?php foreach ($detail as $d) : ?>
        <div class="item">
          <span><?= $d['jumlah'] ?>x <?= e($d['nama']) ?></span>
          <span>Rp <?= number_format($d['jumlah'] * $d['harga'], 0, ',', '.') ?></span>
        </div>
      <?php endforeach; ?>
      <?php if ($pajak > 0) : ?><div class="item"><span>Pajak (10%)</span><span><?= rupiah($pajak) ?></span></div><?php endif; ?>
      <?php if ($ongkir > 0) : ?><div class="item"><span>Ongkos kirim</span><span><?= rupiah($ongkir) ?></span></div><?php endif; ?>
      <?php if (!empty($pesanan['catatan'])) : ?><div class="item"><span>📝 <?= e($pesanan['catatan']) ?></span></div><?php endif; ?>
      <div class="total">
        <span>Total</span>
        <span><?= rupiah($pesanan['total']) ?></span>
      </div>
    </div>

    <?php if ($pesanan['status'] === 'selesai') : ?>
      <a href="<?= $meja > 0 ? "menu.php?meja=$meja" : 'pilih_meja.php' ?>" class="btn-kembali">Pesan Lagi</a>
    <?php else : ?>
      <p style="font-size: 12px; color: #9c8676; margin-top: 16px;">Halaman ini akan memperbarui otomatis setiap 5 detik.</p>
    <?php endif; ?>
  </div>
</body>
</html>