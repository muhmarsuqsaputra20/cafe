<?php
require "cetak_data.php";
$sesi = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT kasir, nama_lengkap FROM sesi_kasir WHERE status = 'buka' ORDER BY id DESC LIMIT 1"));
$kasir = $sesi ? ($sesi["nama_lengkap"] ?: $sesi["kasir"]) : "";
$subtotal = array_sum(array_map(fn($d) => $d["jumlah"] * $d["harga"], $detail));
$angka = fn($n) => number_format((int) $n, 0, ",", ".");

// Isi struk dalam format ESC/POS untuk printer thermal (dikirim lewat aplikasi RawBT)
function struk_escpos(int $kolom): string {
    global $nama_cafe, $alamat_cafe, $id, $waktu, $tempat, $kasir, $p, $tipe, $detail, $subtotal, $angka;
    // Buang karakter yang tidak dikenal printer, termasuk kode kendali dari isian pelanggan
    $bersih = fn($t) => trim(preg_replace('/[^\x20-\x7E]+/', ' ', (string) $t));
    $teks = fn($t) => wordwrap($bersih($t), $kolom, "\n", true) . "\n";
    $baris = function ($kiri, $kanan) use ($kolom, $bersih) {
        $kiri = $bersih($kiri); $kanan = $bersih($kanan);
        $sela = $kolom - strlen($kiri) - strlen($kanan);
        if ($sela >= 1) return $kiri . str_repeat(" ", $sela) . $kanan . "\n";
        return wordwrap($kiri, $kolom, "\n", true) . "\n" . str_pad($kanan, $kolom, " ", STR_PAD_LEFT) . "\n";
    };
    $garis = str_repeat("-", $kolom) . "\n";
    $tengah = "\x1Ba\x01"; $kiri = "\x1Ba\x00"; $tebal = "\x1BE\x01"; $biasa = "\x1BE\x00";

    $o = "\x1B@" . $tengah . $tebal . $teks($nama_cafe) . $biasa;
    if ($alamat_cafe !== "") $o .= $teks($alamat_cafe);
    $o .= $kiri . $garis . $baris("No. Pesanan", "#$id") . $baris("Waktu", $waktu) . $baris("Tipe", $tempat);
    if ($kasir !== "") $o .= $baris("Kasir", $kasir);
    if (!empty($p["nama"])) $o .= $baris("Pelanggan", $p["nama"]);
    if ($tipe === "Delivery" && !empty($p["alamat"])) $o .= $teks("HP: " . ($p["no_hp"] ?? "")) . $teks("Alamat: " . $p["alamat"]);
    $o .= $garis;
    foreach ($detail as $d) {
        $o .= $teks($d["nama"]) . $baris($d["jumlah"] . " x " . $angka($d["harga"]), $angka($d["jumlah"] * $d["harga"]));
    }
    $o .= $garis . $baris("Subtotal", $angka($subtotal));
    if (!empty($p["pajak"])) $o .= $baris("Pajak", $angka($p["pajak"]));
    if (!empty($p["ongkir"])) $o .= $baris("Ongkos kirim", $angka($p["ongkir"]));
    $o .= $tebal . $baris("TOTAL", "Rp " . $angka($p["total"])) . $biasa;
    $o .= $baris($p["pembayaran"] ?? "Tunai", $p["status"] === "selesai" ? "LUNAS" : "BELUM LUNAS");
    if (!empty($p["catatan"])) $o .= $garis . $teks("Catatan: " . $p["catatan"]);
    return $o . $garis . $tengah . "Terima kasih\nSelamat menikmati!\n\n\n\n" . $kiri;
}
$bluetooth = ["58" => base64_encode(struk_escpos(32)), "80" => base64_encode(struk_escpos(48))];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Struk #<?= $id ?></title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Courier New', monospace; background: #1c1410; color: #000; }
    .alat { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; padding: 14px; font-family: sans-serif; }
    .alat button, .alat select, .alat a { padding: 11px 16px; font: 700 14px sans-serif; text-decoration: none; color: #fbf3ea; background: #4a382d; border: 0; border-radius: 10px; cursor: pointer; }
    .alat .utama { color: #1c1410; background: #d9944a; }
    #kertas { width: 58mm; margin: 0 auto 30px; padding: 4mm 3mm; font-size: 11px; line-height: 1.45; background: #fff; }
    #kertas.lebar { width: 80mm; padding: 5mm; font-size: 13px; }
    .tengah { text-align: center; }
    h1 { font-size: 1.4em; }
    hr { margin: 6px 0; border: 0; border-top: 1px dashed #000; }
    .baris { display: flex; justify-content: space-between; gap: 8px; }
    .baris span:last-child { text-align: right; white-space: nowrap; }
    .total { font-size: 1.25em; font-weight: bold; }
    .teks { overflow-wrap: anywhere; }
    @media print { body { background: #fff; } .alat { display: none; } #kertas { margin: 0; } }
  </style>
</head>
<body>
  <div class="alat">
    <button type="button" class="utama" id="bluetooth">📶 Cetak Bluetooth</button>
    <button type="button" id="cetak">🖨️ Cetak Biasa</button>
    <select id="lebar" aria-label="Ukuran kertas"><option value="58">Kertas 58 mm</option><option value="80">Kertas 80 mm</option></select>
    <a href="label.php?id=<?= $id ?>">🏷️ Stiker Gelas</a>
    <a href="kasir.php">← Kasir</a>
  </div>

  <div id="kertas">
    <div class="tengah">
      <h1><?= e($nama_cafe) ?></h1>
      <?php if ($alamat_cafe !== "") : ?><div><?= e($alamat_cafe) ?></div><?php endif; ?>
    </div>
    <hr>
    <div class="baris"><span>No. Pesanan</span><span>#<?= $id ?></span></div>
    <div class="baris"><span>Waktu</span><span><?= $waktu ?></span></div>
    <div class="baris"><span>Tipe</span><span><?= e($tempat) ?></span></div>
    <?php if ($kasir !== "") : ?><div class="baris"><span>Kasir</span><span><?= e($kasir) ?></span></div><?php endif; ?>
    <?php if (!empty($p["nama"])) : ?><div class="baris"><span>Pelanggan</span><span><?= e($p["nama"]) ?></span></div><?php endif; ?>
    <?php if ($tipe === "Delivery" && !empty($p["alamat"])) : ?><div class="teks">HP: <?= e($p["no_hp"] ?? "") ?><br>Alamat: <?= e($p["alamat"]) ?></div><?php endif; ?>
    <hr>
    <?php foreach ($detail as $d) : ?>
      <div class="teks"><?= e($d["nama"]) ?></div>
      <div class="baris"><span>&nbsp;<?= (int) $d["jumlah"] ?> x <?= $angka($d["harga"]) ?></span><span><?= $angka($d["jumlah"] * $d["harga"]) ?></span></div>
    <?php endforeach; ?>
    <hr>
    <div class="baris"><span>Subtotal</span><span><?= $angka($subtotal) ?></span></div>
    <?php if (!empty($p["pajak"])) : ?><div class="baris"><span>Pajak</span><span><?= $angka($p["pajak"]) ?></span></div><?php endif; ?>
    <?php if (!empty($p["ongkir"])) : ?><div class="baris"><span>Ongkos kirim</span><span><?= $angka($p["ongkir"]) ?></span></div><?php endif; ?>
    <div class="baris total"><span>TOTAL</span><span>Rp <?= $angka($p["total"]) ?></span></div>
    <div class="baris"><span><?= e($p["pembayaran"] ?? "Tunai") ?></span><span><?= $p["status"] === "selesai" ? "LUNAS" : "BELUM LUNAS" ?></span></div>
    <?php if (!empty($p["catatan"])) : ?><hr><div class="teks">Catatan: <?= e($p["catatan"]) ?></div><?php endif; ?>
    <hr>
    <div class="tengah">Terima kasih<br>Selamat menikmati!</div>
  </div>

  <script>
    const kertas = document.getElementById('kertas');
    const lebar = document.getElementById('lebar');
    const halaman = document.head.appendChild(document.createElement('style'));
    try { lebar.value = localStorage.getItem('lebarStruk') || '58'; } catch (e) {}
    // Tinggi kertas mengikuti panjang struk
    function atur() {
      kertas.classList.toggle('lebar', lebar.value === '80');
      const tinggi = Math.ceil(kertas.offsetHeight * 25.4 / 96) + 4;
      halaman.textContent = `@page { size: ${lebar.value}mm ${tinggi}mm; margin: 0; }`;
    }
    lebar.addEventListener('change', () => { try { localStorage.setItem('lebarStruk', lebar.value); } catch (e) {} atur(); });
    // RawBT (aplikasi Android) menerima data ini dan mengirimnya ke printer Bluetooth
    const dataBluetooth = <?= json_encode($bluetooth) ?>;
    document.getElementById('bluetooth').addEventListener('click', () => {
      location.href = 'rawbt:base64,' + dataBluetooth[lebar.value];
    });
    document.getElementById('cetak').addEventListener('click', () => { atur(); window.print(); });
    window.addEventListener('beforeprint', atur);
    atur();
  </script>
</body>
</html>