<?php
/** RODAKES — Checklist Mekar Bersih (Mitra). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role(['peminjam']);
$list = all("SELECT * FROM alat WHERE mitra_id=? AND status='dibersihkan' ORDER BY id", [$u['id']]);
$id = (int)(get('alat') ?: post('alat') ?: ($list[0]['id'] ?? 0));
$a = $id ? one("SELECT * FROM alat WHERE id=? AND mitra_id=? AND status='dibersihkan'", [$id, $u['id']]) : null;
$mb = $a ? one('SELECT * FROM mekar_bersih WHERE alat_id=? AND selesai=0 ORDER BY id DESC LIMIT 1', [$a['id']]) : null;
if ($a && !$mb) { q('INSERT INTO mekar_bersih (alat_id, checklist) VALUES (?, ?)', [$a['id'], '[0,0,0,0,0,0]']); $mb = one('SELECT * FROM mekar_bersih WHERE alat_id=? AND selesai=0 ORDER BY id DESC LIMIT 1', [$a['id']]); }
$items = $a ? (CHECKLIST[$a['kategori']] ?? CHECKLIST['Mobilitas']) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $a) {
    try {
        $cek = []; foreach ($items as $i => $_) $cek[] = isset($_POST['c'][$i]) ? 1 : 0;
        $old = json_decode((string)$mb['foto'], true) ?: [];
        foreach ($_FILES['foto']['name'] ?? [] as $i => $n) {
            if (($_FILES['foto']['error'][$i] ?? 4) === UPLOAD_ERR_NO_FILE) continue;
            $_FILES['f1'] = ['name' => $n, 'type' => $_FILES['foto']['type'][$i], 'tmp_name' => $_FILES['foto']['tmp_name'][$i], 'error' => $_FILES['foto']['error'][$i], 'size' => $_FILES['foto']['size'][$i]];
            $old[] = upload('f1', 'mekar_bersih', ['jpg', 'jpeg', 'png', 'webp']);
        }
        q('UPDATE mekar_bersih SET checklist=?, foto=? WHERE id=?', [json_encode($cek), json_encode(array_slice($old, -6)), $mb['id']]);
        if (post('aksi') === 'selesai') {
            if (array_sum($cek) < count($items) || count($old) < 2) throw new RuntimeException('Lengkapi semua langkah dan minimal 2 foto dulu.');
            q('UPDATE mekar_bersih SET selesai=1, selesai_at=NOW() WHERE id=?', [$mb['id']]);
            q("UPDATE alat SET status='tersedia', terbantu=terbantu+1 WHERE id=?", [$a['id']]); // BR-09
            $w = one('SELECT * FROM daftar_tunggu WHERE alat_id=? ORDER BY id LIMIT 1', [$a['id']]);
            if ($w) notify((int)$w['user_id'], 'Giliranmu!', $a['nama'] . ' sudah Mekar Bersih dan tersedia. Ajukan dalam 12 jam.');
            flash('Mekar! ' . $a['nama'] . ' tampil Tersedia lagi di katalog. 🌸');
            redirect('mitra/mekar.php?mekar=1');
        }
        flash('Checklist tersimpan.');
    } catch (Throwable $e) { flash($e->getMessage(), 'err'); }
    redirect('mitra/mekar.php?alat=' . $a['id']);
}
$cek = $mb ? (json_decode((string)$mb['checklist'], true) ?: []) : [];
$fotos = $mb ? (json_decode((string)$mb['foto'], true) ?: []) : [];
$done = array_sum($cek);
dash_start('Mekar Bersih', 'emerald', menu_mitra($u), 'mitra/mekar.php', ['switch' => mode_switch('m'), 'who' => 'Mitra · ' . $u['level']]);
?>
<div class="page-head"><div style="flex:1"><h1>Mekar Bersih</h1><span class="sub">Bersihkan & disinfeksi sendiri tanpa ke klinik. Komponen yang masuk mulut/hidung selalu diganti baru.</span></div>
  <?php if (count($list) > 1): ?><div class="chips"><?php foreach ($list as $l): ?><a class="chip<?= $l['id'] == $id ? ' on' : '' ?>" href="?alat=<?= $l['id'] ?>"><?= e($l['nama']) ?></a><?php endforeach; ?></div><?php endif; ?></div>
<?php if (get('mekar')): ?><div class="glass card row rv" style="justify-content:center;text-align:center"><div style="width:220px" data-bloom><?= lotus('top') ?></div><div><h2 style="font-size:26px">Alat mekar lagi!</h2><p class="muted">Terima kasih sudah menjaga kebersihan. Peminjam berikutnya akan menilainya.</p></div></div><?php endif; ?>
<?php if (!$a): ?><div class="glass card empty">Tidak ada alat yang menunggu dibersihkan.</div><?php else: ?>
<form method="post" enctype="multipart/form-data" class="glass card row rv" style="align-items:flex-start;gap:24px"><?= csrf_field() ?><input type="hidden" name="alat" value="<?= $a['id'] ?>">
  <div class="stack" style="flex:1 1 260px;align-items:center">
    <div style="align-self:stretch"><small style="font-weight:800;letter-spacing:.12em;color:var(--green)">MEKAR BERSIH</small><h2 style="font-size:22px"><?= e($a['nama']) ?></h2><small class="muted"><?= e($a['kode']) ?> · <?= e($a['kategori']) ?></small></div>
    <div style="position:relative;width:240px;height:240px" aria-label="<?= $done ?> dari 6 langkah">
      <div style="position:absolute;inset:0;border-radius:50%;background:<?= $done === count($items) ? 'radial-gradient(circle,#DDF1E8 55%,#7CC6A4)' : 'radial-gradient(circle,#EFE6DE 55%,#CDB8A6)' ?>;transition:background .6s"></div>
      <?php foreach ($items as $i => $_): $on = !empty($cek[$i]); ?><img src="<?= base_url('assets/img/petal' . ($i % 10) . '.webp') ?>" alt="" style="position:absolute;left:50%;top:50%;width:64px;margin:-96px 0 0 -32px;transform-origin:50% 96px;transform:rotate(<?= $i * 60 ?>deg) scale(<?= $on ? 1 : .4 ?>);filter:<?= $on ? 'none' : 'grayscale(1) sepia(.6) brightness(.7)' ?>;opacity:<?= $on ? 1 : .55 ?>;transition:all .6s var(--spring)"><?php endforeach; ?>
      <span style="position:absolute;left:50%;top:50%;width:56px;height:56px;margin:-28px 0 0 -28px;border-radius:50%;background:radial-gradient(circle at 40% 35%,#FBE7A4,#E2B54A);display:flex;align-items:center;justify-content:center;font-weight:800;color:#5A4210"><?= $done ?>/<?= count($items) ?></span>
    </div>
  </div>
  <div class="stack" style="flex:1 1 360px">
    <?php foreach ($items as $i => [$t, $n]): ?><label class="opt" style="flex-direction:row;align-items:center;gap:12px"><input type="checkbox" name="c[<?= $i ?>]" value="1" <?= !empty($cek[$i]) ? 'checked' : '' ?> style="position:static;opacity:1;width:22px;height:22px;accent-color:#2F8F6B" onchange="this.form.requestSubmit()"><span><b><?= e($t) ?></b><br><small><?= e($n) ?></small></span></label><?php endforeach; ?>
    <?php if ($fotos): ?><div class="grid g4"><?php foreach ($fotos as $f): ?><img src="<?= base_url($f) ?>" alt="Foto Mekar Bersih" style="border-radius:14px;aspect-ratio:1;object-fit:cover;width:100%"><?php endforeach; ?></div><?php endif; ?>
    <label class="drop"><input type="file" name="foto[]" accept="image/*" capture="environment" multiple><b>Tambah foto bukti (<?= count($fotos) ?>/2+)</b><small>sebelum & sesudah dibersihkan</small></label>
    <div class="row"><button class="btn ghost" name="aksi" value="simpan">Simpan</button><button class="btn pink" name="aksi" value="selesai" style="flex:1">Tandai bersih & tersedia</button></div>
  </div>
</form>
<?php endif; ?>
<?php dash_end(); ?>
