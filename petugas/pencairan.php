<?php
/** RODAKES — Pencairan dana Mitra & pengembalian deposit (Admin Keuangan). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_lib.php';
$me = require_role(['keuangan']);
$SIAP = "SELECT p.*, a.nama alat_nama, m.nama mitra_nama, m.bank mbank, m.rekening mrek, b.nama peminjam_nama, b.bank bbank, b.rekening brek
         FROM pinjaman p JOIN alat a ON a.id=p.alat_id JOIN users m ON m.id=p.mitra_id JOIN users b ON b.id=p.peminjam_id
         WHERE p.status='dikembalikan' AND p.dicairkan=0 AND p.id NOT IN (SELECT pinjaman_id FROM sengketa WHERE status IN ('bukti','banding'))";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ids = array_map('intval', (array)($_POST['ids'] ?? []));
    $n = 0;
    foreach ($ids as $id) {
        $p = one($SIAP . ' AND p.id=?', [$id]);
        if (!$p) continue;
        $r = rincian_cair($p);
        db()->beginTransaction();
        try {
            q("INSERT INTO pencairan (pinjaman_id,user_id,jenis,nominal,dibuat_oleh) VALUES (?,?, 'mitra', ?, ?)", [$p['id'], $p['mitra_id'], $r['mitra'], $me['id']]);
            if ($r['deposit'] > 0) q("INSERT INTO pencairan (pinjaman_id,user_id,jenis,nominal,dibuat_oleh) VALUES (?,?, 'deposit', ?, ?)", [$p['id'], $p['peminjam_id'], $r['deposit'], $me['id']]);
            q("UPDATE pinjaman SET status='selesai', dicairkan=1 WHERE id=?", [$p['id']]);
            if (!$p['denda'] && !$r['potongan']) q('UPDATE users SET transaksi_lancar=transaksi_lancar+1 WHERE id=?', [$p['peminjam_id']]); // BR-13
            db()->commit();
        } catch (Throwable $e) { db()->rollBack(); flash('Gagal mencairkan ' . $p['kode'] . ': ' . $e->getMessage(), 'err'); continue; }
        naik_level((int)$p['peminjam_id']);
        notify((int)$p['mitra_id'], 'Dana cair 💸', rp($r['mitra']) . ' untuk ' . $p['kode'] . ' dikirim ke ' . ($p['mbank'] ?: 'rekeningmu') . '.');
        notify((int)$p['peminjam_id'], 'Deposit kembali', $r['deposit'] > 0 ? 'Deposit ' . rp($r['deposit']) . ' untuk ' . $p['kode'] . ' sudah dikembalikan.' : 'Deposit ' . $p['kode'] . ' habis untuk denda/potongan.');
        $n++;
    }
    flash($n ? $n . ' transaksi dicairkan.' : 'Pilih transaksi yang akan dicairkan.', $n ? 'ok' : 'err');
    redirect('petugas/pencairan.php');
}
$list = all($SIAP . ' ORDER BY p.tgl_kembali');
$tahan = all("SELECT p.kode, a.nama alat_nama, s.kode skode, s.status sstatus FROM pinjaman p JOIN alat a ON a.id=p.alat_id JOIN sengketa s ON s.pinjaman_id=p.id WHERE p.dicairkan=0 AND s.status IN ('bukti','banding')");
$riwayat = all("SELECT c.*, p.kode, u.nama FROM pencairan c JOIN pinjaman p ON p.id=c.pinjaman_id JOIN users u ON u.id=c.user_id ORDER BY c.id DESC LIMIT 12");
staff_start('Pencairan & deposit', 'petugas/pencairan.php');
?>
<div class="page-head"><div style="flex:1"><span class="sub">Admin Keuangan</span><h1>Pencairan & deposit</h1><span class="sub">Cair setelah alat kembali dan tidak ada sengketa terbuka. Mitra: <?= (int)setting('bagi_mitra', 60) ?>% sewa + antar + kit + denda. Peminjam: deposit − denda − potongan.</span></div></div>
<form method="post" class="glass card stack rv"><?= csrf_field() ?>
  <div class="row"><b style="flex:1;font-size:17px">Siap dicairkan (<?= count($list) ?>)</b><?php if ($list): ?><label class="small row" style="font-weight:700;gap:6px"><input type="checkbox" onclick="this.form.querySelectorAll('[name=\'ids[]\']').forEach(c=>c.checked=this.checked)" style="accent-color:#1E6B4E">pilih semua</label><button class="btn green">Cairkan yang dipilih</button><?php endif; ?></div>
  <div class="scroll-x"><table class="tbl"><thead><tr><th></th><th>Transaksi</th><th>Bagian Mitra</th><th>Deposit kembali</th><th>Pembagian sewa</th></tr></thead><tbody>
    <?php foreach ($list as $p): $r = rincian_cair($p); ?><tr>
      <td><input type="checkbox" name="ids[]" value="<?= $p['id'] ?>" style="width:20px;height:20px;accent-color:#1E6B4E"></td>
      <td><b><?= e($p['alat_nama']) ?></b><br><small class="muted"><?= e($p['kode']) ?> · kembali <?= tgl($p['tgl_kembali']) ?><?= $p['denda'] ? ' · denda ' . rp($p['denda']) : '' ?></small></td>
      <td><b style="color:var(--green)"><?= rp($r['mitra']) ?></b><br><small class="muted"><?= e($p['mitra_nama']) ?> · <?= e($p['mbank'] ?: 'rek. belum diisi') ?> <?= e($p['mrek'] ? '••' . substr($p['mrek'], -4) : '') ?></small></td>
      <td><b><?= rp($r['deposit']) ?></b><br><small class="muted"><?= e($p['peminjam_nama']) ?> · dari <?= rp($p['deposit']) ?></small></td>
      <td><small>RODAKES <?= rp($r['bagi']['rodakes']) ?> · Sosial <?= rp($r['bagi']['sosial']) ?> · Lindung <?= rp($r['bagi']['lindung']) ?></small></td></tr><?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="5" class="empty">Belum ada yang siap dicairkan.</td></tr><?php endif; ?>
  </tbody></table></div>
</form>
<div class="row" style="align-items:flex-start;gap:20px">
  <section class="glass card stack rv" style="flex:1 1 320px"><b>Ditahan karena sengketa</b>
    <?php foreach ($tahan as $t): ?><div class="row"><span style="flex:1"><?= e($t['alat_nama']) ?> <small class="muted"><?= e($t['kode']) ?> · <?= e($t['skode']) ?></small></span><?= pill($t['sstatus'] === 'banding' ? 'Banding' : 'Pengumpulan bukti', 'warn') ?></div><?php endforeach; ?>
    <?php if (!$tahan): ?><small class="muted">Tidak ada.</small><?php endif; ?></section>
  <section class="glass card rv" style="flex:2 1 420px"><b>Riwayat pencairan</b><div class="scroll-x"><table class="tbl"><thead><tr><th>Tanggal</th><th>Kode</th><th>Penerima</th><th>Jenis</th><th style="text-align:right">Nominal</th></tr></thead><tbody>
    <?php foreach ($riwayat as $c): ?><tr><td><?= tgl($c['created_at']) ?></td><td><?= e($c['kode']) ?></td><td><?= e($c['nama']) ?></td><td><?= $c['jenis'] === 'mitra' ? pill('Mitra', 'ok') : pill('Deposit', 'info') ?></td><td style="text-align:right;font-weight:800"><?= rp($c['nominal']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div></section>
</div>
<?php dash_end(); ?>
