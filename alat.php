<?php
/** RODAKES — Detail alat + daftar tunggu. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/includes/bootstrap.php';

$id = (int)get('id');
$a = one("SELECT a.*, u.nama AS mitra_nama, u.level AS mitra_level FROM alat a JOIN users u ON u.id=a.mitra_id WHERE a.id=? AND a.status IN ('tersedia','dipinjam','dibersihkan')", [$id]);
if (!$a) { halaman_pesan(404, 'Alat tidak ditemukan', 'Alat ini sudah tidak tampil di katalog.'); }
$u = user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$u || $u['role'] !== 'peminjam') { flash('Masuk sebagai peminjam dulu.', 'err'); redirect('login.php'); }
    if (post('aksi') === 'antre') {
        q('INSERT INTO daftar_tunggu (alat_id, user_id) VALUES (?,?) ON CONFLICT DO NOTHING', [$id, $u['id']]);
        flash('Kamu masuk daftar tunggu. Kami kabari saat alat lolos Mekar Bersih.');
    } elseif (post('aksi') === 'keluar') {
        q('DELETE FROM daftar_tunggu WHERE alat_id=? AND user_id=?', [$id, $u['id']]);
        flash('Kamu keluar dari daftar tunggu.');
    }
    redirect('alat.php?id=' . $id);
}
$antre = (int)val('SELECT COUNT(*) FROM daftar_tunggu WHERE alat_id=?', [$id]);
$posisi = $u ? val('SELECT COUNT(*)+1 FROM daftar_tunggu WHERE alat_id=? AND id < (SELECT id FROM daftar_tunggu WHERE alat_id=? AND user_id=?)', [$id, $id, $u['id']]) : null;
$diAntre = $u && val('SELECT 1 FROM daftar_tunggu WHERE alat_id=? AND user_id=?', [$id, $u['id']]);
$rating = one('SELECT AVG(r.skor1) s1, COUNT(*) n FROM rating r JOIN pinjaman p ON p.id=r.pinjaman_id WHERE p.alat_id=? AND r.untuk_id=p.mitra_id', [$id]);
$fotos = array_filter([$a['foto1'], $a['foto2'], $a['foto3'], $a['foto4']]);

page_start($a['nama'], 'lagoon', ['css' => ['public.css']]);
public_nav();
?>
<section class="section" style="padding-top:36px;max-width:1100px">
  <a href="<?= base_url('katalog.php') ?>" class="btn ghost sm round" style="margin-bottom:16px">← Katalog</a>
  <div class="row" style="align-items:flex-start;gap:24px">
    <div class="glass card rv" style="flex:1 1 420px">
      <div class="alat-img" style="height:300px"><?= alat_pill($a['status']) ?>
        <?php if ($fotos): ?><?= foto_alat(reset($fotos), 'Foto ' . $a['nama']) ?><?php else: ?><span class="ico" style="width:110px;height:110px"><?= icon_alat($a) ?></span><?php endif; ?>
        <img class="lt" src="<?= base_url('assets/img/lotus_top.webp') ?>" alt="" style="width:<?= $fotos ? 96 : 150 ?>px">
      </div>
      <?php if (count($fotos) > 1): ?><div class="grid g4" style="margin-top:10px"><?php foreach ($fotos as $f): ?><img class="thumb" src="<?= base_url($f) ?>" alt=""><?php endforeach; ?></div><?php endif; ?>
    </div>
    <div class="glass card stack rv" style="flex:1 1 380px">
      <div><span class="small muted"><?= e($a['kode']) ?> · <?= e($a['kategori']) ?></span><h1 style="font-size:30px;font-weight:800;margin-top:4px"><?= e($a['nama']) ?></h1></div>
      <div class="row"><?= $a['risiko'] === 'tinggi' ? pill('Risiko tinggi · perlu surat dokter', 'mud') : pill('Risiko rendah', 'ok') ?><?= pill('Mitra ' . $a['mitra_level'], 'pink') ?><?php if ($rating && $rating['n']): ?><?= pill('★ ' . number_format((float)$rating['s1'], 1, ',', '') . ' kebersihan', 'gold') ?><?php endif; ?></div>
      <div class="kv"><div><small>Tarif</small><b style="color:var(--pink3)"><?= rp($a['tarif']) ?>/hari</b></div><div><small>Deposit</small><b><?= rp($a['deposit']) ?></b></div><div><small>Lokasi</small><b><?= e($a['kecamatan']) ?></b></div><div><small>Lama maks.</small><b>14 hari</b></div></div>
      <p style="margin:0;line-height:1.65;color:var(--ink2)"><?= e($a['deskripsi']) ?></p>
      <?php if ($a['kit_opsi'] === 'disediakan'): ?><div class="alert info">Komponen sekali pakai (masker/selang/kanula) bisa disediakan Mitra dengan harga modal <?= rp($a['harga_kit']) ?>, atau kamu beli sendiri di apotek.</div><?php endif; ?>
      <span class="small muted"><?= (int)$a['terbantu'] ?> orang sudah terbantu oleh alat ini<?= $antre ? ' · ' . $antre . ' orang di daftar tunggu' : '' ?>.</span>
      <?php if ($a['status'] === 'tersedia'): ?>
        <a class="btn pink block round" href="<?= base_url('peminjam/ajukan.php?alat=' . $a['id']) ?>">Ajukan pinjam</a>
      <?php else: ?>
        <div class="alert gold">Alat sedang <?= $a['status'] === 'dipinjam' ? 'dipinjam' : 'dibersihkan (Mekar Bersih)' ?>. Masuk daftar tunggu supaya dikabari begitu tersedia.</div>
        <form method="post"><?= csrf_field() ?>
          <?php if ($diAntre): ?><input type="hidden" name="aksi" value="keluar"><p class="small" style="margin:0 0 8px;font-weight:700;color:var(--blue)">Kamu antrean ke-<?= (int)$posisi ?>.</p><button class="btn ghost block round">Keluar dari antrean</button>
          <?php else: ?><input type="hidden" name="aksi" value="antre"><button class="btn blue block round">Masuk daftar tunggu</button><?php endif; ?>
        </form>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php public_footer(); page_end(); ?>
