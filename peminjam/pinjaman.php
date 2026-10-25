<?php
/** RODAKES — Pinjaman saya (daftar + detail + daftar tunggu). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role(['peminjam']);
$f = get('f', 'semua');
$where = ['semua' => '', 'aktif' => "AND p.status NOT IN ('selesai','ditolak','dibatalkan')", 'selesai' => "AND p.status IN ('selesai','ditolak','dibatalkan')"][$f] ?? '';
$list = all("SELECT p.*, a.nama alat_nama, a.kategori, a.kecamatan, m.nama mitra_nama FROM pinjaman p JOIN alat a ON a.id=p.alat_id JOIN users m ON m.id=p.mitra_id WHERE p.peminjam_id=? $where ORDER BY p.id DESC", [$u['id']]);
$open = (int)get('id');
$tunggu = all('SELECT d.*, a.nama, a.status, (SELECT COUNT(*) FROM daftar_tunggu x WHERE x.alat_id=d.alat_id AND x.id<=d.id) AS posisi FROM daftar_tunggu d JOIN alat a ON a.id=d.alat_id WHERE d.user_id=?', [$u['id']]);
dash_start('Pinjaman saya', 'aqua', menu_peminjam($u), 'peminjam/pinjaman.php', ['switch' => mode_switch('p'), 'who' => 'Level ' . $u['level']]);
?>
<div class="page-head"><div style="flex:1"><h1>Pinjaman saya</h1></div>
  <div class="chips glass" style="padding:5px;border-radius:999px"><?php foreach (['semua' => 'Semua', 'aktif' => 'Aktif', 'selesai' => 'Selesai'] as $k => $l): ?><a class="chip<?= $f === $k ? ' on' : '' ?>" style="border:0" href="?f=<?= $k ?>"><?= $l ?></a><?php endforeach; ?></div>
  <a class="btn pink round" href="<?= base_url('katalog.php') ?>">+ Pinjam alat lain</a></div>
<?php foreach ($tunggu as $t): ?>
  <form method="post" action="<?= base_url('alat.php?id=' . $t['alat_id']) ?>" class="glass card row rv" style="padding:16px 20px"><?= csrf_field() ?><input type="hidden" name="aksi" value="keluar">
    <span class="ava" style="background:linear-gradient(150deg,#5BC3EA,#0D6FA6);color:#fff"><?= (int)$t['posisi'] ?></span>
    <span style="flex:1"><b>Daftar tunggu · <?= e($t['nama']) ?></b><br><small class="muted">Kamu antrean ke-<?= (int)$t['posisi'] ?> · status alat: <?= e(ALAT_STATUS[$t['status']][0] ?? $t['status']) ?></small></span>
    <?php if ($t['status'] === 'tersedia'): ?><a class="btn pink sm" href="<?= base_url('peminjam/ajukan.php?alat=' . $t['alat_id']) ?>">Ambil giliran</a><?php endif; ?>
    <button class="btn ghost sm">Keluar antrean</button></form>
<?php endforeach; ?>
<div class="stack">
  <?php if (!$list): ?><div class="glass card empty">Belum ada pinjaman di sini.</div><?php endif; ?>
  <?php foreach ($list as $p): $isOpen = $open === (int)$p['id']; ?>
    <details class="glass rv" style="border-radius:26px" <?= $isOpen || ($open === 0 && $p === $list[0] && !in_array($p['status'], ['selesai', 'ditolak', 'dibatalkan'], true)) ? 'open' : '' ?>>
      <summary class="row" style="list-style:none;cursor:pointer;padding:16px 18px">
        <span class="ava" style="border-radius:16px;width:48px;height:48px;background:linear-gradient(180deg,#E9F8FE,#A9E3F7);color:var(--teal)"><span style="width:24px;height:24px;display:flex"><?= icon_alat(['nama' => $p['alat_nama'], 'kategori' => $p['kategori']]) ?></span></span>
        <span style="flex:1 1 200px"><b><?= e($p['alat_nama']) ?></b><br><small class="muted"><?= e($p['kode']) ?> · <?= e($p['mitra_nama']) ?> · <?= tgl($p['created_at']) ?></small></span>
        <?= status_pill($p['status']) ?><b style="min-width:100px;text-align:right"><?= rp($p['total']) ?></b>
      </summary>
      <div class="stack" style="padding:0 18px 18px">
        <?= stage_html($p) ?>
        <?php include __DIR__ . '/_aksi.php'; ?>
        <div class="kv"><div><small>Sewa</small><b><?= rp($p['sewa']) ?></b></div><?php if ($p['subsidi']): ?><div><small>Subsidi Dana Sosial</small><b style="color:var(--green)">−<?= rp($p['subsidi']) ?></b></div><?php endif; ?><div><small>Deposit</small><b><?= rp($p['deposit']) ?></b></div><div><small>Layanan + ongkir + kit</small><b><?= rp($p['biaya_layanan'] + $p['ongkir'] + $p['kit']) ?></b></div></div>
      </div>
    </details>
  <?php endforeach; ?>
</div>
<?php dash_end(); ?>
