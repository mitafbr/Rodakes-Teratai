<?php
/**
 * RODAKES — alur bisnis pinjaman (dipakai halaman peminjam, mitra, petugas).
 * Copyright © 2026 RODAKES · mitafbr. All Rights Reserved.
 */

const CHECKLIST = [
    'Mobilitas' => [['Lap debu dan kotoran', 'kain basah + sabun di rangka dan roda'], ['Bersihkan dudukan & sandaran', 'sikat lembut, biarkan kering'], ['Disinfeksi pegangan', 'alkohol 70% di pegangan dan rem'], ['Cek fungsi', 'rem, lipatan, ban tidak kempis'], ['Ganti komponen sekali pakai', 'tidak ada untuk alat mobilitas (centang saja)'], ['Simpan di tempat kering', 'bungkus plastik bersih']],
    'Pernapasan' => [['Lap mesin/tabung dengan alkohol 70%', 'bagian luar dan tombol'], ['Buang masker, selang, kanula lama', 'komponen sekali pakai tidak boleh dipakai ulang'], ['Siapkan kit baru tersegel', 'atau catat bahwa peminjam membeli sendiri'], ['Cek fungsi', 'nyalakan 1 menit / cek regulator'], ['Bersihkan filter udara', 'ganti bila kusam'], ['Simpan di tempat kering', 'tutup dengan plastik bersih']],
    'Alat ukur' => [['Lap seluruh permukaan', 'alkohol 70%'], ['Cek baterai', 'ganti bila lemah'], ['Kalibrasi singkat', 'bandingkan hasil dengan alat lain'], ['Bersihkan manset/sensor', 'sesuai petunjuk pabrik'], ['Ganti komponen sekali pakai', 'bila ada'], ['Simpan di kotak', 'kering dan bersih']],
    'Perawatan' => [['Lap seluruh permukaan', 'sabun lalu alkohol 70%'], ['Disinfeksi bagian kontak kulit', 'alkohol 70%'], ['Cek fungsi', 'mekanisme berjalan normal'], ['Ganti komponen sekali pakai', 'bila ada'], ['Keringkan', 'jemur di tempat teduh'], ['Simpan di tempat kering', 'bungkus plastik bersih']],
];

/** Tahap tampilan untuk garis kuncup→mekar. */
function stages(array $p): array
{
    $order = ['diajukan' => 0, 'cek_dokter' => 1, 'menunggu_bayar' => 1, 'verifikasi_bayar' => 2, 'siap_serah' => 3, 'dipinjam' => 4, 'dikembalikan' => 5, 'selesai' => 6, 'sengketa' => 5];
    $now = $order[$p['status']] ?? 0;
    $names = ['Diajukan', 'Mitra terima', 'Dibayar', 'Diserahkan', 'Dipakai', 'Dikembalikan'];
    $out = [];
    foreach ($names as $i => $n) $out[] = ['name' => $n, 'state' => $i < $now ? 'done' : ($i === $now ? 'now' : 'todo')];
    return $out;
}
function stage_html(array $p): string
{
    $bud = 'M12 20C7 15 7 9 12 4C17 9 17 15 12 20Z';
    $open = 'M12 20C6 17 3 12 3 7C8 8 11 12 12 20ZM12 20C18 17 21 12 21 7C16 8 13 12 12 20ZM12 19C9 14 9 8 12 3C15 8 15 14 12 19Z';
    $h = '<div class="stages" role="list" aria-label="Tahap pinjaman">';
    foreach (stages($p) as $s) {
        $fill = $s['state'] === 'done' ? '#2F8F6B' : ($s['state'] === 'now' ? '#E8779F' : '#BFD3D1');
        $h .= '<div class="stg ' . $s['state'] . '" role="listitem"><i><svg viewBox="0 0 24 24" aria-hidden="true"><path d="' . ($s['state'] === 'todo' ? $bud : $open) . '" fill="' . $fill . '"/></svg></i>' . e($s['name']) . '</div>';
    }
    return $h . '</div>';
}

/** Hitung biaya pinjaman (BR-01..BR-05). */
function hitung_biaya(array $alat, array $u, int $hari, string $cara, int $zona, bool $jemput, bool $kitMitra): array
{
    $sewa = $alat['tarif'] * $hari;
    $sub = $u['prioritas'] === 'A' ? $sewa : ($u['prioritas'] === 'B' ? (int)round($sewa / 2) : 0);
    $dep = (int)round($alat['deposit'] * deposit_pct($u['level']) / 100);
    $ong = $cara === 'antar' ? (int)setting('ongkir_z' . max(1, min(3, $zona)), 5000) * ($jemput ? 2 : 1) : 0;
    $kit = $kitMitra && $alat['kit_opsi'] === 'disediakan' ? (int)$alat['harga_kit'] : 0;
    $lay = (int)setting('biaya_layanan', 2000);
    $unik = random_int(101, 999);
    return ['sewa' => $sewa, 'subsidi' => $sub, 'deposit' => $dep, 'ongkir' => $ong, 'kit' => $kit, 'layanan' => $lay, 'unik' => $unik,
            'total' => $sewa - $sub + $dep + $ong + $kit + $lay + $unik];
}

/** Alat sudah dijanjikan ke satu peminjam (diterima Mitra dan belum selesai)? */
function alat_terpakai(int $alatId): bool
{
    return (bool)val("SELECT 1 FROM pinjaman WHERE alat_id=? AND status IN ('cek_dokter','menunggu_bayar','verifikasi_bayar','siap_serah','dipinjam') LIMIT 1", [$alatId]);
}

/** Batalkan pinjaman yang belum dibayar. true bila berhasil. */
function batalkan_pinjaman(array $p): bool
{
    db()->beginTransaction();
    $ok = q("UPDATE pinjaman SET status='dibatalkan' WHERE id=? AND status IN ('diajukan','cek_dokter','menunggu_bayar')", [$p['id']])->rowCount() === 1;
    if ($ok) q("DELETE FROM pembayaran WHERE pinjaman_id=? AND status IN ('belum_bayar','ditolak')", [$p['id']]);
    if ($ok) q("UPDATE pinjaman SET dokter_status='tidak_perlu' WHERE id=? AND dokter_status='menunggu'", [$p['id']]);
    db()->commit();
    return $ok;
}

/** Alasan seorang peminjam belum boleh meminjam alat ini (null = boleh). */
function boleh_pinjam(array $u, array $a): ?string
{
    if ($u['status_verif'] !== 'disetujui') return 'Akunmu masih diverifikasi. Tunggu admin mencocokkan KTP dan selfie.';
    if ($u['dibekukan_sampai'] && $u['dibekukan_sampai'] >= date('Y-m-d')) return 'Akun dibekukan sampai ' . tgl($u['dibekukan_sampai']) . ' karena 3 strike.';
    if ($a['mitra_id'] == $u['id']) return 'Ini alatmu sendiri.';
    if ($a['status'] !== 'tersedia') return 'Alat sedang tidak tersedia.';
    if (alat_terpakai((int)$a['id'])) return 'Alat ini sedang diproses untuk peminjam lain. Coba lagi nanti atau pilih alat lain.';
    if ($u['level'] === 'Tunas' && $a['risiko'] === 'tinggi') return 'Level Tunas hanya boleh meminjam alat risiko rendah (BR-10).';
    $aktif = (int)val("SELECT COUNT(*) FROM pinjaman WHERE peminjam_id=? AND status NOT IN ('selesai','ditolak','dibatalkan')", [$u['id']]);
    if ($aktif >= 2) return 'Maksimal 2 pinjaman aktif sekaligus (BR-10).';
    if (val("SELECT 1 FROM pinjaman WHERE peminjam_id=? AND denda>0 AND dicairkan=0", [$u['id']])) return 'Selesaikan denda pinjaman sebelumnya dulu.';
    return null;
}

/** Setelah Mitra menerima / surat dokter disetujui: tentukan status berikutnya. */
function lanjut_setelah_terima(array $p): void
{
    $a = one('SELECT risiko FROM alat WHERE id=?', [$p['alat_id']]);
    $butuhDokter = $a['risiko'] === 'tinggi' && $p['dokter_status'] !== 'sah';
    $status = $butuhDokter ? 'cek_dokter' : 'menunggu_bayar';
    q('UPDATE pinjaman SET status=? WHERE id=?', [$status, $p['id']]);
    if ($status === 'menunggu_bayar') {
        if (!val("SELECT 1 FROM pembayaran WHERE pinjaman_id=? AND jenis='awal'", [$p['id']]))
            q("INSERT INTO pembayaran (pinjaman_id, jenis, nominal, status) VALUES (?, 'awal', ?, 'belum_bayar')", [$p['id'], $p['total']]);
        notify((int)$p['peminjam_id'], 'Silakan bayar', 'Pinjaman ' . $p['kode'] . ' diterima. Bayar ' . rp($p['total']) . ' ke rekening bersama.');
    }
}

/** Naik level setelah transaksi lancar (Tunas → Kuncup di 3, Kuncup → Mekar di 5). */
function naik_level(int $uid): void
{
    $u = one('SELECT transaksi_lancar, level FROM users WHERE id=?', [$uid]);
    $n = (int)$u['transaksi_lancar'];
    $lv = $n >= 5 ? 'Mekar' : ($n >= 3 ? 'Kuncup' : 'Tunas');
    if ($lv !== $u['level'] && array_search($lv, ['Tunas', 'Kuncup', 'Mekar']) > array_search($u['level'], ['Tunas', 'Kuncup', 'Mekar'])) {
        q('UPDATE users SET level=? WHERE id=?', [$lv, $uid]);
        notify($uid, 'Naik level!', 'Selamat, levelmu sekarang ' . $lv . '. Deposit berikutnya lebih kecil.');
    }
}

/** Tambah strike; 3 strike = beku 30 hari. */
function beri_strike(int $uid, string $alasan): void
{
    q('UPDATE users SET strike = strike + 1 WHERE id=?', [$uid]);
    $s = (int)val('SELECT strike FROM users WHERE id=?', [$uid]);
    notify($uid, 'Strike ' . $s . '/3', $alasan);
    if ($s >= 3) q('UPDATE users SET dibekukan_sampai = CURRENT_DATE + 30, strike=0 WHERE id=?', [$uid]);
}

/** Rincian pencairan untuk pinjaman yang sudah kembali. */
function rincian_cair(array $p): array
{
    $bg = bagi((int)$p['sewa']);
    $pot = (int)val("SELECT COALESCE(SUM(potongan),0) FROM sengketa WHERE pinjaman_id=? AND status IN ('diputuskan','final')", [$p['id']]);
    $mitra = $bg['mitra'] + (int)$p['ongkir'] + (int)$p['kit'] + (int)$p['denda'] + $pot;
    $depBack = max(0, (int)$p['deposit'] - (int)$p['denda'] - $pot);
    return ['bagi' => $bg, 'mitra' => $mitra, 'deposit' => $depBack, 'potongan' => $pot];
}
