<?php
/** RODAKES — Putusan banding sengketa, bersifat final (Pengelola). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_lib.php';
$me = require_role(['pengelola']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $s = one("SELECT s.*, p.deposit, p.denda, p.peminjam_id, p.mitra_id, p.dicairkan FROM sengketa s JOIN pinjaman p ON p.id=s.pinjaman_id WHERE s.id=? AND s.status='banding'", [(int)post('id')]);
    if ($s) {
        $put = trim(post('putusan'));
        if (mb_strlen($put) < 10) { flash('Tulis pertimbangan putusan minimal 10 huruf.', 'err'); redirect('petugas/banding.php'); }
        $pot = post('aksi') === 'ubah' ? max(0, min((int)$s['deposit'] - (int)$s['denda'], (int)post('potongan'))) : (int)$s['potongan'];
        q("UPDATE sengketa SET status='final', banding_putusan=?, potongan=? WHERE id=?", [mb_substr((post('aksi') === 'ubah' ? 'Diubah: ' : 'Dikuatkan: ') . $put, 0, 255), $pot, $s['id']]);
        foreach ([$s['peminjam_id'], $s['mitra_id']] as $uid) notify((int)$uid, 'Putusan banding (final)', $s['kode'] . ': ' . $put . ($pot ? ' Potongan ' . rp($pot) . '.' : ''));
        flash('Banding ' . $s['kode'] . ' diputus final.');
    }
    redirect('petugas/banding.php');
}
$list = all("SELECT s.*, p.kode pkode, p.deposit, p.denda, a.nama alat_nama, b.nama peminjam_nama, m.nama mitra_nama, k.nama pemutus FROM sengketa s JOIN pinjaman p ON p.id=s.pinjaman_id JOIN alat a ON a.id=p.alat_id JOIN users b ON b.id=p.peminjam_id JOIN users m ON m.id=p.mitra_id LEFT JOIN users k ON k.id=s.diputus_oleh WHERE s.status='banding' ORDER BY s.id");
$final = all("SELECT s.kode, s.jenis, s.banding_putusan, s.potongan FROM sengketa s WHERE s.status='final' ORDER BY s.id DESC LIMIT 8");
staff_start('Banding', 'petugas/banding.php');
?>
<div class="page-head"><div style="flex:1"><span class="sub">Pengelola</span><h1>Banding sengketa</h1><span class="sub">Setiap pihak boleh banding satu kali. Putusan Pengelola bersifat final.</span></div></div>
<?php if (!$list): ?><div class="glass card empty rv">Tidak ada banding yang menunggu.</div><?php endif; ?>
<?php foreach ($list as $s): $foto = all('SELECT * FROM foto_kondisi WHERE pinjaman_id=? ORDER BY tahap DESC, id LIMIT 4', [$s['pinjaman_id']]); ?>
<section class="glass card stack rv">
  <div class="row"><span style="flex:1"><small style="font-weight:800;letter-spacing:.12em;color:var(--gold, #B8892A)"><?= e($s['kode']) ?> · <?= e($s['pkode']) ?></small><br><b style="font-size:19px"><?= e($s['jenis']) ?> · <?= e($s['alat_nama']) ?></b><br><small class="muted"><?= e($s['peminjam_nama']) ?> ↔ <?= e($s['mitra_nama']) ?></small></span><?= pill('Banding', 'gold') ?></div>
  <div class="grid g3">
    <div class="glass" style="border-radius:18px;padding:12px"><small style="font-weight:800">LAPORAN</small><p class="small" style="margin:4px 0"><?= nl2br(e($s['deskripsi'])) ?></p><?php if ($s['tanggapan']): ?><small class="muted">Tanggapan: <?= e($s['tanggapan']) ?></small><?php endif; ?></div>
    <div class="glass" style="border-radius:18px;padding:12px"><small style="font-weight:800">KEPUTUSAN AWAL · <?= e($s['pemutus'] ?: 'Admin Keuangan') ?></small><p class="small" style="margin:4px 0"><?= e($s['keputusan']) ?></p><b><?= $s['potongan'] ? 'Potongan ' . rp($s['potongan']) : 'Tanpa potongan' ?></b></div>
    <div class="glass" style="border-radius:18px;padding:12px;background:rgba(226,181,74,.16)"><small style="font-weight:800">ALASAN BANDING</small><p class="small" style="margin:4px 0"><?= nl2br(e($s['banding_alasan'])) ?></p></div>
  </div>
  <?php if ($foto): ?><div class="grid g4"><?php foreach ($foto as $fk) echo berkas($fk['file'], $fk['tahap'] === 'serah' ? 'Saat serah' : 'Saat kembali'); ?></div><?php endif; ?>
  <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>">
    <label class="f">Pertimbangan putusan<textarea class="in" name="putusan" required></textarea></label>
    <div class="row"><label class="f" style="flex:1 1 220px">Potongan baru bila diubah (Rp)<input class="in" type="number" name="potongan" min="0" max="<?= max(0, $s['deposit'] - $s['denda']) ?>" step="5000" value="<?= (int)$s['potongan'] ?>"></label>
      <button class="btn ghost" name="aksi" value="kuatkan">Kuatkan keputusan</button><button class="btn gold" name="aksi" value="ubah">Ubah keputusan</button></div>
  </form>
</section>
<?php endforeach; ?>
<?php if ($final): ?><section class="glass card rv"><b>Putusan final terakhir</b><div class="scroll-x"><table class="tbl"><thead><tr><th>Kode</th><th>Jenis</th><th>Putusan</th><th>Potongan</th></tr></thead><tbody><?php foreach ($final as $r): ?><tr><td><?= e($r['kode']) ?></td><td><?= e($r['jenis']) ?></td><td><small><?= e($r['banding_putusan']) ?></small></td><td><?= rp($r['potongan']) ?></td></tr><?php endforeach; ?></tbody></table></div></section><?php endif; ?>
<?php dash_end(); ?>
