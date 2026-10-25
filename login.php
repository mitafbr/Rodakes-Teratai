<?php
/** RODAKES — Login dua pintu. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/includes/bootstrap.php';

$pintu = get('pintu') === 'petugas' ? 'petugas' : 'pinjam';
if (user()) redirect(user()['role'] === 'peminjam' ? 'peminjam/index.php' : 'petugas/index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pintu = post('pintu') === 'petugas' ? 'petugas' : 'pinjam';
    $id = post('akun'); $pw = (string)($_POST['password'] ?? '');
    // batasi percobaan
    $_SESSION['tries'] = ($_SESSION['tries'] ?? 0) + 1;
    if ($_SESSION['tries'] > 8 && time() - ($_SESSION['try_t'] ?? 0) < 300) { flash('Terlalu banyak percobaan. Tunggu 5 menit.', 'err'); redirect('login.php?pintu=' . $pintu); }
    $_SESSION['try_t'] = time();
    if ($pintu === 'petugas') $u = one("SELECT * FROM users WHERE username=? AND role IN ('verifikator','keuangan','pengelola')", [$id]);
    else $u = one("SELECT * FROM users WHERE (email=? OR hp=?) AND role='peminjam'", [$id, $id]);
    if (!$u || !password_verify($pw, $u['password'])) { flash('ID atau kata sandi salah.', 'err'); redirect('login.php?pintu=' . $pintu); }
    if (!$u['aktif']) { flash('Akun ini dinonaktifkan. Hubungi Pengelola.', 'err'); redirect('login.php?pintu=' . $pintu); }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id']; $_SESSION['tries'] = 0;
    flash('Selamat datang, ' . $u['nama'] . '.');
    redirect($u['role'] === 'peminjam' ? 'peminjam/index.php' : 'petugas/index.php');
}
$p = $pintu === 'pinjam';
page_start('Masuk', $p ? 'dawn' : 'ocean', ['css' => ['public.css']]);
?>
<div class="login">
  <div class="login-art <?= $p ? 'pinjam' : 'petugas' ?>">
    <a class="brand" href="<?= base_url() ?>"><span class="logo-mark"><?= LOGO_SVG ?></span><span><b>RODAKES</b><small>Kembali ke beranda</small></span></a>
    <div style="flex:1;display:flex;align-items:center;justify-content:center"><div style="width:min(440px,86%)" data-bloom><?= lotus('side') ?></div></div>
    <div class="rv"><h1 style="font-size:40px;line-height:1.1;font-weight:800"><?= $p ? 'Pinjam alat dari tetangga, dengan aman.' : 'Pintu kerja tim RODAKES.' ?></h1>
      <p style="font-size:16px;line-height:1.6;opacity:.92;max-width:460px"><?= $p ? 'Identitas terverifikasi, uang ditahan rekening bersama, dan alat selalu lolos Mekar Bersih sebelum sampai ke tanganmu.' : 'Verifikasi identitas dan alat, cocokkan pembayaran, putuskan sengketa, dan kelola tarif dari satu tempat.' ?></p></div>
  </div>
  <div class="login-form">
    <div class="glass card stack" style="width:100%;max-width:460px;padding:32px">
      <div class="tabs" role="tablist"><a href="?pintu=pinjam" class="<?= $p ? 'on p' : '' ?>" role="tab" aria-selected="<?= $p ? 'true' : 'false' ?>">Pinjam Alat</a><a href="?pintu=petugas" class="<?= !$p ? 'on s' : '' ?>" role="tab" aria-selected="<?= !$p ? 'true' : 'false' ?>">Masuk Petugas</a></div>
      <div><h2 style="font-size:26px;font-weight:800"><?= $p ? 'Selamat datang kembali' : 'Masuk Petugas' ?></h2><p class="muted small" style="margin:4px 0 0"><?= $p ? 'Untuk Peminjam dan Mitra. Satu akun bisa keduanya.' : 'Menu menyesuaikan jabatan akunmu. Akun dibuat oleh Pengelola.' ?></p></div>
      <form method="post" class="stack" autocomplete="on">
        <?= csrf_field() ?><input type="hidden" name="pintu" value="<?= $p ? 'pinjam' : 'petugas' ?>">
        <?php if (!$p): ?>
          <div class="chips" role="radiogroup" aria-label="Akun demo">
            <?php foreach (['verif01' => 'Verifikator', 'keuangan01' => 'Admin Keuangan', 'pengelola01' => 'Pengelola'] as $k => $l): ?>
              <button type="button" class="chip" onclick="this.form.akun.value='<?= $k ?>';document.querySelectorAll('[data-demo]').forEach(b=>b.classList.remove('on'));this.classList.add('on')" data-demo><?= $l ?></button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <label class="f"><?= $p ? 'Nomor HP atau email' : 'ID petugas' ?><input class="in" name="akun" required value="<?= $p ? 'rina@contoh.id' : 'verif01' ?>" autocomplete="username"></label>
        <label class="f">Kata sandi<input class="in" type="password" name="password" required value="<?= $p ? 'rodakes123' : 'petugas123' ?>" autocomplete="current-password"></label>
        <small class="muted">Akun demo sudah terisi. Tinggal tekan Masuk.</small>
        <button class="btn <?= $p ? 'pink' : '' ?> block" style="min-height:54px;font-size:16px">Masuk</button>
      </form>
      <?php if ($p): ?><p class="small" style="text-align:center;margin:0;font-weight:600">Belum punya akun? <a href="<?= base_url('daftar.php') ?>" style="font-weight:800">Daftar sekarang</a></p>
      <?php else: ?><p class="small muted" style="margin:0">Halaman ini tidak punya tombol daftar. Lupa sandi? Hubungi Pengelola.</p><?php endif; ?>
    </div>
  </div>
</div>
<?php page_end(); ?>
