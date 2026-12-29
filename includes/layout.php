<?php
/**
 * RODAKES — kerangka halaman: kepala, kolam (latar air), sidebar dasbor, kaki.
 * Copyright © 2026 RODAKES · mitafbr. All Rights Reserved.
 */

const LOGO_SVG = '<svg viewBox="-50 -50 100 100" aria-hidden="true"><g fill="#E8779F"><path d="M0 -8C12 -14 16 -32 6 -47C-6 -38 -10 -22 0 -8Z"/><path d="M0 -8C12 -14 16 -32 6 -47C-6 -38 -10 -22 0 -8Z" transform="rotate(90)"/><path d="M0 -8C12 -14 16 -32 6 -47C-6 -38 -10 -22 0 -8Z" transform="rotate(180)"/><path d="M0 -8C12 -14 16 -32 6 -47C-6 -38 -10 -22 0 -8Z" transform="rotate(270)"/></g><g fill="#F2A7C0"><path d="M0 -8C12 -14 16 -32 6 -47C-6 -38 -10 -22 0 -8Z" transform="rotate(45)"/><path d="M0 -8C12 -14 16 -32 6 -47C-6 -38 -10 -22 0 -8Z" transform="rotate(135)"/><path d="M0 -8C12 -14 16 -32 6 -47C-6 -38 -10 -22 0 -8Z" transform="rotate(225)"/><path d="M0 -8C12 -14 16 -32 6 -47C-6 -38 -10 -22 0 -8Z" transform="rotate(315)"/></g><circle r="14" fill="#1E6B4E"/><path d="M-2.8 -7.5h5.6v4.7h4.7v5.6H2.8v4.7h-5.6V2.8h-4.7v-5.6h4.7z" fill="#fff"/></svg>';

/** Teratai foto berlapis (kelopak luar + kelopak tengah bergerak sendiri). */
function lotus(string $kind = 'side', string $alt = 'Bunga teratai merah muda', bool $bloom = true): string
{
    $k = $kind === 'top' ? 'top' : 'side';
    $img = base_url("assets/img/lotus_$k.webp");
    $in = base_url("assets/img/lotus_{$k}_in.webp");
    return '<div class="rl rl-' . $k . '"><img class="rl-sh" src="' . $img . '" alt="" aria-hidden="true"><span class="rl-glow" aria-hidden="true"></span><span class="rl-rip" aria-hidden="true"></span><span class="rl-rip r2" aria-hidden="true"></span><span class="rl-rip r3" aria-hidden="true"></span>'
        . '<div class="rl-bl' . ($bloom ? ' bloom-a' : '') . '"><div class="rl-bob"><img class="rl-base" src="' . $img . '" alt="' . e($alt) . '">'
        . '<div class="rl-iw"><img class="rl-in" src="' . $in . '" alt="" aria-hidden="true"></div></div></div></div>';
}

/** Foto alat di kartu: latar buram dari foto yang sama (menyatu dengan panel) + foto utuh. */
function foto_alat(string $path, string $alt = ''): string
{
    $u = e(base_url($path));
    return '<img class="photo-bg" src="' . $u . '" alt="" aria-hidden="true"><img class="photo" src="' . $u . '" alt="' . e($alt) . '" loading="lazy">';
}

/** Elemen kolam: daun, teratai, kuncup, koi, kelopak hanyut, gelembung, kilau. Posisi acak tapi tetap per halaman. */
function pond(string $seed, bool $tall = false): string
{
    mt_srand(crc32($seed));
    $img = fn($f) => base_url("assets/img/$f");
    $o = '<div class="pondbg" aria-hidden="true"><canvas id="rdkWater" class="wgl"></canvas>';
    $n = $tall ? 10 : 5;
    for ($i = 0; $i < $n; $i++) {
        $side = $i % 2 ? 'right' : 'left';
        $y = $tall ? (int)(6 + $i * 90 / $n + mt_rand(-3, 3)) : mt_rand(4, 86);
        $x = mt_rand(-8, 5);
        $w = mt_rand(150, 230);
        $o .= '<div class="pb-cl" style="' . $side . ':' . $x . '%;top:' . $y . '%;width:' . $w . 'px;animation-delay:-' . mt_rand(0, 24) . 's"><img class="pb-pad" src="' . $img('pad.webp') . '" alt="" style="transform:rotate(' . mt_rand(0, 359) . 'deg)">';
        $r = mt_rand(0, 99);
        if ($r < 45) $o .= '<div class="pb-on">' . lotus('top', '', false) . '</div>';
        elseif ($r < 70) $o .= '<img class="pb-bud" src="' . $img('bud.webp') . '" alt="" style="left:' . mt_rand(32, 50) . '%">';
        $o .= '</div>';
        if (mt_rand(0, 9) < 6) $o .= '<img class="pb-pad pb-sm" src="' . $img('pad.webp') . '" alt="" style="' . $side . ':' . ($x + mt_rand(8, 14)) . '%;top:calc(' . $y . '% + ' . mt_rand(80, 160) . 'px);width:' . (int)($w * .45) . 'px;transform:rotate(' . mt_rand(0, 359) . 'deg)">';
    }
    $nk = $tall ? 6 : 3;
    for ($i = 0; $i < $nk; $i++) {
        $y = $tall ? (int)(8 + $i * 86 / $nk) : mt_rand(10, 85);
        $o .= '<div class="pb-k' . ($i % 2 ? ' rev' : '') . '" style="top:' . $y . '%;animation-delay:-' . mt_rand(0, 50) . 's;animation-duration:' . mt_rand(40, 62) . 's"><div class="pb-kw"><img src="' . $img('koi.webp') . '" alt="" style="width:' . mt_rand(110, 170) . 'px"></div></div>';
    }
    for ($i = 0; $i < ($tall ? 10 : 5); $i++) {
        $o .= '<img class="pb-pt" src="' . $img('petal' . mt_rand(0, 9) . '.webp') . '" alt="" style="top:' . mt_rand(3, 95) . '%;width:' . mt_rand(34, 56) . 'px;animation-delay:-' . mt_rand(0, 70) . 's;animation-duration:' . mt_rand(55, 90) . 's">';
    }
    for ($i = 0; $i < 16; $i++) {
        $s = mt_rand(6, 18);
        $o .= '<span class="pb-b" style="left:' . mt_rand(2, 98) . '%;width:' . $s . 'px;height:' . $s . 'px;animation-delay:-' . mt_rand(0, 140) / 10 . 's;animation-duration:' . mt_rand(10, 18) . 's"></span>';
    }
    for ($i = 0; $i < 14; $i++) {
        $o .= '<span class="pb-st" style="left:' . mt_rand(2, 98) . '%;top:' . mt_rand(2, 98) . '%;animation-delay:-' . mt_rand(0, 40) / 10 . 's;--s:' . mt_rand(60, 130) / 100 . '"></span>';
    }
    mt_srand();
    return $o . '</div>';
}

/**
 * Buka halaman.
 * $theme: turquoise | dawn | aqua | lagoon | emerald | ocean | jade | golden
 */
function page_start(string $title, string $theme = 'turquoise', array $opt = []): void
{
    $u = user();
    $tall = $opt['tall'] ?? false;
    ?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · RODAKES</title>
<meta name="description" content="RODAKES — Rotasi Optimal Distribusi Alat Kesehatan. Pinjam alat kesehatan dari tetangga dengan aman.">
<link rel="icon" href="<?= base_url('assets/img/favicon.svg') ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>?v=4">
<?php foreach ($opt['css'] ?? [] as $c): ?><link rel="stylesheet" href="<?= base_url('assets/css/' . $c) ?>?v=4">
<?php endforeach; ?>
</head>
<body data-theme="<?= e($theme) ?>" class="<?= e($opt['body'] ?? '') ?>">
<div id="app" class="app">
<?= pond($title . $theme, $tall) ?>
<?php
    $fl = flashes();
    if ($fl) {
        echo '<div class="toasts">';
        foreach ($fl as [$m, $t]) echo '<div class="toast ' . e($t) . '" role="status">' . e($m) . '</div>';
        echo '</div>';
    }
}

function page_end(array $opt = []): void
{
    ?>
<div class="fx-layer" aria-hidden="true"></div>
<button type="button" class="sfx-btn bar" data-sfx aria-pressed="true" aria-label="Nyalakan atau matikan suara klik"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9h4l5-4v14l-5-4H4z"/><path class="sfx-on" d="M16.5 8.5a5 5 0 0 1 0 7M19 6a8.5 8.5 0 0 1 0 12"/><path class="sfx-off" d="M17 9l5 6M22 9l-5 6"/></svg><span>Suara</span></button>
</div>
<script src="<?= base_url('assets/js/app.js') ?>?v=4"></script>
</body>
</html>
<?php
}

/** Halaman pesan sederhana (404, 403, dll.) lalu berhenti. */
function halaman_pesan(int $kode, string $judul, string $isi): never
{
    http_response_code($kode);
    page_start($judul, 'lagoon', ['css' => ['public.css']]);
    public_nav();
    echo '<section class="section" style="max-width:640px;padding-top:60px"><div class="glass card stack" style="padding:32px;text-align:center"><h1 style="font-size:28px;font-weight:800">' . e($judul) . '</h1><p class="muted" style="margin:0">' . e($isi) . '</p><div><a class="btn pink round" href="' . base_url() . '">Ke beranda</a></div></div></section>';
    public_footer();
    page_end();
    exit;
}

/** Kerangka dasbor dengan sidebar kaca bening. $menu = [[href, label, ikon-path, badge?], ...] */
function dash_start(string $title, string $theme, array $menu, string $active, array $opt = []): void
{
    $u = user();
    page_start($title, $theme, ['body' => 'dash']);
    $notif = unread_notif((int)$u['id']);
    ?>
<div class="dash">
  <aside class="bar side">
    <a class="brand" href="<?= base_url() ?>"><span class="logo-mark"><?= LOGO_SVG ?></span><span><b>RODAKES</b><small><?= e($opt['sub'] ?? 'Rotasi alat kesehatan') ?></small></span></a>
    <?php if (!empty($opt['switch'])) echo $opt['switch']; ?>
    <nav class="side-nav" aria-label="Menu">
      <?php foreach ($menu as $m): if ($m === '---') { echo '<hr>'; continue; } [$href, $label, $ico] = $m; $badge = $m[3] ?? 0; ?>
        <a class="nav-i<?= $active === $href ? ' on' : '' ?>" href="<?= base_url($href) ?>"<?= $active === $href ? ' aria-current="page"' : '' ?>>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $ico ?>"/></svg>
          <span><?= e($label) ?></span><?php if ($badge): ?><em class="badge"><?= (int)$badge ?></em><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <?php if (!empty($opt['extra'])) echo $opt['extra']; ?>
    <div class="me">
      <span class="ava"><?= e(inisial($u['nama'])) ?></span>
      <span class="me-t"><b><?= e($u['nama']) ?></b><small><?= e($opt['who'] ?? ucfirst($u['role'])) ?></small></span>
      <a class="icon-btn" href="<?= base_url('notifikasi.php') ?>" aria-label="Notifikasi" title="Notifikasi"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"/></svg><?php if ($notif): ?><i class="dot"></i><?php endif; ?></a>
      <form method="post" action="<?= base_url('logout.php') ?>"><?= csrf_field() ?><button class="icon-btn" aria-label="Keluar" title="Keluar"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/></svg></button></form>
    </div>
  </aside>
  <main class="dash-main">
<?php
}
function dash_end(): void
{
    echo "  </main>\n</div>\n";
    echo '<footer class="mini-foot">Copyright © 2026 RODAKES · mitafbr. All Rights Reserved.</footer>';
    page_end();
}

/** Menu peminjam & mitra (satu akun bisa keduanya). */
function menu_peminjam(array $u): array
{
    $aktif = (int)val("SELECT COUNT(*) FROM pinjaman WHERE peminjam_id=? AND status NOT IN ('selesai','ditolak','dibatalkan')", [$u['id']]);
    $tagih = (int)val("SELECT COUNT(*) FROM pembayaran p JOIN pinjaman j ON j.id=p.pinjaman_id WHERE j.peminjam_id=? AND p.status IN ('belum_bayar','ditolak')", [$u['id']]);
    return [
        ['peminjam/index.php', 'Beranda', 'M12 3C16 7 16 13 12 21C8 13 8 7 12 3Z'],
        ['katalog.php', 'Cari & pinjam', 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4'],
        ['peminjam/pinjaman.php', 'Pinjaman saya', 'M4 6h16M4 12h16M4 18h10', $aktif],
        ['peminjam/bayar.php', 'Pembayaran', 'M3 5h18v14H3zM3 10h18', $tagih],
        ['peminjam/kartu.php', 'Kartu anggota', 'M3 4h18v16H3zM14 10h4M14 14h3M6 16c.7-1.5 1.8-2.2 3-2.2s2.3.7 3 2.2'],
        ['peminjam/bantuan.php', 'Bantuan & sengketa', 'M12 3v18M5 7h14M5 7l-3 7h6zM19 7l-3 7h6z'],
    ];
}
function menu_mitra(array $u): array
{
    $req = (int)val("SELECT COUNT(*) FROM pinjaman WHERE mitra_id=? AND status='diajukan'", [$u['id']]);
    $serah = (int)val("SELECT COUNT(*) FROM pinjaman WHERE mitra_id=? AND status IN ('siap_serah','dipinjam')", [$u['id']]);
    $mb = (int)val("SELECT COUNT(*) FROM alat WHERE mitra_id=? AND status='dibersihkan'", [$u['id']]);
    return [
        ['mitra/index.php', 'Beranda Mitra', 'M12 3C16 7 16 13 12 21C8 13 8 7 12 3Z'],
        ['mitra/alat.php', 'Alat saya', 'M4 7l8-4 8 4v10l-8 4-8-4zM4 7l8 4 8-4M12 11v10'],
        ['mitra/permintaan.php', 'Permintaan', 'M4 4h16v12H8l-4 4z', $req],
        ['mitra/serah.php', 'Serah terima', 'M7 11V7a5 5 0 0 1 10 0v4M5 11h14v10H5zM12 15v2', $serah],
        ['mitra/mekar.php', 'Mekar Bersih', 'M12 21C7 16 7 9 12 3C17 9 17 16 12 21ZM9 13l2 2 4-4', $mb],
        ['mitra/pendapatan.php', 'Pendapatan', 'M3 6h18v13H3zM3 10h18M16 15h2'],
        ['mitra/daftar_alat.php', 'Daftarkan alat', 'M12 5v14M5 12h14'],
    ];
}
function mode_switch(string $mode): string
{
    return '<div class="mode" role="group" aria-label="Mode akun"><a href="' . base_url('peminjam/index.php') . '" class="' . ($mode === 'p' ? 'on p' : '') . '">Peminjam</a><a href="' . base_url('mitra/index.php') . '" class="' . ($mode === 'm' ? 'on m' : '') . '">Mitra</a></div>';
}
function menu_petugas(array $u): array
{
    return [
        ['petugas/laporan.php', 'Laporan', 'M5 20V10M12 20V4M19 20v-7'],
        ['petugas/identitas.php', 'Identitas', 'M4 5h16v14H4zM9 11a2 2 0 1 0 0-.1M14 10h4M14 14h3', (int)val("SELECT COUNT(*) FROM users WHERE role='peminjam' AND status_verif='menunggu'")],
        ['petugas/alat_baru.php', 'Alat baru', 'M4 7l8-4 8 4v10l-8 4-8-4z', (int)val("SELECT COUNT(*) FROM alat WHERE status='verifikasi'")],
        ['petugas/dokter.php', 'Surat dokter', 'M6 3h9l3 3v15H6zM12 9v6M9 12h6', (int)val("SELECT COUNT(*) FROM pinjaman WHERE dokter_status='menunggu'")],
        ['petugas/prioritas.php', 'Status Prioritas', 'M12 21V11M12 11c0-4 3-7 7-7 0 4-3 7-7 7z', (int)val("SELECT COUNT(*) FROM users WHERE prioritas_status='menunggu'")],
        '---',
        ['petugas/pembayaran.php', 'Cocokkan bayar', 'M3 7h18v10H3zM3 11h18', (int)val("SELECT COUNT(*) FROM pembayaran WHERE status='menunggu'")],
        ['petugas/pencairan.php', 'Pencairan & deposit', 'M12 4v16M8 8h6a2 2 0 0 1 0 4H10a2 2 0 0 0 0 4h6', (int)val("SELECT COUNT(*) FROM pinjaman WHERE status='dikembalikan' AND dicairkan=0 AND id NOT IN (SELECT pinjaman_id FROM sengketa WHERE status IN ('bukti','banding'))")],
        ['petugas/sengketa.php', 'Sengketa', 'M12 3v18M5 7h14M5 7l-3 7h6zM19 7l-3 7h6z', (int)val("SELECT COUNT(*) FROM sengketa WHERE status='bukti'")],
        ['petugas/banding.php', 'Banding', 'M4 12h12M12 6l6 6-6 6', (int)val("SELECT COUNT(*) FROM sengketa WHERE status='banding'")],
        '---',
        ['petugas/alat.php', 'Kelola alat', 'M4 7h16v13H4zM9 7V4h6v3M12 11v5M9.5 13.5h5'],
        ['petugas/tarif.php', 'Tarif & rekening', 'M4 12h16M12 4v16'],
        ['petugas/akun.php', 'Pengguna', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c1.5-4 4.5-6 8-6s6.5 2 8 6'],
    ];
}
const ROLE_NAME = ['pengelola' => 'Admin', 'peminjam' => 'Peminjam'];
function staff_start(string $title, string $active): array
{
    $u = require_role(['pengelola']);
    dash_start($title, 'golden', menu_petugas($u), $active, ['sub' => 'Ruang admin', 'who' => ROLE_NAME[$u['role']]]);
    return $u;
}
