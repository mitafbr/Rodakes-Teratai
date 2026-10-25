<?php
/** RODAKES — Laporan bulanan & dampak sosial (Pengelola). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$me = require_role(['pengelola']);
$bulan = preg_match('/^\d{4}-\d{2}$/', (string)get('bulan')) ? get('bulan') : date('Y-m');
$W = "DATE_FORMAT(p.created_at,'%Y-%m')=? AND p.status NOT IN ('ditolak','dibatalkan','diajukan')";
$tx = all("SELECT p.*, a.nama alat_nama, a.kategori, m.nama mitra_nama, b.nama peminjam_nama FROM pinjaman p JOIN alat a ON a.id=p.alat_id JOIN users m ON m.id=p.mitra_id JOIN users b ON b.id=p.peminjam_id WHERE $W ORDER BY p.created_at", [$bulan]);
if (get('csv')) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-rodakes-' . $bulan . '.csv"');
    $o = fopen('php://output', 'w'); fprintf($o, "\xEF\xBB\xBF");
    fputcsv($o, ['tanggal', 'kode', 'alat', 'kategori', 'peminjam', 'mitra', 'hari', 'tipe', 'sewa', 'subsidi', 'bagian_mitra', 'rodakes', 'dana_sosial', 'dana_lindung', 'layanan', 'denda', 'status']);
    foreach ($tx as $t) { $b = bagi((int)$t['sewa']); fputcsv($o, [substr($t['created_at'], 0, 10), $t['kode'], $t['alat_nama'], $t['kategori'], $t['peminjam_nama'], $t['mitra_nama'], $t['hari'], $t['tipe_tarif'], $t['sewa'], $t['subsidi'], $b['mitra'], $b['rodakes'], $b['sosial'], $b['lindung'], $t['biaya_layanan'], $t['denda'], $t['status']]); }
    exit;
}
$sum = ['sewa' => 0, 'mitra' => 0, 'rodakes' => 0, 'sosial' => 0, 'lindung' => 0, 'layanan' => 0, 'subsidi' => 0];
$kat = []; $mitra = []; $orang = [];
foreach ($tx as $t) {
    $b = bagi((int)$t['sewa']);
    $sum['sewa'] += $t['sewa']; $sum['mitra'] += $b['mitra']; $sum['rodakes'] += $b['rodakes']; $sum['sosial'] += $b['sosial']; $sum['lindung'] += $b['lindung']; $sum['layanan'] += $t['biaya_layanan']; $sum['subsidi'] += $t['subsidi'];
    $kat[$t['kategori']] = ($kat[$t['kategori']] ?? 0) + 1;
    $mitra[$t['mitra_nama']] = ($mitra[$t['mitra_nama']] ?? 0) + $b['mitra'];
    $orang[$t['peminjam_id']] = 1;
}
arsort($kat); arsort($mitra);
$bulanList = array_column(all("SELECT DISTINCT DATE_FORMAT(created_at,'%Y-%m') b FROM pinjaman ORDER BY b DESC LIMIT 12"), 'b');
if (!in_array(date('Y-m'), $bulanList, true)) array_unshift($bulanList, date('Y-m'));
$user = ['peminjam' => (int)val("SELECT COUNT(*) FROM users WHERE role='peminjam' AND status_verif='disetujui'"), 'mitra' => (int)val('SELECT COUNT(DISTINCT mitra_id) FROM alat'), 'alat' => (int)val("SELECT COUNT(*) FROM alat WHERE status NOT IN ('ditolak','verifikasi')"), 'sengketa' => (int)val("SELECT COUNT(*) FROM sengketa WHERE DATE_FORMAT(created_at,'%Y-%m')=?", [$bulan])];
$tepat = count($tx) ? round(100 * count(array_filter($tx, fn($t) => $t['tgl_kembali'] && !$t['denda'])) / max(1, count(array_filter($tx, fn($t) => $t['tgl_kembali']))), 0) : 0;
$maxKat = max($kat ?: [1]);
staff_start('Laporan', 'petugas/laporan.php');
?>
<div class="page-head"><div style="flex:1"><span class="sub">Pengelola</span><h1>Laporan <?= e(bulan_label($bulan)) ?></h1><span class="sub">Transaksi yang sudah diterima Mitra pada bulan ini.</span></div>
  <div class="chips"><?php foreach ($bulanList as $b): ?><a class="chip<?= $b === $bulan ? ' on' : '' ?>" href="?bulan=<?= $b ?>"><?= e(bulan_label($b)) ?></a><?php endforeach; ?></div>
  <a class="btn gold round" href="?bulan=<?= e($bulan) ?>&csv=1">Unduh CSV</a></div>
<div class="grid g4">
  <div class="glass stat hero rv"><small>Transaksi</small><b><?= count($tx) ?></b><small><?= count($orang) ?> orang terbantu</small></div>
  <div class="glass stat rv"><small>Total sewa</small><b><?= rp($sum['sewa']) ?></b><small class="muted">+ layanan <?= rp($sum['layanan']) ?></small></div>
  <div class="glass stat rv"><small>Dana Sosial / subsidi</small><b style="color:var(--pink3)"><?= rp($sum['sosial']) ?></b><small class="muted">subsidi tersalur <?= rp($sum['subsidi']) ?></small></div>
  <div class="glass stat rv"><small>Kembali tepat waktu</small><b style="color:var(--green)"><?= $tepat ?>%</b><small class="muted"><?= $user['sengketa'] ?> sengketa bulan ini</small></div>
</div>
<div class="row" style="align-items:flex-start;gap:20px">
  <section class="glass card stack rv" style="flex:1 1 340px"><b>Pembagian sewa</b>
    <?php foreach (['mitra' => ['Mitra', '#2F8F6B'], 'rodakes' => ['RODAKES', '#2FA7DA'], 'sosial' => ['Dana Sosial', '#E26A94'], 'lindung' => ['Dana Perlindungan', '#E2B54A']] as $k => [$l, $c]): $pct = $sum['sewa'] ? round(100 * $sum[$k] / $sum['sewa']) : 0; ?>
      <div><div class="row small" style="font-weight:700"><span style="flex:1"><?= $l ?></span><?= rp($sum[$k]) ?></div><div style="height:12px;border-radius:999px;background:rgba(15,92,99,.08);overflow:hidden;margin-top:4px"><span style="display:block;height:100%;width:<?= $pct ?>%;background:<?= $c ?>;border-radius:999px"></span></div></div>
    <?php endforeach; ?></section>
  <section class="glass card stack rv" style="flex:1 1 300px"><b>Kategori terpopuler</b>
    <?php foreach ($kat as $k => $n): ?><div><div class="row small" style="font-weight:700"><span style="flex:1"><?= e($k) ?></span><?= $n ?>×</div><div style="height:12px;border-radius:999px;background:rgba(15,92,99,.08);overflow:hidden;margin-top:4px"><span style="display:block;height:100%;width:<?= round(100 * $n / $maxKat) ?>%;background:var(--teal);border-radius:999px"></span></div></div><?php endforeach; ?>
    <?php if (!$kat): ?><small class="muted">Belum ada data.</small><?php endif; ?></section>
  <section class="glass card stack rv" style="flex:1 1 300px"><b>Mitra teratas</b>
    <?php $i = 0; foreach ($mitra as $n => $v): if (++$i > 5) break; ?><div class="row"><span class="ava"><?= e(inisial($n)) ?></span><span style="flex:1"><?= e($n) ?></span><b style="color:var(--green)"><?= rp($v) ?></b></div><?php endforeach; ?>
    <?php if (!$mitra): ?><small class="muted">Belum ada data.</small><?php endif; ?>
    <small class="muted"><?= $user['peminjam'] ?> pengguna terverifikasi · <?= $user['mitra'] ?> Mitra · <?= $user['alat'] ?> alat aktif</small></section>
</div>
<section class="glass card rv"><b>Rincian transaksi</b><div class="scroll-x"><table class="tbl"><thead><tr><th>Tanggal</th><th>Kode</th><th>Alat</th><th>Peminjam → Mitra</th><th>Tipe</th><th>Sewa</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($tx as $t): ?><tr><td><?= tgl($t['created_at']) ?></td><td><?= e($t['kode']) ?></td><td><?= e($t['alat_nama']) ?></td><td><small><?= e($t['peminjam_nama']) ?> → <?= e($t['mitra_nama']) ?></small></td><td><?= e($t['tipe_tarif']) ?></td><td><?= rp($t['sewa']) ?></td><td><?= status_pill($t['status']) ?></td></tr><?php endforeach; ?>
  <?php if (!$tx): ?><tr><td colspan="7" class="empty">Belum ada transaksi bulan ini.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php dash_end(); ?>
