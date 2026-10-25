<?php
/** RODAKES — Beranda Mitra. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role(['peminjam']);
$cair = (int)val("SELECT COALESCE(SUM(nominal),0) FROM pencairan WHERE user_id=? AND jenis='mitra'", [$u['id']]);
$bulan = (int)val("SELECT COALESCE(SUM(nominal),0) FROM pencairan WHERE user_id=? AND jenis='mitra' AND DATE_FORMAT(created_at,'%Y-%m')=DATE_FORMAT(NOW(),'%Y-%m')", [$u['id']]);
$tahan = 0;
foreach (all("SELECT * FROM pinjaman WHERE mitra_id=? AND status IN ('siap_serah','dipinjam','dikembalikan','sengketa')", [$u['id']]) as $p) $tahan += rincian_cair($p)['mitra'];
$terbantu = (int)val('SELECT COALESCE(SUM(terbantu),0) FROM alat WHERE mitra_id=?', [$u['id']]);
$nAlat = (int)val("SELECT COUNT(*) FROM alat WHERE mitra_id=?", [$u['id']]);
$req = all("SELECT p.*, a.nama alat_nama, a.risiko, b.nama peminjam_nama, b.level, b.transaksi_lancar, b.kecamatan FROM pinjaman p JOIN alat a ON a.id=p.alat_id JOIN users b ON b.id=p.peminjam_id WHERE p.mitra_id=? AND p.status='diajukan' ORDER BY p.id", [$u['id']]);
$todo = all("SELECT p.*, a.nama alat_nama FROM pinjaman p JOIN alat a ON a.id=p.alat_id WHERE p.mitra_id=? AND p.status IN ('siap_serah','dipinjam') ORDER BY p.tgl_jatuh_tempo", [$u['id']]);
$kotor = all("SELECT * FROM alat WHERE mitra_id=? AND status='dibersihkan'", [$u['id']]);
$rate = val('SELECT AVG(skor1) FROM rating WHERE untuk_id=?', [$u['id']]);
dash_start('Beranda Mitra', 'emerald', menu_mitra($u), 'mitra/index.php', ['switch' => mode_switch('m'), 'who' => 'Mitra · ' . $u['level']]);
?>
<div class="page-head"><div style="flex:1"><span class="sub">Mode Mitra</span><h1>Kolam alatmu, <?= e(explode(' ', $u['nama'])[0]) ?></h1></div><a class="btn green round" href="<?= base_url('mitra/daftar_alat.php') ?>">+ Daftarkan alat</a></div>
<div class="grid g4">
  <div class="glass stat hero rv"><small>Total sudah cair</small><b><?= rp($cair) ?></b><small><?= e($u['bank'] ? $u['bank'] . ' •••• ' . substr((string)$u['rekening'], -4) : 'rekening belum diisi') ?></small></div>
  <div class="glass stat rv"><small>Ditahan rekening bersama</small><b style="color:var(--teal)"><?= rp($tahan) ?></b><small class="muted">cair setelah alat kembali tanpa sengketa</small></div>
  <div class="glass stat rv"><small>Pendapatan bulan ini</small><b style="color:var(--pink3)"><?= rp($bulan) ?></b><small class="muted"><?= (int)setting('bagi_mitra', 60) ?>% sewa + ongkos antar</small></div>
  <div class="glass stat rv"><small>Jejak kebaikan</small><b style="color:var(--green)"><?= $terbantu ?> orang</b><small class="muted">terbantu oleh <?= $nAlat ?> alatmu<?= $rate ? ' · ★ ' . number_format((float)$rate, 1, ',', '') : '' ?></small></div>
</div>
<div class="row" style="align-items:flex-start;gap:20px">
  <section class="glass card stack rv" style="flex:1 1 380px"><div class="row"><b style="flex:1;font-size:17px">Permintaan masuk</b><a class="small" style="font-weight:800" href="<?= base_url('mitra/permintaan.php') ?>">Kelola →</a></div>
    <?php if (!$req): ?><div class="empty">Belum ada permintaan baru.</div><?php endif; ?>
    <?php foreach ($req as $r): ?><div class="glass" style="border-radius:20px;padding:14px"><div class="row"><span class="ava"><?= e(inisial($r['peminjam_nama'])) ?></span><span style="flex:1"><b><?= e($r['peminjam_nama']) ?></b><br><small class="muted"><?= e($r['kecamatan']) ?> · <?= (int)$r['transaksi_lancar'] ?> transaksi lancar</small></span><?= pill($r['level'], $r['level'] === 'Tunas' ? 'ok' : 'pink') ?></div><p class="small" style="margin:8px 0 0"><?= e($r['alat_nama']) ?> · <?= (int)$r['hari'] ?> hari · <?= $r['cara'] === 'cod' ? 'ketemuan' : 'diantar' ?> · bagianmu <b style="color:var(--green)"><?= rp(bagi((int)$r['sewa'])['mitra'] + $r['ongkir'] + $r['kit']) ?></b></p></div><?php endforeach; ?>
  </section>
  <section class="glass card stack rv" style="flex:1 1 380px"><b style="font-size:17px">Perlu tindakan</b>
    <?php foreach ($todo as $t): ?><a class="glass row" style="border-radius:20px;padding:14px;text-decoration:none;color:inherit" href="<?= base_url('mitra/serah.php') ?>"><span style="flex:1"><b><?= e($t['alat_nama']) ?></b><br><small class="muted"><?= e($t['kode']) ?> · <?= $t['status'] === 'siap_serah' ? 'serahkan ke peminjam (masukkan kode serah)' : 'kembali ' . tgl($t['tgl_jatuh_tempo']) ?></small></span><?= status_pill($t['status']) ?></a><?php endforeach; ?>
    <?php foreach ($kotor as $k): ?><a class="glass row" style="border-radius:20px;padding:14px;text-decoration:none;color:inherit" href="<?= base_url('mitra/mekar.php?alat=' . $k['id']) ?>"><span style="flex:1"><b><?= e($k['nama']) ?></b><br><small class="muted">isi checklist Mekar Bersih supaya tampil lagi</small></span><?= alat_pill('dibersihkan') ?></a><?php endforeach; ?>
    <?php if (!$todo && !$kotor): ?><div class="empty">Semua beres. Kolammu jernih 🌸</div><?php endif; ?>
  </section>
</div>
<?php dash_end(); ?>
