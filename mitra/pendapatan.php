<?php
/** RODAKES — Pendapatan Mitra + ekspor CSV + rekening. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role(['peminjam']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    q('UPDATE users SET bank=?, rekening=? WHERE id=?', [mb_substr(post('bank'), 0, 30), preg_replace('/[^0-9]/', '', post('rekening')), $u['id']]);
    flash('Rekening pencairan tersimpan.'); redirect('mitra/pendapatan.php');
}
$bulan = preg_match('/^\d{4}-\d{2}$/', get('bulan')) ? get('bulan') : date('Y-m');
$rows = all("SELECT c.*, p.kode, p.sewa, p.ongkir, p.kit, p.denda, a.nama alat_nama FROM pencairan c JOIN pinjaman p ON p.id=c.pinjaman_id JOIN alat a ON a.id=p.alat_id WHERE c.user_id=? AND c.jenis='mitra' AND DATE_FORMAT(c.created_at,'%Y-%m')=? ORDER BY c.id DESC", [$u['id'], $bulan]);
if (get('csv')) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="pendapatan-rodakes-' . $bulan . '.csv"');
    $o = fopen('php://output', 'w'); fprintf($o, "\xEF\xBB\xBF");
    fputcsv($o, ['tanggal', 'kode', 'alat', 'sewa', 'ongkir', 'kit', 'denda', 'diterima_mitra']);
    foreach ($rows as $r) fputcsv($o, [substr($r['created_at'], 0, 10), $r['kode'], $r['alat_nama'], $r['sewa'], $r['ongkir'], $r['kit'], $r['denda'], $r['nominal']]);
    exit;
}
$bulanList = array_column(all("SELECT DISTINCT DATE_FORMAT(created_at,'%Y-%m') b FROM pencairan WHERE user_id=? AND jenis='mitra' ORDER BY b DESC LIMIT 12", [$u['id']]), 'b');
if (!in_array(date('Y-m'), $bulanList, true)) array_unshift($bulanList, date('Y-m'));
$tahan = all("SELECT p.*, a.nama alat_nama FROM pinjaman p JOIN alat a ON a.id=p.alat_id WHERE p.mitra_id=? AND p.status IN ('siap_serah','dipinjam','dikembalikan','sengketa')", [$u['id']]);
dash_start('Pendapatan', 'emerald', menu_mitra($u), 'mitra/pendapatan.php', ['switch' => mode_switch('m'), 'who' => 'Mitra · ' . $u['level']]);
?>
<div class="page-head"><div style="flex:1"><h1>Pendapatan</h1><span class="sub"><?= (int)setting('bagi_mitra', 60) ?>% sewa + ongkos antar + harga kit + denda keterlambatan. Dicairkan Admin Keuangan setelah alat kembali tanpa sengketa.</span></div>
  <div class="chips"><?php foreach ($bulanList as $b): ?><a class="chip<?= $b === $bulan ? ' on' : '' ?>" href="?bulan=<?= $b ?>"><?= e(bulan_label($b)) ?></a><?php endforeach; ?></div>
  <a class="btn ghost round" href="?bulan=<?= e($bulan) ?>&csv=1">Unduh CSV</a></div>
<section class="glass card rv"><div class="scroll-x"><table class="tbl"><thead><tr><th>Tanggal cair</th><th>Transaksi</th><th>Sewa</th><th>Antar + kit</th><th style="text-align:right">Diterima</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><td><?= tgl($r['created_at']) ?></td><td><b><?= e($r['alat_nama']) ?></b><br><small class="muted"><?= e($r['kode']) ?></small></td><td><?= rp($r['sewa']) ?></td><td><?= rp($r['ongkir'] + $r['kit']) ?></td><td style="text-align:right;font-weight:800;color:var(--green)"><?= rp($r['nominal']) ?></td></tr><?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5" class="empty">Belum ada pencairan bulan ini.</td></tr><?php endif; ?>
</tbody></table></div><div class="row" style="justify-content:flex-end;margin-top:10px">Total bulan ini <b class="price"><?= rp(array_sum(array_column($rows, 'nominal'))) ?></b></div></section>
<div class="row" style="align-items:flex-start;gap:20px">
  <section class="glass card stack rv" style="flex:2 1 420px"><b>Masih ditahan rekening bersama</b>
    <?php foreach ($tahan as $t): ?><div class="row"><span style="flex:1"><?= e($t['alat_nama']) ?> <small class="muted">(<?= e($t['kode']) ?>)</small></span><?= status_pill($t['status']) ?><b><?= rp(rincian_cair($t)['mitra']) ?></b></div><?php endforeach; ?>
    <?php if (!$tahan): ?><span class="small muted">Tidak ada dana yang ditahan.</span><?php endif; ?></section>
  <form method="post" class="glass card stack rv" style="flex:1 1 300px"><?= csrf_field() ?><b>Rekening pencairan</b>
    <label class="f">Bank / e-wallet<select class="in" name="bank"><?php foreach (['BCA', 'BRI', 'Mandiri', 'BNI', 'BSI', 'GoPay', 'OVO', 'DANA', 'ShopeePay'] as $b): ?><option <?= $u['bank'] === $b ? 'selected' : '' ?>><?= $b ?></option><?php endforeach; ?></select></label>
    <label class="f">Nomor rekening / HP<input class="in" name="rekening" value="<?= e($u['rekening']) ?>" required></label><button class="btn green">Simpan</button></form>
</div>
<?php dash_end(); ?>
