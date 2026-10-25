<?php
/** RODAKES — Verifikasi alat baru dari Mitra (Verifikator). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_lib.php';
$me = require_role(['verifikator']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = one("SELECT * FROM alat WHERE id=? AND status='verifikasi'", [(int)post('id')]);
    if ($a) {
        $ok = post('aksi') === 'setuju';
        $cat = mb_substr(post('catatan'), 0, 255);
        if (!$ok && $cat === '') { flash('Tulis alasan penolakan untuk Mitra.', 'err'); redirect('petugas/alat_baru.php'); }
        q('UPDATE alat SET status=?, catatan_verif=? WHERE id=?', [$ok ? 'tersedia' : 'ditolak', $cat ?: null, $a['id']]);
        notify((int)$a['mitra_id'], $ok ? 'Alat tampil di katalog' : 'Alat belum lolos', $a['nama'] . ($ok ? ' (' . $a['kode'] . ') sudah tersedia untuk dipinjam.' : ': ' . $cat));
        flash($a['nama'] . ($ok ? ' disetujui & tampil di katalog.' : ' ditolak.'));
    }
    redirect('petugas/alat_baru.php');
}
$list = all("SELECT a.*, u.nama mitra_nama, u.level, u.status_verif FROM alat a JOIN users u ON u.id=a.mitra_id WHERE a.status='verifikasi' ORDER BY a.created_at");
$riwayat = all("SELECT a.*, u.nama mitra_nama FROM alat a JOIN users u ON u.id=a.mitra_id WHERE a.status IN ('ditolak') OR (a.status<>'verifikasi' AND a.created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)) ORDER BY a.id DESC LIMIT 10");
staff_start('Alat baru', 'petugas/alat_baru.php');
?>
<div class="page-head"><div style="flex:1"><span class="sub">Verifikator</span><h1>Verifikasi alat baru</h1><span class="sub">Cek foto asli (ada kode verifikasi di kertas), kelayakan, dan larangan alat sekali pakai/obat (BR-12).</span></div></div>
<?php if (!$list): ?><div class="glass card empty rv">Tidak ada alat yang menunggu verifikasi. ✨</div><?php endif; ?>
<?php foreach ($list as $a): $max = (int)setting('max_' . $a['kategori'], 10000); ?>
<section class="glass card stack rv">
  <div class="row"><span style="flex:1"><small style="font-weight:800;letter-spacing:.12em;color:var(--blue)"><?= e($a['kode']) ?> · <?= e(strtoupper($a['kategori'])) ?></small><br><b style="font-size:20px"><?= e($a['nama']) ?></b> <small class="muted"><?= e($a['merek']) ?></small></span><?= pill('Risiko ' . $a['risiko'], $a['risiko'] === 'tinggi' ? 'err' : 'ok') ?></div>
  <div class="grid g4"><?= berkas($a['foto1'], 'Depan') ?><?= berkas($a['foto2'], 'Samping') ?><?= berkas($a['foto3'], 'Detail') ?><?= berkas($a['foto4'], 'Kode + alat') ?></div>
  <?php if ($a['video']): ?><div style="max-width:360px"><?= berkas($a['video'], 'Video') ?></div><?php endif; ?>
  <div class="kv"><div><small>Kode verifikasi yang harus terlihat</small><b style="color:var(--pink3);letter-spacing:.08em"><?= e($a['kode_verif']) ?></b></div><div><small>Mitra</small><b><?= e($a['mitra_nama']) ?></b> <small class="muted"><?= e($a['level']) ?> · <?= e($a['status_verif']) ?></small></div><div><small>Tarif / hari</small><b <?= $a['tarif'] > $max ? 'style="color:#B33"' : '' ?>><?= rp($a['tarif']) ?></b> <small class="muted">maks <?= rp($max) ?></small></div><div><small>Deposit</small><b><?= rp($a['deposit']) ?></b></div><div><small>Lokasi</small><b><?= e($a['kecamatan']) ?></b></div><div><small>Komponen sekali pakai</small><b><?= $a['kit_opsi'] === 'disediakan' ? 'Disediakan ' . rp($a['harga_kit']) : 'Dibeli peminjam' ?></b></div></div>
  <?php if ($a['deskripsi']): ?><p class="small" style="margin:0"><?= nl2br(e($a['deskripsi'])) ?></p><?php endif; ?>
  <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>">
    <input class="in" name="catatan" placeholder="Alasan bila ditolak (mis. kode verifikasi tidak terlihat)" style="flex:1 1 260px;min-height:46px">
    <button class="btn danger" name="aksi" value="tolak">Tolak</button><button class="btn green" name="aksi" value="setuju">Setujui & tampilkan</button></form>
</section>
<?php endforeach; ?>
<?php if ($riwayat): ?><section class="glass card rv"><b>Riwayat 30 hari</b><div class="scroll-x"><table class="tbl"><thead><tr><th>Kode</th><th>Alat</th><th>Mitra</th><th>Status</th><th>Catatan</th></tr></thead><tbody>
  <?php foreach ($riwayat as $r): ?><tr><td><?= e($r['kode']) ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['mitra_nama']) ?></td><td><?= alat_pill($r['status']) ?></td><td><small><?= e($r['catatan_verif']) ?></small></td></tr><?php endforeach; ?>
</tbody></table></div></section><?php endif; ?>
<?php dash_end(); ?>
