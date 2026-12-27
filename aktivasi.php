<?php
/** RODAKES — Aktivasi akun admin lewat tautan sekali pakai. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/includes/bootstrap.php';
header('Referrer-Policy: no-referrer');
$token = (string)(post('token') ?: get('token'));
$hash = (string)setting('aktivasi_admin', '');
if (!batas('aktivasi:' . ip(), 20, 900)) halaman_pesan(429, 'Terlalu banyak percobaan', 'Tunggu 15 menit lalu coba lagi.');
if ($hash === '' || $token === '' || !hash_equals($hash, hash('sha256', $token))) halaman_pesan(404, 'Tautan tidak berlaku', 'Tautan aktivasi ini salah atau sudah pernah dipakai.');

$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = mb_substr(post('nama'), 0, 100);
    $user = strtolower(post('username'));
    $pw = (string)($_POST['password'] ?? '');
    if (mb_strlen($nama) < 3) $galat = 'Nama minimal 3 huruf.';
    elseif (!preg_match('/^[a-z0-9_]{4,40}$/', $user)) $galat = 'ID admin 4–40 karakter: huruf kecil, angka, atau garis bawah.';
    elseif (strlen($pw) < 10) $galat = 'Kata sandi admin minimal 10 karakter.';
    elseif ($pw !== (string)($_POST['ulang'] ?? '')) $galat = 'Kedua kata sandi tidak sama.';
    else {
        db()->beginTransaction();
        // token dihapus lebih dulu: hanya satu permintaan yang bisa memakainya
        if (q("DELETE FROM pengaturan WHERE k='aktivasi_admin' AND v=?", [$hash])->rowCount() !== 1) { db()->rollBack(); halaman_pesan(404, 'Tautan tidak berlaku', 'Tautan ini baru saja dipakai.'); }
        $h = password_hash($pw, PASSWORD_DEFAULT);
        $id = val("SELECT id FROM users WHERE role='pengelola'");
        if ($id) q('UPDATE users SET nama=?, username=?, password=?, aktif=1 WHERE id=?', [$nama, $user, $h, $id]);
        else $id = tambah("INSERT INTO users (nama, username, password, role, status_verif) VALUES (?,?,?,'pengelola','disetujui')", [$nama, $user, $h]);
        db()->commit();
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$id;
        $_SESSION['pwv'] = versi_sandi($h);
        flash('Akun admin aktif. Selamat datang, ' . $nama . '!');
        redirect('petugas/laporan.php');
    }
}
page_start('Aktivasi admin', 'golden', ['css' => ['public.css']]);
?>
<section class="section" style="max-width:560px;padding-top:60px">
  <form method="post" action="<?= base_url('aktivasi.php') ?>" class="glass card stack rv" style="padding:30px" autocomplete="on"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
    <div><h1 style="font-size:28px;font-weight:800">Buat akun admin</h1><p class="muted small" style="margin:4px 0 0">Kamu satu-satunya admin RODAKES. Tautan ini mati begitu akunmu dibuat.</p></div>
    <?php if ($galat): ?><div class="alert err" role="alert"><?= e($galat) ?></div><?php endif; ?>
    <label class="f">Nama<input class="in" name="nama" required value="<?= e(post('nama')) ?>"></label>
    <label class="f">ID admin (dipakai saat masuk)<input class="in" name="username" required pattern="[A-Za-z0-9_]{4,40}" value="<?= e(post('username')) ?>" autocomplete="username"></label>
    <label class="f">Kata sandi<input class="in" type="password" name="password" minlength="10" required autocomplete="new-password" placeholder="Minimal 10 karakter"></label>
    <label class="f">Ulangi kata sandi<input class="in" type="password" name="ulang" minlength="10" required autocomplete="new-password"></label>
    <button class="btn gold block" style="min-height:54px">Aktifkan akun admin</button>
  </form>
</section>
<?php page_end(); ?>
