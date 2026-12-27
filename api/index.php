<?php
/**
 * RODAKES — pintu depan: semua permintaan masuk lewat sini (Vercel, Docker, dan php -S).
 * Hanya halaman di daftar ini yang bisa dibuka; berkas lain (includes/, config, database/) selalu 404.
 * Copyright © 2026 RODAKES · mitafbr. All Rights Reserved.
 */
$jalur = trim(rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)), '/');

if (PHP_SAPI === 'cli-server' && !getenv('VERCEL') && str_starts_with($jalur, 'assets/') && is_file(__DIR__ . '/../public/' . $jalur)) {
    return false; // berkas statis saat dijalankan lokal; di Vercel dilayani CDN
}
if (str_starts_with($jalur, 'uploads/')) {
    $_GET['f'] = $jalur;
    $jalur = 'berkas';
}
$jalur = preg_replace('/\.php$/', '', $jalur);

$HALAMAN = [
    '' => 'index', 'index' => 'index', 'katalog' => 'katalog', 'alat' => 'alat', 'login' => 'login', 'daftar' => 'daftar', 'logout' => 'logout',
    'notifikasi' => 'notifikasi', 'privasi' => 'privasi', 'aktivasi' => 'aktivasi', 'berkas' => 'berkas', 'rawat' => 'rawat',
    'peminjam' => 'peminjam/index', 'mitra' => 'mitra/index', 'petugas' => 'petugas/laporan', 'petugas/index' => 'petugas/laporan',
];
foreach (['peminjam/index', 'peminjam/ajukan', 'peminjam/aksi', 'peminjam/bantuan', 'peminjam/bayar', 'peminjam/kartu', 'peminjam/pinjaman', 'peminjam/verifikasi',
          'mitra/index', 'mitra/alat', 'mitra/daftar_alat', 'mitra/mekar', 'mitra/pendapatan', 'mitra/permintaan', 'mitra/serah',
          'petugas/akun', 'petugas/alat', 'petugas/alat_baru', 'petugas/banding', 'petugas/dokter', 'petugas/identitas', 'petugas/laporan',
          'petugas/pembayaran', 'petugas/pencairan', 'petugas/prioritas', 'petugas/sengketa', 'petugas/tarif'] as $h) $HALAMAN[$h] = $h;

if (!isset($HALAMAN[$jalur])) {
    require __DIR__ . '/../includes/bootstrap.php';
    halaman_pesan(404, 'Halaman tidak ditemukan', 'Alamat yang kamu buka tidak ada atau sudah dipindah.');
}
require __DIR__ . '/../' . $HALAMAN[$jalur] . '.php';
