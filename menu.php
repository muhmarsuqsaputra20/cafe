<?php
session_start();
require "koneksi.php";
require "fungsi.php";

$meja = (int) ($_GET["meja"] ?? 0);
if ($meja < 1 || $meja > 10) {
    exit("Nomor meja tidak valid. Silakan scan QR di meja Anda.");
}

$data = mysqli_query($koneksi, "SELECT * FROM menu WHERE aktif = 1 ORDER BY kategori DESC, nama");
$menu = mysqli_fetch_all($data, MYSQLI_ASSOC);

$jumlahKategori = [];
foreach ($menu as $m) {
    $jumlahKategori[$m["kategori"]] = ($jumlahKategori[$m["kategori"]] ?? 0) + 1;
}

// Menu yang paling banyak dipesan
$laris = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT menu_id FROM detail_pesanan GROUP BY menu_id ORDER BY SUM(jumlah) DESC LIMIT 1"));
$idLaris = (int) ($laris["menu_id"] ?? 0);

$punyaPesanan = ($_SESSION["pesanan"]["meja"] ?? 0) === $meja;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Menu Cafe · Meja <?= $meja ?></title>
  <link rel="stylesheet" href="menu.css">
</head>
<body>
  <form method="post" action="pesan.php" class="tata" id="form" data-meja="<?= $meja ?>" data-pajak="<?= PAJAK_PERSEN ?>">
    <input type="hidden" name="meja" value="<?= $meja ?>">

    <aside class="samping">
      <div class="merek">
        <div class="logo">☕</div>
        <div>
          <strong>Menu Cafe</strong>
          <span>Meja <?= $meja ?></span>
        </div>
      </div>
      <nav>
        <button type="button" class="aktif" data-kategori="semua">
          <i>🏠</i> Semua Menu <b><?= count($menu) ?></b>
        </button>
        <?php foreach ($jumlahKategori as $k => $n) : ?>
          <button type="button" data-kategori="<?= e($k) ?>">
            <i><?= $k === "Minuman" ? "🥤" : "🍽️" ?></i> <?= e($k) ?> <b><?= $n ?></b>
          </button>
        <?php endforeach; ?>
      </nav>
      <?php if ($punyaPesanan) : ?>
        <a class="status-link" href="sukses.php">🧾 Status pesanan saya</a>
      <?php endif; ?>
    </aside>

    <main>
      <div class="banner">
        <div>
          <h1>Selamat datang 👋</h1>
          <p>Pilih menu favoritmu, kami antar ke meja <?= $meja ?>.</p>
        </div>
        <span>☕</span>
      </div>

      <div class="alat">
        <input type="search" id="cari" placeholder="🔍 Cari menu..." aria-label="Cari menu">
        <select id="urut" aria-label="Urutkan">
          <option value="awal">Urutan biasa</option>
          <option value="murah">Harga termurah</option>
          <option value="mahal">Harga termahal</option>
          <option value="nama">Nama A–Z</option>
        </select>
      </div>

      <h2 id="judul">Semua Menu</h2>
      <p id="kosong" hidden>Menu tidak ditemukan.</p>

      <div class="kartu-grid" id="grid">
        <?php foreach ($menu as $no => $m) : $foto = gambar($m["id"]); ?>
          <article class="kartu" data-id="<?= (int) $m["id"] ?>" data-no="<?= $no ?>"
            data-nama="<?= e($m["nama"]) ?>" data-harga="<?= (int) $m["harga"] ?>"
            data-kategori="<?= e($m["kategori"]) ?>" data-deskripsi="<?= e($m["deskripsi"] ?? "") ?>"
            data-gambar="<?= e($foto) ?>">
            <button type="button" class="foto" aria-label="Lihat <?= e($m["nama"]) ?>">
              <?php if ($foto) : ?>
                <img src="<?= e($foto) ?>" alt="" loading="lazy">
              <?php else : ?>
                <span><?= $m["kategori"] === "Minuman" ? "🥤" : "🍽️" ?></span>
              <?php endif; ?>
              <?php if ((int) $m["id"] === $idLaris) : ?><em>🔥 Terlaris</em><?php endif; ?>
            </button>
            <div class="isi">
              <h3><?= e($m["nama"]) ?></h3>
              <p><?= e($m["deskripsi"] ?? "") ?></p>
              <div class="aksi">
                <strong><?= rupiah($m["harga"]) ?></strong>
                <button type="button" class="tambah">+ Tambah</button>
                <div class="stepper" hidden>
                  <button type="button" data-ubah="-1" aria-label="Kurangi">−</button>
                  <input type="number" name="jumlah[<?= (int) $m["id"] ?>]" value="0" min="0" max="20" readonly aria-label="Jumlah">
                  <button type="button" data-ubah="1" aria-label="Tambah">+</button>
                </div>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </main>

    <aside class="keranjang" id="keranjang">
      <div class="kepala">
        <h2>Pesanan Saya</h2>
        <button type="button" id="kosongkan" hidden>Kosongkan</button>
        <button type="button" id="tutup" aria-label="Tutup keranjang">✕</button>
      </div>

      <div id="hampa"><span>🛒</span>Keranjang masih kosong.<br>Tambahkan menu dulu.</div>
      <div id="daftar-pesanan"></div>

      <div id="rincian" hidden>
        <label>Nama pemesan
          <input type="text" name="nama" id="nama" maxlength="50" placeholder="Contoh: Andi">
        </label>
        <label>Catatan
          <textarea name="catatan" id="catatan" maxlength="200" rows="2" placeholder="Contoh: es sedikit, tidak pedas"></textarea>
        </label>
        <fieldset>
          <legend>Bayar di kasir dengan</legend>
          <label><input type="radio" name="pembayaran" value="Tunai" checked> 💵 Tunai</label>
          <label><input type="radio" name="pembayaran" value="QRIS"> 📱 QRIS</label>
        </fieldset>
        <dl>
          <div><dt>Subtotal</dt><dd id="subtotal">Rp 0</dd></div>
          <div><dt>Pajak (<?= PAJAK_PERSEN ?>%)</dt><dd id="pajak">Rp 0</dd></div>
          <div class="total"><dt>Total</dt><dd id="total">Rp 0</dd></div>
        </dl>
      </div>

      <button type="button" id="checkout" disabled>Checkout</button>
    </aside>

    <button type="button" id="batang" hidden>
      <span id="banyak">0 item</span>
      <strong id="total-batang">Rp 0</strong>
      <span>Lihat keranjang ›</span>
    </button>
  </form>

  <dialog id="detail">
    <button type="button" class="x" data-tutup aria-label="Tutup">✕</button>
    <div class="besar"></div>
    <div class="teks">
      <h3></h3>
      <p></p>
      <strong></strong>
      <button type="button" class="utama" id="detail-tambah">+ Tambah ke pesanan</button>
    </div>
  </dialog>

  <dialog id="konfirmasi">
    <div class="teks">
      <h3>Kirim pesanan?</h3>
      <p id="ringkasan"></p>
      <button type="button" class="utama" id="kirim">Ya, pesan sekarang</button>
      <button type="button" class="kedua" data-tutup>Periksa lagi</button>
    </div>
  </dialog>

  <script src="menu.js"></script>
</body>
</html>
