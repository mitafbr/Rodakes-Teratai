<?php
/** RODAKES — Kelola alat: tambah alat baru, ubah data, unggah & ganti foto (Verifikator & Pengelola). Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/_lib.php';
$me = require_role(['verifikator', 'pengelola']);

$KAT = ['Mobilitas' => 'rendah', 'Pernapasan' => 'tinggi', 'Alat ukur' => 'rendah', 'Perawatan' => 'rendah'];
$KEC = ['Banyumanik', 'Candisari', 'Gajahmungkur', 'Gayamsari', 'Genuk', 'Gunungpati', 'Mijen', 'Ngaliyan', 'Pedurungan', 'Semarang Barat', 'Semarang Selatan', 'Semarang Tengah', 'Semarang Timur', 'Semarang Utara', 'Tembalang', 'Tugu'];
$BEBAS = ['tersedia', 'nonaktif', 'verifikasi', 'ditolak'];        // status yang boleh diubah admin
$IMG = ['jpg', 'jpeg', 'png', 'webp'];

/** Hapus berkas unggahan lama (foto bawaan di assets/ tidak ikut dihapus). */
function buang_berkas(?string $p): void
{
    if ($p && str_starts_with($p, 'uploads/') && is_file(APP_ROOT . '/' . $p)) @unlink(APP_ROOT . '/' . $p);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)post('id');
    $a = $id ? one('SELECT * FROM alat WHERE id=?', [$id]) : null;
    try {
        if (post('aksi') === 'hapus') {
            if (!$a) throw new RuntimeException('Alat tidak ditemukan.');
            if (val('SELECT 1 FROM pinjaman WHERE alat_id=? LIMIT 1', [$a['id']])) throw new RuntimeException('Alat ini punya riwayat pinjaman, jadi tidak bisa dihapus. Ubah statusnya ke Nonaktif saja.');
            q('DELETE FROM daftar_tunggu WHERE alat_id=?', [$a['id']]);
            q('DELETE FROM mekar_bersih WHERE alat_id=?', [$a['id']]);
            q('DELETE FROM alat WHERE id=?', [$a['id']]);
            foreach (['foto1', 'foto2', 'foto3', 'foto4', 'video'] as $k) buang_berkas($a[$k]);
            flash($a['nama'] . ' dihapus.');
            redirect('petugas/alat.php');
        }

        // ---- simpan (tambah / ubah) ----
        if ($id && !$a) throw new RuntimeException('Alat tidak ditemukan.');
        $nama = trim(mb_substr(post('nama'), 0, 100));
        $kat = post('kategori');
        if (mb_strlen($nama) < 3) throw new RuntimeException('Nama alat minimal 3 huruf.');
        if (!isset($KAT[$kat])) throw new RuntimeException('Pilih kategori alat.');
        foreach (['jarum', 'kateter', 'popok', 'obat', 'suntik', 'infus'] as $l) if (stripos($nama, $l) !== false) throw new RuntimeException('Alat sekali pakai, alat yang masuk tubuh, dan obat dilarang (BR-12).');
        $max = (int)setting('max_' . $kat, 10000);
        $tarif = (int)post('tarif');
        if ($tarif < 1000 || $tarif > $max) throw new RuntimeException('Tarif harus antara Rp1.000 dan ' . rp($max) . ' per hari untuk kategori ' . $kat . '.');
        $dep = max(0, (int)post('deposit'));
        $kec = in_array(post('kecamatan'), $KEC, true) ? post('kecamatan') : $KEC[0];
        $kit = $KAT[$kat] === 'tinggi' && post('kit') === 'disediakan' ? 'disediakan' : 'beli_sendiri';
        $hkit = $kit === 'disediakan' ? max(0, (int)post('harga_kit')) : 0;

        // foto: ganti / hapus per slot
        $foto = [];
        for ($i = 1; $i <= 4; $i++) {
            $lama = $a['foto' . $i] ?? null;
            $baru = upload('foto' . $i, 'alat', $IMG, false);
            if ($baru) { buang_berkas($lama); $foto[$i] = $baru; }
            elseif (post('hapus' . $i) === '1') { buang_berkas($lama); $foto[$i] = null; }
            else $foto[$i] = $lama;
        }
        $foto = array_values(array_filter($foto)) + [null, null, null, null];   // rapatkan: foto pertama selalu terisi
        if (!$foto[0]) throw new RuntimeException('Minimal satu foto alat wajib diunggah.');

        if ($a) {
            $status = $a['status'];
            if (in_array($a['status'], $BEBAS, true) && in_array(post('status'), $BEBAS, true)) $status = post('status');
            q('UPDATE alat SET nama=?, merek=?, kategori=?, risiko=?, tarif=?, deposit=?, kecamatan=?, deskripsi=?, kit_opsi=?, harga_kit=?, status=?, foto1=?, foto2=?, foto3=?, foto4=? WHERE id=?',
              [$nama, mb_substr(post('merek'), 0, 60), $kat, $KAT[$kat], $tarif, $dep, $kec, mb_substr(post('deskripsi'), 0, 1000), $kit, $hkit, $status, $foto[0], $foto[1], $foto[2], $foto[3], $a['id']]);
            if ($status !== $a['status']) notify((int)$a['mitra_id'], 'Status alat diubah', $nama . ' sekarang berstatus ' . (ALAT_STATUS[$status][0] ?? $status) . '.');
            flash('Perubahan ' . $nama . ' tersimpan.');
            redirect('petugas/alat.php?id=' . $a['id']);
        }

        $mitra = one("SELECT * FROM users WHERE id=? AND role='peminjam' AND status_verif='disetujui' AND aktif=1", [(int)post('mitra_id')]);
        if (!$mitra) throw new RuntimeException('Pilih Mitra pemilik alat (akun harus sudah terverifikasi).');
        $status = in_array(post('status'), ['tersedia', 'nonaktif'], true) ? post('status') : 'tersedia';
        $kode = kode_alat($KAT[$kat]);
        q('INSERT INTO alat (kode,mitra_id,nama,kategori,risiko,merek,tarif,deposit,deskripsi,kecamatan,kit_opsi,harga_kit,status,foto1,foto2,foto3,foto4,kode_verif,catatan_verif) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
          [$kode, $mitra['id'], $nama, $kat, $KAT[$kat], mb_substr(post('merek'), 0, 60), $tarif, $dep, mb_substr(post('deskripsi'), 0, 1000), $kec, $kit, $hkit, $status, $foto[0], $foto[1], $foto[2], $foto[3], 'ADMIN', 'Ditambahkan oleh ' . $me['nama']]);
        notify((int)$mitra['id'], 'Alat baru ditambahkan', 'Petugas menambahkan ' . $nama . ' (' . $kode . ') ke akun Mitra-mu.');
        flash($nama . ' (' . $kode . ') ditambahkan' . ($status === 'tersedia' ? ' dan langsung tampil di katalog.' : '.'));
        redirect('petugas/alat.php?id=' . (int)db()->lastInsertId());
    } catch (Throwable $e) {
        flash($e->getMessage(), 'err');
        redirect('petugas/alat.php?' . ($id ? 'id=' . $id : 'baru=1'));
    }
}

$mode = get('baru') ? 'baru' : (get('id') ? 'ubah' : 'daftar');
$a = $mode === 'ubah' ? one('SELECT a.*, u.nama mitra_nama FROM alat a JOIN users u ON u.id=a.mitra_id WHERE a.id=?', [(int)get('id')]) : null;
if ($mode === 'ubah' && !$a) { flash('Alat tidak ditemukan.', 'err'); redirect('petugas/alat.php'); }

staff_start('Kelola alat', 'petugas/alat.php');

/* ======================= DAFTAR ======================= */
if ($mode === 'daftar'):
    $f = array_key_exists(get('f'), ALAT_STATUS) ? get('f') : '';
    $cari = trim((string)get('q'));
    $sql = 'SELECT a.*, u.nama mitra_nama, (SELECT COUNT(*) FROM pinjaman p WHERE p.alat_id=a.id) n FROM alat a JOIN users u ON u.id=a.mitra_id WHERE 1';
    $arg = [];
    if ($f) { $sql .= ' AND a.status=?'; $arg[] = $f; }
    if ($cari !== '') { $sql .= ' AND (a.nama LIKE ? OR a.kode LIKE ? OR u.nama LIKE ?)'; array_push($arg, "%$cari%", "%$cari%", "%$cari%"); }
    $list = all($sql . ' ORDER BY a.id DESC', $arg);
    $hit = []; foreach (all('SELECT status, COUNT(*) n FROM alat GROUP BY status') as $r) $hit[$r['status']] = (int)$r['n'];
    $tanpaFoto = (int)val('SELECT COUNT(*) FROM alat WHERE foto1 IS NULL');
?>
<div class="page-head"><div style="flex:1"><span class="sub"><?= e(ROLE_NAME[$me['role']]) ?></span><h1>Kelola alat</h1><span class="sub">Tambah alat baru atas nama Mitra, ubah data, dan unggah atau ganti foto alat yang tampil di katalog.</span></div>
  <form class="row" method="get"><?php if ($f): ?><input type="hidden" name="f" value="<?= e($f) ?>"><?php endif; ?><input class="in" name="q" value="<?= e($cari) ?>" placeholder="Cari nama / kode / Mitra" style="min-height:44px;width:220px"><button class="btn sm">Cari</button></form>
  <a class="btn green round" href="?baru=1">+ Tambah alat</a></div>
<div class="chips">
  <a class="chip<?= !$f ? ' on' : '' ?>" href="?">Semua (<?= array_sum($hit) ?>)</a>
  <?php foreach (ALAT_STATUS as $k => [$l]): if (empty($hit[$k])) continue; ?><a class="chip<?= $f === $k ? ' on' : '' ?>" href="?f=<?= $k ?>"><?= e($l) ?> (<?= $hit[$k] ?>)</a><?php endforeach; ?>
</div>
<?php if ($tanpaFoto): ?><div class="alert gold rv"><?= $tanpaFoto ?> alat belum punya foto, jadi di katalog masih tampil sebagai ikon. Buka alatnya lalu unggah foto.</div><?php endif; ?>
<div class="grid auto">
  <?php if (!$list): ?><div class="glass card empty">Tidak ada alat.</div><?php endif; ?>
  <?php foreach ($list as $r): ?>
    <a class="glass lift alat-card rv" href="?id=<?= $r['id'] ?>">
      <div class="alat-img"><?= alat_pill($r['status']) ?><?php if ($r['foto1']): ?><?= foto_alat($r['foto1'], 'Foto ' . $r['nama']) ?><?php else: ?><span class="ico"><?= icon_alat($r) ?></span><?php endif; ?><img class="lt" src="<?= base_url('assets/img/lotus_top.webp') ?>" alt=""></div>
      <div class="row" style="justify-content:space-between"><b style="font-size:16px"><?= e($r['nama']) ?></b><small class="muted"><?= e($r['kode']) ?></small></div>
      <small class="muted">Mitra <?= e($r['mitra_nama']) ?> · <?= e($r['kecamatan']) ?> · dipinjam <?= (int)$r['n'] ?>×</small>
      <div class="row" style="justify-content:space-between;border-top:1px solid rgba(15,92,99,.1);padding-top:10px"><span><span class="price"><?= rp($r['tarif']) ?></span><small class="muted"> /hari</small></span><small style="font-weight:800;color:var(--blue)"><?= $r['foto1'] ? 'Ubah →' : 'Unggah foto →' ?></small></div>
    </a>
  <?php endforeach; ?>
</div>

<?php
/* ======================= FORM TAMBAH / UBAH ======================= */
else:
    $baru = $mode === 'baru';
    $v = $a ?: ['nama' => '', 'merek' => '', 'kategori' => '', 'tarif' => 3000, 'deposit' => 100000, 'kecamatan' => 'Tembalang', 'deskripsi' => '', 'kit_opsi' => 'beli_sendiri', 'harga_kit' => 0, 'status' => 'tersedia', 'foto1' => null, 'foto2' => null, 'foto3' => null, 'foto4' => null];
    $mitraList = $baru ? all("SELECT id, nama, kecamatan, level FROM users WHERE role='peminjam' AND status_verif='disetujui' AND aktif=1 ORDER BY nama") : [];
    $kunci = !$baru && !in_array($v['status'], $BEBAS, true);
    $riwayat = !$baru ? (int)val('SELECT COUNT(*) FROM pinjaman WHERE alat_id=?', [$a['id']]) : 0;
?>
<div class="page-head"><div style="flex:1"><a class="small" style="font-weight:800" href="?">← Semua alat</a><h1><?= $baru ? 'Tambah alat baru' : e($v['nama']) ?></h1>
  <span class="sub"><?= $baru ? 'Alat langsung tampil di katalog tanpa menunggu verifikasi, karena ditambahkan oleh petugas.' : e($a['kode']) . ' · Mitra ' . e($a['mitra_nama']) . ' · dipinjam ' . $riwayat . '×' ?></span></div>
  <?php if (!$baru): ?><?= alat_pill($v['status']) ?><a class="btn ghost round" href="<?= base_url('alat.php?id=' . $a['id']) ?>" target="_blank" rel="noopener">Lihat di katalog ↗</a><?php endif; ?></div>

<form method="post" enctype="multipart/form-data" class="row" style="align-items:flex-start;gap:20px"><?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $baru ? 0 : $a['id'] ?>">
  <section class="glass card stack rv" style="flex:2 1 520px">
    <?php if ($baru): ?>
      <label class="f">Mitra pemilik alat<select class="in" name="mitra_id" required><option value="">— pilih Mitra —</option><?php foreach ($mitraList as $m): ?><option value="<?= $m['id'] ?>"><?= e($m['nama']) ?> · <?= e($m['kecamatan']) ?> · <?= e($m['level']) ?></option><?php endforeach; ?></select></label>
    <?php endif; ?>
    <div class="grid g2">
      <label class="f">Nama alat<input class="in" name="nama" required value="<?= e($v['nama']) ?>" placeholder="mis. Kursi Roda Lipat Ringan"></label>
      <label class="f">Merek / tipe<input class="in" name="merek" value="<?= e($v['merek']) ?>" placeholder="opsional"></label>
    </div>
    <div class="stack" style="gap:6px"><small style="font-weight:700">Kategori</small>
      <div class="chips"><?php foreach ($KAT as $k => $r): ?><label class="chip"><input type="radio" name="kategori" value="<?= e($k) ?>" required <?= $v['kategori'] === $k ? 'checked' : '' ?>><?= e($k) ?> · <?= $r === 'tinggi' ? 'risiko tinggi' : 'risiko rendah' ?> · maks <?= rp(setting('max_' . $k)) ?></label><?php endforeach; ?></div></div>
    <div class="grid g3">
      <label class="f">Tarif per hari (Rp)<input class="in" type="number" name="tarif" min="1000" step="500" required value="<?= (int)$v['tarif'] ?>"></label>
      <label class="f">Deposit penuh (Rp)<input class="in" type="number" name="deposit" min="0" step="10000" required value="<?= (int)$v['deposit'] ?>"></label>
      <label class="f">Kecamatan<select class="in" name="kecamatan"><?php foreach ($KEC as $k): ?><option <?= $k === $v['kecamatan'] ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?></select></label>
    </div>
    <label class="f">Deskripsi<textarea class="in" name="deskripsi" placeholder="Kondisi, ukuran, kelengkapan…"><?= e($v['deskripsi']) ?></textarea></label>
    <div class="alert gold">Khusus risiko tinggi: komponen sekali pakai
      <label style="font-weight:700"><input type="radio" name="kit" value="beli_sendiri" <?= $v['kit_opsi'] !== 'disediakan' ? 'checked' : '' ?>> dibeli peminjam</label> ·
      <label style="font-weight:700"><input type="radio" name="kit" value="disediakan" <?= $v['kit_opsi'] === 'disediakan' ? 'checked' : '' ?>> disediakan Mitra</label>
      <input class="in" type="number" name="harga_kit" value="<?= (int)$v['harga_kit'] ?>" placeholder="harga kit (Rp)" style="max-width:180px;min-height:40px;display:inline-block"></div>
    <div class="stack" style="gap:6px"><small style="font-weight:700">Status</small>
      <?php if ($kunci): ?><div class="alert info">Status <b><?= e(ALAT_STATUS[$v['status']][0]) ?></b> diatur otomatis oleh alur pinjaman, jadi tidak bisa diubah dari sini.</div>
      <?php else: ?><div class="chips"><?php foreach ($baru ? ['tersedia', 'nonaktif'] : $BEBAS as $s): ?><label class="chip"><input type="radio" name="status" value="<?= $s ?>" <?= $v['status'] === $s ? 'checked' : '' ?>><?= e(ALAT_STATUS[$s][0]) ?></label><?php endforeach; ?></div><?php endif; ?></div>
  </section>

  <section class="glass card stack rv" style="flex:1 1 360px">
    <b style="font-size:17px">Foto alat</b>
    <small class="muted">Foto pertama tampil di katalog. Pakai latar polos terang, alat terlihat utuh. JPG/PNG/WebP, maks <?= round($CFG['upload_max'] / 1048576) ?> MB per foto.</small>
    <div class="grid g2">
      <?php for ($i = 1; $i <= 4; $i++): $p = $v['foto' . $i]; ?>
        <div class="stack" style="gap:6px">
          <label class="drop<?= $p ? ' has-prev ok' : '' ?>" style="<?= $p ? "background-image:url('" . e(base_url($p)) . "')" : '' ?>">
            <input type="file" name="foto<?= $i ?>" accept="image/jpeg,image/png,image/webp" <?= $baru && $i === 1 ? 'required' : '' ?>>
            <b><?= $i === 1 ? 'Foto utama' : 'Foto ' . $i ?></b><small><?= $p ? 'klik untuk ganti' : 'klik untuk unggah' ?></small>
          </label>
          <?php if ($p && !$baru): ?><label class="small row" style="gap:6px;font-weight:600;cursor:pointer"><input type="checkbox" name="hapus<?= $i ?>" value="1" style="accent-color:#B33">Hapus foto ini</label><?php endif; ?>
        </div>
      <?php endfor; ?>
    </div>
    <button class="btn green" style="min-height:54px"><?= $baru ? 'Tambahkan alat' : 'Simpan perubahan' ?></button>
  </section>
</form>

<?php if (!$baru && !$riwayat): ?>
  <form method="post" class="glass card row rv" style="justify-content:space-between"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>">
    <span class="small">Alat ini belum pernah dipinjam, jadi masih bisa dihapus permanen beserta fotonya.</span>
    <label class="small row" style="gap:6px;font-weight:700"><input type="checkbox" required style="accent-color:#B33">Saya yakin</label>
    <button class="btn danger sm" name="aksi" value="hapus">Hapus alat</button></form>
<?php endif; ?>
<?php endif; ?>
<?php dash_end(); ?>
