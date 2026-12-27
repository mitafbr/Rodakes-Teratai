<?php
/** RODAKES — Katalog alat (lokasi hanya kecamatan). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/includes/bootstrap.php';

$alat = all("SELECT a.*, u.level AS mitra_level, (SELECT COUNT(*) FROM daftar_tunggu d WHERE d.alat_id=a.id) AS antre
             FROM alat a JOIN users u ON u.id=a.mitra_id
             WHERE a.status IN ('tersedia','dipinjam','dibersihkan') AND a.tampil=1
             ORDER BY CASE a.status WHEN 'tersedia' THEN 1 WHEN 'dipinjam' THEN 2 ELSE 3 END, a.nama");
page_start('Katalog alat', 'lagoon', ['css' => ['public.css']]);
public_nav();
?>
<section class="section" style="padding-top:36px">
  <div class="row" style="justify-content:space-between;margin-bottom:22px">
    <div><p class="eyebrow">Katalog</p><h1 class="h2">Cari alat kesehatan</h1><p class="lead" style="font-size:15px">Hanya kecamatan yang terlihat. Alamat Mitra terbuka setelah pembayaran terverifikasi.</p></div>
    <div class="stack" style="gap:10px;min-width:min(420px,100%)">
      <label class="glass row" style="border-radius:999px;padding:0 16px;gap:8px;flex-wrap:nowrap"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#4A6B70" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg><span class="sr">Cari</span><input data-search class="in" style="border:0;background:transparent;box-shadow:none;flex:1;min-width:0" aria-label="Cari alat" placeholder="Cari kursi roda, walker, nebulizer…"></label>
      <div class="chips glass" data-filter style="padding:5px;border-radius:999px">
        <?php foreach (['Semua', 'Mobilitas', 'Pernapasan', 'Alat ukur', 'Perawatan'] as $i => $c): ?><button type="button" class="chip<?= $i ? '' : ' on' ?>" data-v="<?= e($c) ?>" style="border:0"><?= e($c) ?></button><?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="grid auto">
    <?php foreach ($alat as $a): ?>
      <a class="glass lift alat-card" data-rv="zoom" data-cat="<?= e($a['kategori']) ?>" data-name="<?= e(strtolower($a['nama'] . ' ' . $a['kecamatan'])) ?>" href="<?= base_url('alat.php?id=' . $a['id']) ?>">
        <div class="alat-img"><?= alat_pill($a['status']) ?><?php if ($a['foto1']): ?><?= foto_alat($a['foto1'], 'Foto ' . $a['nama']) ?><?php else: ?><span class="ico"><?= icon_alat($a) ?></span><?php endif; ?><img class="lt" src="<?= base_url('assets/img/lotus_top.webp') ?>" alt=""></div>
        <div class="row" style="justify-content:space-between"><b style="font-size:16px"><?= e($a['nama']) ?></b><?= $a['risiko'] === 'tinggi' ? pill('Risiko tinggi', 'mud') : pill('Risiko rendah', 'ok') ?></div>
        <span class="small muted">📍 <?= e($a['kecamatan']) ?> · Mitra <?= e($a['mitra_level']) ?><?= $a['antre'] ? ' · ' . (int)$a['antre'] . ' antre' : '' ?></span>
        <div class="row" style="justify-content:space-between;border-top:1px solid rgba(15,92,99,.1);padding-top:10px"><span><span class="price"><?= rp($a['tarif']) ?></span><small class="muted"> /hari</small></span><small class="muted">deposit <?= rp($a['deposit']) ?></small></div>
      </a>
    <?php endforeach; ?>
  </div>
  <?php if (!$alat): ?><div class="glass card empty">Belum ada alat di katalog. Punya alat menganggur? <a href="<?= base_url('daftar.php') ?>">Jadi Mitra pertama →</a></div><?php endif; ?>
  <div id="emptyCat" class="glass empty" style="display:none;margin-top:16px">Belum ada alat yang cocok. Coba kata kunci lain.</div>
</section>
<?php public_footer(); page_end(); ?>
