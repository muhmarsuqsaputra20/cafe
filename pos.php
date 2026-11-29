<?php
require "cek_login.php";
require "koneksi.php";
require "fungsi.php";
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION["csrf"])) $_SESSION["csrf"] = bin2hex(random_bytes(32));

// Daftar menu yang dijual
$menu = [];
$hasil = mysqli_query($koneksi, "SELECT * FROM menu ORDER BY kategori, nama");
while ($m = mysqli_fetch_assoc($hasil)) {
    if (isset($m["aktif"]) && !$m["aktif"]) continue;
    $menu[(int) $m["id"]] = $m;
}

$galat = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($_SESSION["csrf"], (string) ($_POST["csrf"] ?? ""))) {
        exit("Sesi tidak valid. Muat ulang halaman.");
    }
    $keranjang = json_decode((string) ($_POST["keranjang"] ?? ""), true);
    $meja = (int) ($_POST["meja"] ?? 0);
    $tipe = ($_POST["tipe_order"] ?? "") === "Dine In" ? "Dine In" : "Take Away";
    $pembayaran = ($_POST["pembayaran"] ?? "") === "QRIS" ? "QRIS" : "Tunai";
    $nama = mb_substr(trim((string) ($_POST["nama"] ?? "")), 0, 50);

    $items = [];
    $catatan = [];
    $subtotal = 0;
    foreach (is_array($keranjang) ? $keranjang : [] as $k) {
        $id = (int) ($k["id"] ?? 0);
        $jumlah = (int) ($k["jumlah"] ?? 0);
        if (!empty($menu[$id]["habis"])) {
            $galat = $menu[$id]["nama"] . " sedang habis.";
            break;
        }
        if (!isset($menu[$id]) || $jumlah < 1 || $jumlah > 100) {
            $galat = "Ada menu atau jumlah yang tidak valid.";
            break;
        }
        $harga = (int) $menu[$id]["harga"];  // harga dari database
        $items[] = [$id, $jumlah, $harga];
        $subtotal += $harga * $jumlah;
        $ket = trim((string) ($k["catatan"] ?? ""));
        if ($ket !== "") $catatan[] = $menu[$id]["nama"] . ": " . $ket;
    }
    if (!$galat && !$items) $galat = "Keranjang masih kosong.";
    if (!$galat && ($meja < 0 || $meja > 10)) $galat = "Nomor meja tidak valid.";
    if (!$galat && $tipe === "Dine In" && $meja === 0) $galat = "Pilih nomor meja untuk makan di tempat.";

    if (!$galat) {
        $pajak = (int) round($subtotal * 0.1);
        $total = $subtotal + $pajak;
        $teks = mb_substr(implode("; ", $catatan), 0, 200);

        mysqli_begin_transaction($koneksi);
        try {
            $p = mysqli_prepare($koneksi, "INSERT INTO pesanan (meja, total, pajak, status, dibuat, pembayaran, tipe_order, nama, catatan) VALUES (?, ?, ?, 'baru', NOW(), ?, ?, ?, ?)");
            mysqli_stmt_bind_param($p, "iiissss", $meja, $total, $pajak, $pembayaran, $tipe, $nama, $teks);
            mysqli_stmt_execute($p);
            $nomor = mysqli_insert_id($koneksi);

            $d = mysqli_prepare($koneksi, "INSERT INTO detail_pesanan (pesanan_id, menu_id, jumlah, harga) VALUES (?, ?, ?, ?)");
            foreach ($items as [$id, $jumlah, $harga]) {
                mysqli_stmt_bind_param($d, "iiii", $nomor, $id, $jumlah, $harga);
                mysqli_stmt_execute($d);
            }
            mysqli_commit($koneksi);
            header("Location: pos.php?sukses=" . $nomor);
            exit;
        } catch (Throwable $x) {
            mysqli_rollback($koneksi);
            $galat = "Pesanan gagal disimpan.";
        }
    }
}

$kategori = array_unique(array_column($menu, "kategori"));
$sukses = $galat ? 0 : (int) ($_GET["sukses"] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Order Kasir</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    [hidden] { display: none !important; }
    body { display: flex; min-height: 100vh; font-family: 'Plus Jakarta Sans', sans-serif; background: #1c1410; color: #fbf3ea; }
    button, input, select { font: inherit; }
    button { cursor: pointer; }
    button:disabled { opacity: .4; cursor: not-allowed; }
    aside.sisi { flex: 0 0 220px; padding: 20px; background: #2a1f19; border-right: 1px solid #4a382d; }
    .merek { margin-bottom: 24px; font-size: 20px; font-weight: 800; color: #e8ac6a; }
    .sisi a { display: block; margin-bottom: 4px; padding: 12px 14px; border-radius: 12px; font-size: 14px; font-weight: 600; color: #bfa996; text-decoration: none; }
    .sisi a:hover { background: #4a382d; color: #fff; }
    .sisi a.aktif { background: #d9944a; color: #fff; }
    .sisi a.keluar { color: #f87171; }
    main { flex: 1; min-width: 0; display: grid; grid-template-columns: minmax(0, 1fr) 350px; gap: 18px; align-items: start; padding: 20px; }
    .notif { grid-column: 1 / -1; padding: 13px 16px; border: 1px solid #10b981; border-radius: 12px; background: rgba(16,185,129,.15); font-size: 14px; font-weight: 600; }
    .notif a { margin-left: 12px; color: #f0c490; }
    .notif.salah { border-color: #ef4444; background: rgba(239,68,68,.15); }
    .kartu { padding: 18px; background: #2a1f19; border: 1px solid #4a382d; border-radius: 18px; }
    .kepala { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 14px; }
    h1, h2 { font-size: 20px; }
    .mode button { padding: 8px 14px; font-size: 13px; font-weight: 700; color: #bfa996; background: #1c1410; border: 0; border-radius: 10px; }
    .mode button.aktif { background: #d9944a; color: #fff; }
    input, select { width: 100%; padding: 11px 13px; font-size: 14px; color: #fbf3ea; background: #1c1410; border: 2px solid #4a382d; border-radius: 12px; outline: none; }
    input:focus, select:focus { border-color: #d9944a; }
    .saring { display: grid; grid-template-columns: 1fr 1.4fr; gap: 10px; margin-bottom: 14px; }
    .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 10px; }
    .menu { display: flex; align-items: center; gap: 10px; padding: 10px; text-align: left; color: #fbf3ea; background: #1c1410; border: 2px solid #4a382d; border-radius: 14px; }
    .menu:hover, .menu.dipilih { border-color: #d9944a; }
    .gambar { display: grid; place-items: center; flex: 0 0 58px; height: 58px; overflow: hidden; font-size: 28px; background: #2a1f19; border-radius: 10px; }
    .gambar img { width: 100%; height: 100%; object-fit: cover; }
    .menu span.teks { display: flex; flex-direction: column; min-width: 0; }
    .menu strong { font-size: 13px; line-height: 1.3; }
    .menu small { font-size: 11px; color: #bfa996; }
    .menu b { font-size: 13px; color: #34d399; }
    .grid.besar { grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); }
    .grid.besar .menu { flex-direction: column; align-items: stretch; }
    .grid.besar .gambar { flex: none; height: 110px; font-size: 48px; }
    .keranjang { position: sticky; top: 20px; max-height: calc(100vh - 40px); overflow-y: auto; }
    label { display: block; margin-bottom: 10px; font-size: 12px; font-weight: 700; color: #bfa996; }
    label input, label select { display: block; margin-top: 5px; }
    .dua { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .item { padding: 10px 0; border-top: 1px solid #4a382d; }
    .item .atas { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 8px; font-size: 13px; }
    .item .atas span:first-child { flex: 1; font-weight: 700; }
    .jumlah { display: flex; align-items: center; gap: 8px; }
    .jumlah button { width: 28px; height: 28px; color: #fff; background: #4a382d; border: 0; border-radius: 50%; font-weight: 800; }
    .item input { padding: 8px 10px; font-size: 12px; }
    #hampa { padding: 24px 0; text-align: center; font-size: 13px; color: #bfa996; border-top: 1px solid #4a382d; }
    .hitung { margin: 8px 0 12px; padding-top: 10px; border-top: 2px dashed #7a6252; }
    .hitung div { display: flex; justify-content: space-between; padding: 3px 0; font-size: 13px; color: #bfa996; }
    .hitung .total { font-size: 19px; font-weight: 800; color: #fff; }
    .simpan { width: 100%; padding: 14px; font-weight: 800; color: #fff; background: #10b981; border: 0; border-radius: 12px; }
    .kosongkan { width: 100%; margin-top: 8px; padding: 10px; font-size: 13px; font-weight: 700; color: #f87171; background: none; border: 1px solid #f87171; border-radius: 12px; }
    @media (max-width: 1100px) { main { grid-template-columns: 1fr; } .keranjang { position: static; max-height: none; } }
    @media (max-width: 760px) {
      body { display: block; }
      aside.sisi { display: flex; gap: 4px; overflow-x: auto; padding: 8px; }
      .merek { display: none; }
      .sisi a { margin: 0; white-space: nowrap; }
      main { padding: 12px; }
      .saring { grid-template-columns: 1fr; }
    }
    .sisi a.aktif, .mode button.aktif { color: #1c1410; }
  </style>
</head>
<body>
  <aside class="sisi">
    <div class="merek">☕ POS CAFE</div>
    <a href="kasir.php">🏠 Pesanan Masuk</a>
    <a class="aktif" href="pos.php">🛒 Order Kasir</a>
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
    <?php if ($sukses) : ?>
      <div class="notif">✅ Pesanan #<?= $sukses ?> tersimpan.
        <a href="struk.php?id=<?= $sukses ?>" target="_blank">🖨 Cetak struk</a>
        <a href="kasir.php">Lihat pesanan masuk</a>
      </div>
    <?php endif; ?>
    <?php if ($galat) : ?><div class="notif salah"><?= e($galat) ?></div><?php endif; ?>

    <section class="kartu">
      <div class="kepala">
        <h1>Data Menu</h1>
        <div class="mode">
          <button type="button" data-mode="grid" class="aktif">▦ Grid</button>
          <button type="button" data-mode="besar">🖼 Card</button>
        </div>
      </div>
      <div class="saring">
        <select id="kategori" aria-label="Kategori">
          <option value="">Semua Kategori</option>
          <?php foreach ($kategori as $k) : ?><option><?= e($k) ?></option><?php endforeach; ?>
        </select>
        <input type="search" id="cari" placeholder="🔍 Cari menu" aria-label="Cari menu">
      </div>
      <div class="grid" id="grid">
        <?php foreach ($menu as $id => $m) : ?>
          <button type="button" class="menu" <?= !empty($m["habis"]) ? "disabled" : "" ?> data-id="<?= $id ?>" data-nama="<?= e($m["nama"]) ?>" data-harga="<?= (int) $m["harga"] ?>" data-kategori="<?= e($m["kategori"]) ?>">
            <span class="gambar">
              <?php if (!empty($m["gambar"]) && file_exists($m["gambar"])) : ?>
                <img src="<?= e($m["gambar"]) ?>" alt="" loading="lazy">
              <?php else : ?><?= $m["kategori"] === "Minuman" ? "🥤" : "🍽️" ?><?php endif; ?>
            </span>
            <span class="teks"><strong><?= e($m["nama"]) ?></strong><small><?= e($m["kategori"]) ?></small><b><?= !empty($m["habis"]) ? "HABIS" : rupiah($m["harga"]) ?></b></span>
          </button>
        <?php endforeach; ?>
      </div>
      <p id="tidak-ada" hidden>Menu tidak ditemukan.</p>
    </section>

    <form method="post" class="kartu keranjang" id="form">
      <div class="kepala"><h2>🛒 Keranjang</h2></div>
      <input type="hidden" name="csrf" value="<?= e($_SESSION["csrf"]) ?>">
      <input type="hidden" name="keranjang" id="data">
      <label>Atas nama<input type="text" name="nama" maxlength="50" placeholder="Nama pelanggan"></label>
      <div class="dua">
        <label>Meja
          <select name="meja" id="meja">
            <option value="0">Tanpa meja</option>
            <?php for ($i = 1; $i <= 10; $i++) : ?><option value="<?= $i ?>">Meja <?= $i ?></option><?php endfor; ?>
          </select>
        </label>
        <label>Tipe
          <select name="tipe_order" id="tipe">
            <option value="Take Away">Take Away</option>
            <option value="Dine In">Dine In</option>
          </select>
        </label>
      </div>
      <div id="hampa">Klik menu untuk menambahkannya.</div>
      <div id="daftar"></div>
      <div class="hitung">
        <div><span>Subtotal</span><span id="subtotal">Rp 0</span></div>
        <div><span>Pajak (10%)</span><span id="pajak">Rp 0</span></div>
        <div class="total"><span>Total</span><span id="total">Rp 0</span></div>
      </div>
      <label>Pembayaran
        <select name="pembayaran" id="bayar"><option>Tunai</option><option>QRIS</option></select>
      </label>
      <div id="tunai">
        <label>Uang diterima (Rp)<input type="number" id="uang" min="0" placeholder="Opsional, untuk hitung kembalian"></label>
        <div class="hitung"><div><span id="label-kembali">Kembalian</span><span id="kembali">Rp 0</span></div></div>
      </div>
      <button type="submit" class="simpan" id="simpan" disabled>Simpan Pesanan</button>
      <button type="button" class="kosongkan" id="kosongkan">Kosongkan</button>
    </form>
  </main>

  <script>
    const $ = (id) => document.getElementById(id);
    const kartu = Array.from(document.querySelectorAll('.menu'));
    const keranjang = new Map();
    let total = 0;
    const rupiah = (n) => 'Rp ' + n.toLocaleString('id-ID');

    function buat(tag, teks, kelas) {
      const el = document.createElement(tag);
      el.textContent = teks;
      if (kelas) el.className = kelas;
      return el;
    }

    function ubah(id, selisih) {
      const item = keranjang.get(id);
      item.jumlah = Math.min(100, item.jumlah + selisih);
      if (item.jumlah < 1) keranjang.delete(id);
      gambar();
    }

    function gambar() {
      const daftar = $('daftar');
      daftar.innerHTML = '';
      let subtotal = 0;
      keranjang.forEach((item, id) => {
        subtotal += item.harga * item.jumlah;
        const atas = buat('div', '', 'atas');
        const kontrol = buat('span', '', 'jumlah');
        [['−', -1], ['+', 1]].forEach(([teks, n], i) => {
          const t = buat('button', teks);
          t.type = 'button';
          t.setAttribute('aria-label', (n < 0 ? 'Kurangi ' : 'Tambah ') + item.nama);
          t.addEventListener('click', () => ubah(id, n));
          kontrol.appendChild(t);
          if (i === 0) kontrol.appendChild(buat('b', item.jumlah));
        });
        atas.append(buat('span', item.nama), buat('span', rupiah(item.harga * item.jumlah)), kontrol);
        const ket = document.createElement('input');
        ket.placeholder = 'Keterangan pesanan';
        ket.maxLength = 60;
        ket.value = item.catatan;
        ket.addEventListener('input', () => (item.catatan = ket.value));
        const baris = buat('div', '', 'item');
        baris.append(atas, ket);
        daftar.appendChild(baris);
      });
      const pajak = Math.round(subtotal * 0.1);
      total = subtotal + pajak;
      $('subtotal').textContent = rupiah(subtotal);
      $('pajak').textContent = rupiah(pajak);
      $('total').textContent = rupiah(total);
      $('hampa').hidden = keranjang.size > 0;
      $('simpan').disabled = keranjang.size === 0;
      kartu.forEach((k) => k.classList.toggle('dipilih', keranjang.has(k.dataset.id)));
      kembalian();
    }

    function kembalian() {
      const uang = Number($('uang').value);
      const selisih = $('uang').value === '' ? 0 : uang - total;
      $('label-kembali').textContent = selisih < 0 ? 'Uang kurang' : 'Kembalian';
      $('kembali').textContent = rupiah(Math.abs(selisih));
      $('tunai').hidden = $('bayar').value !== 'Tunai';
    }

    function saring() {
      const kata = $('cari').value.trim().toLowerCase();
      const kat = $('kategori').value;
      let tampil = 0;
      kartu.forEach((k) => {
        k.hidden = !(k.dataset.nama.toLowerCase().includes(kata) && (kat === '' || k.dataset.kategori === kat));
        if (!k.hidden) tampil++;
      });
      $('tidak-ada').hidden = tampil > 0;
    }

    function pakaiMode(mode) {
      $('grid').classList.toggle('besar', mode === 'besar');
      document.querySelectorAll('[data-mode]').forEach((t) => t.classList.toggle('aktif', t.dataset.mode === mode));
      try { localStorage.setItem('mode-menu', mode); } catch (e) {}
    }

    kartu.forEach((k) => k.addEventListener('click', () => {
      const id = k.dataset.id;
      if (keranjang.has(id)) return ubah(id, 1);
      keranjang.set(id, { nama: k.dataset.nama, harga: Number(k.dataset.harga), jumlah: 1, catatan: '' });
      gambar();
    }));
    document.querySelectorAll('[data-mode]').forEach((t) => t.addEventListener('click', () => pakaiMode(t.dataset.mode)));
    $('cari').addEventListener('input', saring);
    $('cari').addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
    $('kategori').addEventListener('change', saring);
    $('uang').addEventListener('input', kembalian);
    $('bayar').addEventListener('change', kembalian);
    $('meja').addEventListener('change', () => ($('tipe').value = $('meja').value === '0' ? 'Take Away' : 'Dine In'));
    $('kosongkan').addEventListener('click', () => {
      if (keranjang.size && confirm('Kosongkan keranjang?')) { keranjang.clear(); gambar(); }
    });

    // Enter pada isian tidak boleh langsung menyimpan pesanan
    $('form').addEventListener('keydown', (e) => { if (e.key === 'Enter' && e.target.tagName === 'INPUT') e.preventDefault(); });
    $('form').addEventListener('submit', (e) => {
      if ($('tipe').value === 'Dine In' && $('meja').value === '0') { e.preventDefault(); alert('Pilih nomor meja.'); return; }
      if (!confirm('Simpan pesanan dengan total ' + rupiah(total) + '?')) { e.preventDefault(); return; }
      $('data').value = JSON.stringify(Array.from(keranjang, ([id, i]) => ({ id: Number(id), jumlah: i.jumlah, catatan: i.catatan })));
      $('simpan').disabled = true;
    });

    let modeAwal = 'grid';
    try { modeAwal = localStorage.getItem('mode-menu') || 'grid'; } catch (e) {}
    pakaiMode(modeAwal);
    gambar();
  </script>
 <script src="tampilan.js?v=<?= filemtime(__DIR__ . '/tampilan.js') ?>"></script>
</body>
</html>