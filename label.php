<?php
require "cetak_data.php";
$pelanggan = trim((string) ($p["nama"] ?? "")) ?: "-";
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Stiker #<?= $id ?></title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    :root { --l: 50mm; --t: 30mm; --s: 1; }
    body { font-family: Arial, sans-serif; background: #1c1410; color: #000; }
    .alat { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; padding: 14px; }
    .alat button, .alat select, .alat a { padding: 11px 16px; font: 700 14px sans-serif; text-decoration: none; color: #fbf3ea; background: #4a382d; border: 0; border-radius: 10px; cursor: pointer; }
    .alat .utama { color: #1c1410; background: #d9944a; }
    .ket { margin-bottom: 14px; padding: 0 16px; text-align: center; font-size: 13px; color: #bfa996; }
    #stiker { display: flex; flex-direction: column; justify-content: space-between; gap: calc(3px * var(--s)); width: var(--l); min-height: var(--t); margin: 0 auto 20px; padding: 1.8mm 2.5mm; background: #fff; overflow-wrap: anywhere; }
    .atas, .bawah { display: flex; justify-content: space-between; gap: 6px; font-size: calc(8px * var(--s)); font-weight: bold; }
    .pelanggan { font-size: calc(14px * var(--s)); font-weight: bold; line-height: 1.1; }
    ul { list-style: none; padding: calc(2px * var(--s)) 0; border-top: 1px dashed #000; border-bottom: 1px dashed #000; }
    li { display: flex; gap: 5px; font-size: calc(11px * var(--s)); font-weight: bold; line-height: 1.25; }
    li b { white-space: nowrap; }
    .catatan { font-size: calc(8px * var(--s)); line-height: 1.2; }
    @media print {
      body { background: #fff; }
      .alat, .ket { display: none; }
      #stiker { margin: 0; }
    }
  </style>
</head>
<body>
  <div class="alat">
    <button type="button" class="utama" id="cetak">🏷️ Cetak Stiker</button>
    <select id="ukuran" aria-label="Ukuran stiker">
      <option value="50x30">Stiker 50 × 30 mm</option>
      <option value="40x30">Stiker 40 × 30 mm</option>
      <option value="50x50">Stiker 50 × 50 mm</option>
    </select>
    <a href="struk.php?id=<?= $id ?>">🧾 Struk</a>
    <a href="kasir.php">← Kasir</a>
  </div>
  <p class="ket" id="ket">1 stiker untuk pesanan #<?= $id ?></p>

  <div id="stiker">
    <div class="atas"><span><?= e($nama_cafe) ?></span><span>#<?= $id ?></span></div>
    <div class="pelanggan"><?= e($pelanggan) ?></div>
    <ul>
      <?php foreach ($detail as $d) : ?>
        <li><b><?= (int) $d["jumlah"] ?> ×</b><span><?= e($d["nama"]) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <?php if (!empty($p["catatan"])) : ?><div class="catatan">Catatan: <?= e($p["catatan"]) ?></div><?php endif; ?>
    <div class="bawah"><span><?= e($tempat) ?></span><span><?= $waktu ?></span></div>
  </div>

  <script>
    const ukuran = document.getElementById('ukuran');
    const stiker = document.getElementById('stiker');
    const ket = document.getElementById('ket');
    const halaman = document.head.appendChild(document.createElement('style'));
    const keteranganAwal = ket.textContent;
    try { ukuran.value = localStorage.getItem('ukuranStiker') || '50x30'; } catch (e) {}
    if (!ukuran.value) ukuran.value = '50x30';

    // Tulisan dikecilkan agar muat. Jika pesanan terlalu banyak, stiker dibuat lebih panjang.
    function atur() {
      const akar = document.documentElement.style;
      const [l, t] = ukuran.value.split('x').map(Number);
      akar.setProperty('--l', l + 'mm');
      akar.setProperty('--t', t + 'mm');
      const batas = t * 96 / 25.4 + 1;
      let skala = 1;
      akar.setProperty('--s', skala);
      while (stiker.offsetHeight > batas && skala > 0.75) {
        skala = Math.round((skala - 0.05) * 100) / 100;
        akar.setProperty('--s', skala);
      }
      const panjang = stiker.offsetHeight > batas;
      const tinggi = panjang ? Math.ceil(stiker.offsetHeight * 25.4 / 96) + 1 : t;
      halaman.textContent = `@page { size: ${l}mm ${tinggi}mm; margin: 0; }`;
      ket.textContent = panjang ? `Pesanan ini panjang: stiker perlu sekitar ${tinggi} mm. Pilih ukuran lebih besar atau pakai kertas stiker gulung.` : keteranganAwal;
    }
    ukuran.addEventListener('change', () => { try { localStorage.setItem('ukuranStiker', ukuran.value); } catch (e) {} atur(); });
    document.getElementById('cetak').addEventListener('click', () => { atur(); window.print(); });
    window.addEventListener('beforeprint', atur);
    atur();
  </script>
</body>
</html>