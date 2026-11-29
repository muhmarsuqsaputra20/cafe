// Menu samping dan tampilan premium untuk semua halaman kasir.
// Pasang di setiap halaman, tepat di atas </body>:  <script src="tampilan.js"></script>
// Tema "Kopi Hangat": mengganti warna biru lama di semua halaman yang memakai file ini.
function temaKopi() {
  const peta = {
    "#0f172a": "#1c1410", "#0b1120": "#16100c", "#1e293b": "#2a1f19", "#334155": "#4a382d", "#475569": "#7a6252",
    "#94a3b8": "#bfa996", "#64748b": "#a08976", "#cbd5e1": "#e0d0c0", "#f8fafc": "#fbf3ea", "#6366f1": "#d9944a",
    "#4f46e5": "#c4823c", "#818cf8": "#e8ac6a", "#a5b4fc": "#f0c490", "#c7d2fe": "#f6dcbc", "#312e81": "#4d3018",
    "#a855f7": "#b5722f", "#8b5cf6": "#e5a75f", "#f59e0b": "#f2bd3a",
    "rgba(99,102,241": "rgba(217,148,74", "rgba(30,41,59": "rgba(42,31,25", "rgba(15,23,42": "rgba(28,20,16",
    "rgba(51,65,85": "rgba(74,56,45", "rgba(17,24,39": "rgba(32,23,18", "rgba(148,163,184": "rgba(191,169,150",
    "rgba(245,158,11": "rgba(242,189,58",
  };
  const warnai = (teks) =>
    teks.replace(/#[0-9a-f]{6}\b|rgba\(\s*\d+\s*,\s*\d+\s*,\s*\d+/gi, (w) => peta[w.replace(/\s/g, "").toLowerCase()] || w);

  // Tombol berwarna karamel diberi tulisan gelap agar mudah dibaca
  function tulisanGelap() {
    document.querySelectorAll("a, button, span").forEach((el) => {
      if (el.closest("#premium, .nt")) return;
      if (getComputedStyle(el).backgroundColor === "rgb(217, 148, 74)") el.style.color = "#1c1410";
    });
  }

  document.querySelectorAll("style").forEach((g) => {
    const baru = warnai(g.textContent);
    if (baru !== g.textContent) g.textContent = baru;
  });
  document.querySelectorAll("[style], [fill], [stroke]").forEach((el) => {
    ["style", "fill", "stroke"].forEach((a) => { if (el.hasAttribute(a)) el.setAttribute(a, warnai(el.getAttribute(a))); });
  });
  document.querySelectorAll('link[rel="stylesheet"]').forEach(async (link) => {
    if (new URL(link.href).origin !== location.origin) return;
    try {
      const gaya = document.createElement("style");
      gaya.textContent = warnai(await (await fetch(link.href)).text());
      link.after(gaya);
      tulisanGelap();
    } catch (e) {}
  });
  tulisanGelap();
}

// Menu khusus HP: bilah bawah + tombol "Lainnya" berisi semua fitur
function menuHP(daftar, halaman, svg) {
  const titik = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>';
  const utama = [["kasir.php", "Kasir"], ["pos.php", "Buat Order"], ["order.php", "Order"], ["menu_habis.php", "Habis"]];
  const item = daftar.filter((d) => d.length > 1);
  const tautan = (d, teks) => {
    const kelas = (d[0] === halaman ? "aktif " : "") + (d[0] === "logout.php" ? "keluar" : "");
    return '<a class="' + kelas + '" href="' + d[0] + '">' + svg(d[2]) + "<span>" + (teks || d[1]) + "</span></a>";
  };
  const diUtama = utama.some((u) => u[0] === halaman);

  const wadah = document.createElement("div");
  wadah.id = "hp-menu";
  wadah.innerHTML =
    '<div class="hp-latar" hidden></div>' +
    '<div class="hp-lembar" id="hp-lembar" hidden><p>Semua Fitur</p><div class="hp-grid">' + item.map((d) => tautan(d)).join("") + "</div></div>" +
    '<div class="hp-bilah" role="navigation" aria-label="Menu utama">' +
    utama.map((u) => tautan(item.find((d) => d[0] === u[0]), u[1])).join("") +
    '<button type="button" class="' + (diUtama ? "" : "aktif") + '" aria-expanded="false" aria-controls="hp-lembar">' + titik + "<span>Lainnya</span></button></div>";
  document.body.appendChild(wadah);

  const tombol = wadah.querySelector("button");
  const lembar = wadah.querySelector(".hp-lembar");
  const latar = wadah.querySelector(".hp-latar");
  const buka = (ya) => { lembar.hidden = latar.hidden = !ya; tombol.setAttribute("aria-expanded", ya); };
  tombol.addEventListener("click", () => buka(lembar.hidden));
  latar.addEventListener("click", () => buka(false));
  document.addEventListener("keydown", (e) => { if (e.key === "Escape") buka(false); });

  const gaya = document.createElement("style");
  gaya.textContent = `
    #hp-menu { display: none; }
    @media (max-width: 768px) {
      #premium, .bottom-nav { display: none !important; }
      body { padding-bottom: calc(86px + env(safe-area-inset-bottom)) !important; }
      #hp-menu { display: block; font-family: 'Plus Jakarta Sans', sans-serif; }
      #hp-menu [hidden] { display: none !important; }
      #hp-menu svg { width: 22px; height: 22px; flex: none; }
      #hp-menu a, #hp-menu button { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 5px; width: auto; margin: 0; padding: 8px 2px;
        font-family: inherit; font-size: 11px; font-weight: 700; line-height: 1.2; text-align: center; text-decoration: none; color: #bfa996; background: none; border: 0; border-radius: 14px; box-shadow: none; cursor: pointer; }
      #hp-menu .aktif { color: #1c1410; background: #d9944a; }
      #hp-menu .keluar { color: #f87171; }
      .hp-bilah { position: fixed; left: 0; right: 0; bottom: 0; z-index: 3000; display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 4px;
        padding: 8px 8px calc(8px + env(safe-area-inset-bottom)); background: #231a15; border-top: 1px solid #4a382d; }
      .hp-latar { position: fixed; inset: 0; z-index: 2800; background: rgba(0,0,0,.6); }
      .hp-lembar { position: fixed; left: 0; right: 0; bottom: calc(70px + env(safe-area-inset-bottom)); z-index: 2900; max-height: 70vh; overflow-y: auto;
        padding: 18px 14px 14px; background: #2a1f19; border-top: 1px solid #4a382d; border-radius: 22px 22px 0 0; }
      .hp-lembar p { margin: 0 4px 12px; font-size: 14px; font-weight: 800; color: #fbf3ea; }
      .hp-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
      #hp-menu .hp-grid a { min-height: 76px; background: #1c1410; }
      #hp-menu .hp-grid a.aktif { background: #d9944a; }
      .nt { right: 12px !important; bottom: calc(82px + env(safe-area-inset-bottom)) !important; gap: 6px !important; }
      .nt > button { padding: 9px 13px !important; font-size: 12px !important; }
      .nt .jam:not(.galat) { display: none; }
    }
    @media print { #hp-menu { display: none !important; } }
  `;
  document.head.appendChild(gaya);
}

(function () {
  // Hanya untuk halaman kasir. Halaman pelanggan (menu, pilih meja, status) tidak boleh diubah.
  const halamanKasir = ["kasir", "pos", "order", "kelola", "stok", "menu_habis", "pelanggan", "qr", "laporan", "sesi_kasir", "profil"];
  const namaHalaman = location.pathname.split("/").pop().toLowerCase().replace(/\.php$/, "");
  if (!halamanKasir.includes(namaHalaman)) return;
  const sisi = document.querySelector(".sidebar, aside.sisi, aside");
  if (!sisi) return;

  const ikon = {
    kasir: '<path d="M3 11 12 4l9 7"/><path d="M5 10v10h14V10"/>',
    pos: '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.5 12h11L21 7H6"/>',
    order: '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
    menu: '<path d="M4 6h16M4 12h16M4 18h10"/>',
    stok: '<path d="M3 7l9-4 9 4v10l-9 4-9-4z"/><path d="M3 7l9 4 9-4M12 11v10"/>',
    orang: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/>',
    habis: '<circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/>',
    qr: '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h3v3h-3zM20 14v6h-6"/>',
    laporan: '<path d="M4 20V4M4 20h16M8 17v-5M12 17V8M16 17v-8"/>',
    sesi: '<path d="M4 8h16v12H4zM9 8V5h6v3M4 13h16"/>',
    profil: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    keluar: '<path d="M9 4H5v16h4M15 8l4 4-4 4M19 12H9"/>',
  };
  const daftar = [
    ["Transaksi"],
    ["kasir.php", "Kasir", "kasir"],
    ["pos.php", "Order Kasir", "pos"],
    ["order.php", "Order", "order"],
    ["Kelola"],
    ["kelola.php", "Kelola Menu", "menu"],
    ["stok.php", "Manajemen Stok", "stok"],
    ["menu_habis.php", "Menu Habis", "habis"],
    ["pelanggan.php", "Data Pelanggan", "orang"],
    ["qr.php", "QR Meja", "qr"],
    ["Laporan & Akun"],
    ["laporan.php", "Laporan", "laporan"],
    ["sesi_kasir.php", "Sesi Kasir", "sesi"],
    ["profil.php", "Profil", "profil"],
    ["logout.php", "Keluar", "keluar"],
  ];
  const svg = (nama) =>
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ikon[nama] + "</svg>";
  const halaman = location.pathname.split("/").pop() || "kasir.php";
  const submenu = sisi.querySelector(".sub"); // submenu halaman Order

  sisi.id = "premium";
  sisi.innerHTML =
    '<div class="pm-merek"><span>' + svg("kasir") + "</span><div>POS CAFE<small>Panel Kasir</small></div></div>" +
    daftar.map(function (d) {
      if (d.length === 1) return '<p class="pm-judul">' + d[0] + "</p>";
      const kelas = (d[0] === halaman ? "pm-aktif " : "") + (d[0] === "logout.php" ? "pm-keluar" : "");
      return '<a class="' + kelas + '" href="' + d[0] + '">' + svg(d[2]) + "<span>" + d[1] + "</span></a>";
    }).join("");
  if (submenu) sisi.querySelector('a[href="order.php"]').after(submenu);

  // Tandai kartu angka di halaman kasir
  const label = ["pesanan baru", "sedang diproses", "selesai hari ini", "pendapatan hari ini"];
  document.querySelectorAll("body div, body span, body p, body small, body h3, body h4").forEach(function (el) {
    if (el.children.length) return;
    const nomor = label.indexOf(el.textContent.trim().toLowerCase());
    if (nomor >= 0) el.parentElement.classList.add("pm-angka", "pm-warna" + nomor);
  });

  const gaya = document.createElement("style");
  gaya.textContent = `
    body { background: radial-gradient(circle at 85% -10%, rgba(217,148,74,.22), transparent 40%),
           radial-gradient(circle at 20% 110%, rgba(16,185,129,.12), transparent 40%), #16100c !important;
           background-attachment: fixed !important; }
    #premium svg { width: 19px; height: 19px; flex: none; }
    #premium a { display: flex; align-items: center; gap: 12px; }
    .pm-merek { display: flex; align-items: center; gap: 12px; font-size: 18px; font-weight: 800; color: #fff; }
    .pm-merek > span { display: grid; place-items: center; width: 42px; height: 42px; border-radius: 13px;
      background: linear-gradient(135deg, #d9944a, #b5722f); box-shadow: 0 8px 20px rgba(217,148,74,.45); }
    .pm-merek > span { color: #1c1410; }
    .pm-merek small { display: block; font-size: 11px; font-weight: 500; color: #a08976; }
    .pm-angka { position: relative; overflow: hidden; border: 1px solid rgba(191,169,150,.16) !important;
      border-radius: 20px !important; background: linear-gradient(145deg, rgba(74,56,45,.55), rgba(42,31,25,.75)) !important;
      box-shadow: 0 16px 36px rgba(0,0,0,.28); transition: transform .2s; }
    .pm-angka:hover { transform: translateY(-4px); }
    .pm-angka::before { content: ""; position: absolute; inset: 0 0 auto 0; height: 4px; background: var(--pm); }
    .pm-angka::after { content: ""; position: absolute; right: -35px; bottom: -35px; width: 110px; height: 110px;
      border-radius: 50%; background: var(--pm); opacity: .13; }
    .pm-warna0 { --pm: #f2bd3a; } .pm-warna1 { --pm: #d9944a; } .pm-warna2 { --pm: #10b981; } .pm-warna3 { --pm: #b5722f; }
    @media (min-width: 769px) {
      #premium { display: flex !important; flex-direction: column; gap: 3px; flex: 0 0 248px; width: 248px;
        position: sticky; top: 0; height: 100vh; align-self: flex-start; overflow-y: auto; padding: 22px 16px !important;
        background: rgba(32,23,18,.92) !important; border-right: 1px solid rgba(191,169,150,.14) !important; }
      #premium > * { flex-shrink: 0; }
      #premium .pm-merek { padding: 0 6px; margin-bottom: 8px; }
      #premium .pm-judul { margin: 14px 10px 4px; font-size: 10px; font-weight: 800; letter-spacing: 1.4px; text-transform: uppercase; color: #7a6252; text-align: left; }
      #premium > a { margin: 0 !important; padding: 10px 12px !important; border-radius: 12px; font-size: 14px; font-weight: 600; color: #bfa996; text-decoration: none; background: none; box-shadow: none; transition: .18s; }
      #premium > a:hover { color: #fff; background: rgba(217,148,74,.13); transform: translateX(3px); }
      #premium > a.pm-aktif { color: #1c1410; background: linear-gradient(90deg, #d9944a, #e5a75f); box-shadow: 0 8px 20px rgba(217,148,74,.35); }
      #premium > a.pm-keluar { color: #f87171; margin-top: auto !important; }
    }
    @media (max-width: 768px) {
      #premium .pm-judul, #premium .pm-merek { display: none; }
      #premium a.pm-aktif { color: #1c1410; background: #d9944a; }
    }
    @media print { #premium { display: none !important; } }
  `;
  document.head.appendChild(gaya);
  temaKopi();
  menuHP(daftar, halaman, svg);
})();