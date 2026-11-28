<<<<<<< HEAD
<?php require "cek_login.php"; ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>QR Meja</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .kotak-qr { 
      background: white; 
      border: 2px solid #3b2416; 
      border-radius: 16px; 
      padding: 24px; 
      text-align: center; 
      max-width: 350px;
      margin: 30px auto;
    }
    .kotak-qr h2 { margin-top: 0; margin-bottom: 16px; }
    .kotak-qr div { display: flex; justify-content: center; margin-bottom: 16px; }
    .kotak-qr p { font-size: 16px; color: #555; margin: 0; }
    @media print { 
      header, .tidak-dicetak { display: none; } 
      .kotak-qr { border: 2px dashed #000; box-shadow: none; }
    }
  </style>
</head>
<body>
  <header>
    <h1>QR Meja</h1>
    <a class="meja" href="kasir.php">Kembali</a>
  </header>
  
  <p class="tidak-dicetak" style="text-align:center">Tekan <b>Ctrl+P</b> untuk mencetak QR Code ini.</p>

  <!-- Hanya ada satu kotak QR -->
  <div class="kotak-qr">
    <h2>☕ Menu Cafe</h2>
    <div id="qrcode"></div>
    <p><strong>Scan QR ini</strong></p>
    <p>untuk melihat menu & memesan</p>
  </div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <script>
    // Mengarah ke halaman pilih meja (tanpa ?meja=1)
    const alamat = new URL("pilih_meja.php", location.href).href;
    
    // Ukuran QR dibuat lebih besar agar mudah discan (180x180)
    new QRCode(document.getElementById("qrcode"), { 
      text: alamat, 
      width: 180, 
      height: 180 
    });
  </script>
</body>
=======
<?php require "cek_login.php"; ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>QR Meja</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .kotak-qr { 
      background: white; 
      border: 2px solid #3b2416; 
      border-radius: 16px; 
      padding: 24px; 
      text-align: center; 
      max-width: 350px;
      margin: 30px auto;
    }
    .kotak-qr h2 { margin-top: 0; margin-bottom: 16px; }
    .kotak-qr div { display: flex; justify-content: center; margin-bottom: 16px; }
    .kotak-qr p { font-size: 16px; color: #555; margin: 0; }
    @media print { 
      header, .tidak-dicetak { display: none; } 
      .kotak-qr { border: 2px dashed #000; box-shadow: none; }
    }
  </style>
</head>
<body>
  <header>
    <h1>QR Meja</h1>
    <a class="meja" href="kasir.php">Kembali</a>
  </header>
  
  <p class="tidak-dicetak" style="text-align:center">Tekan <b>Ctrl+P</b> untuk mencetak QR Code ini.</p>

  <!-- Hanya ada satu kotak QR -->
  <div class="kotak-qr">
    <h2>☕ Menu Cafe</h2>
    <div id="qrcode"></div>
    <p><strong>Scan QR ini</strong></p>
    <p>untuk melihat menu & memesan</p>
  </div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <script>
    // Mengarah ke halaman pilih meja (tanpa ?meja=1)
    const alamat = new URL("pilih_meja.php", location.href).href;
    
    // Ukuran QR dibuat lebih besar agar mudah discan (180x180)
    new QRCode(document.getElementById("qrcode"), { 
      text: alamat, 
      width: 180, 
      height: 180 
    });
  </script>
</body>
>>>>>>> 20d6956f6027e0854a7531c6ac73c928ec789dc7
</html>