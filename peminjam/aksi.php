<?php
/** RODAKES — tindakan peminjam: batal, perpanjang, nilai. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role(['peminjam']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('peminjam/index.php');
$p = one('SELECT p.*, a.tarif, a.nama alat_nama FROM pinjaman p JOIN alat a ON a.id=p.alat_id WHERE p.id=? AND p.peminjam_id=?', [(int)post('id'), $u['id']]);
if (!$p) { flash('Pinjaman tidak ditemukan.', 'err'); back(); }

switch (post('aksi')) {
    case 'batal':
        if (!batalkan_pinjaman($p)) { flash('Pinjaman ini sudah dibayar atau selesai, tidak bisa dibatalkan.', 'err'); break; }
        notify((int)$p['mitra_id'], 'Pengajuan dibatalkan', $u['nama'] . ' membatalkan ' . $p['kode'] . '.');
        flash('Pengajuan dibatalkan.');
        break;
    case 'perpanjang': // BR-06: sekali 7 hari, hanya jika tidak ada daftar tunggu
        if ($p['status'] !== 'dipinjam' || $p['diperpanjang']) { flash('Perpanjangan tidak tersedia.', 'err'); break; }
        if (val('SELECT 1 FROM daftar_tunggu WHERE alat_id=?', [$p['alat_id']])) { flash('Ada daftar tunggu untuk alat ini, perpanjangan tidak bisa.', 'err'); break; }
        if (val("SELECT 1 FROM pembayaran WHERE pinjaman_id=? AND jenis='perpanjangan'", [$p['id']])) { flash('Tagihan perpanjangan sudah dibuat. Buka menu Pembayaran.', 'err'); break; }
        $sewa = (int)$p['tarif'] * 7;
        $sub = $p['tipe_tarif'] === 'A' ? $sewa : ($p['tipe_tarif'] === 'B' ? (int)round($sewa / 2) : 0);
        $nom = $sewa - $sub + random_int(101, 999);
        q("INSERT INTO pembayaran (pinjaman_id, jenis, nominal, status) VALUES (?, 'perpanjangan', ?, 'belum_bayar')", [$p['id'], $nom]);
        notify((int)$p['mitra_id'], 'Perpanjangan', $u['nama'] . ' memperpanjang ' . $p['alat_nama'] . ' 7 hari (menunggu bayar).');
        flash('Tagihan perpanjangan ' . rp($nom) . ' dibuat. Bayar supaya jatuh tempo bertambah 7 hari.');
        redirect('peminjam/bayar.php');
    case 'nilai':
        if (!in_array($p['status'], ['dikembalikan', 'selesai'], true)) { flash('Penilaian dibuka setelah alat kembali.', 'err'); break; }
        $s1 = max(1, min(5, (int)post('s1'))); $s2 = max(1, min(5, (int)post('s2')));
        q('INSERT INTO rating (pinjaman_id, dari_id, untuk_id, skor1, skor2, komentar) VALUES (?,?,?,?,?,?) ON CONFLICT DO NOTHING', [$p['id'], $u['id'], $p['mitra_id'], $s1, $s2, mb_substr(post('komentar'), 0, 250)]);
        notify((int)$p['mitra_id'], 'Penilaian baru', 'Kebersihan ' . $p['alat_nama'] . ' dinilai ' . $s1 . '/5.');
        flash('Terima kasih! Penilaianmu membantu peminjam berikutnya.');
        break;
}
back();
