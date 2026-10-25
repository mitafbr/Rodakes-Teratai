<?php
/** RODAKES — Verifikasi identitas peminjam (Verifikator). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_lib.php';
$me = require_role(['verifikator']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $t = one("SELECT * FROM users WHERE id=? AND role='peminjam'", [(int)post('id')]);
    if ($t) {
        $ok = post('aksi') === 'setuju';
        $cat = mb_substr(post('catatan'), 0, 255);
        if (!$ok && $cat === '') { flash('Tulis alasan penolakan supaya pendaftar bisa memperbaiki.', 'err'); redirect('petugas/identitas.php?id=' . $t['id']); }
        q('UPDATE users SET status_verif=?, catatan_verif=? WHERE id=?', [$ok ? 'disetujui' : 'ditolak', $cat ?: null, $t['id']]);
        notify((int)$t['id'], $ok ? 'Akun terverifikasi 🌸' : 'Verifikasi ditolak', $ok ? 'Selamat datang di RODAKES! Kamu sekarang bisa meminjam dan menjadi Mitra.' : 'Alasan: ' . $cat . '. Silakan daftar ulang dengan data yang benar.');
        flash($t['nama'] . ($ok ? ' disetujui.' : ' ditolak.'));
    }
    redirect('petugas/identitas.php');
}
$f = in_array(get('f'), ['menunggu', 'disetujui', 'ditolak'], true) ? get('f') : 'menunggu';
$cari = trim((string)get('q'));
$sql = "SELECT * FROM users WHERE role='peminjam' AND status_verif=?";
$arg = [$f];
if ($cari !== '') { $sql .= ' AND (nama LIKE ? OR nik LIKE ? OR email LIKE ? OR hp LIKE ?)'; array_push($arg, "%$cari%", "%$cari%", "%$cari%", "%$cari%"); }
$list = all($sql . ' ORDER BY created_at ' . ($f === 'menunggu' ? 'ASC' : 'DESC') . ' LIMIT 60', $arg);
$sel = get('id') ? one("SELECT * FROM users WHERE id=? AND role='peminjam'", [(int)get('id')]) : ($list[0] ?? null);
staff_start('Verifikasi identitas', 'petugas/identitas.php');
?>
<div class="page-head"><div style="flex:1"><span class="sub">Verifikator</span><h1>Verifikasi identitas</h1><span class="sub">Cocokkan foto KTP, swafoto, dan NIK. 1 NIK = 1 akun (BR-11). Target 1×24 jam.</span></div>
  <form class="row" method="get"><input type="hidden" name="f" value="<?= e($f) ?>"><input class="in" name="q" value="<?= e($cari) ?>" placeholder="Cari nama / NIK / HP" style="min-height:44px;width:220px"><button class="btn sm">Cari</button></form></div>
<div class="chips"><?php foreach (['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'] as $k => $l): ?><a class="chip<?= $k === $f ? ' on' : '' ?>" href="?f=<?= $k ?>"><?= $l ?> (<?= (int)val("SELECT COUNT(*) FROM users WHERE role='peminjam' AND status_verif=?", [$k]) ?>)</a><?php endforeach; ?></div>
<div class="row" style="align-items:flex-start;gap:20px">
  <section class="glass card stack rv" style="flex:1 1 300px;max-height:640px;overflow:auto">
    <?php if (!$list): ?><div class="empty">Tidak ada data.</div><?php endif; ?>
    <?php foreach ($list as $r): ?><a class="row glass" href="?f=<?= e($f) ?>&id=<?= $r['id'] ?>&q=<?= urlencode($cari) ?>" style="border-radius:18px;padding:12px;text-decoration:none;color:inherit;<?= $sel && $sel['id'] == $r['id'] ? 'outline:2.5px solid var(--blue)' : '' ?>"><span class="ava"><?= e(inisial($r['nama'])) ?></span><span style="flex:1"><b><?= e($r['nama']) ?></b><br><small class="muted"><?= e($r['kecamatan']) ?> · daftar <?= tgl($r['created_at']) ?></small></span></a><?php endforeach; ?>
  </section>
  <?php if ($sel): $dup = all('SELECT id,nama,status_verif FROM users WHERE id<>? AND (nik=? OR hp=? OR email=?)', [$sel['id'], $sel['nik'], $sel['hp'], $sel['email']]); ?>
  <section class="glass card stack rv" style="flex:2 1 520px">
    <div class="row"><span class="ava" style="width:52px;height:52px;font-size:18px"><?= e(inisial($sel['nama'])) ?></span><span style="flex:1"><b style="font-size:20px"><?= e($sel['nama']) ?></b><br><small class="muted"><?= e($sel['email']) ?> · <?= e($sel['hp']) ?></small></span><?= pill(ucfirst($sel['status_verif']), ['menunggu' => 'warn', 'disetujui' => 'ok', 'ditolak' => 'err'][$sel['status_verif']]) ?></div>
    <div class="grid g2"><?= berkas($sel['ktp_foto'], 'Foto KTP') ?><?= berkas($sel['selfie_foto'], 'Swafoto memegang KTP') ?></div>
    <div class="kv"><div><small>NIK</small><b style="letter-spacing:.06em"><?= e($sel['nik']) ?></b></div><div><small>Tanggal lahir</small><b><?= $sel['tgl_lahir'] ? tgl($sel['tgl_lahir']) . ' (' . umur($sel['tgl_lahir']) . ')' : '-' ?></b></div><div><small>Kecamatan</small><b><?= e($sel['kecamatan']) ?></b></div><div><small>OTP HP</small><b><?= $sel['otp_ok'] ? '✓ terverifikasi' : '✗ belum' ?></b></div></div>
    <small class="muted">Alamat: <?= e($sel['alamat']) ?></small>
    <?php if ($dup): ?><div class="alert err">⚠ Data sama dengan akun lain: <?php foreach ($dup as $d) echo e($d['nama']) . ' (' . e($d['status_verif']) . ') '; ?>— kemungkinan akun ganda.</div><?php else: ?><div class="alert ok">✓ NIK, HP, dan email tidak dipakai akun lain.</div><?php endif; ?>
    <?php if ((int)substr((string)$sel['nik'], 0, 2) !== 33): ?><div class="alert gold">Kode wilayah NIK bukan Jawa Tengah (33). Pastikan domisili sesuai.</div><?php endif; ?>
    <?php if ($sel['catatan_verif']): ?><div class="alert info">Catatan: <?= e($sel['catatan_verif']) ?></div><?php endif; ?>
    <?php if ($sel['status_verif'] === 'menunggu'): ?>
    <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $sel['id'] ?>">
      <label class="f">Catatan / alasan (wajib bila menolak)<input class="in" name="catatan" placeholder="mis. Foto KTP buram, wajah tidak cocok"></label>
      <div class="row"><button class="btn danger" name="aksi" value="tolak">Tolak</button><button class="btn green" name="aksi" value="setuju" style="flex:1">Setujui identitas</button></div></form>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</div>
<?php dash_end(); ?>
