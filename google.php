<?php
/** RODAKES — pintu masuk Google: POST memulai, GET menerima balasan Google. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/includes/bootstrap.php';
if (!google_siap()) { flash('Masuk dengan Google sedang disiapkan. Coba lagi nanti.', 'err'); redirect('login.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!batas('google:' . ip(), 60, 600)) { flash('Terlalu banyak percobaan. Tunggu 10 menit.', 'err'); redirect('login.php'); }
    redirect(google_mulai());
}
if (get('error') !== '') { unset($_SESSION['google_mulai']); flash('Masuk dengan Google dibatalkan.', 'err'); redirect('login.php'); }
try {
    $g = google_selesai(get('state'), get('code'));
    if (hash_equals($CFG['admin_email'], $g['email'])) {
        $a = one("SELECT id, google_sub FROM users WHERE role='pengelola'");
        $milik = one('SELECT id, role FROM users WHERE google_sub=? OR email=?', [$g['sub'], $g['email']]);
        if ($milik && $milik['role'] !== 'pengelola') throw new RuntimeException('Akun Google ini sudah terdaftar sebagai peminjam, jadi tidak bisa menjadi admin.');
        if ($a) { $id = (int)$a['id']; q('UPDATE users SET google_sub=?, email=?, aktif=1 WHERE id=?', [$g['sub'], $g['email'], $id]); }
        else $id = tambah("INSERT INTO users (nama, email, google_sub, role, status_verif) VALUES (?,?,?,'pengelola','disetujui')", [$g['nama'] ?: 'Admin', $g['email'], $g['sub']]);
        masukkan($id);
        flash('Selamat datang, Admin.');
        redirect('petugas/laporan.php');
    }
    $u = one("SELECT * FROM users WHERE google_sub=? AND role='peminjam'", [$g['sub']]);
    if ($u) {
        if (!$u['aktif']) throw new RuntimeException('Akun ini dinonaktifkan. Hubungi admin.');
        if ($u['email'] !== $g['email'] && !val('SELECT 1 FROM users WHERE email=?', [$g['email']])) q('UPDATE users SET email=? WHERE id=?', [$g['email'], $u['id']]);
        masukkan((int)$u['id']);
        flash('Selamat datang, ' . $u['nama'] . '.');
        redirect('peminjam/index.php');
    }
    session_regenerate_id(true);
    $_SESSION['google_baru'] = $g;   // akun baru: lengkapi data diri dulu
    redirect('daftar.php');
} catch (Throwable $e) {
    flash(pesan_galat($e), 'err');
    redirect('login.php');
}
