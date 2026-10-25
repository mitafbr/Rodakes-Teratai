<?php
/** RODAKES — Penyelesaian sengketa tingkat pertama (Admin Keuangan). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_lib.php';
$me = require_role(['keuangan']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $s = one("SELECT s.*, p.deposit, p.denda, p.peminjam_id, p.mitra_id, p.tgl_kembali, p.status pstatus, p.kode pkode FROM sengketa s JOIN pinjaman p ON p.id=s.pinjaman_id WHERE s.id=? AND s.status='bukti'", [(int)post('id')]);
    if ($s) {
        $kep = trim(post('keputusan'));
        if (mb_strlen($kep) < 10) { flash('Tulis keputusan minimal 10 huruf.', 'err'); redirect('petugas/sengketa.php?id=' . $s['id']); }
        $pot = max(0, min((int)$s['deposit'] - (int)$s['denda'], (int)post('potongan')));
        q("UPDATE sengketa SET status='diputuskan', keputusan=?, potongan=?, diputus_oleh=? WHERE id=?", [mb_substr($kep, 0, 255), $pot, $me['id'], $s['id']]);
        if ($s['pstatus'] === 'sengketa') q('UPDATE pinjaman SET status=? WHERE id=?', [$s['tgl_kembali'] ? 'dikembalikan' : 'dipinjam', $s['pinjaman_id']]);
        $st = post('strike');
        if ($st === 'peminjam') beri_strike((int)$s['peminjam_id'], 'Keputusan sengketa ' . $s['kode']);
        if ($st === 'mitra') beri_strike((int)$s['mitra_id'], 'Keputusan sengketa ' . $s['kode']);
        foreach ([$s['peminjam_id'], $s['mitra_id']] as $uid) notify((int)$uid, 'Sengketa diputuskan', $s['kode'] . ': ' . $kep . ($pot ? ' Potongan deposit ' . rp($pot) . '.' : '') . ' Boleh banding sekali ke Pengelola.');
        flash('Sengketa ' . $s['kode'] . ' diputuskan.');
    }
    redirect('petugas/sengketa.php');
}
$f = get('f') === 'riwayat' ? 'riwayat' : 'aktif';
$list = all("SELECT s.*, p.kode pkode, a.nama alat_nama, pel.nama pelapor_nama FROM sengketa s JOIN pinjaman p ON p.id=s.pinjaman_id JOIN alat a ON a.id=p.alat_id JOIN users pel ON pel.id=s.pelapor_id WHERE s.status " . ($f === 'aktif' ? "='bukti'" : "<>'bukti'") . ' ORDER BY s.id ' . ($f === 'aktif' ? 'ASC' : 'DESC') . ' LIMIT 40');
$sel = get('id') ? one('SELECT * FROM sengketa WHERE id=?', [(int)get('id')]) : ($list[0] ?? null);
if ($sel) {
    $p = one("SELECT p.*, a.nama alat_nama, a.kode akode, a.tarif, b.nama peminjam_nama, b.strike bstrike, m.nama mitra_nama, m.strike mstrike FROM pinjaman p JOIN alat a ON a.id=p.alat_id JOIN users b ON b.id=p.peminjam_id JOIN users m ON m.id=p.mitra_id WHERE p.id=?", [$sel['pinjaman_id']]);
    $foto = all('SELECT * FROM foto_kondisi WHERE pinjaman_id=? ORDER BY tahap DESC, id', [$p['id']]);
    $pelaporPeminjam = $sel['pelapor_id'] == $p['peminjam_id'];
}
staff_start('Sengketa', 'petugas/sengketa.php');
?>
<div class="page-head"><div style="flex:1"><span class="sub">Admin Keuangan</span><h1>Sengketa</h1><span class="sub">Bandingkan foto kondisi saat serah & kembali, cerita kedua pihak, lalu putuskan. Dana tetap ditahan selama proses.</span></div></div>
<div class="chips"><a class="chip<?= $f === 'aktif' ? ' on' : '' ?>" href="?f=aktif">Perlu diputuskan</a><a class="chip<?= $f === 'riwayat' ? ' on' : '' ?>" href="?f=riwayat">Riwayat</a></div>
<div class="row" style="align-items:flex-start;gap:20px">
  <section class="glass card stack rv" style="flex:1 1 280px">
    <?php if (!$list): ?><div class="empty">Tidak ada sengketa.</div><?php endif; ?>
    <?php foreach ($list as $r): ?><a class="glass" href="?f=<?= $f ?>&id=<?= $r['id'] ?>" style="display:block;border-radius:18px;padding:12px;text-decoration:none;color:inherit;<?= $sel && $sel['id'] == $r['id'] ? 'outline:2.5px solid var(--blue)' : '' ?>"><div class="row"><b style="flex:1"><?= e($r['kode']) ?></b><?= pill(['bukti' => 'Bukti', 'diputuskan' => 'Diputuskan', 'banding' => 'Banding', 'final' => 'Final'][$r['status']], $r['status'] === 'bukti' ? 'warn' : ($r['status'] === 'final' ? 'mute' : 'info')) ?></div><small class="muted"><?= e($r['jenis']) ?> · <?= e($r['alat_nama']) ?> · oleh <?= e($r['pelapor_nama']) ?></small></a><?php endforeach; ?>
  </section>
  <?php if ($sel): ?>
  <section class="glass card stack rv" style="flex:3 1 560px">
    <div class="row"><span style="flex:1"><small style="font-weight:800;letter-spacing:.12em;color:var(--blue)"><?= e($sel['kode']) ?> · <?= e($p['kode']) ?></small><br><b style="font-size:20px"><?= e($sel['jenis']) ?></b> <small class="muted"><?= e($p['alat_nama']) ?> (<?= e($p['akode']) ?>)</small></span><?= status_pill($p['status']) ?></div>
    <div class="grid g2">
      <div class="glass" style="border-radius:20px;padding:14px"><small style="font-weight:800;color:var(--pink3)">PELAPOR · <?= $pelaporPeminjam ? 'PEMINJAM' : 'MITRA' ?></small><br><b><?= e($pelaporPeminjam ? $p['peminjam_nama'] : $p['mitra_nama']) ?></b><p class="small" style="margin:6px 0"><?= nl2br(e($sel['deskripsi'])) ?></p><?php if ($sel['bukti']): ?><div style="max-width:220px"><?= berkas($sel['bukti'], 'Bukti pelapor') ?></div><?php endif; ?></div>
      <div class="glass" style="border-radius:20px;padding:14px"><small style="font-weight:800;color:var(--blue)">TANGGAPAN · <?= $pelaporPeminjam ? 'MITRA' : 'PEMINJAM' ?></small><br><b><?= e($pelaporPeminjam ? $p['mitra_nama'] : $p['peminjam_nama']) ?></b><p class="small" style="margin:6px 0"><?= $sel['tanggapan'] ? nl2br(e($sel['tanggapan'])) : '<i class="muted">Belum menanggapi.</i>' ?></p></div>
    </div>
    <b>Foto kondisi</b>
    <div class="grid g4"><?php foreach ($foto as $fk): ?><?= berkas($fk['file'], ($fk['tahap'] === 'serah' ? 'Saat serah ' : 'Saat kembali ') . tgl($fk['created_at'], true)) ?><?php endforeach; ?><?php if (!$foto): ?><small class="muted">Tidak ada foto kondisi.</small><?php endif; ?></div>
    <div class="kv"><div><small>Deposit ditahan</small><b><?= rp($p['deposit']) ?></b></div><div><small>Denda telat</small><b><?= rp($p['denda']) ?></b></div><div><small>Strike peminjam</small><b><?= (int)$p['bstrike'] ?>/3</b></div><div><small>Strike Mitra</small><b><?= (int)$p['mstrike'] ?>/3</b></div></div>
    <?php if ($sel['status'] === 'bukti'): ?>
    <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $sel['id'] ?>">
      <label class="f">Keputusan<textarea class="in" name="keputusan" required placeholder="mis. Kerusakan roda terlihat di foto kembali, tidak ada di foto serah. Peminjam menanggung perbaikan."></textarea></label>
      <div class="grid g2"><label class="f">Potongan deposit untuk Mitra (Rp)<input class="in" type="number" name="potongan" min="0" max="<?= max(0, $p['deposit'] - $p['denda']) ?>" step="5000" value="0"><small class="muted" style="font-weight:500">maks <?= rp(max(0, $p['deposit'] - $p['denda'])) ?></small></label>
        <div class="stack" style="gap:6px"><small style="font-weight:700">Strike</small><div class="chips"><label class="chip"><input type="radio" name="strike" value="" checked>Tidak ada</label><label class="chip"><input type="radio" name="strike" value="peminjam">Peminjam</label><label class="chip"><input type="radio" name="strike" value="mitra">Mitra</label></div></div></div>
      <button class="btn green">Putuskan sengketa</button></form>
    <?php else: ?>
      <div class="alert info"><b>Keputusan:</b> <?= e($sel['keputusan']) ?><?= $sel['potongan'] ? ' · potongan ' . rp($sel['potongan']) : '' ?></div>
      <?php if ($sel['banding_alasan']): ?><div class="alert gold"><b>Banding:</b> <?= e($sel['banding_alasan']) ?><?= $sel['banding_putusan'] ? '<br><b>Putusan final:</b> ' . e($sel['banding_putusan']) : '' ?></div><?php endif; ?>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</div>
<?php dash_end(); ?>
