<?php
/** RODAKES — Kirim ulang foto KTP & selfie setelah verifikasi ditolak. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role(['peminjam']);
if ($u['status_verif'] !== 'ditolak') redirect('peminjam/index.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $nama = mb_substr(post('nama'), 0, 100); $nik = preg_replace('/\D/', '', post('nik'));
        if (mb_strlen($nama) < 3) throw new RuntimeException('Nama minimal 3 huruf.');
        if (!preg_match('/^\d{16}$/', $nik)) throw new RuntimeException('NIK harus 16 digit.');
        if (val('SELECT 1 FROM users WHERE nik=? AND id<>?', [$nik, $u['id']])) throw new RuntimeException('NIK sudah dipakai akun lain.');
        db()->beginTransaction();
        $ktp = upload('ktp', 'ktp', ['jpg', 'jpeg', 'png', 'webp']);
        $selfie = upload('selfie', 'selfie', ['jpg', 'jpeg', 'png', 'webp']);
        q("UPDATE users SET nama=?, nik=?, ktp_foto=?, selfie_foto=?, status_verif='menunggu', catatan_verif=NULL WHERE id=?", [$nama, $nik, $ktp, $selfie, $u['id']]);
        buang_berkas($u['ktp_foto']); buang_berkas($u['selfie_foto']);
        notify_admin('Verifikasi ulang', $nama . ' mengirim ulang KTP dan selfie.');
        db()->commit();
        flash('Terkirim. Admin akan memeriksa lagi.');
        redirect('peminjam/index.php');
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        flash(pesan_galat($e), 'err');
    }
    redirect('peminjam/verifikasi.php');
}
dash_start('Kirim ulang verifikasi', 'aqua', menu_peminjam($u), 'peminjam/index.php', ['switch' => mode_switch('p'), 'who' => 'Level ' . $u['level']]);
?>
<div class="page-head"><div style="flex:1"><h1>Kirim ulang verifikasi</h1><span class="sub">Alasan penolakan: <?= e($u['catatan_verif'] ?: 'data belum cocok') ?></span></div></div>
<form method="post" enctype="multipart/form-data" class="glass card stack rv" style="max-width:720px"><?= csrf_field() ?>
  <div class="grid g2">
    <label class="f">Nama lengkap (sesuai KTP)<input class="in" name="nama" required value="<?= e($u['nama']) ?>"></label>
    <label class="f">NIK<input class="in" name="nik" inputmode="numeric" maxlength="16" pattern="\d{16}" required value="<?= e($u['nik']) ?>"></label>
    <label class="drop"><input type="file" name="ktp" accept="image/*" required><b>Foto KTP</b><small>tulisan terbaca jelas</small></label>
    <label class="drop"><input type="file" name="selfie" accept="image/*" required><b>Selfie memegang KTP</b><small>wajah & KTP terlihat jelas</small></label>
  </div>
  <button class="btn pink">Kirim ulang</button>
</form>
<?php dash_end(); ?>
