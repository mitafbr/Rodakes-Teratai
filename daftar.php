<?php
/** RODAKES — Daftar akun Peminjam/Mitra (data diri + KTP + selfie). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/includes/bootstrap.php';
if (user()) redirect(user()['role'] === 'peminjam' ? 'peminjam/index.php' : 'petugas/laporan.php');

$kec = ['Banyumanik', 'Candisari', 'Gajahmungkur', 'Gayamsari', 'Genuk', 'Gunungpati', 'Mijen', 'Ngaliyan', 'Pedurungan', 'Semarang Barat', 'Semarang Selatan', 'Semarang Tengah', 'Semarang Timur', 'Semarang Utara', 'Tembalang', 'Tugu'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['isian'] = ['nama' => post('nama'), 'nik' => post('nik'), 'hp' => post('hp'), 'email' => post('email'), 'lahir' => post('lahir'), 'kecamatan' => post('kecamatan')];
    try {
        $nama = mb_substr(post('nama'), 0, 100); $nik = preg_replace('/\D/', '', post('nik')); $hp = preg_replace('/\D/', '', post('hp'));
        if (str_starts_with($hp, '62')) $hp = '0' . substr($hp, 2);
        $email = strtolower(post('email')); $pw = (string)($_POST['password'] ?? ''); $lahir = post('lahir');
        if (mb_strlen($nama) < 3) throw new RuntimeException('Nama minimal 3 huruf.');
        if (!preg_match('/^\d{16}$/', $nik)) throw new RuntimeException('NIK harus 16 digit.');
        if (!preg_match('/^08\d{8,12}$/', $hp)) throw new RuntimeException('Nomor HP harus diawali 08.');
        if (strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Format email tidak valid.');
        if (strlen($pw) < 8) throw new RuntimeException('Kata sandi minimal 8 karakter.');
        if (!in_array(post('kecamatan'), $kec, true)) throw new RuntimeException('Pilih kecamatan.');
        $tl = DateTime::createFromFormat('!Y-m-d', $lahir);
        if (!$tl || $tl->format('Y-m-d') !== $lahir || $tl > new DateTime('-17 years')) throw new RuntimeException('Isi tanggal lahir yang benar. Pendaftar minimal 17 tahun.');
        if (post('setuju') !== '1') throw new RuntimeException('Centang persetujuan penggunaan data dulu.');
        if (!batas('daftar:' . ip(), 10, 3600)) throw new RuntimeException('Terlalu banyak pendaftaran dari jaringan ini. Coba lagi satu jam lagi.');
        if (val('SELECT 1 FROM users WHERE nik=?', [$nik])) throw new RuntimeException('NIK sudah terdaftar. Satu NIK hanya untuk satu akun.');
        if (val('SELECT 1 FROM users WHERE email=? OR hp=?', [$email, $hp])) throw new RuntimeException('Email atau nomor HP sudah dipakai.');
        $hash = password_hash($pw, PASSWORD_DEFAULT);
        db()->beginTransaction();
        $ktp = upload('ktp', 'ktp', ['jpg', 'jpeg', 'png', 'webp']);
        $selfie = upload('selfie', 'selfie', ['jpg', 'jpeg', 'png', 'webp']);
        $uid = tambah('INSERT INTO users (nama,email,hp,password,nik,tgl_lahir,kecamatan,ktp_foto,selfie_foto) VALUES (?,?,?,?,?,?,?,?,?)',
            [$nama, $email, $hp, $hash, $nik, $lahir, post('kecamatan'), $ktp, $selfie]);
        q('UPDATE berkas SET pemilik_id=? WHERE jalur IN (?,?)', [$uid, $ktp, $selfie]);
        notify($uid, 'Pendaftaran diterima', 'Admin akan mencocokkan KTP dan selfie-mu. Hasilnya muncul di sini.');
        notify_admin('Pendaftar baru', $nama . ' menunggu verifikasi identitas.');
        db()->commit();
        unset($_SESSION['isian']);
        session_regenerate_id(true);
        $_SESSION['uid'] = $uid;
        $_SESSION['pwv'] = versi_sandi($hash);
        flash('Pendaftaran terkirim. Selamat datang, ' . $nama . '!');
        redirect('peminjam/index.php');
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        flash(pesan_galat($e), 'err');
    }
    redirect('daftar.php');
}
$i = $_SESSION['isian'] ?? []; unset($_SESSION['isian']);
$v = fn(string $k): string => e($i[$k] ?? '');
page_start('Daftar akun', 'dawn', ['css' => ['public.css']]);
public_nav();
?>
<section class="section" style="max-width:760px;padding-top:36px">
  <div class="glass card stack rv" style="padding:30px">
    <div><h1 style="font-size:28px;font-weight:800">Daftar akun RODAKES</h1><p class="muted small" style="margin:4px 0 0">Satu akun untuk meminjam dan menjadi Mitra. Foto KTP dan selfie hanya bisa dilihat kamu dan admin.</p></div>
    <form method="post" enctype="multipart/form-data" class="stack">
      <?= csrf_field() ?>
      <div class="grid g2">
        <label class="f">Nama lengkap (sesuai KTP)<input class="in" name="nama" required maxlength="100" value="<?= $v('nama') ?>" autocomplete="name"></label>
        <label class="f">NIK<input class="in" name="nik" inputmode="numeric" maxlength="16" pattern="\d{16}" required placeholder="16 digit" value="<?= $v('nik') ?>"></label>
        <label class="f">Nomor HP<input class="in" name="hp" inputmode="tel" required placeholder="08xx" value="<?= $v('hp') ?>" autocomplete="tel"></label>
        <label class="f">Email<input class="in" type="email" name="email" required maxlength="120" value="<?= $v('email') ?>" autocomplete="email"></label>
        <label class="f">Tanggal lahir<input class="in" type="date" name="lahir" required value="<?= $v('lahir') ?>"></label>
        <label class="f">Kecamatan<select class="in" name="kecamatan" required><?php foreach ($kec as $k): ?><option <?= ($i['kecamatan'] ?? '') === $k ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?></select></label>
      </div>
      <label class="f">Kata sandi<input class="in" type="password" name="password" minlength="8" required placeholder="Minimal 8 karakter" autocomplete="new-password"></label>
      <div class="grid g2">
        <label class="drop"><input type="file" name="ktp" accept="image/*" required><b>Foto KTP</b><small>tulisan terbaca jelas</small></label>
        <label class="drop"><input type="file" name="selfie" accept="image/*" required><b>Selfie memegang KTP</b><small>wajah & KTP terlihat jelas</small></label>
      </div>
      <label class="row small" style="font-weight:600;cursor:pointer;align-items:flex-start;flex-wrap:nowrap"><input type="checkbox" name="setuju" value="1" required style="width:20px;height:20px;flex:none;margin-top:2px;accent-color:var(--pink2)"><span>Saya setuju data dan foto KTP saya dipakai RODAKES untuk verifikasi, sesuai <a href="<?= base_url('privasi.php') ?>" target="_blank" rel="noopener">penjelasan privasi</a>.</span></label>
      <button class="btn pink block" style="min-height:54px">Kirim pendaftaran</button>
    </form>
    <p class="small" style="text-align:center;margin:0;font-weight:600">Sudah punya akun? <a href="<?= base_url('login.php') ?>" style="font-weight:800">Masuk</a></p>
  </div>
</section>
<?php public_footer(); page_end(); ?>
