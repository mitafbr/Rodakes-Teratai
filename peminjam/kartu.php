<?php
/** RODAKES — Kartu anggota digital + status Prioritas. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role(['peminjam']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $t = post('tipe') === 'A' ? 'A' : (post('tipe') === 'B' ? 'B' : throw new RuntimeException('Pilih Prioritas A atau B.'));
        $dok = upload('dok', 'prioritas', ['jpg', 'jpeg', 'png', 'webp', 'pdf']);
        q("UPDATE users SET prioritas_ajuan=?, prioritas_dok=?, prioritas_status='menunggu' WHERE id=?", [$t, $dok, $u['id']]);
        foreach (all("SELECT id FROM users WHERE role='verifikator' AND aktif=1") as $v) notify((int)$v['id'], 'Ajuan Prioritas', $u['nama'] . ' mengajukan Prioritas ' . $t . '.');
        flash('Pengajuan Prioritas ' . $t . ' terkirim ke Verifikator.');
    } catch (Throwable $e) { flash($e->getMessage(), 'err'); }
    redirect('peminjam/kartu.php');
}
$no = sprintf('RDK-%s-%06d', date('Y', strtotime($u['created_at'])), 16000 + (int)$u['id'] * 7 + 6);
$nikMask = $u['nik'] ? substr($u['nik'], 0, 4) . str_repeat('•', 8) . substr($u['nik'], -4) : '–';
dash_start('Kartu anggota', 'aqua', menu_peminjam($u), 'peminjam/kartu.php', ['switch' => mode_switch('p'), 'who' => 'Level ' . $u['level']]);
?>
<div class="page-head"><div style="flex:1"><h1>Kartu anggota</h1><span class="sub">Tunjukkan QR ini saat serah terima supaya Mitra yakin alat diterima orang yang benar.</span></div></div>
<div class="row" style="align-items:flex-start;gap:24px">
  <div class="rv" style="flex:1 1 420px;max-width:480px">
    <div id="kartu" style="aspect-ratio:1.6;border-radius:28px;padding:26px;color:#fff;position:relative;overflow:hidden;background:linear-gradient(140deg,#2FA7DA,#0D6FA6 55%,#B0386B);box-shadow:0 30px 60px -24px rgba(13,111,166,.6);display:flex;flex-direction:column;justify-content:space-between">
      <img src="<?= base_url('assets/img/lotus_top.webp') ?>" alt="" style="position:absolute;right:-60px;top:-60px;width:240px;opacity:.35">
      <div class="row" style="justify-content:space-between;position:relative"><b style="font-size:18px;letter-spacing:.1em">RODAKES</b><span class="pill" style="background:rgba(255,255,255,.22);color:#fff">Level <?= e($u['level']) ?></span></div>
      <div class="row" style="justify-content:space-between;align-items:flex-end;position:relative">
        <div><small style="opacity:.8">Nomor anggota</small><b style="display:block;font-size:21px;letter-spacing:.06em"><?= e($no) ?></b><b><?= e($u['nama']) ?></b><small style="display:block;opacity:.85">NIK <?= e($nikMask) ?> · <?= $u['prioritas'] === 'Reguler' ? 'Reguler' : 'Prioritas ' . e($u['prioritas']) ?></small></div>
        <div id="qr" data-qr="<?= e($no . '|' . $u['nama']) ?>" style="background:#fff;padding:8px;border-radius:12px;width:104px;height:104px"></div>
      </div>
    </div>
    <div class="row" style="margin-top:14px"><button type="button" class="btn blue" id="unduhKartu">Unduh kartu (PNG)</button><button type="button" class="btn ghost" data-copy="<?= e($no) ?>">Salin nomor</button></div>
  </div>
  <div class="stack" style="flex:1 1 340px">
    <div class="grid g3 rv">
      <div class="glass stat"><small>Strike</small><b style="color:<?= $u['strike'] ? '#9B2C2C' : 'var(--green)' ?>"><?= (int)$u['strike'] ?> / 3</b></div>
      <div class="glass stat"><small>Denda belum lunas</small><b><?= rp(val('SELECT COALESCE(SUM(denda),0) FROM pinjaman WHERE peminjam_id=? AND dicairkan=0', [$u['id']])) ?></b></div>
      <div class="glass stat"><small>Alat aktif</small><b><?= (int)val("SELECT COUNT(*) FROM pinjaman WHERE peminjam_id=? AND status NOT IN ('selesai','ditolak','dibatalkan')", [$u['id']]) ?> / 2</b></div>
    </div>
    <div class="glass card stack rv">
      <b style="font-size:17px">Status Prioritas</b>
      <?php if ($u['prioritas'] !== 'Reguler'): ?><div class="alert info">Kamu terdaftar <b>Prioritas <?= e($u['prioritas']) ?></b> — <?= $u['prioritas'] === 'A' ? 'tarif sewa gratis' : 'diskon 50%' ?>, ditanggung Dana Sosial.</div>
      <?php elseif ($u['prioritas_status'] === 'menunggu'): ?><div class="alert gold">Pengajuan Prioritas <?= e($u['prioritas_ajuan']) ?> sedang diperiksa Verifikator (maks. 1×24 jam).</div>
      <?php else: ?>
        <?php if ($u['prioritas_status'] === 'ditolak'): ?><div class="alert err">Pengajuan sebelumnya ditolak. Kamu bisa mengajukan lagi dengan dokumen yang lebih jelas.</div><?php endif; ?>
        <form method="post" enctype="multipart/form-data" class="stack"><?= csrf_field() ?>
          <label class="opt"><input type="radio" name="tipe" value="A" required><b>Prioritas A · gratis</b><small>Pemegang KIS-PBI atau SKTM kelurahan</small></label>
          <label class="opt"><input type="radio" name="tipe" value="B"><b>Prioritas B · diskon 50%</b><small>Lansia (60+) atau penyandang disabilitas</small></label>
          <label class="drop"><input type="file" name="dok" accept="image/*,application/pdf" required><b>Foto dokumen pendukung</b><small>KIS-PBI / SKTM / kartu lansia / kartu disabilitas</small></label>
          <button class="btn teal">Kirim ke Verifikator</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function () {
  var el = document.getElementById('qr');
  try { new QRCode(el, { text: el.dataset.qr, width: 88, height: 88, colorDark: '#12343B', colorLight: '#ffffff' }); } catch (e) { el.innerHTML = '<small style="color:#12343B;font-size:10px">QR butuh internet</small>'; }
  document.getElementById('unduhKartu').addEventListener('click', function () {
    var c = document.createElement('canvas'); c.width = 960; c.height = 600; var g = c.getContext('2d');
    var gr = g.createLinearGradient(0, 0, 960, 600); gr.addColorStop(0, '#2FA7DA'); gr.addColorStop(.55, '#0D6FA6'); gr.addColorStop(1, '#B0386B');
    g.fillStyle = gr; if (g.roundRect) { g.beginPath(); g.roundRect(0, 0, 960, 600, 48); g.fill(); } else g.fillRect(0, 0, 960, 600);
    g.fillStyle = '#fff'; g.font = '800 40px sans-serif'; g.fillText('RODAKES', 56, 96);
    g.font = '600 26px sans-serif'; g.fillText('Nomor anggota', 56, 400); g.font = '800 46px sans-serif'; g.fillText(<?= json_encode($no) ?>, 56, 454);
    g.font = '700 30px sans-serif'; g.fillText(<?= json_encode($u['nama'] . ' · Level ' . $u['level']) ?>, 56, 510);
    var img = document.querySelector('#qr img') || document.querySelector('#qr canvas');
    g.fillStyle = '#fff'; g.fillRect(730, 330, 190, 190); if (img) try { g.drawImage(img, 740, 340, 170, 170); } catch (e) {}
    var a = document.createElement('a'); a.href = c.toDataURL('image/png'); a.download = 'kartu-rodakes-' + <?= json_encode($no) ?> + '.png'; document.body.appendChild(a); a.click(); a.remove();
  });
})();
</script>
<?php dash_end(); ?>
