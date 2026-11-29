<?php
require "koneksi.php";
require "fungsi.php";
require "pengaturan.php";

$meja = isset($_GET['meja']) ? (int) $_GET['meja'] : 0;
// Dibungkus dan Delivery tidak memakai nomor meja
$pilihan_tanpa_meja = ['bungkus' => 'Take Away', 'antar' => 'Delivery'];
$kode = is_string($_GET['tipe'] ?? null) ? $_GET['tipe'] : '';
if ($meja >= 1) {
    $tipe_awal = 'Dine In';
} elseif (isset($pilihan_tanpa_meja[$kode])) {
    $meja = 0;
    $tipe_awal = $pilihan_tanpa_meja[$kode];
} else {
    header("Location: pilih_meja.php");
    exit;
}
$label = $meja ? "Meja $meja" : ($tipe_awal === 'Delivery' ? 'Delivery' : 'Dibungkus');

$menu = mysqli_query($koneksi, "SELECT * FROM menu ORDER BY kategori, id");
$kategori = [];
while ($m = mysqli_fetch_assoc($menu)) {
    $kategori[$m['kategori']][] = $m;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Menu Cafe - <?= $label ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f6efe4; color: #2a1c13; padding-bottom: 80px; }
    
    header { background-color: white; padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 100; }
    header h1 { font-size: 20px; font-weight: 800; display: flex; align-items: center; gap: 8px; }
    .meja-badge { background: #2a1c13; color: white; padding: 6px 12px; border-radius: 20px; font-size: 13px; font-weight: 700; }

    .container { max-width: 1200px; margin: 24px auto; padding: 0 16px; display: grid; grid-template-columns: 1fr 350px; gap: 24px; align-items: start; }
    @media (max-width: 900px) { .container { grid-template-columns: minmax(0, 1fr); } .filter-box input { min-width: 0; } }

    .banner { background: linear-gradient(135deg, #3d2a1d 0%, #2a1c13 100%); color: white; padding: 24px; border-radius: 16px; margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
    .banner h2 { font-size: 22px; font-weight: 700; margin-bottom: 4px; }
    .banner p { color: #9c8676; font-size: 14px; }

    .tab-kategori { display: flex; gap: 10px; margin-bottom: 24px; border-bottom: 2px solid #eadfd0; padding-bottom: 10px; }
    .tab-kategori button { background: transparent; border: none; padding: 8px 16px; font-size: 15px; font-weight: 700; color: #7d685a; cursor: pointer; border-radius: 8px; transition: all 0.2s; font-family: inherit; }
    .tab-kategori button:hover { background: #f6efe4; }
    .tab-kategori button.aktif { background: #2a1c13; color: white; }

    .filter-box { display: flex; gap: 12px; margin-bottom: 20px; }
    .filter-box input { flex: 1; padding: 12px 16px; border: 2px solid #eadfd0; border-radius: 12px; font-family: inherit; font-size: 14px; outline: none; }
    .filter-box input:focus { border-color: #b86f2c; }
    .filter-box select { padding: 12px 16px; border: 2px solid #eadfd0; border-radius: 12px; font-family: inherit; font-size: 14px; outline: none; background: white; }

    .kategori-section { display: none; }
    .kategori-section.aktif { display: block; animation: fadeIn 0.3s ease; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    
    .menu-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 12px; }
    
    .menu-card { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 6px rgba(0,0,0,0.05); transition: transform 0.2s; display: flex; flex-direction: column; border: 1px solid #f6efe4; }
    .menu-card:hover { transform: translateY(-3px); }
    
    .menu-img { width: 100%; height: 110px; overflow: hidden; background: #fbf6ee; display: flex; align-items: center; justify-content: center; }
    .menu-img img { width: 100%; height: 100%; object-fit: cover; }
    
    .menu-body { padding: 10px; flex: 1; display: flex; flex-direction: column; }
    .menu-body h3 { font-size: 13px; font-weight: 800; margin-bottom: 2px; color: #2a1c13; line-height: 1.2; }
    .menu-body p { font-size: 10px; color: #7d685a; margin-bottom: 8px; flex: 1; line-height: 1.3; }
    
    .menu-footer { display: flex; justify-content: space-between; align-items: center; border-top: 1px dashed #eadfd0; padding-top: 8px; margin-top: auto; }
    .harga { font-size: 12px; font-weight: 800; color: #2a1c13; white-space: nowrap; }
    
    .btn-tambah { background: #2a1c13; color: white; border: none; padding: 5px 8px; border-radius: 6px; font-weight: 700; font-size: 10px; cursor: pointer; white-space: nowrap; transition: background 0.2s; }
    .btn-tambah:hover { background: #9a5b22; }

    .keranjang { background: white; border-radius: 16px; padding: 20px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); position: sticky; top: 90px; max-height: calc(100vh - 110px); overflow-y: auto; }
    @media (max-width: 900px) { .keranjang { position: static; max-height: none; } }
    .keranjang h2 { font-size: 18px; font-weight: 800; margin-bottom: 16px; border-bottom: 2px solid #f6efe4; padding-bottom: 12px; }
    .item-keranjang { display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 12px; color: #4f3b2e; }
    
    .item-controls { display: flex; align-items: center; gap: 8px; }
    .btn-qty { background: #eadfd0; border: none; width: 24px; height: 24px; border-radius: 6px; cursor: pointer; font-weight: bold; color: #2a1c13; }
    .btn-qty:hover { background: #dccbb8; }
    
    .total-box { border-top: 2px dashed #dccbb8; padding-top: 16px; margin-top: 16px; }
    .total-box .baris { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px; color: #7d685a; }
    .total-box .baris.total { font-size: 18px; font-weight: 800; color: #2a1c13; margin-top: 12px; }
    
    .btn-checkout { width: 100%; padding: 14px; background: #9a5b22; color: white; border: none; border-radius: 12px; font-weight: 800; font-size: 16px; cursor: pointer; margin-top: 16px; transition: background 0.2s; }
    .btn-checkout:hover { background: #7f4a1b; }
    
    .btn-batal { width: 100%; padding: 10px; background: transparent; color: #ef4444; border: 2px solid #ef4444; border-radius: 12px; font-weight: 700; font-size: 14px; cursor: pointer; margin-top: 12px; transition: all 0.2s; }
    .btn-batal:hover { background: #fef2f2; }
    
    .keranjang-kosong { text-align: center; padding: 40px 20px; color: #9c8676; }
    .keranjang-kosong .ikon { font-size: 40px; margin-bottom: 10px; display: block; }

    .judul-pilihan { margin: 16px 0 6px; font-size: 12px; font-weight: 700; color: #9c8676; text-transform: uppercase; letter-spacing: .5px; }
    .pilihan { display: grid; gap: 8px; }
    .pilihan.tiga { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .pilihan.dua { grid-template-columns: 1fr 1fr; }
    .pilihan button { display: flex; flex-direction: column; align-items: center; gap: 4px; padding: 12px 4px; font-family: inherit; font-size: 12px; font-weight: 700; color: #6b5446; background: white; border: 2px solid #eadfd0; border-radius: 12px; cursor: pointer; }
    .pilihan button span { font-size: 22px; }
    .pilihan button.dipilih { color: white; background: #2a1c13; border-color: #2a1c13; }
    .info-bayar { margin-top: 10px; padding: 12px; font-size: 13px; text-align: center; color: #6b5446; background: #f6efe4; border-radius: 12px; }
    .info-bayar img { display: block; width: 100%; max-width: 230px; margin: 0 auto 10px; border-radius: 8px; }
    [hidden] { display: none !important; }
    #catatan { width: 100%; margin-bottom: 14px; padding: 10px 12px; font-family: inherit; font-size: 14px; border: 2px solid #dccbb8; border-radius: 10px; resize: vertical; }
    .menu-card.habis { opacity: .55; }
    .menu-card.habis img { filter: grayscale(1); }
    .label-habis { padding: 5px 10px; font-size: 10px; font-weight: 800; color: #b91c1c; background: #fee2e2; border-radius: 6px; text-transform: uppercase; }
  </style>
</head>
<body>
  <header>
    <h1>☕ Menu Cafe</h1>
    <a class="meja-badge" href="pilih_meja.php" style="text-decoration:none;"><?= $label ?> · Ganti</a>
  </header>

  <div class="container">
    <div>
      <div class="banner">
        <div>
          <h2>Selamat datang! 👋</h2>
          <p>Pilih menu favoritmu, <?= $meja ? "kami antar ke meja $meja" : ($tipe_awal === 'Delivery' ? 'kami antar ke alamatmu' : 'kami bungkus untuk dibawa pulang') ?>.</p>
        </div>
        <div style="font-size: 40px;">🥤</div>
      </div>

      <div class="tab-kategori">
        <?php $pertama = true; foreach ($kategori as $nama_kat => $daftar_menu) : ?>
          <button class="<?= $pertama ? 'aktif' : '' ?>" onclick="bukaKategori('<?= strtolower($nama_kat) ?>', this)">
            <?= $nama_kat === 'Minuman' ? '🥤' : '🍟' ?> <?= e($nama_kat) ?>
          </button>
        <?php $pertama = false; endforeach; ?>
      </div>

      <div class="filter-box">
        <input type="text" id="cari" placeholder="🔍 Cari menu..." onkeyup="cariMenu()">
        <select id="urutkan" onchange="cariMenu()">
          <option value="biasa">Urutan biasa</option>
          <option value="murah">Harga termurah</option>
          <option value="mahal">Harga termahal</option>
        </select>
      </div>

      <?php $pertama = true; foreach ($kategori as $nama_kat => $daftar_menu) : ?>
        <div class="kategori-section <?= $pertama ? 'aktif' : '' ?>" id="section-<?= strtolower($nama_kat) ?>">
          <div class="menu-grid">
            <?php foreach ($daftar_menu as $m) : ?>
              <article class="menu-card <?= !empty($m['habis']) ? 'habis' : '' ?>" data-nama="<?= strtolower(e($m['nama'])) ?>" data-harga="<?= $m['harga'] ?>">
                <div class="menu-img">
                  <?php if (!empty($m['gambar']) && file_exists($m['gambar'])) : ?>
                    <img src="<?= e($m['gambar']) ?>" alt="<?= e($m['nama']) ?>">
                  <?php else : ?>
                    <span style="font-size: 40px;">☕</span>
                  <?php endif; ?>
                </div>
                <div class="menu-body">
                  <h3><?= e($m['nama']) ?></h3>
                  <p><?= e($m['deskripsi'] ?? '') ?></p>
                  <div class="menu-footer">
                    <span class="harga"><?= rupiah($m['harga']) ?></span>
                    <?php if (!empty($m['habis'])) : ?>
                    <span class="label-habis">Habis</span>
                    <?php else : ?>
                    <button class="btn-tambah" 
                            data-id="<?= $m['id'] ?>" 
                            data-nama="<?= e($m['nama']) ?>" 
                            data-harga="<?= $m['harga'] ?>">
                      + Tambah
                    </button>
                    <?php endif; ?>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </div>
      <?php $pertama = false; endforeach; ?>
    </div>

    <aside class="keranjang">
      <h2>Pesanan Saya</h2>
      <div id="daftar-keranjang">
        <div class="keranjang-kosong" id="kosong">
          <span class="ikon">🛒</span>
          Keranjang masih kosong.<br>Tambahkan menu dulu.
        </div>
      </div>
      
      <div class="total-box" id="total-box" style="display:none;">
        <div style="margin-bottom:14px;">
          <label style="font-size:12px; font-weight:700; color:#9c8676; text-transform:uppercase; letter-spacing:0.5px; display:block; margin-bottom:6px;">Tipe Pesanan</label>
          <div class="pilihan <?= $meja ? 'tiga' : 'dua' ?>" data-target="tipe-order">
            <?php
            $daftar_tipe = ['Dine In' => ['🍽️', 'Makan di Sini'], 'Take Away' => ['🛍️', 'Dibungkus'], 'Delivery' => ['🛵', 'Delivery']];
            if (!$meja) unset($daftar_tipe['Dine In']);
            foreach ($daftar_tipe as $nilai => [$ikon, $teks]) : ?>
              <button type="button" data-nilai="<?= $nilai ?>" class="<?= $nilai === $tipe_awal ? 'dipilih' : '' ?>"><span><?= $ikon ?></span><?= $teks ?></button>
            <?php endforeach; ?>
          </div>
          <input type="hidden" id="tipe-order" value="<?= $tipe_awal ?>">
        </div>
        <label for="nama-penerima" class="judul-pilihan" style="display:block;">Nama Pemesan</label>
        <input type="text" id="nama-penerima" maxlength="50" placeholder="Contoh: Andi" autocomplete="name" style="width:100%; padding:10px 12px; margin-bottom:14px; border:2px solid #dccbb8; border-radius:10px; font-family:inherit; font-size:14px;">
        <div id="info-antar" style="display:none; margin-bottom:14px;">
          <input type="tel" id="no-hp" maxlength="20" placeholder="Nomor HP, contoh: 081234567890" aria-label="Nomor HP" autocomplete="tel" style="width:100%; padding:10px 12px; margin-bottom:8px; border:2px solid #dccbb8; border-radius:10px; font-family:inherit; font-size:14px;">
          <textarea id="alamat" maxlength="255" rows="3" placeholder="Alamat lengkap pengantaran" aria-label="Alamat" style="width:100%; padding:10px 12px; margin-bottom:8px; border:2px solid #dccbb8; border-radius:10px; font-family:inherit; font-size:14px; resize:vertical;"></textarea>
        </div>
        <label for="catatan" class="judul-pilihan" style="display:block;">Catatan Pesanan (opsional)</label>
        <textarea id="catatan" maxlength="200" rows="2" placeholder="Contoh: tidak pedas, es sedikit"></textarea>
        <div class="baris"><span>Subtotal</span><span id="subtotal">Rp 0</span></div>
        <div class="baris"><span>Pajak (10%)</span><span id="pajak">Rp 0</span></div>
        <div class="baris" id="baris-ongkir" hidden><span>Ongkos kirim</span><span><?= rupiah(ONGKIR) ?></span></div>
        <div class="baris total"><span>Total</span><span id="total">Rp 0</span></div>

        <p class="judul-pilihan">Metode Pembayaran</p>
        <div class="pilihan dua" data-target="pembayaran">
          <button type="button" data-nilai="Tunai" class="dipilih"><span>💵</span>Tunai</button>
          <button type="button" data-nilai="QRIS"><span>📱</span>QRIS</button>
        </div>
        <input type="hidden" id="pembayaran" value="Tunai">
        <div class="info-bayar" id="info-tunai"><span class="di-kasir">Bayar di kasir dengan uang tunai.</span><span class="saat-antar" hidden>Bayar tunai saat pesanan diantar.</span></div>
        <div class="info-bayar" id="info-qris" hidden>
          <?php if (file_exists(__DIR__ . "/qris.jpg")) : ?>
            <img src="qris.jpg" alt="Kode QRIS cafe">
            <span class="di-kasir">Bayar sesuai total, lalu tunjukkan bukti pembayaran ke kasir.</span><span class="saat-antar" hidden>Bayar sesuai total, lalu tunjukkan bukti pembayaran saat pesanan diantar.</span>
          <?php else : ?>
            <span class="di-kasir">Bayar dengan QRIS di kasir.</span><span class="saat-antar" hidden>Bayar dengan QRIS saat pesanan diantar.</span>
          <?php endif; ?>
        </div>
        
        <button class="btn-checkout" id="btn-checkout" onclick="checkout()">Checkout Pesanan</button>
        <button class="btn-batal" onclick="kosongkanKeranjang()">Kosongkan Keranjang</button>
      </div>
    </aside>
  </div>

  <script>
    let keranjang = [];

    function bukaKategori(nama, tombol) {
      document.querySelectorAll('.kategori-section').forEach(el => el.classList.remove('aktif'));
      document.querySelectorAll('.tab-kategori button').forEach(el => el.classList.remove('aktif'));
      document.getElementById('section-' + nama).classList.add('aktif');
      tombol.classList.add('aktif');
    }

    function tambahKeKeranjang(id, nama, harga) {
      const item = keranjang.find(i => i.id === id);
      if (item) { item.jumlah++; } else { keranjang.push({ id, nama, harga, jumlah: 1 }); }
      renderKeranjang();
    }

    function renderKeranjang() {
      const wadah = document.getElementById('daftar-keranjang');
      const boxTotal = document.getElementById('total-box');
      
      if (keranjang.length === 0) {
        wadah.innerHTML = `<div class="keranjang-kosong" id="kosong"><span class="ikon">🛒</span>Keranjang masih kosong.<br>Tambahkan menu dulu.</div>`;
        boxTotal.style.display = 'none';
        return;
      }

      wadah.innerHTML = '';
      boxTotal.style.display = 'block';
      let subtotal = 0;

      keranjang.forEach((item, index) => {
        subtotal += item.harga * item.jumlah;
        wadah.innerHTML += `
          <div class="item-keranjang">
            <div style="display:flex; flex-direction:column;">
              <span style="font-weight:600; color:#2a1c13;">${item.nama}</span>
              <span style="font-size:12px; color:#7d685a;">Rp ${item.harga.toLocaleString('id-ID')}</span>
            </div>
            <div class="item-controls">
              <button class="btn-qty" onclick="ubahJumlah(${index}, -1)">-</button>
              <span style="font-weight:700; min-width:20px; text-align:center;">${item.jumlah}</span>
              <button class="btn-qty" onclick="ubahJumlah(${index}, 1)">+</button>
            </div>
          </div>
        `;
      });

      const pajak = subtotal * 0.1;
      const antar = document.getElementById('tipe-order').value === 'Delivery';
      document.getElementById('baris-ongkir').hidden = !antar;
      const total = subtotal + pajak + (antar ? <?= ONGKIR ?> : 0);

      document.getElementById('subtotal').innerText = formatRupiah(subtotal);
      document.getElementById('pajak').innerText = formatRupiah(pajak);
      document.getElementById('total').innerText = formatRupiah(total);
    }

    function ubahJumlah(index, perubahan) {
      keranjang[index].jumlah += perubahan;
      if (keranjang[index].jumlah <= 0) { keranjang.splice(index, 1); }
      renderKeranjang();
    }

    function kosongkanKeranjang() {
      if (confirm("Apakah Anda yakin ingin mengosongkan keranjang?")) {
        keranjang = [];
        renderKeranjang();
      }
    }

    function formatRupiah(angka) { return 'Rp ' + angka.toLocaleString('id-ID'); }

    function cariMenu() {
      const kata = document.getElementById('cari').value.toLowerCase();
      const urutan = document.getElementById('urutkan').value;
      const semuaGrid = document.querySelectorAll('.menu-grid');

      semuaGrid.forEach(grid => {
        let cards = Array.from(grid.querySelectorAll('.menu-card'));
        cards.forEach(card => {
          const nama = card.getAttribute('data-nama');
          card.style.display = nama.includes(kata) ? 'flex' : 'none';
        });
        if (urutan === 'murah') cards.sort((a, b) => a.getAttribute('data-harga') - b.getAttribute('data-harga'));
        else if (urutan === 'mahal') cards.sort((a, b) => b.getAttribute('data-harga') - a.getAttribute('data-harga'));
        cards.forEach(card => grid.appendChild(card));
      });
    }

    function checkout() {
      if (keranjang.length === 0) { alert("Keranjang masih kosong."); return; }
      const tipe_order = document.getElementById('tipe-order').value;
      const nama = document.getElementById('nama-penerima').value.trim();
      const no_hp = document.getElementById('no-hp').value.replace(/[\s-]/g, '');
      const alamat = document.getElementById('alamat').value.trim();
      if (nama === '') { alert("Isi nama pemesan."); document.getElementById('nama-penerima').focus(); return; }
      if (tipe_order === 'Delivery') {
        if (!/^\+?[0-9]{9,15}$/.test(no_hp)) { alert("Isi nomor HP yang benar (9-15 angka)."); return; }
        if (alamat.length < 10) { alert("Isi alamat lengkap (minimal 10 huruf)."); return; }
      }
      const pembayaran = document.getElementById('pembayaran').value;
      const data = { meja: <?= $meja ?>, keranjang: keranjang, tipe_order: tipe_order, pembayaran: pembayaran, nama: nama, no_hp: no_hp, alamat: alamat, catatan: document.getElementById('catatan').value.trim() };
      
      fetch('proses_checkout.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      })
      .then(response => response.json())
      .then(result => {
        if (result.status === 'success') {
          window.location.href = "status_pesanan.php?id=" + result.id_pesanan;
        } else {
          alert("Gagal: " + result.message);
        }
      })
      .catch(error => { alert("Terjadi kesalahan koneksi."); });
    }

    document.addEventListener('DOMContentLoaded', function() {
      const tipe = document.getElementById('tipe-order');
      const infoAntar = document.getElementById('info-antar');
      const aturAntar = () => {
        const antar = tipe.value === 'Delivery';
        infoAntar.style.display = antar ? 'block' : 'none';
        document.querySelectorAll('.di-kasir').forEach(t => t.hidden = antar);
        document.querySelectorAll('.saat-antar').forEach(t => t.hidden = !antar);
        if (keranjang.length) renderKeranjang();
      };
      tipe.addEventListener('change', aturAntar);

      document.querySelectorAll('.pilihan').forEach(grup => {
        const isian = document.getElementById(grup.dataset.target);
        grup.querySelectorAll('button').forEach(tombol => {
          tombol.addEventListener('click', () => {
            grup.querySelectorAll('button').forEach(t => t.classList.toggle('dipilih', t === tombol));
            isian.value = tombol.dataset.nilai;
            aturAntar();
            document.getElementById('info-tunai').hidden = document.getElementById('pembayaran').value !== 'Tunai';
            document.getElementById('info-qris').hidden = document.getElementById('pembayaran').value !== 'QRIS';
          });
        });
      });
      aturAntar();

      const tombolTambah = document.querySelectorAll('.btn-tambah');
      tombolTambah.forEach(tombol => {
        tombol.addEventListener('click', function() {
          tambahKeKeranjang(parseInt(this.getAttribute('data-id')), this.getAttribute('data-nama'), parseInt(this.getAttribute('data-harga')));
        });
      });
    });
  </script>
</body>
</html>