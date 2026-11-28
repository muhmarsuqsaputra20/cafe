const form = document.getElementById("form");
const grid = document.getElementById("grid");
const kartu = Array.from(document.querySelectorAll(".kartu"));
const daftar = document.getElementById("daftar-pesanan");
const keranjang = document.getElementById("keranjang");
const cari = document.getElementById("cari");
const urut = document.getElementById("urut");
const detail = document.getElementById("detail");
const konfirmasi = document.getElementById("konfirmasi");
const kunci = "keranjang-meja-" + form.dataset.meja;
const persenPajak = Number(form.dataset.pajak);
const $ = (id) => document.getElementById(id);
let kategoriAktif = "semua";
let kartuDetail = null;

function rupiah(angka) {
  return "Rp " + angka.toLocaleString("id-ID");
}

function jumlah(k) {
  return Number(k.querySelector("input").value);
}

function atur(k, nilai) {
  k.querySelector("input").value = Math.min(20, Math.max(0, nilai));
  hitung();
}

function buat(tag, teks, kelas) {
  const el = document.createElement(tag);
  el.textContent = teks;
  if (kelas) el.className = kelas;
  return el;
}

function tombol(teks, label, aksi) {
  const el = buat("button", teks);
  el.type = "button";
  el.setAttribute("aria-label", label);
  el.addEventListener("click", aksi);
  return el;
}

function gambarKecil(k) {
  const kotak = buat("div", "", "kecil");
  if (k.dataset.gambar) {
    const img = document.createElement("img");
    img.src = k.dataset.gambar;
    img.alt = "";
    kotak.appendChild(img);
  } else {
    kotak.textContent = k.dataset.kategori === "Minuman" ? "🥤" : "🍽️";
  }
  return kotak;
}

// Simpan keranjang agar tidak hilang saat halaman dimuat ulang
function simpan() {
  const isi = { menu: {}, nama: $("nama").value, catatan: $("catatan").value };
  kartu.forEach((k) => { if (jumlah(k) > 0) isi.menu[k.dataset.id] = jumlah(k); });
  try { localStorage.setItem(kunci, JSON.stringify(isi)); } catch (e) {}
}

function pulihkan() {
  try {
    const isi = JSON.parse(localStorage.getItem(kunci));
    if (!isi) return;
    kartu.forEach((k) => {
      const n = Math.floor(Number(isi.menu[k.dataset.id])) || 0;
      k.querySelector("input").value = Math.min(20, Math.max(0, n));
    });
    $("nama").value = isi.nama || "";
    $("catatan").value = isi.catatan || "";
  } catch (e) {}
}

function hitung() {
  let banyak = 0;
  let subtotal = 0;
  daftar.innerHTML = "";

  kartu.forEach(function (k) {
    const n = jumlah(k);
    const harga = Number(k.dataset.harga);
    k.classList.toggle("dipilih", n > 0);
    k.querySelector(".tambah").hidden = n > 0;
    k.querySelector(".stepper").hidden = n === 0;
    if (n === 0) return;

    banyak += n;
    subtotal += n * harga;

    const teks = buat("div", "", "teks-baris");
    const kontrol = buat("div", "", "stepper");
    kontrol.append(
      tombol("−", "Kurangi", () => atur(k, n - 1)),
      buat("b", n),
      tombol("+", "Tambah", () => atur(k, n + 1))
    );
    teks.append(buat("strong", k.dataset.nama), buat("span", rupiah(n * harga)), kontrol);

    const baris = buat("div", "", "baris");
    const hapus = tombol("🗑", "Hapus", () => atur(k, 0));
    hapus.className = "hapus";
    baris.append(gambarKecil(k), teks, hapus);
    daftar.appendChild(baris);
  });

  const pajak = Math.round((subtotal * persenPajak) / 100);
  const ada = banyak > 0;
  $("hampa").hidden = ada;
  $("rincian").hidden = !ada;
  $("kosongkan").hidden = !ada;
  $("batang").hidden = !ada;
  $("checkout").disabled = !ada;
  $("banyak").textContent = banyak + " item";
  $("subtotal").textContent = rupiah(subtotal);
  $("pajak").textContent = rupiah(pajak);
  $("total").textContent = rupiah(subtotal + pajak);
  $("total-batang").textContent = rupiah(subtotal + pajak);
  if (!ada) bukaKeranjang(false);
  simpan();
}

function saring() {
  const kata = cari.value.trim().toLowerCase();
  let tampil = 0;
  kartu.forEach(function (k) {
    const cocokKategori = kategoriAktif === "semua" || k.dataset.kategori === kategoriAktif;
    const teks = (k.dataset.nama + " " + k.dataset.deskripsi).toLowerCase();
    k.hidden = !(cocokKategori && teks.includes(kata));
    if (!k.hidden) tampil++;
  });
  $("kosong").hidden = tampil > 0;
}

function urutkan() {
  const cara = {
    awal: (a, b) => a.dataset.no - b.dataset.no,
    murah: (a, b) => a.dataset.harga - b.dataset.harga,
    mahal: (a, b) => b.dataset.harga - a.dataset.harga,
    nama: (a, b) => a.dataset.nama.localeCompare(b.dataset.nama),
  }[urut.value];
  kartu.slice().sort(cara).forEach((k) => grid.appendChild(k));
}

function bukaKeranjang(buka) {
  keranjang.classList.toggle("buka", buka);
  document.body.classList.toggle("terkunci", buka);
}

function bukaDetail(k) {
  kartuDetail = k;
  const besar = detail.querySelector(".besar");
  besar.innerHTML = "";
  besar.append(...gambarKecil(k).childNodes);
  detail.querySelector("h3").textContent = k.dataset.nama;
  detail.querySelector("p").textContent = k.dataset.deskripsi;
  detail.querySelector("strong").textContent = rupiah(Number(k.dataset.harga));
  detail.showModal();
}

kartu.forEach(function (k) {
  k.querySelector(".tambah").addEventListener("click", () => atur(k, 1));
  k.querySelector(".foto").addEventListener("click", () => bukaDetail(k));
  k.querySelectorAll("[data-ubah]").forEach(function (t) {
    t.addEventListener("click", () => atur(k, jumlah(k) + Number(t.dataset.ubah)));
  });
});

document.querySelectorAll("nav button").forEach(function (t) {
  t.addEventListener("click", function () {
    document.querySelectorAll("nav button").forEach((x) => x.classList.remove("aktif"));
    t.classList.add("aktif");
    kategoriAktif = t.dataset.kategori;
    $("judul").textContent = kategoriAktif === "semua" ? "Semua Menu" : kategoriAktif;
    saring();
  });
});

cari.addEventListener("input", saring);
urut.addEventListener("change", urutkan);
$("nama").addEventListener("input", simpan);
$("catatan").addEventListener("input", simpan);

// Tombol Enter tidak boleh langsung mengirim pesanan
form.addEventListener("keydown", function (e) {
  if (e.key === "Enter" && e.target.tagName === "INPUT") e.preventDefault();
});

$("kosongkan").addEventListener("click", function () {
  if (!confirm("Kosongkan semua pesanan?")) return;
  kartu.forEach((k) => (k.querySelector("input").value = 0));
  hitung();
});

$("batang").addEventListener("click", () => bukaKeranjang(true));
$("tutup").addEventListener("click", () => bukaKeranjang(false));

$("detail-tambah").addEventListener("click", function () {
  atur(kartuDetail, jumlah(kartuDetail) + 1);
  detail.close();
});

$("checkout").addEventListener("click", function () {
  $("ringkasan").textContent =
    $("banyak").textContent + " untuk meja " + form.dataset.meja + ", total " + $("total").textContent + ".";
  konfirmasi.showModal();
});

$("kirim").addEventListener("click", function () {
  this.disabled = true; // cegah pesanan terkirim dua kali
  form.submit();
});

document.querySelectorAll("[data-tutup]").forEach(function (t) {
  t.addEventListener("click", () => t.closest("dialog").close());
});

// Saat kembali dengan tombol Back, tombol kirim aktif lagi
window.addEventListener("pageshow", () => ($("kirim").disabled = false));

pulihkan();
hitung();
