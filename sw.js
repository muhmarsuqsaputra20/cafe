// Service worker aplikasi kasir. Sengaja tidak menyimpan halaman apa pun,
// supaya pesanan yang tampil selalu data terbaru dari server.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));
self.addEventListener('fetch', () => {});