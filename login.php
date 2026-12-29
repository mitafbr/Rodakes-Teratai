<?php
/** RODAKES — Login dua pintu. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/includes/bootstrap.php';

$pintu = get('pintu') === 'petugas' ? 'petugas' : 'pinjam';
if (user()) redirect(user()['role'] === 'peminjam' ? 'peminjam/index.php' : 'petugas/laporan.php');

$p = $pintu === 'pinjam';
page_start('Masuk', $p ? 'dawn' : 'ocean', ['css' => ['public.css']]);
?>
<div class="login">
  <div class="login-art <?= $p ? 'pinjam' : 'petugas' ?>">
    <a class="brand" href="<?= base_url() ?>"><span class="logo-mark"><?= LOGO_SVG ?></span><span><b>RODAKES</b><small>Kembali ke beranda</small></span></a>
    <div style="flex:1;display:flex;align-items:center;justify-content:center"><div style="width:min(440px,86%)" data-bloom><?= lotus('side') ?></div></div>
    <div class="rv"><h1 style="font-size:40px;line-height:1.1;font-weight:800"><?= $p ? 'Pinjam alat dari tetangga, dengan aman.' : 'Ruang admin RODAKES.' ?></h1>
      <p style="font-size:16px;line-height:1.6;opacity:.92;max-width:460px"><?= $p ? 'Identitas terverifikasi, uang ditahan rekening bersama, dan alat selalu lolos Mekar Bersih sebelum sampai ke tanganmu.' : 'Verifikasi identitas dan alat, cocokkan pembayaran, putuskan sengketa, dan kelola tarif dari satu tempat.' ?></p></div>
  </div>
  <div class="login-form">
    <div class="glass card stack" style="width:100%;max-width:460px;padding:32px">
      <div><h2 style="font-size:26px;font-weight:800"><?= $p ? 'Selamat datang kembali' : 'Masuk Admin' ?></h2><p class="muted small" style="margin:4px 0 0"><?= $p ? 'Untuk Peminjam dan Mitra. Satu akun bisa keduanya.' : 'Khusus admin RODAKES.' ?></p></div>
      <?= tombol_google($p ? 'pink' : '') ?>
      <?php if ($p): ?><p class="small muted" style="text-align:center;margin:0">Belum punya akun? Tombol yang sama juga untuk mendaftar. Kamu tidak perlu membuat kata sandi.</p>
      <?php else: ?><p class="small muted" style="margin:0"><a href="?pintu=pinjam">Bukan admin? Masuk di sini.</a></p><?php endif; ?>
    </div>
  </div>
</div>
<?php page_end(); ?>
