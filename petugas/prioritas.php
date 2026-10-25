<?php
/** RODAKES — Penetapan status Prioritas A/B (Verifikator). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_lib.php';
$me = require_role(['verifikator']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $t = one("SELECT * FROM users WHERE id=? AND prioritas_status='menunggu'", [(int)post('id')]);
    if ($t) {
        $set = post('aksi');
        if (in_array($set, ['A', 'B'], true)) {
            q("UPDATE users SET prioritas=?, prioritas_status='disetujui' WHERE id=?", [$set, $t['id']]);
            notify((int)$t['id'], 'Status Prioritas ' . $set, $set === 'A' ? 'Sewa gratis, ditanggung Dana Sosial RODAKES.' : 'Sewa diskon 50%, selisihnya ditanggung Dana Sosial.');
            flash($t['nama'] . ' ditetapkan Prioritas ' . $set . '.');
        } else {
            q("UPDATE users SET prioritas_status='ditolak' WHERE id=?", [$t['id']]);
            notify((int)$t['id'], 'Pengajuan Prioritas ditolak', mb_substr(post('alasan') ?: 'Dokumen belum memenuhi syarat.', 0, 200));
            flash('Pengajuan ' . $t['nama'] . ' ditolak.');
        }
    }
    redirect('petugas/prioritas.php');
}
$list = all("SELECT * FROM users WHERE prioritas_status='menunggu' ORDER BY id");
$aktif = all("SELECT nama, prioritas, kecamatan FROM users WHERE prioritas IN ('A','B') ORDER BY prioritas, nama");
$dana = (int)val("SELECT COALESCE(SUM(subsidi),0) FROM pinjaman WHERE status NOT IN ('ditolak','dibatalkan','diajukan')");
staff_start('Status Prioritas', 'petugas/prioritas.php');
?>
<div class="page-head"><div style="flex:1"><span class="sub">Verifikator</span><h1>Status Prioritas</h1><span class="sub">A = lansia ≥ 60 th / disabilitas / pemegang KIS-PBI (sewa gratis). B = pemegang KKS / surat keterangan tidak mampu (diskon 50%).</span></div></div>
<div class="grid g3">
  <div class="glass stat hero rv"><small>Dana Sosial tersalurkan</small><b><?= rp($dana) ?></b><small><?= (int)setting('bagi_sosial', 10) ?>% dari setiap sewa</small></div>
  <div class="glass stat rv"><small>Prioritas A aktif</small><b><?= count(array_filter($aktif, fn($r) => $r['prioritas'] === 'A')) ?> orang</b></div>
  <div class="glass stat rv"><small>Prioritas B aktif</small><b><?= count(array_filter($aktif, fn($r) => $r['prioritas'] === 'B')) ?> orang</b></div>
</div>
<div class="grid auto">
  <?php if (!$list): ?><div class="glass card empty rv">Tidak ada pengajuan Prioritas.</div><?php endif; ?>
  <?php foreach ($list as $t): ?>
  <article class="glass card stack rv">
    <div class="row"><span class="ava"><?= e(inisial($t['nama'])) ?></span><span style="flex:1"><b><?= e($t['nama']) ?></b><br><small class="muted"><?= umur($t['tgl_lahir']) ?> · <?= e($t['kecamatan']) ?></small></span><?= pill('Ajukan ' . $t['prioritas_ajuan'], 'gold') ?></div>
    <?= berkas($t['prioritas_dok'], 'Dokumen pendukung') ?>
    <?php if ($t['tgl_lahir'] && (int)umur($t['tgl_lahir']) >= 60): ?><div class="alert ok small">Usia ≥ 60 tahun, memenuhi syarat Prioritas A.</div><?php endif; ?>
    <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $t['id'] ?>">
      <input class="in" name="alasan" placeholder="Alasan bila ditolak" style="min-height:44px">
      <div class="row"><button class="btn danger sm" name="aksi" value="tolak">Tolak</button><button class="btn blue sm" name="aksi" value="B" style="flex:1">Tetapkan B</button><button class="btn green sm" name="aksi" value="A" style="flex:1">Tetapkan A</button></div></form>
  </article>
  <?php endforeach; ?>
</div>
<?php if ($aktif): ?><section class="glass card rv"><b>Penerima Prioritas aktif</b><div class="chips" style="margin-top:10px"><?php foreach ($aktif as $r): ?><span class="chip" style="cursor:default"><?= e($r['nama']) ?> · <?= e($r['prioritas']) ?></span><?php endforeach; ?></div></section><?php endif; ?>
<?php dash_end(); ?>
