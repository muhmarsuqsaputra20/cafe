// Notifikasi bunyi saat ada pesanan baru
(() => {
 const JEDA = 5000; // cek setiap 5 detik
  const judulAsli = document.title;
  const simpan = (k, v) => { try { localStorage.setItem(k, v); } catch (e) {} };
  const ambil = k => { try { return localStorage.getItem(k); } catch (e) { return null; } };
  let terakhir = ambil('pesananTerakhir');
  terakhir = terakhir === null ? null : Number(terakhir);
  let suara = null;
  let nomorBaru = 0; // nomor pesanan yang sedang diberitahukan
  let kunciLama = null; // untuk tahu apakah daftar pesanan berubah

  const gaya = document.createElement('style');
  gaya.textContent = `
    .nt { position: fixed; right: 18px; bottom: 18px; z-index: 9999; display: flex; flex-direction: column; align-items: flex-end; gap: 10px; font-family: 'Plus Jakarta Sans', sans-serif; }
    .nt button { padding: 11px 16px; font-family: inherit; font-size: 13px; font-weight: 700; color: #fff; background: #334155; border: 0; border-radius: 999px; cursor: pointer; box-shadow: 0 8px 20px rgba(0,0,0,.35); }
    .nt button.aktif { background: #15803d; }
    .nt .kotak { width: 270px; max-width: calc(100vw - 36px); padding: 16px; color: #f8fafc; background: #1e293b; border: 2px solid #f59e0b; border-radius: 16px; box-shadow: 0 12px 30px rgba(0,0,0,.45); }
    .nt .kotak strong { display: block; margin-bottom: 4px; font-size: 16px; }
    .nt .kotak p { margin: 0 0 12px; font-size: 13px; color: #cbd5e1; }
    .nt .kotak button { width: 100%; background: #6366f1; border-radius: 10px; }
    .nt [hidden] { display: none; }
    @media print { .nt { display: none; } }`;
  document.head.appendChild(gaya);

  const wadah = document.createElement('div');
  wadah.className = 'nt';
  wadah.innerHTML = `
    <div class="kotak" role="alert" hidden><strong>🔔 Pesanan baru masuk!</strong><p></p><button type="button">Oke, sudah dilihat</button></div>
    <button type="button" class="tombol-suara">🔕 Aktifkan suara</button>`;
  document.body.appendChild(wadah);
  const kotak = wadah.querySelector('.kotak');
  const tombol = wadah.querySelector('.tombol-suara');

  function tandaiTombol() {
    const hidup = suara !== null && suara.state === 'running';
    tombol.textContent = hidup ? '🔔 Suara aktif' : '🔕 Aktifkan suara';
    tombol.classList.toggle('aktif', hidup);
  }

  // Memperbarui daftar pesanan tanpa memuat ulang halaman, agar suara tetap aktif
  const MENU = 'aside, .sidebar';
  const tetap = el => el.matches('script, style, link, .nt') || el.matches(MENU);

  function ganti(lama, baru) {
    const isiBaru = [...baru.children].filter(el => !el.matches('script, style, link'));
    const wadahMenu = [...lama.children].find(el => !el.matches('.nt') && !el.matches(MENU) && el.querySelector(MENU));
    if (wadahMenu) {
      const pasangan = isiBaru.find(el => !el.matches(MENU) && el.querySelector(MENU));
      if (pasangan) ganti(wadahMenu, pasangan);
    }
    [...lama.children].forEach(el => { if (el !== wadahMenu && !tetap(el)) el.remove(); });
    let sebelum = lama.firstElementChild;
    isiBaru.forEach(el => {
      if (el.matches(MENU)) { sebelum = lama.querySelector(':scope > aside, :scope > .sidebar')?.nextElementSibling || null; return; }
      if (wadahMenu && el.querySelector(MENU)) { sebelum = wadahMenu.nextElementSibling; return; }
      lama.insertBefore(document.importNode(el, true), sebelum);
    });
  }

  // Warna kartu angka (sama seperti di tampilan.js)
  function warnaiKartu() {
    if (!document.getElementById('premium')) return;
    const label = ['pesanan baru', 'sedang diproses', 'selesai hari ini', 'pendapatan hari ini'];
    document.querySelectorAll('body div, body span, body p, body small, body h3, body h4').forEach(el => {
      if (el.children.length) return;
      const nomor = label.indexOf(el.textContent.trim().toLowerCase());
      if (nomor >= 0) el.parentElement.classList.add('pm-angka', 'pm-warna' + nomor);
    });
  }

  async function perbaruiDaftar() {
    const jawab = await fetch('kasir.php', { cache: 'no-store' });
    const halaman = new DOMParser().parseFromString(await jawab.text(), 'text/html');
    if (!jawab.ok || halaman.querySelector('input[type="password"]')) throw new Error('Sesi habis');
    ganti(document.body, halaman.body);
    warnaiKartu();
  }

  function bunyi() {
    if (!suara || suara.state !== 'running') return;
    [0, 0.25, 0.5].forEach((mulai, i) => {
      const nada = suara.createOscillator();
      const volume = suara.createGain();
      const t = suara.currentTime + mulai;
      nada.frequency.value = [880, 1100, 1320][i];
      volume.gain.setValueAtTime(0.4, t);
      volume.gain.exponentialRampToValueAtTime(0.001, t + 0.22);
      nada.connect(volume).connect(suara.destination);
      nada.start(t);
      nada.stop(t + 0.23);
    });
  }

  // Browser hanya mengizinkan suara setelah halaman diklik
  async function hidupkan() {
    const Audio = window.AudioContext || window.webkitAudioContext;
    if (!Audio) return;
    if (!suara) { suara = new Audio(); suara.onstatechange = tandaiTombol; }
    await suara.resume();
    tandaiTombol();
  }
  tombol.addEventListener('click', async () => { await hidupkan(); bunyi(); });
  // Klik di mana saja pada halaman ikut mengaktifkan suara
  document.addEventListener('click', async e => {
    if (wadah.contains(e.target) || (suara && suara.state === 'running')) return;
    await hidupkan();
    if (!kotak.hidden) bunyi();
  });
  // Pesanan dianggap sudah diketahui hanya setelah tombol ini diklik
  kotak.querySelector('button').addEventListener('click', () => {
    terakhir = nomorBaru;
    simpan('pesananTerakhir', terakhir);
    kotak.hidden = true;
    document.title = judulAsli;
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  async function cek() {
    try {
      const jawab = await fetch('cek_pesanan.php', { cache: 'no-store' });
      const data = await jawab.json();
      const kunci = `${data.terakhir}-${data.jumlah}`;
      if (kunciLama !== null && kunci !== kunciLama) await perbaruiDaftar();
      kunciLama = kunci;
      if (terakhir === null) {
        terakhir = data.terakhir;
        simpan('pesananTerakhir', terakhir);
      } else if (data.jumlah > 0 && data.terakhir > terakhir) {
        // Bunyi diulang setiap pengecekan sampai kasir melihat pesanan
        nomorBaru = data.terakhir;
        kotak.querySelector('p').textContent = `Ada ${data.jumlah} pesanan yang belum diproses.`;
        kotak.hidden = false;
        document.title = '🔔 Pesanan baru! ' + judulAsli;
        bunyi();
      } else {
        kotak.hidden = true;
        document.title = judulAsli;
      }
    } catch (e) {
      // Koneksi putus atau sesi habis: coba lagi pada pengecekan berikutnya
    }
    setTimeout(cek, JEDA);
  }
  if (ambil('pakaiSuara') === '1') hidupkan().then(() => { if (!kotak.hidden) bunyi(); });
  tombol.addEventListener('click', () => simpan('pakaiSuara', '1'));
  cek();
})();