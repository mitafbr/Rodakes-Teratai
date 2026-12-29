<?php
/** RODAKES — Pencocokan pembayaran dengan mutasi rekening bersama (Admin). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_lib.php';
$me = require_role(['pengelola']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b = one("SELECT b.*, p.kode, p.peminjam_id, p.mitra_id, p.status pstatus FROM pembayaran b JOIN pinjaman p ON p.id=b.pinjaman_id WHERE b.id=? AND b.status='menunggu'", [(int)post('id')]);
    if ($b) {
        if (post('aksi') === 'verif') {
            q("UPDATE pembayaran SET status='terverifikasi', verified_by=?, verified_at=NOW() WHERE id=?", [$me['id'], $b['id']]);
            if ($b['jenis'] === 'awal') {
                q("UPDATE pinjaman SET status='siap_serah' WHERE id=?", [$b['pinjaman_id']]);
                notify((int)$b['peminjam_id'], 'Pembayaran terverifikasi', $b['kode'] . ' siap serah terima. Tunjukkan kode serah ke Mitra saat bertemu.');
                notify((int)$b['mitra_id'], 'Siap serah terima', 'Dana ' . $b['kode'] . ' sudah aman di rekening bersama. Atur serah terima.');
            } else {
                $pj = one('SELECT p.tipe_tarif, a.tarif FROM pinjaman p JOIN alat a ON a.id=p.alat_id WHERE p.id=?', [$b['pinjaman_id']]);
                $gross = (int)$pj['tarif'] * 7;
                $sub = $pj['tipe_tarif'] === 'A' ? $gross : ($pj['tipe_tarif'] === 'B' ? intdiv($gross, 2) : 0);
                q('UPDATE pinjaman SET tgl_jatuh_tempo=tgl_jatuh_tempo + INTERVAL \'7 days\', diperpanjang=1, hari=hari+7, sewa=sewa+?, subsidi=subsidi+? WHERE id=?', [$gross, $sub, $b['pinjaman_id']]);
                notify((int)$b['peminjam_id'], 'Perpanjangan aktif', $b['kode'] . ' diperpanjang 7 hari.');
                notify((int)$b['mitra_id'], 'Pinjaman diperpanjang', $b['kode'] . ' diperpanjang 7 hari.');
            }
            flash('Pembayaran ' . $b['kode'] . ' terverifikasi.');
        } else {
            $al = mb_substr(post('catatan') ?: 'Dana belum masuk ke rekening', 0, 255);
            q("UPDATE pembayaran SET status='belum_bayar', catatan=?, bukti=NULL, verified_by=?, verified_at=NOW() WHERE id=?", [$al, $me['id'], $b['id']]);
            if ($b['jenis'] === 'awal' && $b['pstatus'] === 'verifikasi_bayar') q("UPDATE pinjaman SET status='menunggu_bayar' WHERE id=?", [$b['pinjaman_id']]);
            if (post('strike')) beri_strike((int)$b['peminjam_id'], 'Bukti pembayaran ' . $b['kode'] . ' tidak valid.');
            notify((int)$b['peminjam_id'], 'Pembayaran ditolak', $b['kode'] . ': ' . $al . '. Silakan unggah ulang bukti yang benar.');
            flash('Pembayaran ditolak, peminjam diminta mengunggah ulang.');
        }
    }
    redirect('petugas/pembayaran.php');
}
$list = all("SELECT b.*, p.kode, p.sewa, p.subsidi, p.deposit, p.biaya_layanan, p.ongkir, p.kit, p.nominal_unik, u.nama peminjam_nama FROM pembayaran b JOIN pinjaman p ON p.id=b.pinjaman_id JOIN users u ON u.id=p.peminjam_id WHERE b.status='menunggu' ORDER BY b.created_at");
$saldo = (int)val("SELECT COALESCE(SUM(nominal),0) FROM pembayaran WHERE status='terverifikasi'") - (int)val('SELECT COALESCE(SUM(nominal),0) FROM pencairan');
$hari = (int)val("SELECT COUNT(*) FROM pembayaran WHERE status='terverifikasi' AND verified_at::date = CURRENT_DATE");
staff_start('Cocokkan pembayaran', 'petugas/pembayaran.php');
?>
<div class="page-head"><div style="flex:1"><span class="sub">Admin</span><h1>Cocokkan pembayaran</h1><span class="sub">Nominal unik 3 digit memudahkan pencocokan dengan mutasi rekening bersama <?= e(setting('rek_bersama')) ?>.</span></div></div>
<div class="grid g3">
  <div class="glass stat hero rv"><small>Saldo rekening bersama</small><b><?= rp($saldo) ?></b><small>dana ditahan sampai alat kembali</small></div>
  <div class="glass stat rv"><small>Menunggu dicocokkan</small><b style="color:var(--pink3)"><?= count($list) ?></b></div>
  <div class="glass stat rv"><small>Terverifikasi hari ini</small><b style="color:var(--green)"><?= $hari ?></b></div>
</div>
<div class="row" style="align-items:flex-start;gap:20px">
  <div class="stack" style="flex:2 1 520px">
    <?php if (!$list): ?><div class="glass card empty rv">Semua pembayaran sudah dicocokkan. ✨</div><?php endif; ?>
    <?php foreach ($list as $b): ?>
    <form method="post" class="glass card stack rv"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $b['id'] ?>">
      <div class="row"><span style="flex:1"><small style="font-weight:800;letter-spacing:.12em;color:var(--blue)"><?= e($b['kode']) ?> · <?= $b['jenis'] === 'awal' ? 'PEMBAYARAN AWAL' : 'PERPANJANGAN' ?></small><br><b style="font-size:18px"><?= e($b['peminjam_nama']) ?></b> <small class="muted">via <?= e($b['opsi'] ?: $b['metode']) ?> · a.n. <?= e($b['pengirim']) ?></small></span><b class="price"><?= rp($b['nominal']) ?></b></div>
      <div class="row" style="align-items:flex-start;gap:16px">
        <div style="flex:1 1 200px;max-width:260px"><?= berkas($b['bukti'], 'Bukti transfer') ?></div>
        <div class="stack" style="flex:2 1 260px;gap:8px">
          <?php if ($b['jenis'] === 'awal'): ?><div class="kv"><div><small>Sewa</small><b><?= rp($b['sewa'] - $b['subsidi']) ?></b></div><div><small>Deposit</small><b><?= rp($b['deposit']) ?></b></div><div><small>Layanan + antar + kit</small><b><?= rp($b['biaya_layanan'] + $b['ongkir'] + $b['kit']) ?></b></div><div><small>Kode unik</small><b><?= (int)$b['nominal_unik'] ?></b></div></div><?php endif; ?>
          <small class="muted">No. referensi: <?= e($b['ref'] ?: '-') ?> · diunggah <?= tgl($b['created_at'], true) ?></small>
          <div class="alert gold small">Buka mutasi rekening atau e-wallet-mu dan pastikan <b><?= rp($b['nominal']) ?></b> benar-benar masuk, persis sampai 3 digit terakhir. Bukti foto saja tidak cukup.</div>
        </div>
      </div>
      <div class="row"><input class="in" name="catatan" placeholder="Alasan bila ditolak" style="flex:1 1 220px;min-height:44px"><label class="small row" style="font-weight:700;gap:6px"><input type="checkbox" name="strike" value="1" style="accent-color:#B33">beri strike (bukti palsu)</label>
        <button class="btn danger sm" name="aksi" value="tolak">Tolak</button><button class="btn green sm" name="aksi" value="verif"><b>Dana sudah masuk</b></button></div>
    </form>
    <?php endforeach; ?>
  </div>
</div>
<?php dash_end(); ?>
