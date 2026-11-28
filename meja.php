<<<<<<< HEAD
<?php
require "koneksi.php";

$jumlah_meja = 10; // Ubah sesuai jumlah meja cafe Anda
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pilih Meja - Menu Cafe</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Poppins', sans-serif;
      background-color: #0f172a;
      background-image: 
        radial-gradient(circle at 15% 50%, rgba(37, 99, 235, 0.15), transparent 25%),
        radial-gradient(circle at 85% 30%, rgba(245, 158, 11, 0.15), transparent 25%);
      color: white;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      padding: 20px;
      overflow: hidden;
    }

    .container {
      text-align: center;
      z-index: 10;
      animation: fadeIn 0.8s ease-out;
    }

    /* Animasi Masuk */
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .icon-cafe {
      font-size: 50px;
      margin-bottom: 10px;
      animation: float 3s ease-in-out infinite;
    }

    /* Animasi Melayang */
    @keyframes float {
      0% { transform: translateY(0px); }
      50% { transform: translateY(-10px); }
      100% { transform: translateY(0px); }
    }

    h1 {
      font-size: 28px;
      font-weight: 700;
      margin-bottom: 8px;
      letter-spacing: 1px;
    }

    p {
      color: #94a3b8;
      margin-bottom: 40px;
      font-size: 15px;
    }

    .grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr); /* 2 kolom di HP */
      gap: 15px;
      width: 100%;
      max-width: 420px;
    }

    @media (min-width: 500px) {
      .grid {
        grid-template-columns: repeat(3, 1fr); /* 3 kolom di layar lebar */
      }
    }

    .meja {
      background: rgba(255, 255, 255, 0.05);
      border: 1px solid rgba(255, 255, 255, 0.1);
      backdrop-filter: blur(10px);
      border-radius: 16px;
      padding: 24px 10px;
      text-align: center;
      text-decoration: none;
      color: white;
      font-size: 18px;
      font-weight: 600;
      transition: all 0.3s ease;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      position: relative;
      overflow: hidden;
    }

    /* Efek Cahaya saat Hover/Disentuh */
    .meja::before {
      content: '';
      position: absolute;
      top: 0; left: -100%;
      width: 100%; height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
      transition: all 0.5s;
    }

    .meja:hover::before {
      left: 100%;
    }

    .meja:hover {
      background: rgba(37, 99, 235, 0.2);
      border-color: rgba(37, 99, 235, 0.5);
      transform: translateY(-5px) scale(1.02);
      box-shadow: 0 10px 20px rgba(37, 99, 235, 0.2);
    }

    .meja span {
      display: block;
      font-size: 12px;
      color: #94a3b8;
      margin-top: 4px;
      font-weight: 400;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="icon-cafe">☕</div>
    <h1>Selamat Datang</h1>
    <p>Silakan pilih nomor meja Anda</p>
    
    <div class="grid">
      <?php for ($i = 1; $i <= $jumlah_meja; $i++) : ?>
        <a href="menu.php?meja=<?= $i ?>" class="meja">
          Meja <?= $i ?>
          <span>Sentuh untuk memilih</span>
        </a>
      <?php endfor; ?>
    </div>
  </div>
</body>
=======
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Meja</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header>
    <h1>Daftar Meja</h1>
    <p>Pilih meja untuk membuka menu</p>
  </header>

  <div class="daftar-meja">
    <?php for ($i = 1; $i <= 10; $i++) : ?>
      <a href="menu.php?meja=<?= $i ?>">Meja <?= $i ?></a>
    <?php endfor; ?>
  </div>
</body>
>>>>>>> 20d6956f6027e0854a7531c6ac73c928ec789dc7
</html>