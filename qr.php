<?php
require "cek_login.php";
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>QR Meja</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    [hidden] { display: none !important; }
    body { display: flex; min-height: 100vh; font-family: 'Plus Jakarta Sans', sans-serif; background: #0f172a; color: #f8fafc; }
    .sidebar { flex: 0 0 248px; padding: 20px; background: #1e293b; }
    .sidebar a { display: block; padding: 10px; color: #94a3b8; text-decoration: none; }
    main { flex: 1; min-width: 0; padding: 28px; }
    .atas { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 14px; margin-bottom: 8px; }
    h1 { font-size: 26px; }
    .ket { margin-bottom: 20px; font-size: 14px; color: #94a3b8; }
    .alat { display: flex; flex-wrap: wrap; gap: 10px; }
    select, .cetak { padding: 11px 16px; font: inherit; font-size: 14px; font-weight: 700; border-radius: 12px; }
    select { color: #f8fafc; background: #1e293b; border: 2px solid #334155; }
    .cetak { color: #fff; background: linear-gradient(90deg, #6366f1, #8b5cf6); border: 0; cursor: pointer; }
    .grid { display: grid; grid-template-columns: minmax(0, 360px); justify-content: center; }
    .kartu { padding: 20px; text-align: center; color: #0f172a; background: #fff; border-radius: 20px; box-shadow: 0 14px 30px rgba(0,0,0,.3); }
    .kartu h2 { font-size: 15px; color: #6366f1; }
    .kartu h3 { margin: 2px 0 14px; font-size: 24px; font-weight: 800; }
    .kode { display: flex; justify-content: center; min-height: 240px; }
    .kode img, .kode canvas { max-width: 100%; }
    .kartu p { margin-top: 14px; font-size: 13px; color: #475569; }
    .kartu a { display: inline-block; margin-top: 8px; font-size: 12px; font-weight: 700; color: #6366f1; }
    @media (max-width: 768px) {
      body { display: block; }
      .sidebar { display: flex !important; gap: 4px; overflow-x: auto; padding: 8px; }
      .sidebar a { white-space: nowrap; }
      main { padding: 16px; }
    }
    @media print {
      html body { display: block; background: #fff !important; }
      .sidebar, .atas, .ket, .kartu a { display: none !important; }
      main { padding: 0; }
      .kartu { break-inside: avoid; border: 2px dashed #94a3b8; box-shadow: none; }
    }
  </style>
</head>
<body>
  <aside class="sidebar">
    <a href="kasir.php">Kasir</a>
    <a href="kelola.php">Kelola Menu</a>
  </aside>

  <main>
    <div class="atas">
      <h1>QR Meja</h1>
      <div class="alat">
        <button type="button" class="cetak" onclick="window.print()">🖨 Cetak</button>
      </div>
    </div>
    <p class="ket">Satu QR untuk semua meja. Cetak, lalu tempel di setiap meja.</p>

    <div class="grid">
      <div class="kartu" data-alamat="pilih_meja.php">
        <h2>☕ Menu Cafe</h2>
        <h3>Pesan dari Meja</h3>
        <div class="kode"></div>
        <p><strong>Scan QR ini</strong><br>pilih nomor meja, lalu pesan</p>
        <a target="_blank">Coba buka halaman</a>
      </div>
    </div>
  </main>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <script>
    const kartu = document.querySelectorAll('.kartu');
    kartu.forEach(function (k) {
      // Alamat mengikuti domain yang sedang dibuka
      const alamat = new URL(k.dataset.alamat, location.href).href;
      k.querySelector('a').href = alamat;
      if (window.QRCode) {
        new QRCode(k.querySelector('.kode'), { text: alamat, width: 240, height: 240, correctLevel: window.QRCode.CorrectLevel ? QRCode.CorrectLevel.H : 0 });
      } else {
        k.querySelector('.kode').textContent = 'QR gagal dimuat. Periksa internet.';
      }
    });
  </script>
 <script src="tampilan.js?v=<?= filemtime(__DIR__ . '/tampilan.js') ?>"></script>
</body>
</html>