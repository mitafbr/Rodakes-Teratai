<?php
/** RODAKES — Permintaan pinjam masuk (Mitra). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role(['peminjam']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $p = one("SELECT * FROM pinjaman WHERE id=? AND mitra_id=? AND status IN ('diajukan','cek_dokter','menunggu_bayar')", [(int)post('id'), $u['id']]);
    if ($p && post('aksi') === 'batal') {
        if (batalkan_pinjaman($p)) { notify((int)$p['peminjam_id'], 'Pinjaman dibatalkan Mitra', $p['kode'] . ' dibatalkan sebelum dibayar.'); flash('Pinjaman ' . $p['kode'] . ' dibatalkan.'); }
        redirect('mitra/permintaan.php');
    }
    if ($p && $p['status'] !== 'diajukan') $p = null;
    if (!$p) { flash('Permintaan sudah diproses.', 'err'); redirect('mitra/permintaan.php'); }
    if (post('aksi') === 'terima') {
        db()->beginTransaction();
        $status = val('SELECT status FROM alat WHERE id=? FOR UPDATE', [$p['alat_id']]);   // kunci: satu alat hanya untuk satu peminjam
        if ($status !== 'tersedia' || alat_terpakai((int)$p['alat_id'])) { db()->rollBack(); flash('Alat ini sudah kamu janjikan ke peminjam lain atau sedang tidak tersedia. Selesaikan dulu, atau tolak permintaan ini.', 'err'); redirect('mitra/permintaan.php'); }
        lanjut_setelah_terima($p);
        db()->commit();
        notify((int)$p['peminjam_id'], 'Permintaan diterima', 'Mitra menerima ' . $p['kode'] . '.');
        flash('Diterima. ' . ($p['dokter_status'] === 'menunggu' ? 'Menunggu Admin memeriksa surat dokter.' : 'Peminjam diminta membayar ke rekening bersama.'));
    } else {
        $al = mb_substr(post('alasan') ?: 'Alat sedang tidak bisa dipinjamkan', 0, 255);
        q("UPDATE pinjaman SET status='ditolak', alasan_tolak=? WHERE id=?", [$al, $p['id']]);
        notify((int)$p['peminjam_id'], 'Permintaan ditolak', $p['kode'] . ': ' . $al);
        flash('Permintaan ditolak.');
    }
    redirect('mitra/permintaan.php');
}
$list = all("SELECT p.*, a.nama alat_nama, a.risiko, b.nama peminjam_nama, b.level, b.transaksi_lancar, b.kecamatan, b.strike,
             (SELECT AVG(skor1) FROM rating r WHERE r.untuk_id=b.id) AS rate
             FROM pinjaman p JOIN alat a ON a.id=p.alat_id JOIN users b ON b.id=p.peminjam_id WHERE p.mitra_id=? AND p.status IN ('diajukan','cek_dokter','menunggu_bayar','verifikasi_bayar') ORDER BY (p.status='diajukan') DESC, p.id DESC", [$u['id']]);
dash_start('Permintaan', 'emerald', menu_mitra($u), 'mitra/permintaan.php', ['switch' => mode_switch('m'), 'who' => 'Mitra · ' . $u['level']]);
?>
<div class="page-head"><div style="flex:1"><h1>Permintaan pinjam</h1><span class="sub">Identitas peminjam sudah diverifikasi RODAKES. Level Tunas hanya bisa meminjam alat risiko rendah.</span></div></div>
<div class="grid auto">
  <?php if (!$list): ?><div class="glass card empty">Belum ada permintaan.</div><?php endif; ?>
  <?php foreach ($list as $r): ?>
    <article class="glass card stack rv">
      <div class="row"><span class="ava"><?= e(inisial($r['peminjam_nama'])) ?></span><span style="flex:1"><b><?= e($r['peminjam_nama']) ?></b><br><small class="muted"><?= e($r['kecamatan']) ?> · <?= (int)$r['transaksi_lancar'] ?> lancar<?= $r['rate'] ? ' · ★' . number_format((float)$r['rate'], 1, ',', '') : '' ?><?= $r['strike'] ? ' · ' . (int)$r['strike'] . ' strike' : '' ?></small></span><?= pill($r['level'], 'pink') ?></div>
      <div class="kv"><div><small>Alat</small><b><?= e($r['alat_nama']) ?></b></div><div><small>Lama</small><b><?= (int)$r['hari'] ?> hari</b></div><div><small>Serah terima</small><b><?= $r['cara'] === 'cod' ? 'Ketemuan' : 'Antar zona ' . (int)$r['zona'] ?></b></div><div><small>Bagianmu</small><b style="color:var(--green)"><?= rp(bagi((int)$r['sewa'])['mitra'] + $r['ongkir'] + $r['kit']) ?></b></div></div>
      <small class="muted">📍 <?= e($r['tempat']) ?> · <?= e($r['waktu_temu']) ?></small>
      <?php if ($r['risiko'] === 'tinggi'): ?><div class="alert gold small">Risiko tinggi · surat dokter: <b><?= ['menunggu' => 'sedang diperiksa Admin', 'sah' => 'sah', 'ditolak' => 'ditolak', 'tidak_perlu' => '-'][$r['dokter_status']] ?></b></div><?php endif; ?>
      <?php if ($r['status'] === 'diajukan'): ?>
        <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
          <input class="in" name="alasan" placeholder="Alasan bila menolak" style="flex:1 1 180px;min-height:44px">
          <button class="btn danger sm" name="aksi" value="tolak">Tolak</button><button class="btn green sm" name="aksi" value="terima">Terima</button></form>
      <?php else: ?><div class="row"><?= status_pill($r['status']) ?><?php if ($r['status'] !== 'verifikasi_bayar'): ?><form method="post" style="margin-left:auto"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn ghost sm" name="aksi" value="batal">Batalkan</button></form><?php endif; ?></div><?php endif; ?>
    </article>
  <?php endforeach; ?>
</div>
<?php dash_end(); ?>
