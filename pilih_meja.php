<<<<<<< HEAD
<?php
require "koneksi.php";

$jumlah_meja = 10; 
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pilih Meja - Menu Cafe</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      /* Latar belakang gradasi warna yang lebih cerah dan elegan */
      background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
      color: white;
      display: flex;
      flex-direction: column;
      align-items: center;
      /* PERBAIKAN: min-height bukan height, agar bisa di-scroll */
      min-height: 100vh;
      padding: 40px 20px;
      /* PERBAIKAN: menghapus overflow: hidden agar bisa di-scroll */
    }

    .container {
      text-align: center;
      width: 100%;
      max-width: 800px;
      z-index: 10;
      animation: fadeIn 0.8s ease-out;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .icon-cafe {
      font-size: 60px;
      margin-bottom: 15px;
      animation: float 4s ease-in-out infinite;
      display: inline-block;
    }

    @keyframes float {
      0% { transform: translateY(0px); }
      50% { transform: translateY(-12px); }
      100% { transform: translateY(0px); }
    }

    h1 {
      font-size: 32px;
      font-weight: 800;
      margin-bottom: 10px;
      /* Teks gradasi warna emas */
      background: -webkit-linear-gradient(45deg, #fbbf24, #f59e0b);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }

    p {
      color: #94a3b8;
      margin-bottom: 45px;
      font-size: 16px;
      font-weight: 400;
    }

    .grid {
      display: grid;
      /* Menggunakan minmax agar responsif otomatis (1 kolom di HP kecil, 3-4 di layar besar) */
      grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
      gap: 16px;
      width: 100%;
    }

    .meja {
      background: rgba(255, 255, 255, 0.03);
      border: 1px solid rgba(255, 255, 255, 0.1);
      backdrop-filter: blur(12px);
      border-radius: 20px;
      padding: 25px 15px;
      text-align: center;
      text-decoration: none;
      color: white;
      transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
      position: relative;
      overflow: hidden;
    }

    /* Efek Kilau saat Hover */
    .meja::before {
      content: '';
      position: absolute;
      top: 0; left: -100%;
      width: 100%; height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.15), transparent);
      transition: all 0.6s;
    }

    .meja:hover::before {
      left: 100%;
    }

    .meja:hover {
      background: rgba(251, 191, 36, 0.15); /* Warna emas transparan */
      border-color: rgba(251, 191, 36, 0.5);
      transform: translateY(-8px);
      box-shadow: 0 15px 30px rgba(251, 191, 36, 0.15);
    }

    .meja h2 {
      font-size: 24px;
      font-weight: 800;
      margin-bottom: 6px;
      letter-spacing: 0.5px;
    }

    .meja p {
      margin-bottom: 0;
      font-size: 12px;
      color: #cbd5e1;
      font-weight: 500;
      text-transform: uppercase;
      letter-spacing: 1px;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="icon-cafe">☕</div>
    <h1>Selamat Datang</h1>
    <p>Silakan pilih nomor meja Anda di bawah ini</p>
    
    <div class="grid">
      <?php for ($i = 1; $i <= $jumlah_meja; $i++) : ?>
        <a href="menu.php?meja=<?= $i ?>" class="meja">
          <h2>Meja <?= $i ?></h2>
          <p>Sentuh untuk memilih</p>
        </a>
      <?php endfor; ?>
    </div>
  </div>
</body>
=======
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
>>>>>>> 20d6956f6027e0854a7531c6ac73c928ec789dc7
</html>