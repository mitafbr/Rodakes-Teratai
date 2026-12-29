<?php
/** RODAKES — Kebijakan privasi. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/includes/bootstrap.php';
page_start('Privasi', 'lagoon', ['css' => ['public.css']]);
public_nav();
$kontak = (string)setting('kontak_admin', '');
?>
<section class="section" style="max-width:820px;padding-top:36px">
  <article class="glass card stack rv" style="padding:32px;line-height:1.7">
    <h1 style="font-size:30px;font-weight:800">Privasi datamu</h1>
    <div><b>Yang kami simpan</b><p style="margin:4px 0 0">ID akun, nama, dan email dari Google saat kamu masuk (kata sandi Google tidak pernah kami terima). Lalu NIK, tanggal lahir, kecamatan, nomor HP, foto KTP, swafoto, dan nomor rekening pencairan. Kalau kamu mengirim surat dokter, dokumen Prioritas, bukti bayar, atau foto kondisi alat, berkas itu juga disimpan.</p></div>
    <div><b>Untuk apa</b><p style="margin:4px 0 0">Memastikan satu orang hanya punya satu akun, memproses pinjaman dan pembayaran, serta menyelesaikan sengketa. Data tidak dijual dan tidak dipakai untuk iklan.</p></div>
    <div><b>Siapa yang bisa melihat</b><p style="margin:4px 0 0">Foto KTP, swafoto, surat dokter, dan bukti bayar hanya bisa dibuka olehmu dan admin RODAKES. Mitra dan peminjam yang bertransaksi saling melihat nama, kecamatan, tempat serah terima, serta nomor HP setelah pembayaran terverifikasi. Pengunjung umum hanya melihat data dan foto alat di katalog.</p></div>
    <div><b>Hakmu</b><p style="margin:4px 0 0">Kamu bisa meminta datamu dilihat, diperbaiki, atau dihapus selama tidak ada pinjaman yang masih berjalan. <?= $kontak !== '' ? 'Hubungi admin: <b>' . e($kontak) . '</b>.' : 'Sampaikan permintaanmu ke admin RODAKES.' ?></p></div>
  </article>
</section>
<?php public_footer(); page_end(); ?>
