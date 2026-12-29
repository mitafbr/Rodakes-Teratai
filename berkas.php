<?php
/**
 * RODAKES — menyajikan berkas unggahan dari database, dengan pemeriksaan hak akses.
 * Foto alat boleh dilihat umum. KTP, swafoto, surat dokter, bukti bayar, dan lainnya hanya untuk pemilik, admin, dan pihak terkait.
 * Copyright © 2026 RODAKES · mitafbr. All Rights Reserved.
 */
require __DIR__ . '/includes/bootstrap.php';
$jalur = get('f');
if (!preg_match('~^uploads/([a-z_]+)/[A-Za-z0-9_]+\.(jpg|png|webp|pdf)$~', $jalur, $m)) halaman_pesan(404, 'Berkas tidak ditemukan', 'Alamat berkas tidak dikenal.');
$umum = $m[1] === 'alat';
$b = one('SELECT mime, pemilik_id FROM berkas WHERE jalur=?', [$jalur]);
$u = $umum ? null : user();
$boleh = $b && ($umum || ($u && ($u['role'] === 'pengelola' || (int)$b['pemilik_id'] === (int)$u['id'])));
if ($b && !$boleh && $u && $m[1] === 'kondisi') {
    $boleh = (bool)val('SELECT 1 FROM foto_kondisi f JOIN pinjaman p ON p.id=f.pinjaman_id WHERE f.file=? AND (p.peminjam_id=? OR p.mitra_id=?) LIMIT 1', [$jalur, $u['id'], $u['id']]);
}
if (!$boleh) halaman_pesan(404, 'Berkas tidak ditemukan', 'Berkas tidak ada atau bukan untuk akunmu.');

session_write_close();
header_remove('Pragma');
header_remove('Expires');
header('Content-Type: ' . $b['mime']);
header('Content-Disposition: inline');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox");
header('Cache-Control: ' . ($umum ? 'public, max-age=86400, s-maxage=2592000, immutable' : 'private, no-store'));
if ($umum) header_remove('Set-Cookie');
echo base64_decode((string)val("SELECT encode(isi, 'base64') FROM berkas WHERE jalur=?", [$jalur]));
