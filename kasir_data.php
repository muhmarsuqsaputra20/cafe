<<<<<<< HEAD
<?php
// Fragment HTML untuk #konten-utama — dipanggil via AJAX dari kasir.php
require "cek_login.php";
require "koneksi.php";
require "fungsi.php";

$data   = mysqli_query($koneksi, "SELECT * FROM pesanan WHERE status != 'selesai' ORDER BY id");
$pesanan = mysqli_fetch_all($data, MYSQLI_ASSOC);
$hari   = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(*) AS jumlah, COALESCE(SUM(total),0) AS omzet
     FROM pesanan WHERE status = 'selesai' AND DATE(dibuat) = CURDATE()"));
$baru   = count(array_filter($pesanan, fn($p) => $p["status"] === "baru"));

$detail = mysqli_prepare($koneksi,
    "SELECT m.nama, d.jumlah, d.harga
     FROM detail_pesanan d JOIN menu m ON m.id = d.menu_id
     WHERE d.pesanan_id = ?");
?>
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
      <a style="display:block;width:100%;margin-top:8px;padding:7px 0;border:1.5px solid #cbd5e1;border-radius:7px;background:#fff;color:#475569;font-size:.82rem;font-weight:600;text-align:center;text-decoration:none;"
         href="struk.php?id=<?= (int) $p["id"] ?>"
         target="_blank">🖨️ Cetak Struk</a>
    </article>
  <?php endforeach; ?>
</div>
=======
<?php
// Fragment HTML untuk #konten-utama — dipanggil via AJAX dari kasir.php
require "cek_login.php";
require "koneksi.php";
require "fungsi.php";

$data   = mysqli_query($koneksi, "SELECT * FROM pesanan WHERE status != 'selesai' ORDER BY id");
$pesanan = mysqli_fetch_all($data, MYSQLI_ASSOC);
$hari   = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(*) AS jumlah, COALESCE(SUM(total),0) AS omzet
     FROM pesanan WHERE status = 'selesai' AND DATE(dibuat) = CURDATE()"));
$baru   = count(array_filter($pesanan, fn($p) => $p["status"] === "baru"));

$detail = mysqli_prepare($koneksi,
    "SELECT m.nama, d.jumlah, d.harga
     FROM detail_pesanan d JOIN menu m ON m.id = d.menu_id
     WHERE d.pesanan_id = ?");
?>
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
      <a style="display:block;width:100%;margin-top:8px;padding:7px 0;border:1.5px solid #cbd5e1;border-radius:7px;background:#fff;color:#475569;font-size:.82rem;font-weight:600;text-align:center;text-decoration:none;"
         href="struk.php?id=<?= (int) $p["id"] ?>"
         target="_blank">🖨️ Cetak Struk</a>
    </article>
  <?php endforeach; ?>
</div>
>>>>>>> 20d6956f6027e0854a7531c6ac73c928ec789dc7
