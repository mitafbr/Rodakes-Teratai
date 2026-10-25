<?php
/** RODAKES — Pemeriksaan surat dokter untuk alat risiko tinggi (Verifikator). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_lib.php';
$me = require_role(['verifikator']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $p = one("SELECT * FROM pinjaman WHERE id=? AND dokter_status='menunggu'", [(int)post('id')]);
    if ($p) {
        if (post('aksi') === 'sah') {
            q("UPDATE pinjaman SET dokter_status='sah' WHERE id=?", [$p['id']]);
            $p['dokter_status'] = 'sah';
            if ($p['status'] === 'cek_dokter') lanjut_setelah_terima($p); // BR-08: lanjut ke pembayaran
            notify((int)$p['peminjam_id'], 'Surat dokter sah', 'Surat dokter untuk ' . $p['kode'] . ' sudah diperiksa.');
            flash('Surat dokter ' . $p['kode'] . ' dinyatakan sah.');
        } else {
            $al = mb_substr(post('alasan') ?: 'Surat dokter tidak dapat diverifikasi', 0, 255);
            q("UPDATE pinjaman SET dokter_status='ditolak', status='ditolak', alasan_tolak=? WHERE id=?", [$al, $p['id']]);
            notify((int)$p['peminjam_id'], 'Surat dokter ditolak', $p['kode'] . ': ' . $al . '. Ajukan ulang dengan surat yang valid.');
            notify((int)$p['mitra_id'], 'Pinjaman batal', $p['kode'] . ' dibatalkan karena surat dokter tidak valid.');
            flash('Surat dokter ditolak, pinjaman dibatalkan.');
        }
    }
    redirect('petugas/dokter.php');
}
$list = all("SELECT p.*, a.nama alat_nama, a.kategori, b.nama peminjam_nama, b.tgl_lahir, b.kecamatan, m.nama mitra_nama FROM pinjaman p JOIN alat a ON a.id=p.alat_id JOIN users b ON b.id=p.peminjam_id JOIN users m ON m.id=p.mitra_id WHERE p.dokter_status='menunggu' ORDER BY p.created_at");
staff_start('Surat dokter', 'petugas/dokter.php');
?>
<div class="page-head"><div style="flex:1"><span class="sub">Verifikator</span><h1>Surat dokter</h1><span class="sub">Wajib untuk alat risiko tinggi (BR-08). Periksa nama pasien, tanggal maksimal 30 hari, nama & SIP dokter, serta jenis alat yang disarankan.</span></div></div>
<div class="grid auto">
  <?php if (!$list): ?><div class="glass card empty rv">Tidak ada surat dokter yang menunggu.</div><?php endif; ?>
  <?php foreach ($list as $p): ?>
    <article class="glass card stack rv">
      <div class="row"><b style="flex:1"><?= e($p['kode']) ?></b><?= status_pill($p['status']) ?></div>
      <?= berkas($p['surat_dokter'], 'Surat dokter') ?>
      <div class="kv"><div><small>Pasien / peminjam</small><b><?= e($p['peminjam_nama']) ?></b> <small class="muted"><?= umur($p['tgl_lahir']) ?></small></div><div><small>Alat</small><b><?= e($p['alat_nama']) ?></b></div><div><small>Lama</small><b><?= (int)$p['hari'] ?> hari</b></div><div><small>Mitra</small><b><?= e($p['mitra_nama']) ?></b></div></div>
      <details><summary class="small" style="font-weight:800;cursor:pointer;color:var(--blue)">Daftar periksa</summary><ul class="small" style="margin:6px 0 0;padding-left:18px;line-height:1.7"><li>Nama pasien sama dengan akun</li><li>Diterbitkan ≤ 30 hari</li><li>Ada nama dokter, SIP, stempel/tanda tangan</li><li>Menyebut alat/terapi yang sesuai</li></ul></details>
      <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>">
        <input class="in" name="alasan" placeholder="Alasan bila ditolak" style="min-height:44px">
        <div class="row"><button class="btn danger sm" name="aksi" value="tolak">Tolak</button><button class="btn green sm" name="aksi" value="sah" style="flex:1">Sah, lanjutkan</button></div></form>
    </article>
  <?php endforeach; ?>
</div>
<?php dash_end(); ?>
