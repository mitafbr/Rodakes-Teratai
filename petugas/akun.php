<?php
/** RODAKES — Kelola pengguna. Admin hanya satu akun Google (ADMIN_EMAIL), jadi tidak ada pembuatan akun petugas. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$me = require_role(['pengelola']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $a = post('aksi');
        $t = one("SELECT * FROM users WHERE id=? AND role='peminjam'", [(int)post('id')]);
        if (!$t) throw new RuntimeException('Pengguna tidak ditemukan.');
        if ($a === 'aktif') { q('UPDATE users SET aktif=1-aktif WHERE id=?', [$t['id']]); flash($t['nama'] . ($t['aktif'] ? ' dinonaktifkan.' : ' diaktifkan.')); }
        if ($a === 'cair') { q('UPDATE users SET dibekukan_sampai=NULL, strike=0 WHERE id=?', [$t['id']]); notify((int)$t['id'], 'Akun aktif kembali', 'Strike dan pembekuan akunmu dicabut oleh Admin.'); flash('Strike ' . $t['nama'] . ' dicabut.'); }
    } catch (Throwable $e) { flash(pesan_galat($e), 'err'); }
    redirect('petugas/akun.php' . (post('q') !== '' ? '?q=' . urlencode(post('q')) : ''));
}
$cari = get('q');
$sql = "SELECT * FROM users WHERE role='peminjam'"; $arg = [];
if ($cari !== '') { $sql .= ' AND (nama ILIKE ? OR email ILIKE ? OR hp ILIKE ?)'; $arg = array_fill(0, 3, "%$cari%"); }
$list = all($sql . ' ORDER BY (strike > 0 OR dibekukan_sampai >= CURRENT_DATE) DESC, id DESC LIMIT 100', $arg);
staff_start('Pengguna', 'petugas/akun.php');
?>
<div class="page-head"><div style="flex:1"><span class="sub">Admin</span><h1>Pengguna</h1><span class="sub">Nonaktifkan akun bermasalah atau cabut strike. Yang kena strike tampil paling atas.</span></div>
  <form class="row" method="get"><input class="in" name="q" value="<?= e($cari) ?>" placeholder="Cari nama / email / HP" style="min-height:44px;width:220px"><button class="btn sm">Cari</button></form></div>
<section class="glass card rv"><div class="scroll-x"><table class="tbl"><thead><tr><th>Nama</th><th>Kontak</th><th>Status</th><th>Strike</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $s): $beku = $s['dibekukan_sampai'] && $s['dibekukan_sampai'] >= date('Y-m-d'); ?><tr><td><b><?= e($s['nama']) ?></b><br><small class="muted">Level <?= e($s['level']) ?> · daftar <?= tgl($s['created_at']) ?></small></td><td><small><?= e($s['email']) ?><br><?= e($s['hp']) ?></small></td>
    <td><?= $s['aktif'] ? pill(['menunggu' => 'Menunggu verifikasi', 'disetujui' => 'Aktif', 'ditolak' => 'Verifikasi ditolak'][$s['status_verif']], ['menunggu' => 'warn', 'disetujui' => 'ok', 'ditolak' => 'err'][$s['status_verif']]) : pill('Nonaktif', 'mute') ?></td>
    <td><?= (int)$s['strike'] ?>/3<?= $beku ? '<br><small>beku s.d. ' . tgl($s['dibekukan_sampai']) . '</small>' : '' ?></td>
    <td><form method="post" class="row" style="gap:6px;justify-content:flex-end"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><input type="hidden" name="q" value="<?= e($cari) ?>"><?php if ($s['strike'] || $beku): ?><button class="btn ghost sm" name="aksi" value="cair">Cabut strike</button><?php endif; ?><button class="btn <?= $s['aktif'] ? 'danger' : 'green' ?> sm" name="aksi" value="aktif"><?= $s['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form></td></tr><?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="5" class="empty">Belum ada pengguna.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php dash_end(); ?>
