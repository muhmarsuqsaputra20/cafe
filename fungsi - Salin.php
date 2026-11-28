<?php
const PAJAK_PERSEN = 10;

function e($teks) {
    return htmlspecialchars((string) $teks);
}

function rupiah($angka) {
    return "Rp " . number_format((int) $angka, 0, ",", ".");
}

// Alamat gambar menu, atau "" jika belum ada
function gambar($id) {
    $file = "img/" . (int) $id . ".jpg";
    return file_exists(__DIR__ . "/" . $file) ? $file . "?v=" . filemtime(__DIR__ . "/" . $file) : "";
}
