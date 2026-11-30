<?php
require "cek_login.php";
require_once "koneksi.php";
require_once "fungsi.php";

function baris_semua($koneksi, string $sql, string $mulai = ""): array {
    if ($mulai === "") {
        $hasil = mysqli_query($koneksi, $sql);
    } else {
        $s = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($s, "s", $mulai);
        mysqli_stmt_execute($s);
        $hasil = mysqli_stmt_get_result($s);
    }
    return mysqli_fetch_all($hasil, MYSQLI_ASSOC);
}

// Tanggal "hari ini" mengikuti database, sama seperti halaman Kasir
$hari_ini = baris_semua($koneksi, "SELECT CURDATE() AS h")[0]["h"];
$mulai = date("Y-m-d", strtotime("$hari_ini -6 days"));
$pesanan = baris_semua($koneksi, "SELECT * FROM pesanan WHERE dibuat >= ? ORDER BY id DESC", $mulai);

$nama_tipe = ["Dine In" => "Makan di Sini", "Take Away" => "Dibungkus", "Delivery" => "Delivery"];

// Unduh pesanan 7 hari terakhir
if (isset($_GET["unduh"])) {
    header("Content-Type: text/csv; charset=UTF-8");
    header('Content-Disposition: attachment; filename="pesanan_' . $mulai . '_' . $hari_ini . '.csv"');
    $keluar = fopen("php://output", "w");
    fwrite($keluar, "\xEF\xBB\xBF");
    // Isian pelanggan tidak boleh dibaca sebagai rumus oleh Excel
    $aman = fn($t) => preg_match('/^[=+\-@\t\r]/', (string) $t) ? "'" . $t : (string) $t;
    fputcsv($keluar, ["No", "Waktu", "Nama", "Tipe", "Pembayaran", "Status", "Total"], ";", '"', "");
    foreach ($pesanan as $p) {
        $tipe = $nama_tipe[$p["tipe_order"] ?? "Dine In"] ?? $p["tipe_order"];
        fputcsv($keluar, [$p["id"], $p["dibuat"], $aman($p["nama"] ?? ""), $aman($tipe), $aman($p["pembayaran"] ?? ""), $p["status"], (int) $p["total"]], ";", '"', "");
    }
    exit;
}

$rupiah_d = fn($n) => "Rp " . number_format((int) $n, 0, ",", ".");

// Rangkuman hari ini dan 7 hari
$harian = [];
for ($i = 0; $i < 7; $i++) $harian[date("Y-m-d", strtotime("$mulai +$i days"))] = 0;
$jumlah_hari_ini = $omzet_hari_ini = $omzet_minggu = $selesai_minggu = 0;
$per_jam = array_fill(0, 24, 0);
$per_tipe = ["Makan di Sini" => 0, "Dibungkus" => 0, "Delivery" => 0];
$per_bayar = ["Tunai" => 0, "QRIS" => 0];
foreach ($pesanan as $p) {
    $tgl = substr($p["dibuat"], 0, 10);
    $selesai = $p["status"] === "selesai";
    if ($tgl === $hari_ini) {
        $jumlah_hari_ini++;
        $per_jam[(int) substr($p["dibuat"], 11, 2)]++;
        $t = $nama_tipe[$p["tipe_order"] ?? "Dine In"] ?? "Makan di Sini";
        $per_tipe[$t]++;
        if ($selesai) $omzet_hari_ini += (int) $p["total"];
    }
    if ($selesai && isset($harian[$tgl])) {
        $harian[$tgl] += (int) $p["total"];
        $omzet_minggu += (int) $p["total"];
        $selesai_minggu++;
        $bayar = $p["pembayaran"] ?? "Tunai";
        $per_bayar[$bayar] = ($per_bayar[$bayar] ?? 0) + (int) $p["total"];
    }
}
$antre = baris_semua($koneksi, "SELECT * FROM pesanan WHERE status != 'selesai' ORDER BY id");

$menu = baris_semua($koneksi, "SELECT * FROM menu ORDER BY kategori, nama");
$terjual = baris_semua($koneksi, "SELECT m.id, m.nama, m.kategori, SUM(d.jumlah) AS porsi, SUM(d.jumlah * d.harga) AS nilai
    FROM detail_pesanan d JOIN pesanan p ON p.id = d.pesanan_id JOIN menu m ON m.id = d.menu_id
    WHERE p.status = 'selesai' AND p.dibuat >= ? GROUP BY m.id, m.nama, m.kategori ORDER BY porsi DESC", $mulai);
$habis = array_values(array_filter($menu, fn($m) => !empty($m["habis"])));
$kategori = [];
foreach ($menu as $m) {
    $k = $m["kategori"] ?: "Lainnya";
    $kategori[$k] ??= ["menu" => 0, "habis" => 0, "porsi" => 0, "nilai" => 0, "daftar" => []];
    $kategori[$k]["menu"]++;
    $kategori[$k]["habis"] += empty($m["habis"]) ? 0 : 1;
    $kategori[$k]["daftar"][] = $m["nama"];
}
foreach ($terjual as $t) {
    $k = $t["kategori"] ?: "Lainnya";
    if (!isset($kategori[$k])) continue;
    $kategori[$k]["porsi"] += (int) $t["porsi"];
    $kategori[$k]["nilai"] += (int) $t["nilai"];
}

$sesi = baris_semua($koneksi, "SELECT * FROM sesi_kasir WHERE status = 'buka' ORDER BY id DESC LIMIT 1")[0] ?? null;
$tim = baris_semua($koneksi, "SELECT username, id_pegawai, nama_lengkap FROM pengguna ORDER BY id");
$bertugas = fn($t) => $sesi && (($sesi["id_pegawai"] ?? "") !== "" ? $sesi["id_pegawai"] === $t["id_pegawai"] : ($sesi["kasir"] ?? "") === $t["username"]);
$jumlah_bertugas = count(array_filter($tim, $bertugas));
$saya = ($_SESSION["nama_lengkap"] ?? "") ?: $_SESSION["kasir"];

// Grafik garis pesanan per jam
$jam_ada = array_keys(array_filter($per_jam));
$jam_awal = min(array_merge([8], $jam_ada));
$jam_akhir = max(array_merge([22], $jam_ada));
$puncak = max(1, max($per_jam));
$titik = [];
for ($j = $jam_awal; $j <= $jam_akhir; $j++) {
    $x = round(($j - $jam_awal) / ($jam_akhir - $jam_awal) * 600, 1);
    $y = round(130 - $per_jam[$j] / $puncak * 115, 1);
    $titik[] = "$x,$y";
}
$garis = implode(" ", $titik);

function donat(array $data, array $warna): string {
    $total = array_sum($data);
    if ($total <= 0) return "conic-gradient(#4a382d 0 100%)";
    $potong = []; $awal = 0; $i = 0;
    foreach ($data as $nilai) {
        $akhir = $awal + $nilai / $total * 100;
        $potong[] = $warna[$i++ % count($warna)] . " " . round($awal, 2) . "% " . round($akhir, 2) . "%";
        $awal = $akhir;
    }
    return "conic-gradient(" . implode(", ", $potong) . ")";
}
$warna = ["#d9944a", "#f2bd3a", "#4ade80", "#e8ac6a"];
$inisial = fn($n) => mb_strtoupper(mb_substr($n, 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{display:flex;min-height:100vh;font-family:'Plus Jakarta Sans',Roboto,sans-serif;color:#fbf3ea;background:#1c1410}
aside{padding:20px}aside a{color:#d9944a}
main{flex:1;min-width:0;padding:22px}
[hidden]{display:none!important}
.atas{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:20px}
.atas input{flex:1 1 220px;min-width:0;padding:12px 16px;font:inherit;font-size:14px;color:#fbf3ea;background:#2a1f19;border:1px solid #4a382d;border-radius:999px}
.tombol{padding:12px 18px;font-size:13px;font-weight:800;text-decoration:none;color:#fbf3ea;background:#4a382d;border-radius:999px}
.tombol.utama{color:#1c1410;background:#d9944a}
h1{font-size:28px;font-weight:800}
.ket{margin-top:4px;font-size:14px;color:#bfa996}
nav.tab{display:flex;gap:8px;overflow-x:auto;margin:18px 0}
nav.tab button{flex:none;padding:10px 18px;font:inherit;font-size:13px;font-weight:700;color:#bfa996;background:transparent;border:1px solid #4a382d;border-radius:999px;cursor:pointer}
nav.tab button.aktif{color:#1c1410;background:#d9944a;border-color:#d9944a}
.kisi{display:grid;gap:14px;margin-bottom:14px}
.empat{grid-template-columns:repeat(4,minmax(0,1fr))}
.dua{grid-template-columns:minmax(0,1.6fr) minmax(0,1fr)}
.tiga{grid-template-columns:repeat(auto-fill,minmax(240px,1fr))}
.kartu{padding:20px;background:rgba(42,31,25,.82);border:1px solid #4a382d;border-radius:20px}
.kartu h2{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:14px;font-size:15px}
.label{font-size:11px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;color:#bfa996}
.angka{display:block;margin:8px 0 2px;font-size:26px;font-weight:800;overflow-wrap:anywhere}
small{font-size:12px;color:#bfa996}
.hidup{font-size:11px;color:#4ade80}
svg{display:block;width:100%;height:150px}
.sumbu{display:flex;justify-content:space-between;font-size:11px;color:#bfa996}
.item{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 0;border-top:1px solid #4a382d;font-size:14px}
.item:first-of-type{border-top:0}
.item>div{min-width:0;overflow-wrap:anywhere}
.batang{height:7px;margin-top:6px;background:#1c1410;border-radius:9px;overflow:hidden}
.batang i{display:block;height:100%;background:linear-gradient(90deg,#b5722f,#e5a75f);border-radius:9px}
.lencana{flex:none;padding:5px 11px;font-size:11px;font-weight:800;border-radius:999px;color:#bfa996;background:#1c1410}
.lencana.hijau{color:#052e16;background:#4ade80}.lencana.kuning{color:#1c1410;background:#f2bd3a}
.bulat{display:grid;place-items:center;flex:none;width:46px;height:46px;font-weight:800;color:#1c1410;background:#d9944a;border-radius:50%}
.orang{display:flex;align-items:center;gap:12px}
.donat{display:grid;place-items:center;width:150px;height:150px;margin:0 auto 16px;border-radius:50%}
.donat span{display:grid;place-content:center;width:104px;height:104px;text-align:center;font-size:28px;font-weight:800;background:#2a1f19;border-radius:50%}
.donat span small{display:block}
.titik{display:inline-block;width:10px;height:10px;margin-right:8px;border-radius:50%}
.tiang{display:flex;align-items:flex-end;gap:10px;height:190px}
.tiang div{display:flex;flex:1;flex-direction:column;justify-content:flex-end;align-items:center;gap:6px;height:100%;font-size:11px;color:#bfa996}
.tiang i{width:100%;max-width:46px;min-height:3px;background:linear-gradient(#e5a75f,#8d541c);border-radius:8px 8px 3px 3px}
.kosong{padding:14px 0;font-size:13px;color:#bfa996}
@media(max-width:1000px){.empat{grid-template-columns:repeat(2,minmax(0,1fr))}.dua{grid-template-columns:minmax(0,1fr)}}
@media(max-width:700px){body{display:block}main{padding:14px}h1{font-size:22px}.angka{font-size:20px}.tiang{gap:5px}.tiang span.nilai{display:none}}
</style>
</head>
<body>
<aside><a href="kasir.php">← Kasir</a></aside>
<main>
  <div class="atas">
    <input type="search" id="cari" placeholder="🔍 Cari pesanan, menu, atau kasir" aria-label="Cari">
    <a class="tombol utama" href="pos.php">+ Order Baru</a>
    <a class="tombol" href="dashboard.php?unduh=1">⬇ Unduh 7 hari</a>
  </div>

  <h1>Selamat datang, <?= e($saya) ?> 👋</h1>
  <p class="ket">Ringkasan cafe tanggal <?= e(date("d/m/Y", strtotime($hari_ini))) ?></p>

  <nav class="tab">
    <button type="button" data-tab="ringkasan">Ringkasan</button>
    <button type="button" data-tab="tim">Tim Kasir</button>
    <button type="button" data-tab="kategori">Kategori Menu</button>
    <button type="button" data-tab="laporan">Laporan</button>
  </nav>

  <section id="ringkasan">
    <div class="kisi empat">
      <div class="kartu"><span class="label">Pesanan hari ini</span><span class="angka"><?= $jumlah_hari_ini ?></span><small>Semua status</small></div>
      <div class="kartu"><span class="label">Pendapatan hari ini</span><span class="angka"><?= $rupiah_d($omzet_hari_ini) ?></span><small>Pesanan selesai</small></div>
      <div class="kartu"><span class="label">Belum selesai</span><span class="angka"><?= count($antre) ?></span><small>Perlu diproses</small></div>
      <div class="kartu"><span class="label">Menu habis</span><span class="angka"><?= count($habis) ?></span><small>dari <?= count($menu) ?> menu</small></div>
    </div>
    <div class="kisi dua">
      <div class="kartu">
        <h2>Pantauan Pesanan <span class="hidup">● Diperbarui tiap menit</span></h2>
        <svg viewBox="0 0 600 140" preserveAspectRatio="none" role="img" aria-label="Grafik jumlah pesanan per jam hari ini">
          <polygon points="0,130 <?= $garis ?> 600,130" fill="#d9944a" opacity=".18"/>
          <polyline points="<?= $garis ?>" fill="none" stroke="#e5a75f" stroke-width="3" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
        </svg>
        <div class="sumbu"><span><?= sprintf("%02d.00", $jam_awal) ?></span><span>Pesanan per jam · tertinggi <?= max($per_jam) ?></span><span><?= sprintf("%02d.00", $jam_akhir) ?></span></div>
      </div>
      <div class="kartu">
        <h2>Antrean Pesanan</h2>
        <?php if (!$antre) : ?><p class="kosong">Tidak ada antrean.</p><?php endif; ?>
        <?php foreach (array_slice($antre, 0, 5) as $p) : ?>
          <div class="item" data-cari><div><b>#<?= (int) $p["id"] ?> · <?= e($p["nama"] ?: "Tanpa nama") ?></b><br><small><?= e($nama_tipe[$p["tipe_order"] ?? "Dine In"] ?? "") ?> · <?= $rupiah_d($p["total"]) ?></small></div><span class="lencana <?= $p["status"] === "baru" ? "kuning" : "" ?>"><?= e($p["status"]) ?></span></div>
        <?php endforeach; ?>
        <?php if (count($antre) > 5) : ?><p class="kosong"><?= count($antre) - 5 ?> pesanan lainnya ada di halaman Kasir.</p><?php endif; ?>
      </div>
    </div>
    <div class="kisi tiga">
      <div class="kartu">
        <h2>Menu Terlaris (7 hari)</h2>
        <?php if (!$terjual) : ?><p class="kosong">Belum ada penjualan.</p><?php endif; ?>
        <?php foreach (array_slice($terjual, 0, 5) as $t) : ?>
          <div class="item" data-cari><div style="flex:1"><?= e($t["nama"]) ?><div class="batang"><i style="width:<?= round($t["porsi"] / max(1, $terjual[0]["porsi"]) * 100) ?>%"></i></div></div><small><?= (int) $t["porsi"] ?> porsi</small></div>
        <?php endforeach; ?>
      </div>
      <div class="kartu">
        <h2>Alur Pesanan Hari Ini</h2>
        <div class="donat" style="background:<?= donat($per_tipe, $warna) ?>"><span><?= $jumlah_hari_ini ?><small>pesanan</small></span></div>
        <?php $i = 0; foreach ($per_tipe as $t => $n) : ?><div class="item"><div><i class="titik" style="background:<?= $warna[$i++] ?>"></i><?= e($t) ?></div><b><?= $n ?></b></div><?php endforeach; ?>
      </div>
      <div class="kartu">
        <h2>Tim Kasir</h2>
        <?php foreach (array_slice($tim, 0, 4) as $t) : $n = $t["nama_lengkap"] ?: $t["username"]; ?>
          <div class="item" data-cari><div class="orang"><span class="bulat"><?= e($inisial($n)) ?></span><span><?= e($n) ?><br><small><?= e($t["id_pegawai"]) ?></small></span></div><span class="lencana <?= $bertugas($t) ? "hijau" : "" ?>"><?= $bertugas($t) ? "Bertugas" : "Tidak aktif" ?></span></div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section id="tim" hidden>
    <div class="kisi dua">
      <div class="kisi tiga" style="align-content:start">
        <?php foreach ($tim as $t) : $n = $t["nama_lengkap"] ?: $t["username"]; ?>
          <div class="kartu" data-cari><div class="orang"><span class="bulat"><?= e($inisial($n)) ?></span><div><b><?= e($n) ?></b><br><small><?= e($t["id_pegawai"] ?: "-") ?></small></div></div><p style="margin-top:14px"><span class="lencana <?= $bertugas($t) ? "hijau" : "" ?>"><?= $bertugas($t) ? "● Sedang bertugas" : "Tidak bertugas" ?></span></p></div>
        <?php endforeach; ?>
      </div>
      <div class="kartu" style="align-self:start">
        <h2>Shift Kasir</h2>
        <div class="donat" style="background:<?= donat([$jumlah_bertugas, count($tim) - $jumlah_bertugas], ["#4ade80", "#4a382d"]) ?>"><span><?= count($tim) ?><small>kasir</small></span></div>
        <div class="item"><div><i class="titik" style="background:#4ade80"></i>Bertugas</div><b><?= $jumlah_bertugas ?></b></div>
        <div class="item"><div><i class="titik" style="background:#4a382d"></i>Tidak bertugas</div><b><?= count($tim) - $jumlah_bertugas ?></b></div>
        <p style="margin-top:14px"><a class="tombol utama" href="sesi_kasir.php">Sesi Kasir</a> <a class="tombol" href="akun_kasir.php">+ Kasir</a></p>
      </div>
    </div>
  </section>

  <section id="kategori" hidden>
    <div class="kisi empat">
      <div class="kartu"><span class="label">Kategori</span><span class="angka"><?= count($kategori) ?></span></div>
      <div class="kartu"><span class="label">Total menu</span><span class="angka"><?= count($menu) ?></span></div>
      <div class="kartu"><span class="label">Tersedia</span><span class="angka"><?= count($menu) - count($habis) ?></span></div>
      <div class="kartu"><span class="label">Porsi terjual 7 hari</span><span class="angka"><?= array_sum(array_column($kategori, "porsi")) ?></span></div>
    </div>
    <div class="kisi tiga">
      <?php foreach ($kategori as $k => $d) : $ada = $d["menu"] - $d["habis"]; ?>
        <div class="kartu" data-cari>
          <h2><?= e($k) ?> <span class="lencana <?= $d["habis"] ? "kuning" : "hijau" ?>"><?= $d["habis"] ? $d["habis"] . " habis" : "Lengkap" ?></span></h2>
          <span class="angka"><?= $rupiah_d($d["nilai"]) ?></span><small><?= $d["porsi"] ?> porsi terjual dalam 7 hari</small>
          <div class="batang" style="margin:14px 0 6px"><i style="width:<?= round($ada / max(1, $d["menu"]) * 100) ?>%"></i></div>
          <small><?= $ada ?> dari <?= $d["menu"] ?> menu tersedia</small>
          <span hidden><?= e(implode(" ", $d["daftar"])) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
    <p><a class="tombol utama" href="kelola.php">Kelola Menu</a> <a class="tombol" href="menu_habis.php">Menu Habis</a></p>
  </section>

  <section id="laporan" hidden>
    <div class="kisi empat">
      <div class="kartu"><span class="label">Pendapatan 7 hari</span><span class="angka"><?= $rupiah_d($omzet_minggu) ?></span></div>
      <div class="kartu"><span class="label">Pesanan selesai</span><span class="angka"><?= $selesai_minggu ?></span></div>
      <div class="kartu"><span class="label">Rata-rata per pesanan</span><span class="angka"><?= $rupiah_d($selesai_minggu ? round($omzet_minggu / $selesai_minggu) : 0) ?></span></div>
      <div class="kartu"><span class="label">Dibayar QRIS</span><span class="angka"><?= $rupiah_d($per_bayar["QRIS"]) ?></span></div>
    </div>
    <div class="kisi dua">
      <div class="kartu">
        <h2>Pendapatan per Hari</h2>
        <div class="tiang">
          <?php foreach ($harian as $tgl => $n) : ?>
            <div title="<?= $rupiah_d($n) ?>"><span class="nilai"><?= $n ? number_format($n / 1000, 0, ",", ".") . " rb" : "" ?></span><i style="height:<?= round($n / max(1, max($harian)) * 135) ?>px"></i><?= date("d/m", strtotime($tgl)) ?></div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="kartu">
        <h2>Cara Pembayaran</h2>
        <div class="donat" style="background:<?= donat($per_bayar, $warna) ?>"><span><?= $selesai_minggu ?><small>pesanan</small></span></div>
        <?php $i = 0; foreach ($per_bayar as $t => $n) : ?><div class="item"><div><i class="titik" style="background:<?= $warna[$i++ % 4] ?>"></i><?= e($t) ?></div><b><?= $rupiah_d($n) ?></b></div><?php endforeach; ?>
      </div>
    </div>
    <p><a class="tombol utama" href="laporan.php">Laporan Lengkap</a> <a class="tombol" href="dashboard.php?unduh=1">⬇ Unduh 7 hari</a></p>
  </section>
</main>
<script>
const tombol = [...document.querySelectorAll('[data-tab]')];
const cari = document.getElementById('cari');
function buka(nama) {
  if (!tombol.some(b => b.dataset.tab === nama)) nama = 'ringkasan';
  tombol.forEach(b => {
    b.classList.toggle('aktif', b.dataset.tab === nama);
    b.style.removeProperty('color'); // warna diatur CSS, juga di dalam aplikasi
    document.getElementById(b.dataset.tab).hidden = b.dataset.tab !== nama;
  });
  history.replaceState(null, '', '#' + nama);
  saring();
}
// Pencarian menyaring isi bagian yang sedang dibuka
function saring() {
  const kata = cari.value.trim().toLowerCase();
  document.querySelectorAll('[data-cari]').forEach(el => el.hidden = !!kata && !el.textContent.toLowerCase().includes(kata));
}
tombol.forEach(b => b.addEventListener('click', () => buka(b.dataset.tab)));
cari.addEventListener('input', saring);
buka(location.hash.slice(1));
setInterval(() => { if (!cari.value && !document.hidden) location.reload(); }, 60000);
</script>
</body>
</html>