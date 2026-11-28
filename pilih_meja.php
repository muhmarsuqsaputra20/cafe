<?php
require "koneksi.php";

// Ambil jumlah meja dari database (atau set manual)
// Sementara kita buat 10 meja dulu, nanti bisa diubah
$jumlah_meja = 10;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pilih Meja - Menu Cafe</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #0f172a;
      color: white;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      margin: 0;
      padding: 20px;
    }
    h1 { margin-bottom: 5px; }
    p { color: #94a3b8; margin-bottom: 30px; }
    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
      gap: 15px;
      width: 100%;
      max-width: 500px;
    }
    .meja {
      background: #1e293b;
      border: 2px solid #334155;
      border-radius: 12px;
      padding: 20px;
      text-align: center;
      text-decoration: none;
      color: white;
      font-size: 20px;
      font-weight: bold;
      transition: all 0.2s;
    }
    .meja:hover {
      background: #2563eb;
      border-color: #3b82f6;
      transform: scale(1.05);
    }
  </style>
</head>
<body>
  <h1>☕ Selamat Datang</h1>
  <p>Silakan pilih nomor meja Anda</p>
  <div class="grid">
    <?php for ($i = 1; $i <= $jumlah_meja; $i++) : ?>
      <a href="menu.php?meja=<?= $i ?>" class="meja">
        Meja <?= $i ?>
      </a>
    <?php endfor; ?>
  </div>
</body>
</html>