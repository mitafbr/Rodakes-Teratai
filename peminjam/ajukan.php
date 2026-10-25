<?php
/** RODAKES — Ajukan pinjam. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role(['peminjam']);
$a = one('SELECT a.*, m.nama mitra_nama, m.level mitra_level FROM alat a JOIN users m ON m.id=a.mitra_id WHERE a.id=?', [(int)(get('alat') ?: post('alat'))]);
if (!$a) { flash('Pilih alat dari katalog dulu.', 'err'); redirect('katalog.php'); }
$larang = boleh_pinjam($u, $a);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $larang) { flash($larang, 'err'); redirect('peminjam/ajukan.php?alat=' . $a['id']); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$larang) {
    try {
        $hari = max(1, min(14, (int)post('hari')));
        $cara = post('cara') === 'antar' ? 'antar' : 'cod';
        $zona = max(1, min(3, (int)post('zona', 1)));
        $jemput = $cara === 'antar' && post('jemput') === '1';
        $kitMitra = post('kit') === 'mitra';
        $tempat = mb_substr(post('tempat'), 0, 150); $waktu = mb_substr(post('waktu'), 0, 60);
        if ($tempat === '') throw new RuntimeException($cara === 'cod' ? 'Isi tempat ketemuan.' : 'Isi alamat pengantaran.');
        $surat = null; $dok = 'tidak_perlu';
        if ($a['risiko'] === 'tinggi') { $surat = upload('surat', 'surat_dokter'); $dok = 'menunggu'; } // BR-08
        $b = hitung_biaya($a, $u, $hari, $cara, $zona, $jemput, $kitMitra);
        $kode = kode_pinjaman();
        q('INSERT INTO pinjaman (kode,alat_id,peminjam_id,mitra_id,hari,tipe_tarif,sewa,subsidi,deposit,biaya_layanan,ongkir,kit,nominal_unik,total,cara,zona,jemput,tempat,waktu_temu,surat_dokter,dokter_status,status,kode_serah,kode_kembali)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,"diajukan",?,?)',
          [$kode, $a['id'], $u['id'], $a['mitra_id'], $hari, $u['prioritas'], $b['sewa'], $b['subsidi'], $b['deposit'], $b['layanan'], $b['ongkir'], $b['kit'], $b['unik'], $b['total'], $cara, $cara === 'antar' ? $zona : null, $jemput ? 1 : 0, $tempat, $waktu, $surat, $dok, kode6(), kode6()]);
        notify((int)$a['mitra_id'], 'Permintaan baru', $u['nama'] . ' ingin meminjam ' . $a['nama'] . ' selama ' . $hari . ' hari.');
        flash('Pengajuan ' . $kode . ' terkirim. Mitra punya 12 jam untuk menerima.');
        redirect('peminjam/pinjaman.php');
    } catch (Throwable $e) { flash($e->getMessage(), 'err'); redirect('peminjam/ajukan.php?alat=' . $a['id']); }
}
$calc = ['tarif' => (int)$a['tarif'], 'prio' => $u['prioritas'], 'deposit' => (int)round($a['deposit'] * deposit_pct($u['level']) / 100), 'layanan' => (int)setting('biaya_layanan', 2000),
         'ongkir' => [(int)setting('ongkir_z1'), (int)setting('ongkir_z2'), (int)setting('ongkir_z3')], 'kit' => $a['kit_opsi'] === 'disediakan', 'hargaKit' => (int)$a['harga_kit']];
dash_start('Ajukan pinjam', 'lagoon', menu_peminjam($u), 'katalog.php', ['switch' => mode_switch('p'), 'who' => 'Level ' . $u['level']]);
?>
<div class="page-head"><a class="icon-btn" href="<?= base_url('alat.php?id=' . $a['id']) ?>" aria-label="Kembali"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></a><div style="flex:1"><span class="sub"><?= e($a['kode']) ?> · Mitra <?= e($a['mitra_nama']) ?> (<?= e($a['mitra_level']) ?>) · <?= e($a['kecamatan']) ?></span><h1>Ajukan pinjam <?= e($a['nama']) ?></h1></div></div>
<?php if ($larang): ?><div class="glass card alert err"><?= e($larang) ?> <a href="<?= base_url('katalog.php') ?>">Kembali ke katalog</a></div><?php else: ?>
<form id="ajukanForm" method="post" enctype="multipart/form-data" data-calc='<?= e(json_encode($calc)) ?>' class="row" style="align-items:flex-start;gap:20px">
  <?= csrf_field() ?><input type="hidden" name="alat" value="<?= $a['id'] ?>">
  <div class="stack" style="flex:2 1 520px">
    <section class="glass card stack rv">
      <b style="font-size:17px">Lama pinjam</b>
      <div class="row"><button type="button" class="btn ghost" data-step="-1" aria-label="Kurangi hari">−</button><input class="in" name="hari" type="number" min="1" max="14" value="7" style="width:110px;text-align:center;font-weight:800;font-size:20px"><button type="button" class="btn ghost" data-step="1" aria-label="Tambah hari">+</button><span class="muted small">maksimal 14 hari (BR-06)</span></div>
      <div class="alert info">Tipe tarifmu: <b><?= $u['prioritas'] === 'Reguler' ? 'Reguler' : 'Prioritas ' . $u['prioritas'] ?></b><?= $u['prioritas'] === 'Reguler' ? '. Punya KIS-PBI/SKTM atau kartu lansia/disabilitas? Ajukan status Prioritas di <a href="' . base_url('peminjam/kartu.php') . '">Kartu anggota</a>.' : ' — selisih tarif ditanggung Dana Sosial.' ?></div>
    </section>
    <section class="glass card stack rv">
      <b style="font-size:17px">Cara serah terima</b>
      <div class="grid g2">
        <label class="opt"><input type="radio" name="cara" value="cod" checked><b>Ketemuan · gratis</b><small>Di tempat umum: minimarket, masjid, balai RW, depan apotek</small></label>
        <label class="opt"><input type="radio" name="cara" value="antar"><b>Diantar Mitra</b><small>Ongkos per zona, 100% untuk Mitra</small></label>
      </div>
      <div data-antar class="stack" style="display:none">
        <div class="chips" role="radiogroup" aria-label="Zona"><?php foreach ([1 => 'kecamatan sama', 2 => 'kecamatan tetangga', 3 => 'kecamatan lain'] as $z => $l): ?><label class="chip"><input type="radio" name="zona" value="<?= $z ?>" <?= $z === 1 ? 'checked' : '' ?>><?= $l ?> · <?= rp(setting('ongkir_z' . $z)) ?></label><?php endforeach; ?></div>
        <label class="row small" style="font-weight:700;cursor:pointer"><input type="checkbox" name="jemput" value="1" checked style="width:20px;height:20px;accent-color:var(--pink2)"> Pengembalian juga dijemput</label>
      </div>
      <div class="grid g2">
        <label class="f"><span data-cod>Tempat ketemuan</span><span data-antar style="display:none">Alamat pengantaran</span><input class="in" name="tempat" required placeholder="mis. Indomaret Jl. Abdulrahman Saleh"></label>
        <label class="f">Hari & jam<input class="in" name="waktu" placeholder="mis. Sabtu 09.00"></label>
      </div>
    </section>
    <?php if ($a['risiko'] === 'tinggi'): ?>
    <section class="glass card stack rv">
      <b style="font-size:17px">Alat risiko tinggi</b>
      <div class="grid g2">
        <label class="drop"><input type="file" name="surat" accept="image/*,application/pdf" required><b>Unggah surat dokter</b><small>masih berlaku · dicek Verifikator (BR-08)</small></label>
        <?php if ($a['kit_opsi'] === 'disediakan'): ?>
          <div class="stack" style="gap:8px"><small style="font-weight:700">Komponen sekali pakai</small>
            <label class="opt"><input type="radio" name="kit" value="sendiri" checked><b>Beli sendiri di apotek</b><small>kit jadi milikmu</small></label>
            <label class="opt"><input type="radio" name="kit" value="mitra"><b>Disediakan Mitra · <?= rp($a['harga_kit']) ?></b><small>baru, masih tersegel</small></label></div>
        <?php else: ?><div class="alert gold">Masker/selang/kanula dibeli sendiri di apotek supaya higienis.</div><?php endif; ?>
      </div>
    </section>
    <?php endif; ?>
  </div>
  <aside class="glass card stack rv" style="flex:1 1 320px;position:sticky;top:20px">
    <b style="font-size:17px">Rincian biaya</b>
    <div class="row" style="justify-content:space-between"><span>Sewa (<span id="cHari">7 hari</span>)</span><b id="cSewa"></b></div>
    <div class="row" id="subRow" style="justify-content:space-between;color:var(--green)"><span>Subsidi Dana Sosial</span><b id="cSub"></b></div>
    <div class="row" style="justify-content:space-between"><span>Deposit (<?= deposit_pct($u['level']) ?>% · level <?= e($u['level']) ?>)</span><b><?= rp($calc['deposit']) ?></b></div>
    <div class="row" style="justify-content:space-between"><span>Biaya layanan</span><b><?= rp($calc['layanan']) ?></b></div>
    <div class="row" style="justify-content:space-between"><span>Ongkos antar</span><b id="cOng"></b></div>
    <?php if ($calc['kit']): ?><div class="row" style="justify-content:space-between"><span>Kit sekali pakai</span><b id="cKit"></b></div><?php endif; ?>
    <div class="row" style="justify-content:space-between;border-top:1px solid rgba(15,92,99,.15);padding-top:12px"><b>Total</b><b class="price" id="cTotal"></b></div>
    <small class="muted">3 digit terakhir nominal adalah kode unik pembayaranmu. Deposit kembali penuh bila alat kembali utuh & tepat waktu.</small>
    <div class="alert info small">Uang ditahan di rekening bersama RODAKES. Alamat Mitra terbuka setelah pembayaran terverifikasi.</div>
    <button class="btn pink block" style="min-height:56px;font-size:16px">Ajukan ke Mitra</button>
  </aside>
</form>
<?php endif; ?>
<?php dash_end(); ?>
