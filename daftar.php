<?php
/** RODAKES — Daftar akun Peminjam/Mitra (KTP + selfie + OTP simulasi). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/includes/bootstrap.php';

$step = $_SESSION['reg_step'] ?? 1;
if (get('ulang')) { unset($_SESSION['reg'], $_SESSION['reg_step'], $_SESSION['otp']); redirect('daftar.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (post('tahap') === '1') {
            $nama = post('nama'); $nik = preg_replace('/\D/', '', post('nik')); $hp = preg_replace('/\D/', '', post('hp'));
            $email = strtolower(post('email')); $pw = (string)($_POST['password'] ?? '');
            if (mb_strlen($nama) < 3) throw new RuntimeException('Nama minimal 3 huruf.');
            if (!preg_match('/^\d{16}$/', $nik)) throw new RuntimeException('NIK harus 16 digit.');
            if (!preg_match('/^08\d{8,12}$/', $hp)) throw new RuntimeException('Nomor HP harus diawali 08.');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Format email tidak valid.');
            if (strlen($pw) < 8) throw new RuntimeException('Kata sandi minimal 8 karakter.');
            if (val('SELECT 1 FROM users WHERE nik=?', [$nik])) throw new RuntimeException('NIK sudah terdaftar. Satu NIK hanya untuk satu akun.');
            if (val('SELECT 1 FROM users WHERE email=? OR hp=?', [$email, $hp])) throw new RuntimeException('Email atau nomor HP sudah dipakai.');
            $ktp = upload('ktp', 'ktp', ['jpg', 'jpeg', 'png', 'webp']);
            $selfie = upload('selfie', 'selfie', ['jpg', 'jpeg', 'png', 'webp']);
            $_SESSION['reg'] = compact('nama', 'nik', 'hp', 'email', 'ktp', 'selfie') + ['pw' => password_hash($pw, PASSWORD_DEFAULT), 'kec' => post('kecamatan'), 'lahir' => post('lahir') ?: null];
            $_SESSION['otp'] = kode6(); $_SESSION['reg_step'] = 2;
            flash('Kode OTP dikirim ke ' . $hp . ' (simulasi, kodenya ditampilkan di layar).');
        } elseif (post('tahap') === '2' && !empty($_SESSION['reg'])) {
            if (post('otp') !== ($_SESSION['otp'] ?? '')) throw new RuntimeException('Kode OTP salah.');
            $r = $_SESSION['reg'];
            q('INSERT INTO users (nama,email,hp,password,role,nik,tgl_lahir,kecamatan,ktp_foto,selfie_foto,otp_ok,status_verif) VALUES (?,?,?,?,"peminjam",?,?,?,?,?,1,"menunggu")',
              [$r['nama'], $r['email'], $r['hp'], $r['pw'], $r['nik'], $r['lahir'], $r['kec'], $r['ktp'], $r['selfie']]);
            $uid = (int)db()->lastInsertId();
            notify($uid, 'Pendaftaran diterima', 'Verifikator mencocokkan KTP dan selfie maksimal 1×24 jam.');
            unset($_SESSION['reg'], $_SESSION['otp']); $_SESSION['reg_step'] = 3;
        }
    } catch (Throwable $e) { flash($e->getMessage(), 'err'); }
    redirect('daftar.php');
}
$step = $_SESSION['reg_step'] ?? 1;
$kec = ['Banyumanik', 'Candisari', 'Gajahmungkur', 'Gayamsari', 'Genuk', 'Gunungpati', 'Mijen', 'Ngaliyan', 'Pedurungan', 'Semarang Barat', 'Semarang Selatan', 'Semarang Tengah', 'Semarang Timur', 'Semarang Utara', 'Tembalang', 'Tugu'];
page_start('Daftar akun', 'dawn', ['css' => ['public.css']]);
public_nav();
?>
<section class="section" style="max-width:760px;padding-top:36px">
  <div class="glass card stack rv" style="padding:30px">
    <div class="row" style="gap:6px"><?php foreach (['Data & KTP', 'OTP HP', 'Selesai'] as $i => $l): ?><span class="pill <?= $step > $i + 1 ? 'ok' : ($step === $i + 1 ? 'pink' : 'mute') ?>" style="flex:1;justify-content:center;padding:9px"><?= $i + 1 ?> · <?= $l ?></span><?php endforeach; ?></div>
    <?php if ($step === 1): ?>
      <div><h1 style="font-size:28px;font-weight:800">Daftar akun RODAKES</h1><p class="muted small" style="margin:4px 0 0">Satu akun untuk meminjam dan menjadi Mitra. Data KTP hanya dilihat Verifikator.</p></div>
      <form method="post" enctype="multipart/form-data" class="stack">
        <?= csrf_field() ?><input type="hidden" name="tahap" value="1">
        <div class="grid g2">
          <label class="f">Nama lengkap (sesuai KTP)<input class="in" name="nama" required></label>
          <label class="f">NIK<input class="in" name="nik" inputmode="numeric" maxlength="16" pattern="\d{16}" required placeholder="16 digit"></label>
          <label class="f">Nomor HP<input class="in" name="hp" inputmode="numeric" required placeholder="08xx"></label>
          <label class="f">Email<input class="in" type="email" name="email" required></label>
          <label class="f">Tanggal lahir<input class="in" type="date" name="lahir"></label>
          <label class="f">Kecamatan<select class="in" name="kecamatan" required><?php foreach ($kec as $k) echo '<option>' . e($k) . '</option>'; ?></select></label>
        </div>
        <label class="f">Kata sandi<input class="in" type="password" name="password" minlength="8" required placeholder="Minimal 8 karakter"></label>
        <div class="grid g2">
          <label class="drop"><input type="file" name="ktp" accept="image/*" capture="environment" required><b>Foto KTP</b><small>JPG/PNG, maks. 8 MB</small></label>
          <label class="drop"><input type="file" name="selfie" accept="image/*" capture="user" required><b>Selfie memegang KTP</b><small>wajah & KTP terlihat jelas</small></label>
        </div>
        <button class="btn pink block" style="min-height:54px">Lanjut ke OTP</button>
      </form>
    <?php elseif ($step === 2): ?>
      <h1 style="font-size:28px;font-weight:800">Masukkan kode OTP</h1>
      <div class="alert info">Simulasi SMS: kode OTP untuk <?= e($_SESSION['reg']['hp'] ?? '') ?> adalah <b style="letter-spacing:.2em"><?= e($_SESSION['otp'] ?? '') ?></b></div>
      <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="tahap" value="2">
        <input class="in code" name="otp" inputmode="numeric" maxlength="6" required style="text-align:center;font-size:28px;letter-spacing:.4em" autofocus>
        <button class="btn pink block" style="min-height:54px">Verifikasi & kirim pendaftaran</button>
      </form>
      <a class="small" href="?ulang=1">Ulangi pendaftaran</a>
    <?php else: unset($_SESSION['reg_step']); ?>
      <div style="text-align:center" class="stack">
        <div style="width:200px;margin:0 auto" data-bloom><?= lotus('top') ?></div>
        <h1 style="font-size:28px;font-weight:800">Pendaftaran terkirim</h1>
        <p class="muted" style="margin:0">Verifikator mencocokkan KTP dan selfie maksimal 1×24 jam. Kamu mulai di level <b>Tunas</b>: bisa meminjam alat risiko rendah. Sambil menunggu, kamu sudah bisa masuk.</p>
        <a class="btn pink round" href="<?= base_url('login.php') ?>">Masuk sekarang</a>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php public_footer(); page_end(); ?>
