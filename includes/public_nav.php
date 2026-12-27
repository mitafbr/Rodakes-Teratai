<?php
/** Navigasi atas halaman publik. */
function public_nav(): void
{
    $u = user();
    $dash = $u ? ($u['role'] === 'peminjam' ? 'peminjam/index.php' : 'petugas/laporan.php') : null;
    ?>
<header class="wrap" style="z-index:30">
  <nav class="topnav bar" aria-label="Navigasi utama">
    <a class="brand" href="<?= base_url() ?>"><span class="logo-mark"><?= LOGO_SVG ?></span><span><b>RODAKES</b><small>Rotasi alat kesehatan</small></span></a>
    <div class="navlinks" id="navlinks">
      <a href="<?= base_url('#cara') ?>">Cara kerja</a><a href="<?= base_url('#peran') ?>">Peran</a><a href="<?= base_url('katalog.php') ?>">Katalog</a>
      <a href="<?= base_url('#filosofi') ?>">Filosofi</a><a href="<?= base_url('#aman') ?>">Keamanan</a><a href="<?= base_url('#faq') ?>">FAQ</a>
    </div>
    <?php if ($u): ?>
      <a class="btn pink round" href="<?= base_url($dash) ?>">Dasbor saya</a>
    <?php else: ?>
      <a class="btn ghost round hide-sm" href="<?= base_url('daftar.php') ?>">Daftar</a>
      <a class="btn pink round" href="<?= base_url('login.php') ?>">Masuk</a>
    <?php endif; ?>
    <button class="icon-btn menu-btn" type="button" data-menu="mnav" aria-expanded="false" aria-label="Buka menu"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
  </nav>
  <div id="mnav" class="mnav glass">
    <a href="<?= base_url('#cara') ?>">Cara kerja</a><a href="<?= base_url('#peran') ?>">Peran</a><a href="<?= base_url('katalog.php') ?>">Katalog</a><a href="<?= base_url('#filosofi') ?>">Filosofi</a><a href="<?= base_url('#aman') ?>">Keamanan</a><a href="<?= base_url('#faq') ?>">FAQ</a>
  </div>
</header>
<?php
}
function public_footer(): void
{
    ?>
<footer class="pfoot bar">
  <div class="wrap row" style="justify-content:space-between">
    <span class="brand" style="margin:0"><span class="logo-mark"><?= LOGO_SVG ?></span><b>RODAKES</b></span>
    <span class="small">Copyright © 2026 RODAKES · mitafbr. All Rights Reserved.</span>
    <span class="small"><a href="<?= base_url('privasi.php') ?>" style="color:inherit">Privasi</a> · <a href="<?= base_url('login.php?pintu=petugas') ?>" style="color:inherit">Admin</a><?php if ($k = (string)setting('kontak_admin', '')): ?> · Kontak: <?= e($k) ?><?php endif; ?></span>
    <span class="small">Tugas Rekayasa Perangkat Lunak · Teknik Informatika UDINUS</span>
  </div>
</footer>
<?php
}
