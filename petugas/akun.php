<?php
/** RODAKES — Kelola akun petugas & pembekuan pengguna (Pengelola). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$me = require_role(['pengelola']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $a = post('aksi');
        if ($a === 'buat') {
            $role = post('role'); $user = strtolower(preg_replace('/[^a-z0-9_]/i', '', post('username'))); $nama = trim(post('nama'));
            if (!in_array($role, ['verifikator', 'keuangan', 'pengelola'], true) || strlen($user) < 4 || mb_strlen($nama) < 3) throw new RuntimeException('Lengkapi nama, username (≥ 4 huruf), dan peran.');
            if (val('SELECT 1 FROM users WHERE username=?', [$user])) throw new RuntimeException('Username sudah dipakai.');
            $pw = 'Rdk-' . substr(bin2hex(random_bytes(4)), 0, 6);
            q('INSERT INTO users (nama, username, password, role, status_verif, otp_ok) VALUES (?,?,?,?,"disetujui",1)', [$nama, $user, password_hash($pw, PASSWORD_DEFAULT), $role]);
            $_SESSION['pw_baru'] = [$user, $pw];
            flash('Akun ' . $user . ' dibuat.');
        } else {
            $t = one('SELECT * FROM users WHERE id=?', [(int)post('id')]);
            if (!$t || $t['id'] == $me['id']) throw new RuntimeException('Tidak bisa mengubah akunmu sendiri di sini.');
            if ($a === 'aktif') { q('UPDATE users SET aktif=1-aktif WHERE id=?', [$t['id']]); flash($t['nama'] . ($t['aktif'] ? ' dinonaktifkan.' : ' diaktifkan.')); }
            if ($a === 'reset') { $pw = 'Rdk-' . substr(bin2hex(random_bytes(4)), 0, 6); q('UPDATE users SET password=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $t['id']]); $_SESSION['pw_baru'] = [$t['username'] ?: $t['email'], $pw]; flash('Kata sandi ' . $t['nama'] . ' direset.'); }
            if ($a === 'cair') { q('UPDATE users SET dibekukan_sampai=NULL, strike=0 WHERE id=?', [$t['id']]); notify((int)$t['id'], 'Akun aktif kembali', 'Pembekuan akunmu dicabut oleh Pengelola.'); flash('Pembekuan ' . $t['nama'] . ' dicabut.'); }
        }
    } catch (Throwable $e) { flash($e->getMessage(), 'err'); }
    redirect('petugas/akun.php');
}
$pwBaru = $_SESSION['pw_baru'] ?? null; unset($_SESSION['pw_baru']);
$staff = all("SELECT * FROM users WHERE role<>'peminjam' ORDER BY FIELD(role,'pengelola','verifikator','keuangan'), nama");
$beku = all("SELECT * FROM users WHERE role='peminjam' AND (dibekukan_sampai >= CURDATE() OR strike > 0) ORDER BY dibekukan_sampai DESC, strike DESC");
staff_start('Akun petugas', 'petugas/akun.php');
?>
<div class="page-head"><div style="flex:1"><span class="sub">Pengelola</span><h1>Akun petugas</h1><span class="sub">Petugas masuk lewat pintu petugas dengan username. Kata sandi sementara hanya tampil sekali.</span></div></div>
<?php if ($pwBaru): ?><div class="glass card row rv" style="background:rgba(226,181,74,.2)"><span style="flex:1">Kata sandi sementara untuk <b><?= e($pwBaru[0]) ?></b>. Catat dan berikan langsung ke petugas:</span><span class="code" style="font-size:24px"><?= e($pwBaru[1]) ?></span><button class="btn sm" type="button" data-copy="<?= e($pwBaru[1]) ?>">Salin</button></div><?php endif; ?>
<div class="row" style="align-items:flex-start;gap:20px">
  <section class="glass card rv" style="flex:2 1 520px"><div class="scroll-x"><table class="tbl"><thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($staff as $s): ?><tr><td><b><?= e($s['nama']) ?></b></td><td><?= e($s['username']) ?></td><td><?= pill(ROLE_NAME[$s['role']], ['pengelola' => 'gold', 'verifikator' => 'info', 'keuangan' => 'ok'][$s['role']]) ?></td><td><?= $s['aktif'] ? pill('Aktif', 'ok') : pill('Nonaktif', 'mute') ?></td>
      <td><?php if ($s['id'] != $me['id']): ?><form method="post" class="row" style="gap:6px;justify-content:flex-end"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="btn ghost sm" name="aksi" value="reset">Reset sandi</button><button class="btn <?= $s['aktif'] ? 'danger' : 'green' ?> sm" name="aksi" value="aktif"><?= $s['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form><?php else: ?><small class="muted">kamu</small><?php endif; ?></td></tr><?php endforeach; ?>
  </tbody></table></div></section>
  <form method="post" class="glass card stack rv" style="flex:1 1 300px"><?= csrf_field() ?><input type="hidden" name="aksi" value="buat"><b style="font-size:17px">Tambah petugas</b>
    <label class="f">Nama<input class="in" name="nama" required></label>
    <label class="f">Username<input class="in" name="username" required pattern="[A-Za-z0-9_]{4,}" placeholder="mis. verif02"></label>
    <div class="chips"><?php foreach (['verifikator' => 'Verifikator', 'keuangan' => 'Admin Keuangan', 'pengelola' => 'Pengelola'] as $k => $l): ?><label class="chip"><input type="radio" name="role" value="<?= $k ?>" required <?= $k === 'verifikator' ? 'checked' : '' ?>><?= $l ?></label><?php endforeach; ?></div>
    <button class="btn gold">Buat akun</button></form>
</div>
<section class="glass card rv"><b>Pengguna dengan strike / dibekukan</b><div class="scroll-x"><table class="tbl"><thead><tr><th>Nama</th><th>Strike</th><th>Dibekukan sampai</th><th></th></tr></thead><tbody>
  <?php foreach ($beku as $b): ?><tr><td><?= e($b['nama']) ?></td><td><?= (int)$b['strike'] ?>/3</td><td><?= $b['dibekukan_sampai'] ? tgl($b['dibekukan_sampai']) : '-' ?></td><td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $b['id'] ?>"><button class="btn ghost sm" name="aksi" value="cair">Cabut strike/beku</button></form></td></tr><?php endforeach; ?>
  <?php if (!$beku): ?><tr><td colspan="4" class="empty">Tidak ada.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php dash_end(); ?>
