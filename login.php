<?php
/** RODAKES — Login dua pintu. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/includes/bootstrap.php';

$pintu = get('pintu') === 'petugas' ? 'petugas' : 'pinjam';
if (user()) redirect(user()['role'] === 'peminjam' ? 'peminjam/index.php' : 'petugas/laporan.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pintu = post('pintu') === 'petugas' ? 'petugas' : 'pinjam';
    $id = post('akun'); $pw = (string)($_POST['password'] ?? '');
    // batasi percobaan per akun+jaringan dan per jaringan
    if (!batas('masuk:' . strtolower($id) . '|' . ip(), 8, 600) || !batas('masuk-ip:' . ip(), 60, 600)) { flash('Terlalu banyak percobaan. Tunggu 10 menit.', 'err'); redirect('login.php?pintu=' . $pintu); }
    if ($pintu === 'petugas') $u = one("SELECT * FROM users WHERE username=? AND role='pengelola'", [strtolower($id)]);
    else $u = one("SELECT * FROM users WHERE (email=? OR hp=?) AND role='peminjam'", [strtolower($id), preg_replace('/^62/', '0', preg_replace('/\D/', '', $id))]);
    if (!$u || !password_verify($pw, $u['password'])) { flash('ID atau kata sandi salah.', 'err'); redirect('login.php?pintu=' . $pintu); }
    if (!$u['aktif']) { flash('Akun ini dinonaktifkan. Hubungi admin.', 'err'); redirect('login.php?pintu=' . $pintu); }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['pwv'] = versi_sandi($u['password']);
    flash('Selamat datang, ' . $u['nama'] . '.');
    redirect($u['role'] === 'peminjam' ? 'peminjam/index.php' : 'petugas/laporan.php');
}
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
      <form method="post" class="stack" autocomplete="on">
        <?= csrf_field() ?><input type="hidden" name="pintu" value="<?= $p ? 'pinjam' : 'petugas' ?>">
        <label class="f"><?= $p ? 'Nomor HP atau email' : 'ID admin' ?><input class="in" name="akun" required autocomplete="username"></label>
        <label class="f">Kata sandi<input class="in" type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn <?= $p ? 'pink' : '' ?> block" style="min-height:54px;font-size:16px">Masuk</button>
      </form>
      <?php if ($p): ?><p class="small" style="text-align:center;margin:0;font-weight:600">Belum punya akun? <a href="<?= base_url('daftar.php') ?>" style="font-weight:800">Daftar sekarang</a></p>
        <p class="small muted" style="text-align:center;margin:0">Lupa kata sandi? Minta admin meresetnya<?= ($k = (string)setting('kontak_admin', '')) !== '' ? ': ' . e($k) : '' ?>.</p>
      <?php else: ?><p class="small muted" style="margin:0"><a href="?pintu=pinjam">Bukan admin? Masuk di sini.</a></p><?php endif; ?>
    </div>
  </div>
</div>
<?php page_end(); ?>
