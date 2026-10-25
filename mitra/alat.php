<?php
/** RODAKES — Alat saya (tarif, tampil/sembunyi, riwayat per unit). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role(['peminjam']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = one('SELECT * FROM alat WHERE id=? AND mitra_id=?', [(int)post('id'), $u['id']]);
    if ($a) {
        if (post('aksi') === 'tarif') {
            $max = (int)setting('max_' . $a['kategori'], 10000);
            $t = max(1000, min($max, (int)post('tarif')));
            q('UPDATE alat SET tarif=? WHERE id=?', [$t, $a['id']]);
            flash('Tarif ' . $a['nama'] . ' jadi ' . rp($t) . '/hari' . ((int)post('tarif') > $max ? ' (batas kategori ' . rp($max) . ')' : '') . '.');
        } elseif (post('aksi') === 'tampil' && in_array($a['status'], ['tersedia', 'nonaktif'], true)) {
            $new = $a['status'] === 'tersedia' ? 'nonaktif' : 'tersedia';
            q('UPDATE alat SET status=? WHERE id=?', [$new, $a['id']]);
            flash($a['nama'] . ($new === 'tersedia' ? ' tampil lagi di katalog.' : ' disembunyikan dari katalog.'));
        }
    }
    redirect('mitra/alat.php');
}
$list = all('SELECT a.*, (SELECT COUNT(*) FROM pinjaman p WHERE p.alat_id=a.id AND p.status NOT IN ("ditolak","dibatalkan")) n FROM alat a WHERE a.mitra_id=? ORDER BY a.id DESC', [$u['id']]);
dash_start('Alat saya', 'emerald', menu_mitra($u), 'mitra/alat.php', ['switch' => mode_switch('m'), 'who' => 'Mitra · ' . $u['level']]);
?>
<div class="page-head"><div style="flex:1"><h1>Alat saya</h1><span class="sub">Tarif kamu yang tentukan, dalam batas wajar per kategori (BR-01).</span></div><a class="btn green round" href="<?= base_url('mitra/daftar_alat.php') ?>">+ Daftarkan alat</a></div>
<div class="grid auto">
  <?php if (!$list): ?><div class="glass card empty">Belum ada alat. Daftarkan alat pertamamu!</div><?php endif; ?>
  <?php foreach ($list as $a): $hist = all("SELECT p.kode, p.created_at, p.hari, p.status, b.nama, (SELECT skor1 FROM rating r WHERE r.pinjaman_id=p.id AND r.untuk_id=p.mitra_id LIMIT 1) s FROM pinjaman p JOIN users b ON b.id=p.peminjam_id WHERE p.alat_id=? AND p.status NOT IN ('ditolak','dibatalkan') ORDER BY p.id DESC LIMIT 6", [$a['id']]); ?>
    <div class="glass card stack rv">
      <div class="alat-img" style="height:130px"><?= alat_pill($a['status']) ?><?php if ($a['foto1']): ?><?= foto_alat($a['foto1'], 'Foto ' . $a['nama']) ?><?php else: ?><span class="ico"><?= icon_alat($a) ?></span><?php endif; ?></div>
      <div class="row" style="justify-content:space-between"><b style="font-size:16px"><?= e($a['nama']) ?></b><small class="muted"><?= e($a['kode']) ?></small></div>
      <small class="muted">dipinjam <?= (int)$a['n'] ?> kali · terbantu <?= (int)$a['terbantu'] ?> orang<?= $a['status'] === 'verifikasi' ? ' · menunggu cek Verifikator' : '' ?><?= $a['status'] === 'ditolak' ? ' · ' . e($a['catatan_verif']) : '' ?></small>
      <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><input type="hidden" name="aksi" value="tarif">
        <span class="small" style="font-weight:700;flex:1">Tarif/hari</span><input class="in" type="number" name="tarif" step="500" min="1000" max="<?= (int)setting('max_' . $a['kategori'], 10000) ?>" value="<?= (int)$a['tarif'] ?>" style="width:120px;min-height:42px"><button class="btn sm">Simpan</button></form>
      <small class="muted">Batas kategori <?= e($a['kategori']) ?>: <?= rp(setting('max_' . $a['kategori'], 10000)) ?></small>
      <?php if (in_array($a['status'], ['tersedia', 'nonaktif'], true)): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><input type="hidden" name="aksi" value="tampil"><button class="btn <?= $a['status'] === 'tersedia' ? 'ghost' : 'green' ?> sm block"><?= $a['status'] === 'tersedia' ? 'Sembunyikan dari katalog' : 'Tampilkan lagi di katalog' ?></button></form>
      <?php endif; ?>
      <details><summary class="small" style="font-weight:800;color:var(--blue);cursor:pointer">Riwayat unit (<?= count($hist) ?>)</summary>
        <div class="stack" style="gap:6px;margin-top:8px;border-left:3px solid #F2A7C0;padding-left:10px"><?php foreach ($hist as $h): ?><small><b><?= tgl($h['created_at']) ?></b> · <?= e($h['nama']) ?> · <?= (int)$h['hari'] ?> hari · <?= e(STATUS_LABEL[$h['status']][0]) ?><?= $h['s'] ? ' · bersih ' . (int)$h['s'] . '/5' : '' ?></small><?php endforeach; ?><?php if (!$hist): ?><small class="muted">Belum pernah dipinjam.</small><?php endif; ?></div></details>
    </div>
  <?php endforeach; ?>
</div>
<?php dash_end(); ?>
