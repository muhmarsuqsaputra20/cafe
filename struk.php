<<<<<<< HEAD
<?php
require "cek_login.php";
require "koneksi.php";
require "fungsi.php";

$id = (int) ($_GET["id"] ?? 0);
if (!$id) { header("Location: kasir.php"); exit; }

// Ambil data pesanan
$stmt = mysqli_prepare($koneksi, "SELECT * FROM pesanan WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$p) { header("Location: kasir.php"); exit; }

// Ambil item pesanan
$stmt2 = mysqli_prepare($koneksi,
    "SELECT m.nama, d.jumlah, d.harga
     FROM detail_pesanan d JOIN menu m ON m.id = d.menu_id
     WHERE d.pesanan_id = ? ORDER BY m.nama");
mysqli_stmt_bind_param($stmt2, "i", $id);
mysqli_stmt_execute($stmt2);
$items = mysqli_fetch_all(mysqli_stmt_get_result($stmt2), MYSQLI_ASSOC);

$pajak    = (float) ($p["pajak"] ?? 0);
$total    = (float) $p["total"];
$subtotal = $total - $pajak;
$waktu    = date("d/m/Y H:i", strtotime($p["dibuat"]));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Struk #<?= $id ?></title>
  <style>
    /* ── Reset & Base ───────────────────────────── */
    * { margin:0; padding:0; box-sizing:border-box; }
    body {
      font-family: 'Courier New', Courier, monospace;
      background: #f1f5f9;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 24px 16px;
      min-height: 100vh;
    }

    /* ── Tombol Aksi (tidak ikut tercetak) ──────── */
    .aksi {
      display: flex; gap: 10px; margin-bottom: 20px;
    }
    .btn {
      padding: 10px 22px; border: none; border-radius: 8px;
      font-size: .9rem; font-weight: 600; cursor: pointer;
      text-decoration: none; display: inline-flex;
      align-items: center; gap: 6px; transition: .18s;
    }
    .btn-cetak  { background: #0f172a; color: #fff; }
    .btn-cetak:hover  { background: #1e293b; }
    .btn-tutup  { background: #e2e8f0; color: #334155; }
    .btn-tutup:hover  { background: #cbd5e1; }

    /* ── Kertas Struk ───────────────────────────── */
    .struk {
      background: #fff;
      width: 100%;
      max-width: 320px;
      padding: 24px 20px;
      border-radius: 4px;
      box-shadow: 0 2px 12px rgba(0,0,0,.1);
    }

    /* ── Header Struk ───────────────────────────── */
    .header { text-align: center; margin-bottom: 16px; }
    .header .nama-cafe {
      font-size: 1.15rem; font-weight: 700;
      letter-spacing: 1px; text-transform: uppercase;
    }
    .header .sub {
      font-size: .78rem; color: #64748b; margin-top: 2px;
    }

    /* ── Garis pemisah ──────────────────────────── */
    .garis { border: none; border-top: 1px dashed #cbd5e1; margin: 12px 0; }

    /* ── Info Pesanan ───────────────────────────── */
    .info { font-size: .8rem; color: #334155; }
    .info table { width: 100%; }
    .info td { padding: 2px 0; }
    .info td:last-child { text-align: right; }

    /* ── Item ───────────────────────────────────── */
    .item-list { font-size: .82rem; width: 100%; }
    .item-list tr td { padding: 4px 0; vertical-align: top; }
    .item-list .nama { width: 55%; }
    .item-list .qty  { width: 15%; text-align: center; }
    .item-list .hrg  { width: 30%; text-align: right; }
    .item-list thead td { color: #64748b; font-size: .75rem; padding-bottom: 6px; }

    /* ── Ringkasan ──────────────────────────────── */
    .ringkasan { font-size: .82rem; }
    .ringkasan table { width: 100%; }
    .ringkasan td { padding: 3px 0; }
    .ringkasan td:last-child { text-align: right; }
    .ringkasan .total-row td {
      font-weight: 700; font-size: .95rem;
      border-top: 1px solid #0f172a;
      padding-top: 6px; margin-top: 4px;
    }

    /* ── Footer ─────────────────────────────────── */
    .footer { text-align: center; font-size: .78rem; color: #64748b; margin-top: 4px; }
    .footer .thanks { font-size: .9rem; font-weight: 700; color: #0f172a; }

    /* ── Status badge ───────────────────────────── */
    .status-badge {
      display: inline-block; font-size: .72rem; padding: 2px 8px;
      border-radius: 999px; font-weight: 700;
    }
    .badge-selesai { background:#dcfce7; color:#16a34a; }
    .badge-baru    { background:#fef9c3; color:#ca8a04; }
    .badge-diproses{ background:#dbeafe; color:#1d4ed8; }

    /* ── Print ──────────────────────────────────── */
    @media print {
      body { background: #fff; padding: 0; }
      .aksi { display: none; }
      .struk {
        box-shadow: none; border-radius: 0;
        max-width: 100%; width: 100%;
        padding: 8px;
      }
    }
  </style>
</head>
<body>

  <!-- Tombol aksi (tidak ikut tercetak) -->
  <div class="aksi">
    <button class="btn btn-cetak" onclick="window.print()">🖨️ Cetak Struk</button>
    <a class="btn btn-tutup" href="kasir.php">✕ Tutup</a>
  </div>

  <!-- Kertas struk -->
  <div class="struk">

    <!-- Header -->
    <div class="header">
      <div class="nama-cafe">☕ Menu Cafe</div>
      <div class="sub">Terima kasih telah berkunjung</div>
    </div>

    <hr class="garis">

    <!-- Info pesanan -->
    <div class="info">
      <table>
        <tr><td>No. Struk</td><td><strong>#<?= $id ?></strong></td></tr>
        <tr><td>Meja</td><td><?= (int) $p["meja"] ?></td></tr>
        <?php if (!empty($p["nama"])) : ?>
          <tr><td>Nama</td><td><?= e($p["nama"]) ?></td></tr>
        <?php endif; ?>
        <tr><td>Waktu</td><td><?= $waktu ?></td></tr>
        <tr><td>Status</td>
            <td>
              <span class="status-badge badge-<?= $p['status'] ?>">
                <?= ucfirst($p["status"]) ?>
              </span>
            </td>
        </tr>
      </table>
    </div>

    <hr class="garis">

    <!-- Daftar item -->
    <table class="item-list">
      <thead>
        <tr>
          <td class="nama">Item</td>
          <td class="qty">Qty</td>
          <td class="hrg">Harga</td>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $item) :
              $subtotal_item = $item["jumlah"] * $item["harga"]; ?>
          <tr>
            <td class="nama"><?= e($item["nama"]) ?></td>
            <td class="qty"><?= (int) $item["jumlah"] ?></td>
            <td class="hrg"><?= rupiah($subtotal_item) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <hr class="garis">

    <!-- Ringkasan harga -->
    <div class="ringkasan">
      <table>
        <tr>
          <td>Subtotal</td>
          <td><?= rupiah($subtotal) ?></td>
        </tr>
        <?php if ($pajak > 0) : ?>
          <tr>
            <td>Pajak (10%)</td>
            <td><?= rupiah($pajak) ?></td>
          </tr>
        <?php endif; ?>
        <tr class="total-row">
          <td>TOTAL</td>
          <td><?= rupiah($total) ?></td>
        </tr>
        <tr>
          <td style="padding-top:6px">Pembayaran</td>
          <td style="padding-top:6px">
            <strong><?= e($p["pembayaran"] ?? "Tunai") ?></strong>
          </td>
        </tr>
      </table>
    </div>

    <hr class="garis">

    <!-- Footer -->
    <div class="footer">
      <div class="thanks">Terima Kasih! 🙏</div>
      <div style="margin-top:4px">Semoga hari Anda menyenangkan</div>
      <div style="margin-top:8px; font-size:.72rem; color:#94a3b8">
        Dicetak: <?= date("d/m/Y H:i") ?>
      </div>
    </div>

  </div><!-- /.struk -->

</body>
</html>
=======
<?php
require "cek_login.php";
require "koneksi.php";
require "fungsi.php";

$id = (int) ($_GET["id"] ?? 0);
if (!$id) { header("Location: kasir.php"); exit; }

// Ambil data pesanan
$stmt = mysqli_prepare($koneksi, "SELECT * FROM pesanan WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$p) { header("Location: kasir.php"); exit; }

// Ambil item pesanan
$stmt2 = mysqli_prepare($koneksi,
    "SELECT m.nama, d.jumlah, d.harga
     FROM detail_pesanan d JOIN menu m ON m.id = d.menu_id
     WHERE d.pesanan_id = ? ORDER BY m.nama");
mysqli_stmt_bind_param($stmt2, "i", $id);
mysqli_stmt_execute($stmt2);
$items = mysqli_fetch_all(mysqli_stmt_get_result($stmt2), MYSQLI_ASSOC);

$pajak    = (float) ($p["pajak"] ?? 0);
$total    = (float) $p["total"];
$subtotal = $total - $pajak;
$waktu    = date("d/m/Y H:i", strtotime($p["dibuat"]));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Struk #<?= $id ?></title>
  <style>
    /* ── Reset & Base ───────────────────────────── */
    * { margin:0; padding:0; box-sizing:border-box; }
    body {
      font-family: 'Courier New', Courier, monospace;
      background: #f1f5f9;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 24px 16px;
      min-height: 100vh;
    }

    /* ── Tombol Aksi (tidak ikut tercetak) ──────── */
    .aksi {
      display: flex; gap: 10px; margin-bottom: 20px;
    }
    .btn {
      padding: 10px 22px; border: none; border-radius: 8px;
      font-size: .9rem; font-weight: 600; cursor: pointer;
      text-decoration: none; display: inline-flex;
      align-items: center; gap: 6px; transition: .18s;
    }
    .btn-cetak  { background: #0f172a; color: #fff; }
    .btn-cetak:hover  { background: #1e293b; }
    .btn-tutup  { background: #e2e8f0; color: #334155; }
    .btn-tutup:hover  { background: #cbd5e1; }

    /* ── Kertas Struk ───────────────────────────── */
    .struk {
      background: #fff;
      width: 100%;
      max-width: 320px;
      padding: 24px 20px;
      border-radius: 4px;
      box-shadow: 0 2px 12px rgba(0,0,0,.1);
    }

    /* ── Header Struk ───────────────────────────── */
    .header { text-align: center; margin-bottom: 16px; }
    .header .nama-cafe {
      font-size: 1.15rem; font-weight: 700;
      letter-spacing: 1px; text-transform: uppercase;
    }
    .header .sub {
      font-size: .78rem; color: #64748b; margin-top: 2px;
    }

    /* ── Garis pemisah ──────────────────────────── */
    .garis { border: none; border-top: 1px dashed #cbd5e1; margin: 12px 0; }

    /* ── Info Pesanan ───────────────────────────── */
    .info { font-size: .8rem; color: #334155; }
    .info table { width: 100%; }
    .info td { padding: 2px 0; }
    .info td:last-child { text-align: right; }

    /* ── Item ───────────────────────────────────── */
    .item-list { font-size: .82rem; width: 100%; }
    .item-list tr td { padding: 4px 0; vertical-align: top; }
    .item-list .nama { width: 55%; }
    .item-list .qty  { width: 15%; text-align: center; }
    .item-list .hrg  { width: 30%; text-align: right; }
    .item-list thead td { color: #64748b; font-size: .75rem; padding-bottom: 6px; }

    /* ── Ringkasan ──────────────────────────────── */
    .ringkasan { font-size: .82rem; }
    .ringkasan table { width: 100%; }
    .ringkasan td { padding: 3px 0; }
    .ringkasan td:last-child { text-align: right; }
    .ringkasan .total-row td {
      font-weight: 700; font-size: .95rem;
      border-top: 1px solid #0f172a;
      padding-top: 6px; margin-top: 4px;
    }

    /* ── Footer ─────────────────────────────────── */
    .footer { text-align: center; font-size: .78rem; color: #64748b; margin-top: 4px; }
    .footer .thanks { font-size: .9rem; font-weight: 700; color: #0f172a; }

    /* ── Status badge ───────────────────────────── */
    .status-badge {
      display: inline-block; font-size: .72rem; padding: 2px 8px;
      border-radius: 999px; font-weight: 700;
    }
    .badge-selesai { background:#dcfce7; color:#16a34a; }
    .badge-baru    { background:#fef9c3; color:#ca8a04; }
    .badge-diproses{ background:#dbeafe; color:#1d4ed8; }

    /* ── Print ──────────────────────────────────── */
    @media print {
      body { background: #fff; padding: 0; }
      .aksi { display: none; }
      .struk {
        box-shadow: none; border-radius: 0;
        max-width: 100%; width: 100%;
        padding: 8px;
      }
    }
  </style>
</head>
<body>

  <!-- Tombol aksi (tidak ikut tercetak) -->
  <div class="aksi">
    <button class="btn btn-cetak" onclick="window.print()">🖨️ Cetak Struk</button>
    <a class="btn btn-tutup" href="kasir.php">✕ Tutup</a>
  </div>

  <!-- Kertas struk -->
  <div class="struk">

    <!-- Header -->
    <div class="header">
      <div class="nama-cafe">☕ Menu Cafe</div>
      <div class="sub">Terima kasih telah berkunjung</div>
    </div>

    <hr class="garis">

    <!-- Info pesanan -->
    <div class="info">
      <table>
        <tr><td>No. Struk</td><td><strong>#<?= $id ?></strong></td></tr>
        <tr><td>Meja</td><td><?= (int) $p["meja"] ?></td></tr>
        <?php if (!empty($p["nama"])) : ?>
          <tr><td>Nama</td><td><?= e($p["nama"]) ?></td></tr>
        <?php endif; ?>
        <tr><td>Waktu</td><td><?= $waktu ?></td></tr>
        <tr><td>Status</td>
            <td>
              <span class="status-badge badge-<?= $p['status'] ?>">
                <?= ucfirst($p["status"]) ?>
              </span>
            </td>
        </tr>
      </table>
    </div>

    <hr class="garis">

    <!-- Daftar item -->
    <table class="item-list">
      <thead>
        <tr>
          <td class="nama">Item</td>
          <td class="qty">Qty</td>
          <td class="hrg">Harga</td>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $item) :
              $subtotal_item = $item["jumlah"] * $item["harga"]; ?>
          <tr>
            <td class="nama"><?= e($item["nama"]) ?></td>
            <td class="qty"><?= (int) $item["jumlah"] ?></td>
            <td class="hrg"><?= rupiah($subtotal_item) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <hr class="garis">

    <!-- Ringkasan harga -->
    <div class="ringkasan">
      <table>
        <tr>
          <td>Subtotal</td>
          <td><?= rupiah($subtotal) ?></td>
        </tr>
        <?php if ($pajak > 0) : ?>
          <tr>
            <td>Pajak (10%)</td>
            <td><?= rupiah($pajak) ?></td>
          </tr>
        <?php endif; ?>
        <tr class="total-row">
          <td>TOTAL</td>
          <td><?= rupiah($total) ?></td>
        </tr>
        <tr>
          <td style="padding-top:6px">Pembayaran</td>
          <td style="padding-top:6px">
            <strong><?= e($p["pembayaran"] ?? "Tunai") ?></strong>
          </td>
        </tr>
      </table>
    </div>

    <hr class="garis">

    <!-- Footer -->
    <div class="footer">
      <div class="thanks">Terima Kasih! 🙏</div>
      <div style="margin-top:4px">Semoga hari Anda menyenangkan</div>
      <div style="margin-top:8px; font-size:.72rem; color:#94a3b8">
        Dicetak: <?= date("d/m/Y H:i") ?>
      </div>
    </div>

  </div><!-- /.struk -->

</body>
</html>
>>>>>>> 20d6956f6027e0854a7531c6ac73c928ec789dc7
