<?php
/** RODAKES — Bantuan & sengketa (dipakai Peminjam dan Mitra). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role(['peminjam']);
$mode = get('mode') === 'mitra' ? 'mitra' : 'peminjam';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (post('aksi') === 'lapor') {
            $p = one("SELECT * FROM pinjaman WHERE id=? AND (peminjam_id=? OR mitra_id=?) AND status IN ('siap_serah','dipinjam','dikembalikan','selesai')", [(int)post('pinjaman'), $u['id'], $u['id']]);
            if (!$p) throw new RuntimeException('Pilih pinjaman yang sedang berjalan atau baru kembali.');
            if ($p['status'] === 'selesai' && strtotime((string)$p['tgl_kembali']) < time() - 86400 * 3) throw new RuntimeException('Batas lapor sudah lewat.');
            if (val("SELECT 1 FROM sengketa WHERE pinjaman_id=? AND status IN ('bukti','banding')", [$p['id']])) throw new RuntimeException('Sengketa untuk pinjaman ini sedang berjalan.');
            $jenis = mb_substr(post('jenis'), 0, 60); $desk = trim(post('deskripsi'));
            if ($jenis === '' || mb_strlen($desk) < 10) throw new RuntimeException('Pilih jenis masalah dan ceritakan minimal 10 huruf.');
            $bukti = upload('bukti', 'sengketa', ['jpg', 'jpeg', 'png', 'webp', 'pdf'], false);
            $kode = kode_sengketa();
            q('INSERT INTO sengketa (kode,pinjaman_id,pelapor_id,jenis,deskripsi,bukti) VALUES (?,?,?,?,?,?)', [$kode, $p['id'], $u['id'], $jenis, $desk, $bukti]);
            if (in_array($p['status'], ['dipinjam', 'dikembalikan'], true)) q("UPDATE pinjaman SET status='sengketa' WHERE id=?", [$p['id']]);
            $lawan = $u['id'] == $p['peminjam_id'] ? $p['mitra_id'] : $p['peminjam_id'];
            notify((int)$lawan, 'Ada laporan masalah', $kode . ': ' . $jenis . '. Kirim tanggapan & bukti dalam 2×24 jam.');
            foreach (all("SELECT id FROM users WHERE role='keuangan' AND aktif=1") as $k) notify((int)$k['id'], 'Sengketa baru', $kode . ' · ' . $jenis);
            flash('Laporan ' . $kode . ' terkirim. Uang tetap ditahan sampai sengketa selesai.');
        } elseif (post('aksi') === 'tanggap') {
            $s = one('SELECT s.* FROM sengketa s JOIN pinjaman p ON p.id=s.pinjaman_id WHERE s.id=? AND s.status="bukti" AND s.pelapor_id<>? AND (p.peminjam_id=? OR p.mitra_id=?)', [(int)post('sid'), $u['id'], $u['id'], $u['id']]);
            if (!$s) throw new RuntimeException('Sengketa tidak ditemukan.');
            q('UPDATE sengketa SET tanggapan=? WHERE id=?', [mb_substr(post('tanggapan'), 0, 1000), $s['id']]);
            flash('Tanggapanmu tersimpan.');
        } elseif (post('aksi') === 'banding') {
            $s = one('SELECT s.* FROM sengketa s JOIN pinjaman p ON p.id=s.pinjaman_id WHERE s.id=? AND s.status="diputuskan" AND s.banding_alasan IS NULL AND (p.peminjam_id=? OR p.mitra_id=?)', [(int)post('sid'), $u['id'], $u['id']]);
            if (!$s) throw new RuntimeException('Banding tidak tersedia (hanya satu kali).');
            if (mb_strlen(post('alasan')) < 10) throw new RuntimeException('Tulis alasan banding minimal 10 huruf.');
            q("UPDATE sengketa SET status='banding', banding_alasan=? WHERE id=?", [mb_substr(post('alasan'), 0, 1000), $s['id']]);
            foreach (all("SELECT id FROM users WHERE role='pengelola' AND aktif=1") as $k) notify((int)$k['id'], 'Banding baru', $s['kode']);
            flash('Banding terkirim ke Pengelola. Putusannya final.');
        }
    } catch (Throwable $e) { flash($e->getMessage(), 'err'); }
    redirect('peminjam/bantuan.php' . ($mode === 'mitra' ? '?mode=mitra' : ''));
}
$pinj = all("SELECT p.id, p.kode, a.nama, p.status FROM pinjaman p JOIN alat a ON a.id=p.alat_id WHERE (p.peminjam_id=? OR p.mitra_id=?) AND p.status IN ('siap_serah','dipinjam','dikembalikan','selesai') ORDER BY p.id DESC LIMIT 20", [$u['id'], $u['id']]);
$sg = all('SELECT s.*, p.kode pkode, a.nama alat_nama, p.peminjam_id, p.mitra_id FROM sengketa s JOIN pinjaman p ON p.id=s.pinjaman_id JOIN alat a ON a.id=p.alat_id WHERE p.peminjam_id=? OR p.mitra_id=? ORDER BY s.id DESC', [$u['id'], $u['id']]);
$pre = (int)get('p');
if ($mode === 'mitra') dash_start('Bantuan & sengketa', 'emerald', menu_mitra($u), '', ['switch' => mode_switch('m'), 'who' => 'Mitra · ' . $u['level']]);
else dash_start('Bantuan & sengketa', 'aqua', menu_peminjam($u), 'peminjam/bantuan.php', ['switch' => mode_switch('p'), 'who' => 'Level ' . $u['level']]);
?>
<div class="page-head"><div style="flex:1"><h1>Bantuan & sengketa</h1><span class="sub">Kedua pihak kirim bukti 2×24 jam · Admin Keuangan memutuskan 3×24 jam · banding sekali ke Pengelola.</span></div></div>
<div class="row" style="align-items:flex-start;gap:20px">
  <form method="post" enctype="multipart/form-data" class="glass card stack rv" style="flex:2 1 460px"><?= csrf_field() ?><input type="hidden" name="aksi" value="lapor">
    <b style="font-size:18px">Laporkan masalah</b>
    <label class="f">Pinjaman<select class="in" name="pinjaman" required><?php foreach ($pinj as $p): ?><option value="<?= $p['id'] ?>" <?= $pre === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['kode'] . ' · ' . $p['nama'] . ' · ' . STATUS_LABEL[$p['status']][0]) ?></option><?php endforeach; ?></select></label>
    <div class="chips" role="radiogroup" aria-label="Jenis masalah"><?php foreach (['Alat rusak', 'Alat tidak sesuai foto', 'Mitra tidak datang', 'Peminjam tidak mengembalikan', 'Lainnya'] as $i => $j): ?><label class="chip"><input type="radio" name="jenis" value="<?= e($j) ?>" required><?= e($j) ?></label><?php endforeach; ?></div>
    <label class="f">Ceritakan kejadiannya<textarea class="in" name="deskripsi" required minlength="10" placeholder="mis. roda kiri macet sejak hari kedua"></textarea></label>
    <label class="drop"><input type="file" name="bukti" accept="image/*,application/pdf"><b>Foto bukti (disarankan)</b><small>foto dari kamera, bertanggal otomatis</small></label>
    <button class="btn" style="background:#8A4513">Kirim laporan</button>
  </form>
  <div class="glass card stack rv faq" style="flex:1 1 300px"><b style="font-size:16px">Pertanyaan umum</b>
    <?php foreach ([['Alatnya rusak waktu kupakai?', 'Laporkan dengan foto. Admin Keuangan membandingkan foto serah terima dan pengembalian. Aus wajar tidak dibebankan.'], ['Kapan deposit kembali?', 'Setelah alat kembali dan masa lapor 24 jam lewat tanpa sengketa.'], ['Mitra tidak datang?', 'Pilih "Mitra tidak datang". Bila kode serah terima tidak masuk dalam 24 jam, uangmu kembali 100%.'], ['Tidak setuju keputusan?', 'Ajukan banding satu kali. Pengelola memutuskan, dan putusannya final.']] as [$q2, $a2]): ?>
      <details class="glass" style="border-radius:18px"><summary style="min-height:48px;font-size:14px;padding:10px 14px"><?= e($q2) ?></summary><p style="padding:0 14px 14px;font-size:13.5px"><?= e($a2) ?></p></details>
    <?php endforeach; ?>
  </div>
</div>
<section class="glass card stack rv"><b style="font-size:17px">Sengketaku</b>
  <?php if (!$sg): ?><div class="empty">Belum ada sengketa. Semoga tetap begitu 🌸</div><?php endif; ?>
  <?php foreach ($sg as $s): $aku = $s['pelapor_id'] == $u['id']; ?>
    <div class="glass" style="border-radius:22px;padding:16px" >
      <div class="row"><b><?= e($s['kode']) ?></b><span><?= e($s['jenis']) ?> · <?= e($s['alat_nama']) ?> (<?= e($s['pkode']) ?>)</span><span style="margin-left:auto"><?= pill(['bukti' => 'Kumpul bukti · 2×24 jam', 'diputuskan' => 'Diputuskan', 'banding' => 'Banding ke Pengelola', 'final' => 'Final'][$s['status']], ['bukti' => 'warn', 'diputuskan' => 'info', 'banding' => 'gold', 'final' => 'ok'][$s['status']]) ?></span></div>
      <p class="small" style="margin:8px 0"><b><?= $aku ? 'Laporanmu' : 'Laporan pihak lain' ?>:</b> <?= e($s['deskripsi']) ?></p>
      <?php if ($s['tanggapan']): ?><p class="small muted" style="margin:0 0 8px"><b>Tanggapan:</b> <?= e($s['tanggapan']) ?></p><?php endif; ?>
      <?php if ($s['keputusan']): ?><div class="alert info small"><b>Keputusan:</b> <?= e($s['keputusan']) ?><?= $s['potongan'] ? ' · potongan deposit ' . rp($s['potongan']) : '' ?><?= $s['banding_putusan'] ? '<br><b>Putusan banding:</b> ' . e($s['banding_putusan']) : '' ?></div><?php endif; ?>
      <?php if (!$aku && $s['status'] === 'bukti'): ?>
        <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="aksi" value="tanggap"><input type="hidden" name="sid" value="<?= $s['id'] ?>"><input class="in" style="flex:1" name="tanggapan" required placeholder="Tulis tanggapan dan kronologimu" value="<?= e($s['tanggapan']) ?>"><button class="btn sm">Kirim tanggapan</button></form>
      <?php endif; ?>
      <?php if ($s['status'] === 'diputuskan' && !$s['banding_alasan']): ?>
        <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="aksi" value="banding"><input type="hidden" name="sid" value="<?= $s['id'] ?>"><input class="in" style="flex:1" name="alasan" required placeholder="Alasan banding (sekali saja)"><button class="btn gold sm">Ajukan banding</button></form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</section>
<?php dash_end(); ?>
