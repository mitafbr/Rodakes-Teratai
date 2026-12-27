<?php
/** RODAKES — Kelola pengguna & sandi admin. Admin hanya satu, jadi tidak ada pembuatan akun petugas. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$me = require_role(['pengelola']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $a = post('aksi');
        if ($a === 'sandi') {
            $pw = (string)($_POST['baru'] ?? '');
            if (!batas('sandi-admin', 10, 900)) throw new RuntimeException('Terlalu banyak percobaan. Tunggu 15 menit.');
            if (!password_verify((string)($_POST['lama'] ?? ''), $me['password'])) throw new RuntimeException('Kata sandi lama salah.');
            if (strlen($pw) < 10) throw new RuntimeException('Kata sandi baru minimal 10 karakter.');
            if ($pw !== (string)($_POST['ulang'] ?? '')) throw new RuntimeException('Kedua kata sandi baru tidak sama.');
            $h = password_hash($pw, PASSWORD_DEFAULT);
            q('UPDATE users SET password=? WHERE id=?', [$h, $me['id']]);
            session_regenerate_id(true);
            $_SESSION['pwv'] = versi_sandi($h);
            flash('Kata sandi admin diganti. Perangkat lain otomatis keluar.');
        } else {
            $t = one("SELECT * FROM users WHERE id=? AND role='peminjam'", [(int)post('id')]);
            if (!$t) throw new RuntimeException('Pengguna tidak ditemukan.');
            if ($a === 'aktif') { q('UPDATE users SET aktif=1-aktif WHERE id=?', [$t['id']]); flash($t['nama'] . ($t['aktif'] ? ' dinonaktifkan.' : ' diaktifkan.')); }
            if ($a === 'reset') { $pw = 'Rdk-' . bin2hex(random_bytes(5)); q('UPDATE users SET password=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $t['id']]); $_SESSION['pw_baru'] = [$t['email'], $pw]; flash('Kata sandi ' . $t['nama'] . ' direset.'); }
            if ($a === 'cair') { q('UPDATE users SET dibekukan_sampai=NULL, strike=0 WHERE id=?', [$t['id']]); notify((int)$t['id'], 'Akun aktif kembali', 'Strike dan pembekuan akunmu dicabut oleh Admin.'); flash('Strike ' . $t['nama'] . ' dicabut.'); }
        }
    } catch (Throwable $e) { flash(pesan_galat($e), 'err'); }
    redirect('petugas/akun.php' . (post('q') !== '' ? '?q=' . urlencode(post('q')) : ''));
}
$pwBaru = $_SESSION['pw_baru'] ?? null; unset($_SESSION['pw_baru']);
$cari = get('q');
$sql = "SELECT * FROM users WHERE role='peminjam'"; $arg = [];
if ($cari !== '') { $sql .= ' AND (nama ILIKE ? OR email ILIKE ? OR hp ILIKE ?)'; $arg = array_fill(0, 3, "%$cari%"); }
$list = all($sql . ' ORDER BY (strike > 0 OR dibekukan_sampai >= CURRENT_DATE) DESC, id DESC LIMIT 100', $arg);
staff_start('Pengguna', 'petugas/akun.php');
?>
<div class="page-head"><div style="flex:1"><span class="sub">Admin</span><h1>Pengguna</h1><span class="sub">Nonaktifkan akun bermasalah, reset sandi yang lupa, atau cabut strike. Yang kena strike tampil paling atas.</span></div>
  <form class="row" method="get"><input class="in" name="q" value="<?= e($cari) ?>" placeholder="Cari nama / email / HP" style="min-height:44px;width:220px"><button class="btn sm">Cari</button></form></div>
<?php if ($pwBaru): ?><div class="glass card row rv" style="background:rgba(226,181,74,.2)"><span style="flex:1">Kata sandi sementara untuk <b><?= e($pwBaru[0]) ?></b>. Hanya tampil sekali, kirim langsung ke orangnya:</span><span class="code" style="font-size:22px;letter-spacing:.04em"><?= e($pwBaru[1]) ?></span><button class="btn sm" type="button" data-copy="<?= e($pwBaru[1]) ?>">Salin</button></div><?php endif; ?>
<section class="glass card rv"><div class="scroll-x"><table class="tbl"><thead><tr><th>Nama</th><th>Kontak</th><th>Status</th><th>Strike</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $s): $beku = $s['dibekukan_sampai'] && $s['dibekukan_sampai'] >= date('Y-m-d'); ?><tr><td><b><?= e($s['nama']) ?></b><br><small class="muted">Level <?= e($s['level']) ?> · daftar <?= tgl($s['created_at']) ?></small></td><td><small><?= e($s['email']) ?><br><?= e($s['hp']) ?></small></td>
    <td><?= $s['aktif'] ? pill(['menunggu' => 'Menunggu verifikasi', 'disetujui' => 'Aktif', 'ditolak' => 'Verifikasi ditolak'][$s['status_verif']], ['menunggu' => 'warn', 'disetujui' => 'ok', 'ditolak' => 'err'][$s['status_verif']]) : pill('Nonaktif', 'mute') ?></td>
    <td><?= (int)$s['strike'] ?>/3<?= $beku ? '<br><small>beku s.d. ' . tgl($s['dibekukan_sampai']) . '</small>' : '' ?></td>
    <td><form method="post" class="row" style="gap:6px;justify-content:flex-end"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><input type="hidden" name="q" value="<?= e($cari) ?>"><?php if ($s['strike'] || $beku): ?><button class="btn ghost sm" name="aksi" value="cair">Cabut strike</button><?php endif; ?><button class="btn ghost sm" name="aksi" value="reset">Reset sandi</button><button class="btn <?= $s['aktif'] ? 'danger' : 'green' ?> sm" name="aksi" value="aktif"><?= $s['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form></td></tr><?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="5" class="empty">Belum ada pengguna.</td></tr><?php endif; ?>
</tbody></table></div></section>
<form method="post" class="glass card stack rv" style="max-width:460px" autocomplete="on"><?= csrf_field() ?><input type="hidden" name="aksi" value="sandi"><b style="font-size:17px">Ganti sandi admin</b>
  <input type="hidden" name="username" value="<?= e($me['username']) ?>" autocomplete="username">
  <label class="f">Kata sandi lama<input class="in" type="password" name="lama" required autocomplete="current-password"></label>
  <label class="f">Kata sandi baru<input class="in" type="password" name="baru" required minlength="10" autocomplete="new-password"></label>
  <label class="f">Ulangi kata sandi baru<input class="in" type="password" name="ulang" required minlength="10" autocomplete="new-password"></label>
  <button class="btn gold">Ganti sandi</button></form>
<?php dash_end(); ?>
