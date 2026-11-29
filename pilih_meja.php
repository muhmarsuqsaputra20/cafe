<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pesan - Cafe</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { min-height: 100vh; display: flex; justify-content: center; align-items: flex-start; padding: 48px 16px; font-family: 'Plus Jakarta Sans', sans-serif; color: #fbf3ea; background: radial-gradient(circle at 50% -10%, #4d3018 0, transparent 55%), #1c1410; }
    main { width: 100%; max-width: 760px; text-align: center; }
    svg { width: 30px; height: 30px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    .logo { display: inline-flex; padding: 18px; border-radius: 22px; color: #fbbf24; background: rgba(251,191,36,.12); border: 1px solid rgba(251,191,36,.3); }
    h1 { margin-top: 18px; font-size: 30px; font-weight: 800; }
    .sub { margin-top: 6px; color: #bfa996; }
    .tipe { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-top: 32px; }
    .kartu { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 26px 14px; font: inherit; color: inherit; text-decoration: none; background: #2a1f19; border: 2px solid #4a382d; border-radius: 20px; cursor: pointer; transition: .2s; }
    .kartu:hover, .kartu:focus-visible { border-color: #d9944a; transform: translateY(-3px); outline: none; }
    .kartu.dipilih { border-color: #d9944a; background: #4d3018; }
    .ikon { display: inline-flex; padding: 14px; margin-bottom: 6px; border-radius: 16px; background: rgba(217,148,74,.18); color: #f0c490; }
    .kartu strong { font-size: 17px; }
    .kartu small { font-size: 13px; color: #bfa996; line-height: 1.5; }
    .kartu.dipilih small { color: #f6dcbc; }
    .meja { margin-top: 26px; padding: 22px; background: rgba(42,31,25,.7); border: 1px solid #4a382d; border-radius: 20px; }
    .meja h2 { font-size: 16px; margin-bottom: 16px; }
    .daftar { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; }
    .daftar a { padding: 14px 4px; color: inherit; text-decoration: none; background: #1c1410; border: 1px solid #4a382d; border-radius: 14px; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; transition: .2s; }
    .daftar a b { display: block; margin-top: 2px; font-size: 24px; letter-spacing: 0; }
    .daftar a:hover, .daftar a:focus-visible { background: #d9944a; border-color: #d9944a; outline: none; }
    [hidden] { display: none; }
    @media (max-width: 600px) {
      body { padding-top: 28px; }
      h1 { font-size: 25px; }
      .tipe { grid-template-columns: 1fr; gap: 10px; margin-top: 24px; }
      .kartu { display: grid; grid-template-columns: auto 1fr; column-gap: 14px; row-gap: 2px; align-items: center; padding: 16px; text-align: left; }
      .ikon { grid-row: span 2; margin: 0; }
      .meja { padding: 16px; }
      .daftar { gap: 8px; }
    }
    .daftar a:hover, .daftar a:focus-visible { color: #1c1410; }
  </style>
</head>
<body>
  <main>
    <span class="logo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9h13v5a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5zM17 10h1a3 3 0 0 1 0 6h-1.5M8 2v3M12 2v3"/></svg></span>
    <h1>Selamat Datang</h1>
    <p class="sub">Bagaimana Anda ingin menikmati pesanan hari ini?</p>

    <div class="tipe">
      <button type="button" class="kartu" id="btn-meja" aria-expanded="false" aria-controls="pilih-meja">
        <span class="ikon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3v6a3 3 0 0 0 6 0V3M6 3v18M20 3c-3 1-4 5-4 9h4zm0 9v9"/></svg></span>
        <strong>Makan di Sini</strong>
        <small>Pilih meja, pesanan diantar</small>
      </button>
      <a class="kartu" href="menu.php?tipe=bungkus">
        <span class="ikon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l-1 13H6zM9 10V6a3 3 0 0 1 6 0v4"/></svg></span>
        <strong>Dibungkus</strong>
        <small>Ambil di kasir, bawa pulang</small>
      </a>
      <a class="kartu" href="menu.php?tipe=antar">
        <span class="ikon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 6h12v11H2zM14 10h4l4 4v3h-8"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="18" r="2"/></svg></span>
        <strong>Delivery</strong>
        <small>Diantar ke alamat Anda</small>
      </a>
    </div>

    <section class="meja" id="pilih-meja" hidden>
      <h2>Anda duduk di meja nomor berapa?</h2>
      <div class="daftar">
        <?php for ($i = 1; $i <= 10; $i++) : ?>
          <a href="menu.php?meja=<?= $i ?>">Meja <b><?= $i ?></b></a>
        <?php endfor; ?>
      </div>
    </section>
  </main>

  <script>
    const tombol = document.getElementById('btn-meja');
    const bagian = document.getElementById('pilih-meja');
    tombol.addEventListener('click', () => {
      bagian.hidden = false;
      tombol.classList.add('dipilih');
      tombol.setAttribute('aria-expanded', 'true');
      bagian.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
  </script>
</body>
</html>