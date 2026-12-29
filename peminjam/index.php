<?php
/** RODAKES — Beranda Peminjam. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role(['peminjam']);

$aktif = all("SELECT p.*, a.nama alat_nama, a.kategori, a.risiko, a.tarif, m.nama mitra_nama, a.kecamatan
              FROM pinjaman p JOIN alat a ON a.id=p.alat_id JOIN users m ON m.id=p.mitra_id
              WHERE p.peminjam_id=? AND p.status NOT IN ('selesai','ditolak','dibatalkan') ORDER BY p.id DESC", [$u['id']]);
$riwayat = all("SELECT p.*, a.nama alat_nama FROM pinjaman p JOIN alat a ON a.id=p.alat_id WHERE p.peminjam_id=? ORDER BY p.id DESC LIMIT 5", [$u['id']]);
$total = (int)val("SELECT COUNT(*) FROM pinjaman WHERE peminjam_id=? AND status NOT IN ('ditolak','dibatalkan')", [$u['id']]);
$depTahan = (int)val("SELECT COALESCE(SUM(deposit),0) FROM pinjaman WHERE peminjam_id=? AND status IN ('siap_serah','dipinjam','dikembalikan','sengketa')", [$u['id']]);
$hemat = (int)val("SELECT COALESCE(SUM(a.deposit*8 - p.sewa),0) FROM pinjaman p JOIN alat a ON a.id=p.alat_id WHERE p.peminjam_id=? AND p.status='selesai'", [$u['id']]);
$kebersihan = val('SELECT AVG(skor1) FROM rating WHERE dari_id=?', [$u['id']]);
$notif = all('SELECT * FROM notifikasi WHERE user_id=? ORDER BY id DESC LIMIT 4', [$u['id']]);
$next = ['Tunas' => 3, 'Kuncup' => 5, 'Mekar' => 5][$u['level']];
$prog = min(100, (int)round($u['transaksi_lancar'] / $next * 100));
$jam = (int)date('G'); $salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 19 ? 'Selamat sore' : 'Selamat malam'));

dash_start('Beranda', 'aqua', menu_peminjam($u), 'peminjam/index.php', ['switch' => mode_switch('p'), 'who' => 'Level ' . $u['level']]);
?>
<?php if ($u['status_verif'] !== 'disetujui'): ?><div class="alert gold glass rv">Akunmu <b><?= $u['status_verif'] === 'ditolak' ? 'ditolak' : 'sedang diverifikasi' ?></b>. <?= e($u['catatan_verif'] ?: 'Admin sedang mencocokkan KTP dan selfie. Kamu belum bisa meminjam sampai disetujui.') ?><?php if ($u['status_verif'] === 'ditolak'): ?> <a href="<?= base_url('peminjam/verifikasi.php') ?>">Kirim ulang foto KTP & selfie →</a><?php endif; ?></div><?php endif; ?>
<div class="glass card row rv" style="gap:24px;padding:26px 28px">
  <div style="flex:1 1 340px"><span class="small muted" style="font-weight:600"><?= $salam ?>,</span><h1 style="font-size:34px;font-weight:800;margin:4px 0 8px"><?= e($u['nama']) ?></h1>
    <p class="muted" style="margin:0;line-height:1.55"><?php if ($aktif): $a0 = $aktif[0]; ?><?= e($a0['alat_nama']) ?> · <?= status_pill($a0['status']) ?><?php if ($a0['status'] === 'dipinjam'): $sisa = (int)ceil((strtotime($a0['tgl_jatuh_tempo']) - time()) / 86400); ?> · sisa <b style="color:var(--pink3)"><?= max(0, $sisa) ?> hari</b><?php endif; ?><?php else: ?>Belum ada pinjaman aktif. <a href="<?= base_url('katalog.php') ?>">Cari alat →</a><?php endif; ?></p></div>
  <div class="glass" style="flex:0 1 320px;padding:16px 18px;border-radius:24px">
    <div class="row" style="justify-content:space-between"><b class="small">Level kepercayaan</b><?= pill($u['level'], 'pink') ?></div>
    <div style="height:10px;border-radius:999px;background:rgba(15,92,99,.12);overflow:hidden;margin:10px 0"><span style="display:block;width:<?= $prog ?>%;height:100%;border-radius:999px;background:linear-gradient(90deg,#2F8F6B,#E8779F);transition:width 1.4s var(--ease)"></span></div>
    <small class="muted"><?= (int)$u['transaksi_lancar'] ?> transaksi lancar<?= $u['level'] !== 'Mekar' ? ' · menuju ' . ($u['level'] === 'Tunas' ? 'Kuncup' : 'Mekar') . ' di ' . $next : ' · level tertinggi' ?> · deposit <?= deposit_pct($u['level']) ?>%</small>
  </div>
</div>

<div class="row" style="align-items:stretch;gap:20px">
  <section class="glass card rv" style="flex:1 1 340px;position:relative;min-height:380px">
    <b>Ringkasanku</b>
    <div style="position:absolute;left:50%;top:52%;width:230px;transform:translate(-50%,-50%)"><?= lotus('top', '', false) ?></div>
    <div style="position:absolute;left:50%;top:78%;transform:translate(-50%,-50%);background:rgba(255,255,255,.8);padding:6px 16px;border-radius:999px;text-align:center"><b style="font-size:22px;color:#5A4210"><?= $total ?></b> <small style="font-weight:700;color:#5A4210">kali pinjam</small></div>
    <div class="glass stat" style="position:absolute;left:18px;top:56px"><small>Pinjaman aktif</small><b style="color:var(--pink3)"><?= count($aktif) ?> alat</b></div>
    <div class="glass stat" style="position:absolute;right:18px;top:56px;text-align:right"><small>Deposit ditahan</small><b style="color:var(--teal)"><?= rp($depTahan) ?></b></div>
    <div class="glass stat" style="position:absolute;left:18px;bottom:18px"><small>Hemat dibanding beli</small><b style="color:var(--green)"><?= rp(max(0, $hemat)) ?></b></div>
    <div class="glass stat" style="position:absolute;right:18px;bottom:18px;text-align:right"><small>Nilai yang kuberi</small><b style="color:#6B5114"><?= $kebersihan ? number_format((float)$kebersihan, 1, ',', '') . ' / 5' : '–' ?></b></div>
  </section>
  <section class="stack" style="flex:2 1 520px">
    <?php if (!$aktif): ?><div class="glass card empty rv">Kolam masih tenang. <a class="btn pink round" style="margin-top:12px" href="<?= base_url('katalog.php') ?>">Cari alat</a></div><?php endif; ?>
    <?php foreach ($aktif as $p): ?>
      <div class="glass card stack rv">
        <div class="row"><span class="ava" style="border-radius:18px;width:56px;height:56px;background:linear-gradient(180deg,#E9F8FE,#A9E3F7);color:var(--teal)"><span style="width:28px;height:28px;display:flex"><?= icon_alat(['nama' => $p['alat_nama'], 'kategori' => $p['kategori']]) ?></span></span>
          <div style="flex:1"><small class="muted"><?= e($p['kode']) ?> · Mitra <?= e($p['mitra_nama']) ?> (<?= e($p['kecamatan']) ?>)</small><h2 style="font-size:21px;font-weight:800"><?= e($p['alat_nama']) ?></h2></div><?= status_pill($p['status']) ?></div>
        <?= stage_html($p) ?>
        <?php include __DIR__ . '/_aksi.php'; ?>
      </div>
    <?php endforeach; ?>
  </section>
</div>

<div class="row" style="align-items:stretch;gap:20px">
  <section class="glass card rv" style="flex:2 1 520px"><div class="row" style="justify-content:space-between;margin-bottom:8px"><b>Riwayat pinjaman</b><a class="small" style="font-weight:800" href="<?= base_url('peminjam/pinjaman.php') ?>">Lihat semua →</a></div>
    <div class="scroll-x"><table class="tbl"><thead><tr><th>Alat</th><th>Dibuat</th><th>Status</th><th style="text-align:right">Total</th></tr></thead><tbody>
      <?php foreach ($riwayat as $r): ?><tr><td><b><?= e($r['alat_nama']) ?></b><br><small class="muted"><?= e($r['kode']) ?></small></td><td><?= tgl($r['created_at']) ?></td><td><?= status_pill($r['status']) ?></td><td style="text-align:right;font-weight:700"><?= rp($r['total']) ?></td></tr><?php endforeach; ?>
      <?php if (!$riwayat): ?><tr><td colspan="4" class="empty">Belum ada riwayat.</td></tr><?php endif; ?>
    </tbody></table></div>
  </section>
  <section class="glass card stack rv" style="flex:1 1 300px"><b>Kabar terbaru</b>
    <?php foreach ($notif as $n): ?><div class="row" style="align-items:flex-start;gap:10px"><span style="width:10px;height:10px;margin-top:6px;border-radius:50%;background:<?= $n['dibaca'] ? '#BFD3D1' : 'var(--pink)' ?>;flex:none"></span><span class="small"><b><?= e($n['judul']) ?></b><br><span class="muted"><?= e($n['isi']) ?></span></span></div><?php endforeach; ?>
    <?php if (!$notif): ?><span class="small muted">Belum ada kabar.</span><?php endif; ?>
    <a class="small" style="font-weight:800" href="<?= base_url('notifikasi.php') ?>">Semua notifikasi →</a>
  </section>
</div>
<?php dash_end(); ?>
