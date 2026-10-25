<?php
/** RODAKES — Notifikasi pengguna. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/includes/bootstrap.php';
$u = user();
if (!$u) redirect('login.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') { q('UPDATE notifikasi SET dibaca=1 WHERE user_id=?', [$u['id']]); flash('Semua notifikasi ditandai dibaca.'); redirect('notifikasi.php'); }
$list = all('SELECT * FROM notifikasi WHERE user_id=? ORDER BY id DESC LIMIT 60', [$u['id']]);
if ($u['role'] === 'peminjam') dash_start('Notifikasi', 'aqua', menu_peminjam($u), '', ['switch' => mode_switch('p'), 'who' => 'Level ' . $u['level']]);
else staff_start('Notifikasi', '');
?>
<div class="page-head"><div style="flex:1"><h1>Notifikasi</h1></div><form method="post"><?= csrf_field() ?><button class="btn ghost round">Tandai semua dibaca</button></form></div>
<div class="glass card stack">
  <?php if (!$list): ?><div class="empty">Belum ada notifikasi.</div><?php endif; ?>
  <?php foreach ($list as $n): ?>
    <div class="row" style="align-items:flex-start;gap:12px;<?= $n['dibaca'] ? 'opacity:.7' : '' ?>"><span style="width:10px;height:10px;margin-top:6px;border-radius:50%;background:<?= $n['dibaca'] ? '#BFD3D1' : 'var(--pink)' ?>;flex:none"></span><span style="flex:1"><b><?= e($n['judul']) ?></b><br><span class="small muted"><?= e($n['isi']) ?></span></span><small class="muted"><?= tgl($n['created_at'], true) ?></small></div>
  <?php endforeach; ?>
</div>
<?php dash_end(); ?>
