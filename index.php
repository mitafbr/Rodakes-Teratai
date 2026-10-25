<?php
/**
 * RODAKES — Beranda publik
 * Copyright © 2026 RODAKES · mitafbr. All Rights Reserved.
 */
require __DIR__ . '/includes/bootstrap.php';

$alat = all("SELECT a.*, u.level AS mitra_level FROM alat a JOIN users u ON u.id = a.mitra_id
             WHERE a.status IN ('tersedia','dipinjam','dibersihkan') AND a.tampil = 1 ORDER BY FIELD(a.status,'tersedia','dipinjam','dibersihkan'), a.id LIMIT 6");
$jumlahAlat = (int)val("SELECT COUNT(*) FROM alat WHERE status IN ('tersedia','dipinjam','dibersihkan')");
$terbantu = (int)val("SELECT COALESCE(SUM(terbantu),0) FROM alat");
$b = [(int)setting('bagi_mitra', 60), (int)setting('bagi_rodakes', 25), (int)setting('bagi_sosial', 10), (int)setting('bagi_lindung', 5)];

page_start('Beranda', 'turquoise', ['tall' => true, 'css' => ['public.css']]);
public_nav();
?>
<!-- ============ HERO ============ -->
<section class="hero" id="atas">
  <div class="hero-text rv">
    <span class="badge-glass glass"><svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20C6 17 3 12 3 7C8 8 11 12 12 20ZM12 20C18 17 21 12 21 7C16 8 13 12 12 20ZM12 19C9 14 9 8 12 3C15 8 15 14 12 19Z" fill="#E8779F"/></svg>Rotasi Optimal Distribusi Alat Kesehatan</span>
    <h1 class="h1">Satu alat,<br><span>mekar</span> untuk<br>banyak orang.</h1>
    <p class="lead">Kursi roda, walker, nebulizer, dan tabung oksigen yang menganggur di rumah bisa dipinjam tetangga yang butuh. RODAKES menjadi jembatannya: identitas terverifikasi, uang ditahan aman, dan alat selalu dibersihkan sebelum berpindah tangan.</p>
    <div class="grid g2" style="max-width:580px">
      <a href="<?= base_url('login.php') ?>" class="glass lift door">
        <span class="ic" style="background:linear-gradient(150deg,#F06C9B,#B0386B)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg></span>
        <b>Pinjam Alat</b><span>Untuk peminjam dan Mitra pemilik alat. Satu akun bisa keduanya.</span><span style="font-weight:800;color:var(--pink3)">Daftar / masuk →</span>
      </a>
      <a href="<?= base_url('login.php?pintu=petugas') ?>" class="glass lift door">
        <span class="ic" style="background:linear-gradient(150deg,#3BB7B0,#0F5C63)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span>
        <b>Masuk Petugas</b><span>Verifikator, Admin Keuangan, dan Pengelola RODAKES.</span><span style="font-weight:800;color:var(--teal)">Masuk →</span>
      </a>
    </div>
    <div class="stats">
      <div class="glass"><b style="color:var(--pink3)">Rp0</b><div>tarif Prioritas A</div></div>
      <div class="glass"><b style="color:var(--green)"><?= $b[0] ?>%</b><div>sewa untuk Mitra</div></div>
      <div class="glass"><b style="color:var(--teal)"><?= $jumlahAlat ?> alat</b><div><?= $terbantu ?> orang terbantu</div></div>
    </div>
  </div>
  <div class="lotus-stage">
    <div class="koi-orbit hide-sm" aria-hidden="true"><img src="<?= base_url('assets/img/koi.webp') ?>" alt="" style="width:120px"><img class="k2" src="<?= base_url('assets/img/koi.webp') ?>" alt="" style="width:90px"></div>
    <div class="lotus-main" data-bloom role="button" tabindex="0" aria-label="Bunga teratai, klik untuk mekar lagi"><?= lotus('side', 'Bunga teratai merah muda mekar di air jernih') ?></div>
    <div class="glass floaty hide-sm" style="left:0;top:60px"><span class="fi" style="background:#FDE6EE;color:var(--pink3)"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="9" cy="19" r="3"/><circle cx="18" cy="19" r="2"/><path d="M6 4h3l2 9h7M11 9h6"/></svg></span><span><b>Kursi Roda Standar</b><small>Tembalang · Rp5.000/hari</small></span></div>
    <div class="glass floaty hide-sm" style="right:0;top:250px;animation-delay:-2s"><span class="fi" style="background:#DDF1E8;color:var(--green)"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7"/></svg></span><span><b>Lolos Mekar Bersih</b><small>6 langkah · 4 foto</small></span></div>
    <div class="glass floaty hide-sm" style="left:60px;bottom:90px;animation-delay:-4s;flex-direction:column;align-items:flex-start;gap:0"><small>Kode serah terima</small><b style="font-size:22px;letter-spacing:.25em;color:var(--teal)">482 913</b></div>
    <span class="glass hint">Klik bunga untuk mekar · klik air untuk riak</span>
  </div>
</section>

<!-- ============ CARA KERJA ============ -->
<section class="section" id="cara">
  <p class="eyebrow" data-rv="left">Cara kerja</p>
  <h2 class="h2" data-rv style="max-width:760px;margin-bottom:34px">Lima daun teratai, dari meminjam sampai alat mekar lagi.</h2>
  <div class="steps">
    <?php $steps = [
        ['Cari & ajukan', 'Pilih alat di kecamatanmu, tentukan tanggal dan cara serah terima.', 'Peminjam', '#F06C9B,#C2457A'],
        ['Mitra menerima', 'Alat berisiko tinggi dicek surat dokternya oleh Verifikator.', 'Mitra · Verifikator', '#E8779F,#B0386B'],
        ['Bayar ke escrow', 'Transfer, e-wallet, atau QRIS dengan nominal unik. Uang ditahan RODAKES.', 'Admin Keuangan', '#3BB7B0,#0F5C63'],
        ['Serah terima', 'Ketemuan gratis atau diantar. Kode 6 digit dan foto kondisi bersama.', 'Peminjam · Mitra', '#4FA882,#1E6B4E'],
        ['Mekar lagi', 'Alat kembali, Mitra mengisi Mekar Bersih, dana cair, deposit kembali.', 'Mitra', '#F2C14E,#C99A2E'],
    ];
    foreach ($steps as $i => [$t, $d, $w, $c]): ?>
      <div class="glass lift step" data-rv="zoom"><span class="n" style="background:linear-gradient(150deg,<?= $c ?>)"><?= $i + 1 ?></span><b><?= e($t) ?></b><span><?= e($d) ?></span><em><?= e($w) ?></em></div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ============ LIMA KELOPAK ============ -->
<section class="section" id="peran">
  <div class="roles">
    <div class="ring" data-rv="left">
      <div class="scale" style="position:absolute;inset:0">
        <div class="core"><b style="color:#5A4210">RODAKES</b><small style="color:#6B5114;font-weight:600">jembatan aman</small></div>
        <?php $roles = [
            ['Peminjam', 'Pinjam Alat', '#C2457A', '#FFF6F9,#F2A7C0', ['Daftar dengan KTP, selfie, dan OTP nomor HP', 'Cari alat, ajukan pinjam, pilih ketemuan atau diantar', 'Bayar ke rekening bersama dengan nominal unik', 'Memberi kode serah terima dan menilai kebersihan alat']],
            ['Mitra', 'Pinjam Alat', '#B0386B', '#FFF0F5,#EE97B5', ['Mendaftarkan alat dengan foto berkode dan video singkat', 'Menerima atau menolak permintaan pinjam', 'Mengisi checklist Mekar Bersih setelah alat kembali', 'Menerima ' . $b[0] . '% sewa + ongkos antar']],
            ['Verifikator', 'Masuk Petugas', '#0F5C63', '#F0FAF9,#9ED8EE', ['Mencocokkan KTP dengan selfie, cek NIK ganda', 'Memeriksa bukti status Prioritas A dan B', 'Memverifikasi alat baru sebelum tampil di katalog', 'Memeriksa surat dokter untuk alat risiko tinggi']],
            ['Admin Keuangan', 'Masuk Petugas', '#1E6B4E', '#F0F9F4,#A6D9BF', ['Mencocokkan bukti bayar dengan mutasi rekening', 'Mencairkan dana Mitra dan mengembalikan deposit', 'Memutuskan sengketa berdasarkan foto sebelum dan sesudah', 'Mencatat Dana Sosial dan Dana Perlindungan']],
            ['Pengelola', 'Masuk Petugas', '#8A6A1E', '#FFFBEE,#F2D58A', ['Melihat laporan transaksi dan komisi', 'Mengatur tarif batas, komisi, dan ongkos zona', 'Menangani banding sengketa', 'Membuat dan menonaktifkan akun petugas']],
        ];
        foreach ($roles as $i => [$n, $d, $c, $g, $t]): $a = $i * 72; ?>
          <button type="button" class="petal-btn<?= $i === 0 ? ' on' : '' ?>" data-role="<?= $i ?>" data-color="<?= $c ?>" data-grad="<?= $g ?>" style="transform:rotate(<?= $a ?>deg) translateY(-138px);background:<?= $i === 0 ? $c : 'linear-gradient(180deg,' . $g . ')' ?>"><span style="transform:rotate(<?= -$a ?>deg)"><b><?= e($n) ?></b><small><?= e($d) ?></small></span></button>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="role-panel">
      <p class="eyebrow" style="color:var(--pink3)" data-rv="right">Lima kelopak, satu teratai</p>
      <h2 class="h2" data-rv="right">Setiap orang hanya melihat tugasnya.</h2>
      <p class="lead" style="font-size:16px">Klik satu kelopak untuk melihat apa yang dikerjakan peran itu.</p>
      <?php foreach ($roles as $i => [$n, $d, $c, $g, $t]): ?>
        <div class="glass card role-box" data-box="<?= $i ?>" <?= $i ? 'hidden' : '' ?>>
          <div class="row" style="margin-bottom:12px"><b style="font-size:22px;color:<?= $c ?>"><?= e($n) ?></b><span class="pill info" style="margin-left:auto">Pintu <?= e($d) ?></span></div>
          <ul><?php foreach ($t as $x) echo '<li>' . e($x) . '</li>'; ?></ul>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ KATALOG ============ -->
<section class="section" id="katalog">
  <div class="row" style="justify-content:space-between;margin-bottom:24px">
    <div><p class="eyebrow" data-rv="left">Katalog</p><h2 class="h2" data-rv>Alat di sekitarmu</h2></div>
    <a class="btn ghost round" href="<?= base_url('katalog.php') ?>">Lihat semua alat →</a>
  </div>
  <div class="grid auto">
    <?php foreach ($alat as $a): ?>
      <a class="glass lift alat-card" data-rv="zoom" href="<?= base_url('alat.php?id=' . $a['id']) ?>">
        <div class="alat-img"><?= alat_pill($a['status']) ?><?php if ($a['foto1']): ?><?= foto_alat($a['foto1'], 'Foto ' . $a['nama']) ?><?php else: ?><span class="ico"><?= icon_alat($a) ?></span><?php endif; ?><img class="lt" src="<?= base_url('assets/img/lotus_top.webp') ?>" alt=""></div>
        <div class="row" style="justify-content:space-between"><b style="font-size:16px"><?= e($a['nama']) ?></b><?= $a['risiko'] === 'tinggi' ? pill('Risiko tinggi', 'mud') : pill('Risiko rendah', 'ok') ?></div>
        <span class="small muted">📍 <?= e($a['kecamatan']) ?> · Mitra <?= e($a['mitra_level']) ?></span>
        <div class="row" style="justify-content:space-between;border-top:1px solid rgba(15,92,99,.1);padding-top:10px"><span><span class="price"><?= rp($a['tarif']) ?></span><small class="muted"> /hari</small></span><small class="muted">deposit <?= rp($a['deposit']) ?></small></div>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- ============ FILOSOFI ============ -->
<section class="filo" id="filosofi">
  <div class="row" style="gap:48px;align-items:center">
    <div style="flex:1 1 440px" class="stack">
      <p class="eyebrow" style="color:#F6B8CE" data-rv="left">Filosofi teratai</p>
      <h2 class="h2" style="color:#fff;text-shadow:none" data-rv>Tumbuh dari banyak tangan, kembali mekar dengan bersih.</h2>
      <p data-rv style="font-size:17px;line-height:1.75;margin:0">Teratai hidup di air berlumpur, tapi kelopaknya tetap bersih. Alat RODAKES pun berpindah dari rumah ke rumah. Sebelum dipinjam orang berikutnya, setiap alat melewati checklist Mekar Bersih: dibersihkan, didisinfeksi, dan bagian yang menyentuh mulut atau hidung diganti baru.</p>
    </div>
    <div class="grid g3" style="flex:1 1 560px">
      <div class="glass-dark lift stage" data-rv="zoom"><div class="pic"><img src="<?= base_url('assets/img/bud.webp') ?>" alt="Kuncup teratai kusam" style="height:130px;filter:sepia(.75) saturate(.6) brightness(.66) drop-shadow(0 10px 8px rgba(0,0,0,.35))"></div><b style="font-size:17px">Lumpur</b><p class="small" style="margin:0">Alat baru kembali dari peminjam. Status: menunggu dibersihkan.</p></div>
      <div class="glass-dark lift stage" data-rv="zoom"><div class="pic"><img src="<?= base_url('assets/img/lotus_side.webp') ?>" alt="Teratai mulai mekar" style="width:82%"></div><b style="font-size:17px">Air jernih</b><p class="small" style="margin:0">Mitra mengisi checklist Mekar Bersih dan memotret setiap langkah.</p></div>
      <div class="glass-dark lift stage" data-rv="zoom"><div class="pic"><img src="<?= base_url('assets/img/lotus_top.webp') ?>" alt="Teratai mekar penuh" style="width:100%"></div><b style="font-size:17px">Mekar</b><p class="small" style="margin:0">Lolos checklist, alat tampil Tersedia dan siap untuk peminjam berikutnya.</p></div>
    </div>
  </div>
</section>

<!-- ============ KEAMANAN ============ -->
<section class="section" id="aman">
  <p class="eyebrow" data-rv="left">Aman untuk kedua pihak</p>
  <h2 class="h2" data-rv style="max-width:760px;margin-bottom:28px">Tanpa posko, tetap aman. Uang ditahan sampai alat kembali bersih.</h2>
  <div class="safety">
    <?php $saf = [
        ['Rekening bersama', 'Sewa dan deposit ditahan RODAKES. Mitra dibayar setelah alat kembali tanpa sengketa.', 'M3 10h18M5 10V20h14V10M12 3l9 5H3z', '#F06C9B,#C2457A'],
        ['Identitas berlapis', 'KTP, selfie memegang KTP, dan OTP. Satu NIK hanya untuk satu akun.', 'M4 5h16v14H4zM9 11a2 2 0 1 0 0-.1M14 10h4M14 14h3', '#3BB7B0,#0F5C63'],
        ['Kode serah terima', 'Status berubah menjadi Dipinjam hanya setelah Mitra memasukkan kode 6 digit milik Peminjam.', 'M7 11V7a5 5 0 0 1 10 0v4M5 11h14v10H5zM12 15v2', '#4FA882,#1E6B4E'],
        ['Foto dari kamera', 'Foto kondisi alat bertanggal otomatis, diambil saat serah terima dan pengembalian.', 'M4 8h3l2-3h6l2 3h3v11H4zM12 17a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7z', '#E8779F,#B0386B'],
        ['Pusat sengketa', 'Kedua pihak kirim bukti 2×24 jam, keputusan 3×24 jam, banding satu kali.', 'M12 3v18M5 7h14M5 7l-3 7h6zM19 7l-3 7h6z', '#7CC6A4,#2F8F6B'],
        ['Level kepercayaan', 'Tunas, Kuncup, Mekar. Makin sering lancar, makin kecil deposit.', 'M12 21V11M12 11c0-4 3-7 7-7 0 4-3 7-7 7zM12 14c0-3-2.5-5.5-6-5.5 0 3 2.5 5.5 6 5.5z', '#F2C14E,#C99A2E'],
    ];
    foreach ($saf as [$t, $d, $p, $c]): ?>
      <div class="glass lift" data-rv="up"><span class="ic" style="background:linear-gradient(150deg,<?= $c ?>)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $p ?>"/></svg></span><span><b style="font-size:16px"><?= e($t) ?></b><br><span class="small muted" style="line-height:1.5"><?= e($d) ?></span></span></div>
    <?php endforeach; ?>
  </div>
  <div class="glass donut" data-rv="zoom">
    <div class="ring2"><i></i><b>Tarif sewa<small class="muted" style="font-size:12px">dibagi adil</small></b></div>
    <div class="grid g2" style="flex:1;min-width:260px">
      <span><b style="font-size:22px;color:#E8779F"><?= $b[0] ?>%</b> Mitra pemilik alat</span><span><b style="font-size:22px;color:#0F5C63"><?= $b[1] ?>%</b> RODAKES</span>
      <span><b style="font-size:22px;color:#2F8F6B"><?= $b[2] ?>%</b> Dana Sosial (subsidi Prioritas)</span><span><b style="font-size:22px;color:#C99A2E"><?= $b[3] ?>%</b> Dana Perlindungan</span>
    </div>
  </div>
</section>

<!-- ============ FAQ ============ -->
<section class="section faq" id="faq" style="max-width:1000px">
  <p class="eyebrow" style="text-align:center;color:#0B5E86" data-rv>Pertanyaan umum</p>
  <h2 class="h2" style="text-align:center;margin-bottom:26px" data-rv>Yang sering ditanyakan</h2>
  <div class="stack">
    <?php $faq = [
        ['Apakah RODAKES punya gudang alat?', 'Tidak. Alat tetap di rumah Mitra. RODAKES menjadi perantara: verifikasi identitas, rekening bersama, checklist kebersihan, dan pusat sengketa.'],
        ['Bagaimana kalau alat yang kuterima rusak atau tidak sesuai?', 'Laporkan dalam masa periksa 2 jam setelah serah terima. Uangmu kembali penuh dan Mitra terkena strike.'],
        ['Siapa yang bisa meminjam gratis?', 'Pemegang KIS-PBI atau SKTM (Prioritas A, gratis) dan lansia/penyandang disabilitas (Prioritas B, diskon 50%). Selisihnya ditanggung Dana Sosial.'],
        ['Bisa bayar tunai?', 'Tidak. Semua lewat transfer bank, e-wallet, atau QRIS ke rekening bersama supaya ada bukti yang jelas.'],
        ['Alatnya dibersihkan bagaimana?', 'Mitra mengisi checklist Mekar Bersih: lap sabun, disinfeksi alkohol 70%, ganti komponen sekali pakai, lalu foto. Peminjam berikutnya menilai kebersihannya.'],
        ['Kalau alat yang kucari sedang dipinjam?', 'Masuk daftar tunggu. Begitu alat kembali dan lolos Mekar Bersih, kamu dikabari.'],
    ];
    foreach ($faq as $i => [$q, $a]): ?>
      <details class="glass" data-rv <?= $i === 0 ? 'open' : '' ?>><summary><i aria-hidden="true"></i><?= e($q) ?></summary><p><?= e($a) ?></p></details>
    <?php endforeach; ?>
  </div>
</section>

<!-- ============ CTA ============ -->
<section class="section">
  <div class="glass cta" data-rv="zoom">
    <img class="hide-sm" src="<?= base_url('assets/img/lotus_top.webp') ?>" alt="" style="position:absolute;left:20px;bottom:-30px;width:180px;filter:drop-shadow(-10px 16px 8px rgba(0,52,70,.3))">
    <img class="hide-sm" src="<?= base_url('assets/img/pad.webp') ?>" alt="" style="position:absolute;right:20px;top:-40px;width:170px;transform:rotate(40deg);filter:drop-shadow(-10px 16px 8px rgba(0,52,70,.3))">
    <h2 class="h2">Punya alat kesehatan yang menganggur?</h2>
    <p class="lead" style="text-align:center">Daftarkan sebagai Mitra. Alatmu tetap di rumah, kamu yang menentukan tarifnya, dan <?= $b[0] ?>% sewa masuk ke rekeningmu.</p>
    <div class="row" style="justify-content:center"><a class="btn pink round" href="<?= base_url('daftar.php') ?>">Jadi Mitra</a><a class="btn ghost round" href="<?= base_url('katalog.php') ?>">Cari alat</a></div>
  </div>
</section>

<div class="player bar"><button type="button" data-music aria-pressed="false" aria-label="Putar atau jeda lagu Riak Teratai"><svg class="note" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg><span class="eq"><i></i><i></i><i></i></span></button><span class="t"><b>Riak Teratai</b><small>Lagu orisinal RODAKES</small></span></div>
<?php public_footer(); ?>
<script>
document.querySelectorAll('.petal-btn').forEach(function (b) {
  b.addEventListener('click', function () {
    document.querySelectorAll('.petal-btn').forEach(function (x) { x.classList.remove('on'); x.style.background = 'linear-gradient(180deg,' + x.dataset.grad + ')'; });
    b.classList.add('on'); b.style.background = b.dataset.color;
    document.querySelectorAll('.role-box').forEach(function (x) { x.hidden = x.dataset.box !== b.dataset.role; if (!x.hidden) { x.classList.remove('rv'); void x.offsetWidth; x.classList.add('rv'); } });
  });
});
</script>
<?php page_end(); ?>
