<?php
/** Potongan: tindakan peminjam untuk satu pinjaman ($p). Copyright © 2026 RODAKES · mitafbr. */
$kid = 'k' . $p['id'];
$sudahNilai = val('SELECT 1 FROM rating WHERE pinjaman_id=? AND dari_id=?', [$p['id'], $u['id']]);
$tagihan = one("SELECT * FROM pembayaran WHERE pinjaman_id=? AND status IN ('belum_bayar','ditolak','menunggu') ORDER BY id DESC LIMIT 1", [$p['id']]);
$antre = (int)val('SELECT COUNT(*) FROM daftar_tunggu WHERE alat_id=?', [$p['alat_id']]);
?>
<div class="kv">
  <div><small>Lama</small><b><?= (int)$p['hari'] ?> hari<?= $p['diperpanjang'] ? ' +7' : '' ?></b></div>
  <div><small>Serah terima</small><b><?= $p['cara'] === 'cod' ? 'Ketemuan · gratis' : 'Diantar · zona ' . (int)$p['zona'] ?></b></div>
  <div><small><?= $p['tgl_jatuh_tempo'] ? 'Jatuh tempo' : 'Total' ?></small><b><?= $p['tgl_jatuh_tempo'] ? tgl($p['tgl_jatuh_tempo']) : rp($p['total']) ?></b></div>
</div>
<?php switch ($p['status']):
case 'diajukan': ?>
  <div class="alert info">Menunggu <?= e($p['mitra_nama'] ?? 'Mitra') ?> menerima permintaanmu (maks. 12 jam).<?= $p['dokter_status'] === 'menunggu' ? ' Surat doktermu juga sedang diperiksa Admin.' : '' ?></div>
  <form method="post" action="<?= base_url('peminjam/aksi.php') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="aksi" value="batal"><button class="btn danger sm">Batalkan pengajuan</button></form>
<?php break; case 'cek_dokter': ?>
  <div class="alert gold">Mitra sudah menerima. Surat dokter sedang diperiksa Admin sebelum kamu bisa membayar.</div>
  <form method="post" action="<?= base_url('peminjam/aksi.php') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="aksi" value="batal"><button class="btn ghost sm">Batalkan</button></form>
<?php break; case 'menunggu_bayar': ?>
  <div class="row"><span>Bayar <b class="price"><?= rp($tagihan['nominal'] ?? $p['total']) ?></b> ke rekening bersama.</span><a class="btn pink" href="<?= base_url('peminjam/bayar.php?id=' . ($tagihan['id'] ?? 0)) ?>">Bayar sekarang</a><form method="post" action="<?= base_url('peminjam/aksi.php') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="aksi" value="batal"><button class="btn ghost sm">Batalkan</button></form></div>
<?php break; case 'verifikasi_bayar': ?>
  <div class="alert info">Bukti bayar sedang dicocokkan Admin dengan mutasi rekening.</div>
<?php break; case 'siap_serah': $m = one('SELECT nama, hp, alamat, kecamatan FROM users WHERE id=?', [$p['mitra_id']]); ?>
  <div class="alert info">Pembayaran terverifikasi. Temui Mitra di <b><?= e($p['tempat'] ?: 'alamat Mitra') ?></b> <?= e($p['waktu_temu']) ?>. Kontak Mitra: <b><?= e($m['hp']) ?></b>.</div>
  <div class="row"><span><small class="muted">Kode serah terima (tunjukkan ke Mitra)</small><br><span class="code" id="<?= $kid ?>s" data-code="<?= e($p['kode_serah']) ?>" data-hidden="1">••• •••</span></span><button type="button" class="btn blue sm" data-reveal-code="<?= $kid ?>s">Tampilkan kode</button></div>
<?php break; case 'dipinjam':
  $menit = (time() - strtotime((string)$p['tgl_mulai'])) / 60; ?>
  <?php if ($menit < 120): ?><div class="alert gold">Masa periksa 2 jam: kalau alat tidak sesuai, <a href="<?= base_url('peminjam/bantuan.php?p=' . $p['id']) ?>">laporkan sekarang</a> dan uangmu kembali penuh.</div><?php endif; ?>
  <div class="row"><span><small class="muted">Kode pengembalian (tunjukkan saat mengembalikan)</small><br><span class="code" id="<?= $kid ?>k" data-code="<?= e($p['kode_kembali']) ?>" data-hidden="1">••• •••</span></span><button type="button" class="btn blue sm" data-reveal-code="<?= $kid ?>k">Tampilkan kode</button></div>
  <div class="row">
    <?php if (!$p['diperpanjang'] && !$tagihan): ?>
      <form method="post" action="<?= base_url('peminjam/aksi.php') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="aksi" value="perpanjang"><button class="btn ghost" <?= $antre ? 'disabled title="Ada daftar tunggu"' : '' ?>>Perpanjang 7 hari<?= $antre ? ' (ada antrean)' : '' ?></button></form>
    <?php elseif ($tagihan): ?><a class="btn pink" href="<?= base_url('peminjam/bayar.php?id=' . $tagihan['id']) ?>">Bayar perpanjangan <?= rp($tagihan['nominal']) ?></a>
    <?php else: ?><span class="pill ok">Sudah diperpanjang</span><?php endif; ?>
    <a class="btn" style="background:#FBE8D9;color:#8A4513" href="<?= base_url('peminjam/bantuan.php?p=' . $p['id']) ?>">Laporkan masalah</a>
  </div>
<?php break; case 'dikembalikan': case 'selesai': ?>
  <?php if ($p['denda']): ?><div class="alert err">Terlambat dikembalikan: denda <?= rp($p['denda']) ?> dipotong dari deposit (BR-07).</div><?php endif; ?>
  <div class="alert info"><?= $p['status'] === 'selesai' ? 'Selesai. Deposit sudah dikembalikan ke rekeningmu.' : 'Alat sudah kembali. Deposit dikembalikan setelah masa lapor 24 jam tanpa sengketa.' ?></div>
  <?php if (!$sudahNilai): ?>
    <form method="post" action="<?= base_url('peminjam/aksi.php') ?>" class="stack glass" style="padding:16px;border-radius:22px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="aksi" value="nilai">
      <b>Beri nilai</b>
      <?php foreach (['s1' => 'Kebersihan alat', 's2' => 'Sikap & ketepatan Mitra'] as $f => $l): ?>
        <div class="row"><span class="small" style="flex:1 1 160px;font-weight:700"><?= $l ?></span><span class="stars" role="radiogroup" aria-label="<?= $l ?>"><?php for ($i = 1; $i <= 5; $i++): ?><label aria-label="<?= $i ?> bintang"><input type="radio" name="<?= $f ?>" value="<?= $i ?>" required>★</label><?php endfor; ?></span></div>
      <?php endforeach; ?>
      <input class="in" name="komentar" maxlength="250" placeholder="Komentar singkat (opsional)">
      <button class="btn pink">Kirim penilaian</button>
    </form>
  <?php else: ?><span class="pill ok">Penilaianmu sudah terkirim ✓</span><?php endif; ?>
<?php break; case 'sengketa': ?>
  <div class="alert err">Pinjaman ini dalam proses sengketa. Lihat di <a href="<?= base_url('peminjam/bantuan.php') ?>">Bantuan & sengketa</a>.</div>
<?php break; case 'ditolak': ?>
  <div class="alert err">Ditolak<?= $p['alasan_tolak'] ? ': ' . e($p['alasan_tolak']) : '' ?>. Pengajuan yang ditolak bersifat final; buat pengajuan baru bila perlu.</div>
<?php break; endswitch; ?>
