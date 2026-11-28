<?php
require "koneksi.php";
require "fungsi.php";

$meja = isset($_GET['meja']) ? (int) $_GET['meja'] : 0;
if ($meja < 1) {
    header("Location: pilih_meja.php");
    exit;
}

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
  <title>Menu Cafe - Meja <?= $meja ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; color: #0f172a; padding-bottom: 80px; }
    
    header { background-color: white; padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 100; }
    header h1 { font-size: 20px; font-weight: 800; display: flex; align-items: center; gap: 8px; }
    .meja-badge { background: #0f172a; color: white; padding: 6px 12px; border-radius: 20px; font-size: 13px; font-weight: 700; }

    .container { max-width: 1200px; margin: 24px auto; padding: 0 16px; display: grid; grid-template-columns: 1fr 350px; gap: 24px; align-items: start; }
    @media (max-width: 900px) { .container { grid-template-columns: 1fr; } }

    .banner { background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: white; padding: 24px; border-radius: 16px; margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
    .banner h2 { font-size: 22px; font-weight: 700; margin-bottom: 4px; }
    .banner p { color: #94a3b8; font-size: 14px; }

    .tab-kategori { display: flex; gap: 10px; margin-bottom: 24px; border-bottom: 2px solid #e2e8f0; padding-bottom: 10px; }
    .tab-kategori button { background: transparent; border: none; padding: 8px 16px; font-size: 15px; font-weight: 700; color: #64748b; cursor: pointer; border-radius: 8px; transition: all 0.2s; font-family: inherit; }
    .tab-kategori button:hover { background: #f1f5f9; }
    .tab-kategori button.aktif { background: #0f172a; color: white; }

    .filter-box { display: flex; gap: 12px; margin-bottom: 20px; }
    .filter-box input { flex: 1; padding: 12px 16px; border: 2px solid #e2e8f0; border-radius: 12px; font-family: inherit; font-size: 14px; outline: none; }
    .filter-box input:focus { border-color: #3b82f6; }
    .filter-box select { padding: 12px 16px; border: 2px solid #e2e8f0; border-radius: 12px; font-family: inherit; font-size: 14px; outline: none; background: white; }

    .kategori-section { display: none; }
    .kategori-section.aktif { display: block; animation: fadeIn 0.3s ease; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    
    .menu-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 12px; }
    
    .menu-card { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 6px rgba(0,0,0,0.05); transition: transform 0.2s; display: flex; flex-direction: column; border: 1px solid #f1f5f9; }
    .menu-card:hover { transform: translateY(-3px); }
    
    .menu-img { width: 100%; height: 110px; overflow: hidden; background: #f8fafc; display: flex; align-items: center; justify-content: center; }
    .menu-img img { width: 100%; height: 100%; object-fit: cover; }
    
    .menu-body { padding: 10px; flex: 1; display: flex; flex-direction: column; }
    .menu-body h3 { font-size: 13px; font-weight: 800; margin-bottom: 2px; color: #0f172a; line-height: 1.2; }
    .menu-body p { font-size: 10px; color: #64748b; margin-bottom: 8px; flex: 1; line-height: 1.3; }
    
    .menu-footer { display: flex; justify-content: space-between; align-items: center; border-top: 1px dashed #e2e8f0; padding-top: 8px; margin-top: auto; }
    .harga { font-size: 12px; font-weight: 800; color: #0f172a; white-space: nowrap; }
    
    .btn-tambah { background: #0f172a; color: white; border: none; padding: 5px 8px; border-radius: 6px; font-weight: 700; font-size: 10px; cursor: pointer; white-space: nowrap; transition: background 0.2s; }
    .btn-tambah:hover { background: #2563eb; }

    .keranjang { background: white; border-radius: 16px; padding: 20px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); position: sticky; top: 90px; }
    .keranjang h2 { font-size: 18px; font-weight: 800; margin-bottom: 16px; border-bottom: 2px solid #f1f5f9; padding-bottom: 12px; }
    .item-keranjang { display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 12px; color: #334155; }
    
    .item-controls { display: flex; align-items: center; gap: 8px; }
    .btn-qty { background: #e2e8f0; border: none; width: 24px; height: 24px; border-radius: 6px; cursor: pointer; font-weight: bold; color: #0f172a; }
    .btn-qty:hover { background: #cbd5e1; }
    
    .total-box { border-top: 2px dashed #cbd5e1; padding-top: 16px; margin-top: 16px; }
    .total-box .baris { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px; color: #64748b; }
    .total-box .baris.total { font-size: 18px; font-weight: 800; color: #0f172a; margin-top: 12px; }
    
    .btn-checkout { width: 100%; padding: 14px; background: #22c55e; color: white; border: none; border-radius: 12px; font-weight: 800; font-size: 16px; cursor: pointer; margin-top: 16px; transition: background 0.2s; }
    .btn-checkout:hover { background: #16a34a; }
    
    .btn-batal { width: 100%; padding: 10px; background: transparent; color: #ef4444; border: 2px solid #ef4444; border-radius: 12px; font-weight: 700; font-size: 14px; cursor: pointer; margin-top: 12px; transition: all 0.2s; }
    .btn-batal:hover { background: #fef2f2; }
    
    .keranjang-kosong { text-align: center; padding: 40px 20px; color: #94a3b8; }
    .keranjang-kosong .ikon { font-size: 40px; margin-bottom: 10px; display: block; }
  </style>
</head>
<body>
  <header>
    <h1>☕ Menu Cafe</h1>
    <div class="meja-badge">Meja <?= $meja ?></div>
  </header>

  <div class="container">
    <div>
      <div class="banner">
        <div>
          <h2>Selamat datang! 👋</h2>
          <p>Pilih menu favoritmu, kami antar ke meja <?= $meja ?>.</p>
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
              <article class="menu-card" data-nama="<?= strtolower(e($m['nama'])) ?>" data-harga="<?= $m['harga'] ?>">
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
                    <button class="btn-tambah" 
                            data-id="<?= $m['id'] ?>" 
                            data-nama="<?= e($m['nama']) ?>" 
                            data-harga="<?= $m['harga'] ?>">
                      + Tambah
                    </button>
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
          <label style="font-size:12px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.5px; display:block; margin-bottom:6px;">Tipe Pesanan</label>
          <select id="tipe-order" style="width:100%; padding:10px 12px; border:2px solid #334155; background:#0f172a; color:#f8fafc; border-radius:10px; font-family:inherit; font-size:14px; outline:none; font-weight:600;">
            <option value="Dine In">🍽️ Makan di Tempat</option>
            <option value="Take Away">🛍️ Dibungkus (Take Away)</option>
            <option value="Delivery">🛵 Diantar (Delivery)</option>
          </select>
        </div>
        <div class="baris"><span>Subtotal</span><span id="subtotal">Rp 0</span></div>
        <div class="baris"><span>Pajak (10%)</span><span id="pajak">Rp 0</span></div>
        <div class="baris total"><span>Total</span><span id="total">Rp 0</span></div>
        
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
              <span style="font-weight:600; color:#0f172a;">${item.nama}</span>
              <span style="font-size:12px; color:#64748b;">Rp ${item.harga.toLocaleString('id-ID')}</span>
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
      const total = subtotal + pajak;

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
      const data = { meja: <?= $meja ?>, keranjang: keranjang, tipe_order: tipe_order };
      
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