<?php
/** RODAKES — Pembayaran ke rekening bersama + unggah bukti. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role(['peminjam']);

$TUJUAN = array_filter(['Bank' => trim((string)setting('rek_bersama', '')), 'E-wallet' => trim((string)setting('ewallet', ''))]);   // diisi admin di Tarif & komisi
$OPSI = array_intersect_key(['Bank' => ['BCA', 'BRI', 'Mandiri', 'BNI', 'BSI', 'Bank lain'], 'E-wallet' => ['GoPay', 'OVO', 'DANA', 'ShopeePay']], $TUJUAN);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b = one("SELECT b.*, p.kode, p.id pid, p.status pstatus FROM pembayaran b JOIN pinjaman p ON p.id=b.pinjaman_id WHERE b.id=? AND p.peminjam_id=? AND b.status IN ('belum_bayar','ditolak') AND p.status NOT IN ('dibatalkan','ditolak')", [(int)post('bid'), $u['id']]);
    try {
        if (!$b) throw new RuntimeException('Tagihan tidak ditemukan atau sudah dibayar.');
        $metode = array_key_exists(post('metode'), $OPSI) ? post('metode') : throw new RuntimeException('Pilih metode bayar.');
        $opsi = in_array(post('opsi'), $OPSI[$metode], true) ? post('opsi') : $OPSI[$metode][0];
        $pengirim = mb_substr(post('pengirim'), 0, 100); $ref = mb_substr(post('ref'), 0, 60);
        if ($pengirim === '' || $ref === '') throw new RuntimeException('Isi nama pengirim dan nomor referensi.');
        $bukti = upload('bukti', 'bukti', ['jpg', 'jpeg', 'png', 'webp', 'pdf']);
        q("UPDATE pembayaran SET metode=?, opsi=?, pengirim=?, ref=?, bukti=?, status='menunggu', catatan=NULL WHERE id=?", [$metode, $opsi, $pengirim, $ref, $bukti, $b['id']]);
        if ($b['jenis'] === 'awal') q("UPDATE pinjaman SET status='verifikasi_bayar' WHERE id=?", [$b['pid']]);
        notify_admin('Bukti bayar masuk', $b['kode'] . ' · ' . rp($b['nominal']));
        flash('Bukti terkirim. Admin mencocokkan dengan mutasi rekening.');
    } catch (Throwable $e) { flash(pesan_galat($e), 'err'); }
    redirect('peminjam/bayar.php');
}
$tagihan = all("SELECT b.*, p.kode, a.nama alat_nama FROM pembayaran b JOIN pinjaman p ON p.id=b.pinjaman_id JOIN alat a ON a.id=p.alat_id WHERE p.peminjam_id=? AND b.status IN ('belum_bayar','ditolak') AND p.status NOT IN ('dibatalkan','ditolak') ORDER BY b.id", [$u['id']]);
$riwayat = all("SELECT b.*, p.kode, a.nama alat_nama FROM pembayaran b JOIN pinjaman p ON p.id=b.pinjaman_id JOIN alat a ON a.id=p.alat_id WHERE p.peminjam_id=? AND b.status IN ('menunggu','terverifikasi') ORDER BY b.id DESC", [$u['id']]);
$depo = all("SELECT c.*, p.kode FROM pencairan c JOIN pinjaman p ON p.id=c.pinjaman_id WHERE c.user_id=? AND c.jenis='deposit' ORDER BY c.id DESC", [$u['id']]);
dash_start('Pembayaran', 'aqua', menu_peminjam($u), 'peminjam/bayar.php', ['switch' => mode_switch('p'), 'who' => 'Level ' . $u['level']]);
?>
<div class="page-head"><div style="flex:1"><h1>Pembayaran</h1><span class="sub">Semua uang masuk rekening bersama RODAKES dulu, lalu diteruskan ke Mitra setelah alat kembali. Tidak ada pembayaran tunai.</span></div></div>
<?php if (!$tagihan): ?><div class="glass card empty rv">Tidak ada tagihan. 🌸</div><?php endif; ?>
<?php if ($tagihan && !$OPSI): ?><div class="glass card alert gold rv">Tujuan pembayaran belum diisi admin, jadi tagihanmu belum bisa dibayar. Jangan transfer ke nomor mana pun sebelum tujuannya muncul di halaman ini.</div><?php $tagihan = []; endif; ?>
<?php foreach ($tagihan as $t): ?>
  <form method="post" enctype="multipart/form-data" class="glass card stack rv" id="t<?= $t['id'] ?>" <?= (int)get('id') === (int)$t['id'] ? 'style="box-shadow:0 0 0 3px var(--pink),0 18px 44px -22px rgba(6,74,122,.45)"' : '' ?>>
    <?= csrf_field() ?><input type="hidden" name="bid" value="<?= $t['id'] ?>">
    <div class="row"><b style="font-size:17px;flex:1"><?= $t['jenis'] === 'awal' ? 'Pembayaran pinjaman' : 'Perpanjangan 7 hari' ?> · <?= e($t['alat_nama']) ?> <small class="muted">(<?= e($t['kode']) ?>)</small></b><?= $t['status'] === 'ditolak' ? pill('Ditolak: ' . ($t['catatan'] ?: 'bukti tidak cocok'), 'err') : pill('Belum dibayar', 'warn') ?></div>
    <div class="row" style="gap:20px"><span>Nominal persis</span><span class="code" style="font-size:28px;letter-spacing:.06em"><?= rp(intdiv((int)$t['nominal'], 1000) * 1000) ?><span style="color:var(--pink2)"><?= substr((string)$t['nominal'], -3) ?></span></span><button type="button" class="btn ghost sm" data-copy="<?= (int)$t['nominal'] ?>">Salin nominal</button></div>
    <small class="muted">3 digit terakhir adalah kode pengenal pembayaranmu. Bayar persis supaya cepat terverifikasi.</small>
    <div class="chips" role="radiogroup" aria-label="Metode"><?php foreach ($OPSI as $m => $ops) foreach ($ops as $i => $o): ?><label class="chip"><input type="radio" name="opsi" value="<?= e($o) ?>" onclick="this.form.metode.value='<?= $m ?>'" <?= $m === array_key_first($OPSI) && $i === 0 ? 'checked' : '' ?>><?= e($o) ?></label><?php endforeach; ?></div>
    <input type="hidden" name="metode" value="<?= e(array_key_first($OPSI)) ?>">
    <div class="alert info">Kirim ke: <?php foreach ($TUJUAN as $m => $t2): ?><br><b><?= e($m) ?></b> · <?= e($t2) ?><?php endforeach; ?></div>
    <div class="grid g3">
      <label class="f">Nama pengirim / akun<input class="in" name="pengirim" required value="<?= e($u['nama']) ?>"></label>
      <label class="f">Nomor referensi<input class="in" name="ref" required placeholder="mis. 2410-8821"></label>
      <label class="drop"><input type="file" name="bukti" accept="image/*,application/pdf" required><b>Unggah bukti</b><small>foto/tangkapan layar</small></label>
    </div>
    <button class="btn pink">Kirim bukti bayar</button>
  </form>
<?php endforeach; ?>
<section class="glass card rv"><b>Riwayat pembayaran</b>
  <div class="scroll-x"><table class="tbl"><thead><tr><th>Tanggal</th><th>Keterangan</th><th>Metode</th><th>Status</th><th style="text-align:right">Nominal</th></tr></thead><tbody>
    <?php foreach ($riwayat as $r): ?><tr><td><?= tgl($r['created_at']) ?></td><td><b><?= $r['jenis'] === 'awal' ? 'Sewa + deposit' : 'Perpanjangan' ?></b> · <?= e($r['alat_nama']) ?><br><small class="muted"><?= e($r['kode']) ?> · ref <?= e($r['ref']) ?></small></td><td><?= e($r['opsi']) ?></td><td><?= $r['status'] === 'terverifikasi' ? pill('Terverifikasi', 'ok') : pill('Dicek Admin', 'warn') ?></td><td style="text-align:right;font-weight:700"><?= rp($r['nominal']) ?></td></tr><?php endforeach; ?>
    <?php foreach ($depo as $d): ?><tr><td><?= tgl($d['created_at']) ?></td><td><b>Deposit kembali</b><br><small class="muted"><?= e($d['kode']) ?></small></td><td>ke rekeningmu</td><td><?= pill('Dikembalikan', 'info') ?></td><td style="text-align:right;font-weight:700;color:var(--green)">+<?= rp($d['nominal']) ?></td></tr><?php endforeach; ?>
    <?php if (!$riwayat && !$depo): ?><tr><td colspan="5" class="empty">Belum ada pembayaran.</td></tr><?php endif; ?>
  </tbody></table></div>
</section>
<?php dash_end(); ?>
