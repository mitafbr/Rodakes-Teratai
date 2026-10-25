<?php
/** RODAKES — Daftarkan alat baru (foto berkode + video). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role(['peminjam']);
if (empty($_SESSION['kode_verif'])) $_SESSION['kode_verif'] = 'RDK-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
$kv = $_SESSION['kode_verif'];
$KAT = ['Mobilitas' => 'rendah', 'Pernapasan' => 'tinggi', 'Alat ukur' => 'rendah', 'Perawatan' => 'rendah'];
$kec = ['Banyumanik', 'Candisari', 'Gajahmungkur', 'Gayamsari', 'Genuk', 'Gunungpati', 'Mijen', 'Ngaliyan', 'Pedurungan', 'Semarang Barat', 'Semarang Selatan', 'Semarang Tengah', 'Semarang Timur', 'Semarang Utara', 'Tembalang', 'Tugu'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($u['status_verif'] !== 'disetujui') throw new RuntimeException('Akunmu harus terverifikasi dulu sebelum menjadi Mitra.');
        $nama = mb_substr(post('nama'), 0, 100); $kat = post('kategori');
        if (mb_strlen($nama) < 3 || !isset($KAT[$kat])) throw new RuntimeException('Isi nama alat dan pilih kategori.');
        $larang = ['jarum', 'kateter', 'popok', 'obat', 'suntik', 'infus'];
        foreach ($larang as $l) if (stripos($nama, $l) !== false) throw new RuntimeException('Alat sekali pakai, alat yang masuk tubuh, dan obat dilarang (BR-12).');
        if (post('setuju') !== '1') throw new RuntimeException('Centang pernyataan kepemilikan dulu.');
        $max = (int)setting('max_' . $kat, 10000);
        $tarif = (int)post('tarif'); if ($tarif < 1000 || $tarif > $max) throw new RuntimeException('Tarif harus antara Rp1.000 dan ' . rp($max) . ' untuk kategori ini.');
        $dep = max(0, (int)post('deposit'));
        $f = [];
        for ($i = 1; $i <= 4; $i++) $f[$i] = upload('foto' . $i, 'alat', ['jpg', 'jpeg', 'png', 'webp'], $i <= 2);
        $video = upload('video', 'alat', ['mp4', 'webm', 'mov'], false);
        $kit = $KAT[$kat] === 'tinggi' && post('kit') === 'disediakan' ? 'disediakan' : 'beli_sendiri';
        q('INSERT INTO alat (kode,mitra_id,nama,kategori,risiko,merek,tarif,deposit,deskripsi,kecamatan,kit_opsi,harga_kit,status,foto1,foto2,foto3,foto4,video,kode_verif) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,"verifikasi",?,?,?,?,?,?)',
          [kode_alat($KAT[$kat]), $u['id'], $nama, $kat, $KAT[$kat], mb_substr(post('merek'), 0, 60), $tarif, $dep, mb_substr(post('deskripsi'), 0, 1000), post('kecamatan') ?: $u['kecamatan'], $kit, $kit === 'disediakan' ? max(0, (int)post('harga_kit')) : 0, $f[1], $f[2], $f[3], $f[4], $video, $kv]);
        foreach (all("SELECT id FROM users WHERE role='verifikator' AND aktif=1") as $v) notify((int)$v['id'], 'Alat baru', $u['nama'] . ' mendaftarkan ' . $nama . '.');
        unset($_SESSION['kode_verif']);
        flash('Alat dikirim. Verifikator memeriksa dalam 1×24 jam sebelum tampil di katalog.');
        redirect('mitra/alat.php');
    } catch (Throwable $e) { flash($e->getMessage(), 'err'); redirect('mitra/daftar_alat.php'); }
}
dash_start('Daftarkan alat', 'emerald', menu_mitra($u), 'mitra/daftar_alat.php', ['switch' => mode_switch('m'), 'who' => 'Mitra · ' . $u['level']]);
?>
<div class="page-head"><div style="flex:1"><h1>Daftarkan alat baru</h1><span class="sub">Alat tetap di rumahmu. Setelah lolos Verifikator, alat tampil di katalog.</span></div></div>
<form method="post" enctype="multipart/form-data" class="row" style="align-items:flex-start;gap:20px"><?= csrf_field() ?>
  <div class="glass card stack rv" style="flex:2 1 520px">
    <div class="grid g2">
      <label class="f">Nama alat<input class="in" name="nama" required placeholder="mis. Kursi Roda Lipat Ringan"></label>
      <label class="f">Merek / tipe<input class="in" name="merek" placeholder="mis. Avico FS-871"></label>
    </div>
    <div class="stack" style="gap:6px"><small style="font-weight:700">Kategori</small>
      <div class="chips"><?php foreach ($KAT as $k => $r): ?><label class="chip"><input type="radio" name="kategori" value="<?= e($k) ?>" required><?= e($k) ?> · <?= $r === 'tinggi' ? 'risiko tinggi' : 'risiko rendah' ?> · maks <?= rp(setting('max_' . $k)) ?></label><?php endforeach; ?></div></div>
    <div class="grid g3">
      <label class="f">Tarif per hari (Rp)<input class="in" type="number" name="tarif" min="1000" step="500" required value="3000"></label>
      <label class="f">Deposit penuh (Rp)<input class="in" type="number" name="deposit" min="0" step="10000" required value="100000"><small class="muted" style="font-weight:500">disarankan 30–50% harga alat</small></label>
      <label class="f">Kecamatan<select class="in" name="kecamatan"><?php foreach ($kec as $k): ?><option <?= $k === $u['kecamatan'] ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?></select></label>
    </div>
    <label class="f">Deskripsi<textarea class="in" name="deskripsi" placeholder="Kondisi, ukuran, kelengkapan…"></textarea></label>
    <div class="alert gold">Khusus risiko tinggi (nebulizer, oksigen): komponen sekali pakai <label style="font-weight:700"><input type="radio" name="kit" value="beli_sendiri" checked> dibeli peminjam</label> · <label style="font-weight:700"><input type="radio" name="kit" value="disediakan"> kusediakan dengan harga modal</label> <input class="in" type="number" name="harga_kit" placeholder="harga kit (Rp)" style="max-width:180px;min-height:40px;display:inline-block"></div>
  </div>
  <div class="glass card stack rv" style="flex:1 1 340px">
    <b>Foto dengan kode verifikasi</b>
    <div style="border-radius:20px;padding:14px;background:#fff;text-align:center"><small class="muted">Tulis kode ini di kertas, foto bersama alat</small><div class="code" style="color:var(--pink3)"><?= e($kv) ?></div></div>
    <div class="grid g2"><?php foreach (['Depan (wajib)', 'Samping (wajib)', 'Detail', 'Kode + alat'] as $i => $l): ?><label class="drop" style="min-height:90px"><input type="file" name="foto<?= $i + 1 ?>" accept="image/*" capture="environment" <?= $i < 2 ? 'required' : '' ?>><b><?= $l ?></b></label><?php endforeach; ?></div>
    <label class="drop"><input type="file" name="video" accept="video/mp4,video/webm,video/quicktime"><b>Video 10 detik (disarankan)</b><small>alat dinyalakan / dilipat · maks 8 MB</small></label>
    <label class="row small" style="font-weight:600;cursor:pointer;align-items:flex-start"><input type="checkbox" name="setuju" value="1" required style="width:20px;height:20px;accent-color:#1E6B4E;margin-top:2px">Alat ini milik saya, berfungsi baik, bukan alat sekali pakai/obat, dan saya bersedia mengisi Mekar Bersih setiap alat kembali.</label>
    <button class="btn green" style="min-height:54px">Kirim ke Verifikator</button>
  </div>
</form>
<?php dash_end(); ?>
