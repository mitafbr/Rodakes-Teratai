<?php
/** RODAKES — Pengaturan tarif, komisi & rekening (Admin). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$me = require_role(['pengelola']);
$NUM = ['bagi_mitra', 'bagi_rodakes', 'bagi_sosial', 'bagi_lindung', 'biaya_layanan', 'ongkir_z1', 'ongkir_z2', 'ongkir_z3', 'max_Mobilitas', 'max_Pernapasan', 'max_Alat ukur', 'max_Perawatan'];
$TXT = ['rek_bersama', 'ewallet', 'kontak_admin'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = array_filter((array)($_POST['s'] ?? []), 'is_string');
    $sum = 0; foreach (['bagi_mitra', 'bagi_rodakes', 'bagi_sosial', 'bagi_lindung'] as $k) $sum += (int)($in[$k] ?? 0);
    if ($sum !== 100) { flash('Pembagian harus berjumlah 100%. Sekarang ' . $sum . '%.', 'err'); redirect('petugas/tarif.php'); }
    $st = db()->prepare('INSERT INTO pengaturan (k, v) VALUES (?, ?) ON CONFLICT (k) DO UPDATE SET v = EXCLUDED.v');
    foreach ($NUM as $k) if (isset($in[$k])) $st->execute([$k, (string)max(0, (int)$in[$k])]);
    foreach ($TXT as $k) if (isset($in[$k])) $st->execute([$k, mb_substr(trim($in[$k]), 0, 200)]);
    flash('Pengaturan tersimpan dan berlaku untuk transaksi baru.');
    redirect('petugas/tarif.php');
}
$s = fn($k) => e((string)setting($k, ''));
staff_start('Tarif & komisi', 'petugas/tarif.php');
?>
<div class="page-head"><div style="flex:1"><span class="sub">Admin</span><h1>Tarif & komisi</h1><span class="sub">Perubahan hanya berlaku untuk pinjaman baru; transaksi berjalan memakai angka saat diajukan.</span></div></div>
<form method="post" class="row" style="align-items:flex-start;gap:20px" oninput="const t=['bagi_mitra','bagi_rodakes','bagi_sosial','bagi_lindung'].reduce((a,k)=>a+(+this.elements['s['+k+']'].value||0),0);sumOut.textContent=t+'%';sumOut.style.color=t===100?'var(--green)':'#B33';[...document.querySelectorAll('[data-seg]')].forEach(el=>el.style.flex=(+this.elements['s['+el.dataset.seg+']'].value||0))"><?= csrf_field() ?>
  <section class="glass card stack rv" style="flex:1 1 380px"><b style="font-size:17px">Pembagian setiap sewa (BR-03)</b>
    <div class="row" style="gap:0;height:22px;border-radius:999px;overflow:hidden"><?php foreach (['bagi_mitra' => '#2F8F6B', 'bagi_rodakes' => '#2FA7DA', 'bagi_sosial' => '#E26A94', 'bagi_lindung' => '#E2B54A'] as $k => $c): ?><span data-seg="<?= $k ?>" style="flex:<?= (int)setting($k) ?>;background:<?= $c ?>;height:100%;transition:flex .5s var(--ease)"></span><?php endforeach; ?></div>
    <div class="grid g2">
      <?php foreach (['bagi_mitra' => 'Mitra pemilik alat', 'bagi_rodakes' => 'Operasional RODAKES', 'bagi_sosial' => 'Dana Sosial (subsidi Prioritas)', 'bagi_lindung' => 'Dana Perlindungan'] as $k => $l): ?><label class="f"><?= $l ?> (%)<input class="in" type="number" min="0" max="100" name="s[<?= $k ?>]" value="<?= $s($k) ?>"></label><?php endforeach; ?>
    </div>
    <div class="row">Jumlah <b id="sumOut" style="color:var(--green)">100%</b></div>
    <label class="f">Biaya layanan per transaksi (Rp)<input class="in" type="number" min="0" step="500" name="s[biaya_layanan]" value="<?= $s('biaya_layanan') ?>"></label>
  </section>
  <section class="glass card stack rv" style="flex:1 1 380px"><b style="font-size:17px">Ongkos antar & batas tarif</b>
    <div class="grid g3"><?php foreach ([1 => '≤ 3 km', 2 => '3–7 km', 3 => '7–15 km'] as $z => $l): ?><label class="f">Zona <?= $z ?> <small class="muted"><?= $l ?></small><input class="in" type="number" min="0" step="1000" name="s[ongkir_z<?= $z ?>]" value="<?= $s('ongkir_z' . $z) ?>"></label><?php endforeach; ?></div>
    <div class="grid g2"><?php foreach (['Mobilitas', 'Pernapasan', 'Alat ukur', 'Perawatan'] as $k): ?><label class="f">Maks tarif <?= $k ?> /hari<input class="in" type="number" min="1000" step="500" name="s[max_<?= $k ?>]" value="<?= $s('max_' . $k) ?>"></label><?php endforeach; ?></div>
    <?php if (setting('rek_bersama', '') === '' && setting('ewallet', '') === ''): ?><div class="alert gold">Isi minimal satu tujuan pembayaran. Selama kosong, peminjam belum bisa membayar.</div><?php endif; ?>
    <label class="f">Rekening bank penampung<input class="in" name="s[rek_bersama]" value="<?= $s('rek_bersama') ?>" maxlength="200" placeholder="mis. BCA 1234567890 a.n. Nama"></label>
    <label class="f">E-wallet penampung<input class="in" name="s[ewallet]" value="<?= $s('ewallet') ?>" maxlength="200" placeholder="mis. DANA 08xx a.n. Nama"></label>
    <label class="f">Kontak admin (tampil untuk umum)<input class="in" name="s[kontak_admin]" value="<?= $s('kontak_admin') ?>" maxlength="200" placeholder="mis. WhatsApp 08xx atau email"></label>
    <button class="btn gold" style="min-height:54px">Simpan pengaturan</button>
  </section>
</form>
<?php dash_end(); ?>
