<?php require "cek_login.php"; ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>QR Meja</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .daftar-qr { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin: 16px 0; }
    .kotak { background: white; border: 2px solid #3b2416; border-radius: 16px; padding: 12px; text-align: center; break-inside: avoid; }
    .kotak div { display: flex; justify-content: center; }
    @media print { header, .tidak-dicetak { display: none; } }
  </style>
</head>
<body>
  <header>
    <h1>QR Meja</h1>
    <a class="meja" href="kasir.php">Kembali</a>
  </header>
  <p class="tidak-dicetak">Tekan Ctrl+P untuk mencetak.</p>
  <div class="daftar-qr" id="daftar"></div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <script>
    for (let i = 1; i <= 10; i++) {
      const kotak = document.createElement("div");
      kotak.className = "kotak";
      kotak.innerHTML = "<h3>Meja " + i + "</h3><div></div><p>Scan untuk memesan</p>";
      document.getElementById("daftar").appendChild(kotak);

      const alamat = new URL("menu.php?meja=" + i, location.href).href;
      new QRCode(kotak.querySelector("div"), { text: alamat, width: 140, height: 140 });
    }
  </script>
</body>
</html>