<?php
/** RODAKES — Serah terima & pengembalian (Mitra memasukkan kode + foto kondisi). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role(['peminjam']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $p = one("SELECT p.*, a.tarif, a.nama alat_nama, a.kategori FROM pinjaman p JOIN alat a ON a.id=p.alat_id WHERE p.id=? AND p.mitra_id=?", [(int)post('id'), $u['id']]);
        if (!$p) throw new RuntimeException('Pinjaman tidak ditemukan.');
        $kode = preg_replace('/\D/', '', post('kode'));
        $fotos = [];
        foreach ($_FILES['foto']['name'] ?? [] as $i => $n) {
            if (($_FILES['foto']['error'][$i] ?? 4) === UPLOAD_ERR_NO_FILE) continue;
            $_FILES['f1'] = ['name' => $n, 'type' => $_FILES['foto']['type'][$i], 'tmp_name' => $_FILES['foto']['tmp_name'][$i], 'error' => $_FILES['foto']['error'][$i], 'size' => $_FILES['foto']['size'][$i]];
            $fotos[] = upload('f1', 'kondisi', ['jpg', 'jpeg', 'png', 'webp']);
        }
        if (post('aksi') === 'serah') {
            if ($p['status'] !== 'siap_serah') throw new RuntimeException('Pinjaman belum siap diserahkan.');
            if (!hash_equals((string)$p['kode_serah'], $kode)) throw new RuntimeException('Kode serah terima tidak cocok.');
            if (count($fotos) < 2) throw new RuntimeException('Ambil minimal 2 foto kondisi alat bersama peminjam.');
            foreach ($fotos as $f) q("INSERT INTO foto_kondisi (pinjaman_id,tahap,file,diambil_oleh) VALUES (?, 'serah', ?, ?)", [$p['id'], $f, $u['id']]);
            q("UPDATE pinjaman SET status='dipinjam', tgl_mulai=NOW(), tgl_jatuh_tempo=now() + hari * INTERVAL '1 day' WHERE id=?", [$p['id']]);
            q("UPDATE alat SET status='dipinjam' WHERE id=?", [$p['alat_id']]);
            notify((int)$p['peminjam_id'], 'Alat diterima', $p['alat_nama'] . ' tercatat Dipinjam. Masa periksa 2 jam dimulai.');
            flash('Serah terima tercatat. Status: Dipinjam.');
        } elseif (post('aksi') === 'kembali') {
            if (!in_array($p['status'], ['dipinjam', 'sengketa'], true) || $p['tgl_kembali']) throw new RuntimeException('Alat belum dalam masa pinjam.');
            if (!hash_equals((string)$p['kode_kembali'], $kode)) throw new RuntimeException('Kode pengembalian tidak cocok.');
            if (count($fotos) < 2) throw new RuntimeException('Ambil minimal 2 foto kondisi saat pengembalian.');
            foreach ($fotos as $f) q("INSERT INTO foto_kondisi (pinjaman_id,tahap,file,diambil_oleh) VALUES (?, 'kembali', ?, ?)", [$p['id'], $f, $u['id']]);
            $telat = max(0, (int)ceil((time() - strtotime((string)$p['tgl_jatuh_tempo'])) / 86400));
            $denda = $telat * (int)$p['tarif']; // BR-07
            q("UPDATE pinjaman SET status=CASE WHEN status='sengketa' THEN 'sengketa' ELSE 'dikembalikan' END, tgl_kembali=NOW(), denda=? WHERE id=?", [$denda, $p['id']]);
            q("UPDATE alat SET status='dibersihkan' WHERE id=?", [$p['alat_id']]);
            q('INSERT INTO mekar_bersih (alat_id, pinjaman_id, checklist) VALUES (?,?,?)', [$p['alat_id'], $p['id'], '[0,0,0,0,0,0]']);
            notify((int)$p['peminjam_id'], 'Alat dikembalikan', $p['alat_nama'] . ' sudah kembali' . ($denda ? ' (terlambat ' . $telat . ' hari, denda ' . rp($denda) . ')' : '') . '. Jangan lupa beri nilai.');
            flash('Pengembalian tercatat' . ($denda ? ', denda keterlambatan ' . rp($denda) : '') . '. Lanjutkan checklist Mekar Bersih.');
            redirect('mitra/mekar.php?alat=' . $p['alat_id']);
        } elseif (post('aksi') === 'nilai') {
            if (!$p['tgl_kembali']) throw new RuntimeException('Penilaian dibuka setelah alat kembali.');
            q('INSERT INTO rating (pinjaman_id,dari_id,untuk_id,skor1,skor2,komentar) VALUES (?,?,?,?,?,?) ON CONFLICT DO NOTHING', [$p['id'], $u['id'], $p['peminjam_id'], max(1, min(5, (int)post('s1'))), max(1, min(5, (int)post('s2'))), mb_substr(post('komentar'), 0, 250)]);
            flash('Penilaian untuk peminjam terkirim.');
        }
    } catch (Throwable $e) { flash(pesan_galat($e), 'err'); }
    redirect('mitra/serah.php');
}
$list = all("SELECT p.*, a.nama alat_nama, b.nama peminjam_nama, b.hp FROM pinjaman p JOIN alat a ON a.id=p.alat_id JOIN users b ON b.id=p.peminjam_id WHERE p.mitra_id=? AND (p.status IN ('siap_serah','dipinjam') OR (p.status='sengketa' AND p.tgl_kembali IS NULL)) ORDER BY CASE p.status WHEN 'sengketa' THEN 0 WHEN 'siap_serah' THEN 1 ELSE 2 END, p.tgl_jatuh_tempo", [$u['id']]);
$nilai = all("SELECT p.*, a.nama alat_nama, b.nama peminjam_nama FROM pinjaman p JOIN alat a ON a.id=p.alat_id JOIN users b ON b.id=p.peminjam_id WHERE p.mitra_id=? AND p.tgl_kembali IS NOT NULL AND NOT EXISTS (SELECT 1 FROM rating r WHERE r.pinjaman_id=p.id AND r.dari_id=?) ORDER BY p.tgl_kembali DESC LIMIT 5", [$u['id'], $u['id']]);
dash_start('Serah terima', 'emerald', menu_mitra($u), 'mitra/serah.php', ['switch' => mode_switch('m'), 'who' => 'Mitra · ' . $u['level']]);
$foto = '<label class="drop"><input type="file" name="foto[]" accept="image/*" capture="environment" multiple required><b>Ambil 2–4 foto kondisi</b><small>dari kamera, bertanggal otomatis</small></label>';
?>
<div class="page-head"><div style="flex:1"><h1>Serah terima & pengembalian</h1><span class="sub">Status hanya berubah setelah kamu memasukkan kode 6 digit milik peminjam dan memotret kondisi alat bersama.</span></div></div>
<div class="grid auto">
  <?php if (!$list): ?><div class="glass card empty">Tidak ada serah terima yang menunggu.</div><?php endif; ?>
  <?php foreach ($list as $p): $serah = $p['status'] === 'siap_serah'; ?>
    <form method="post" enctype="multipart/form-data" class="glass card stack rv"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="aksi" value="<?= $serah ? 'serah' : 'kembali' ?>">
      <small style="font-weight:800;letter-spacing:.12em;color:var(--blue)"><?= $serah ? 'SERAH TERIMA' : 'PENGEMBALIAN' ?> · <?= e($p['kode']) ?></small>
      <b style="font-size:18px"><?= e($p['alat_nama']) ?> <?= $serah ? '→' : '←' ?> <?= e($p['peminjam_nama']) ?></b>
      <small class="muted"><?= $p['cara'] === 'cod' ? 'Ketemuan' : 'Diantar' ?> · <?= e($p['tempat']) ?> · <?= e($p['waktu_temu']) ?> · HP <?= e($p['hp']) ?><?= !$serah ? ' · jatuh tempo ' . tgl($p['tgl_jatuh_tempo']) : '' ?></small>
      <label class="f"><?= $serah ? 'Kode serah terima dari peminjam' : 'Kode pengembalian dari peminjam' ?><input class="in" name="kode" inputmode="numeric" maxlength="6" required placeholder="••••••" style="text-align:center;font-size:24px;font-weight:800;letter-spacing:.4em;color:var(--blue)"></label>
      <?= $foto ?>
      <button class="btn blue"><?= $serah ? 'Konfirmasi serah terima' : 'Konfirmasi alat kembali' ?></button>
    </form>
  <?php endforeach; ?>
</div>
<?php if ($nilai): ?><section class="glass card stack rv"><b style="font-size:17px">Nilai peminjam</b>
  <?php foreach ($nilai as $p): ?>
    <form method="post" class="row glass" style="border-radius:20px;padding:14px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="aksi" value="nilai">
      <span style="flex:1 1 200px"><b><?= e($p['peminjam_nama']) ?></b><br><small class="muted"><?= e($p['alat_nama']) ?> · kembali <?= tgl($p['tgl_kembali']) ?><?= $p['denda'] ? ' · terlambat' : ' · tepat waktu' ?></small></span>
      <?php foreach (['s1' => 'Ketepatan', 's2' => 'Kondisi'] as $f => $l): ?><span class="small" style="font-weight:700"><?= $l ?></span><span class="stars"><?php for ($i = 1; $i <= 5; $i++): ?><label aria-label="<?= $l . ' ' . $i ?>"><input type="radio" name="<?= $f ?>" value="<?= $i ?>" required>★</label><?php endfor; ?></span><?php endforeach; ?>
      <button class="btn pink sm">Kirim</button></form>
  <?php endforeach; ?></section><?php endif; ?>
<?php dash_end(); ?>
