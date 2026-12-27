<?php
/**
 * RODAKES — inti aplikasi: sesi, koneksi PDO, helper, keamanan.
 * Copyright © 2026 RODAKES · mitafbr. All Rights Reserved.
 */
declare(strict_types=1);

$CFG = require __DIR__ . '/../config.php';
date_default_timezone_set($CFG['timezone']);

define('APP_ROOT', realpath(__DIR__ . '/..'));

/** Kesalahan tak terduga: catat di log, tampilkan halaman ramah tanpa rincian teknis. */
set_exception_handler(static function (Throwable $e): void {
    error_log('[RODAKES] ' . $e);
    while (ob_get_level() > 0) ob_end_clean();
    http_response_code(500);
    echo '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Gangguan · RODAKES</title><body style="font-family:sans-serif;max-width:520px;margin:15vh auto;padding:0 20px;color:#12343B"><h2>Maaf, ada gangguan</h2><p>Coba muat ulang halaman sebentar lagi. Datamu tetap aman.</p><p><a href="/">Kembali ke beranda</a></p></body></html>';
});
ob_start();

function https(): bool { return ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || (($_SERVER['HTTPS'] ?? 'off') !== 'off' && !empty($_SERVER['HTTPS'])); }
/** IP pengunjung. Di Vercel header ini ditulis platform, bukan pengunjung. */
function ip(): string { return (string)(getenv('VERCEL') ? ($_SERVER['HTTP_X_REAL_IP'] ?? '') : ($_SERVER['REMOTE_ADDR'] ?? '')); }

function base_url(string $path = ''): string { return '/' . ltrim($path, '/'); }

function db(): PDO
{
    static $pdo = null;
    global $CFG;
    if ($pdo === null) {
        $dsn = "pgsql:host={$CFG['db_host']};port={$CFG['db_port']};dbname={$CFG['db_name']};sslmode={$CFG['db_ssl']};connect_timeout=8";
        $pdo = new PDO($dsn, $CFG['db_user'], $CFG['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // pooler Supabase (mode transaksi) tidak menyimpan prepared statement antar-permintaan
            PDO::ATTR_EMULATE_PREPARES => true,
        ]);
    }
    return $pdo;
}

function q(string $sql, array $p = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st;
}
function one(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function all(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { $r = q($sql, $p)->fetchColumn(); return $r === false ? null : $r; }
/** INSERT lalu kembalikan id baris baru. */
function tambah(string $sql, array $p = []): int { return (int)val($sql . ' RETURNING id', $p); }

require __DIR__ . '/sesi.php';
session_set_save_handler(new SesiDatabase(), true);
session_name('rodakes');
session_set_cookie_params(['lifetime' => SesiDatabase::UMUR, 'path' => '/', 'secure' => https(), 'httponly' => true, 'samesite' => 'Lax']);
ini_set('session.use_strict_mode', '0');   // ID sesi tak dikenal hanya menghasilkan sesi kosong; ID diganti saat masuk
ini_set('session.gc_probability', '0');
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

/** Batasi percobaan: true bila masih boleh. Dicatat di database supaya tidak bisa diakali dengan menghapus cookie. */
function batas(string $kunci, int $maks, int $detik): bool
{
    $k = hash('sha256', $kunci);
    if ((int)val("SELECT COUNT(*) FROM percobaan WHERE kunci=? AND waktu > now() - make_interval(secs => ?)", [$k, $detik]) >= $maks) return false;
    q('INSERT INTO percobaan (kunci) VALUES (?)', [$k]);
    return true;
}
/** Pesan untuk pengguna: kesalahan teknis dicatat di log, bukan ditampilkan. */
function pesan_galat(Throwable $e): string
{
    if ($e::class === RuntimeException::class) return $e->getMessage();
    error_log('[RODAKES] ' . $e);
    return 'Maaf, data belum tersimpan karena gangguan. Coba lagi sebentar.';
}

/* ---------- tampilan ---------- */
function e($s): string { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8'); }
function rp($n): string { return 'Rp' . number_format((int)$n, 0, ',', '.'); }
function tgl($d, bool $jam = false): string
{
    if (!$d) return '–';
    $t = strtotime((string)$d);
    $b = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return date('j', $t) . ' ' . $b[(int)date('n', $t) - 1] . ' ' . date('Y', $t) . ($jam ? ', ' . date('H.i', $t) : '');
}
function inisial(string $nama): string
{
    $p = preg_split('/\s+/', trim($nama));
    return strtoupper(mb_substr($p[0] ?? '', 0, 1) . mb_substr($p[1] ?? '', 0, 1));
}

/* ---------- keamanan ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $t = $_POST['csrf'] ?? '';
        if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
            flash(empty($_POST) ? 'Berkas yang dikirim terlalu besar. Pilih foto yang lebih kecil.' : 'Formulir sudah kedaluwarsa. Silakan coba lagi.', 'err');
            back();
        }
    }
}
function post(string $k, $d = '') { $v = $_POST[$k] ?? $d; return is_string($v) ? trim($v) : $d; }
function get(string $k, $d = '') { $v = $_GET[$k] ?? $d; return is_string($v) ? trim($v) : $d; }

/* ---------- pesan sekali tampil ---------- */
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$msg, $type]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function redirect(string $path): never { session_write_close(); header('Location: ' . (str_starts_with($path, 'http') || str_starts_with($path, '/') ? $path : base_url($path))); exit; }
function back(): never { $r = parse_url($_SERVER['HTTP_REFERER'] ?? '/'); $r = '/' . ltrim($r['path'] ?? '', '/') . (isset($r['query']) ? '?' . $r['query'] : ''); session_write_close(); header('Location: ' . $r); exit; }

/* ---------- unggah berkas (gambar/PDF tervalidasi) ---------- */
function upload(string $field, string $folder, array $allow = ['jpg', 'jpeg', 'png', 'webp', 'pdf'], bool $required = true): ?string
{
    global $CFG;
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        if ($required) throw new RuntimeException('Berkas belum dipilih.');
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException(in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'Ukuran berkas terlalu besar (maksimal 4 MB).' : 'Unggahan gagal, coba lagi.');
    if ($f['size'] > $CFG['upload_max']) throw new RuntimeException('Ukuran berkas maksimal ' . round($CFG['upload_max'] / 1048576) . ' MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
    $ext = $map[$mime] ?? null;
    if (!$ext || !in_array($ext, $allow, true) && !($ext === 'jpg' && in_array('jpeg', $allow, true))) throw new RuntimeException('Format berkas tidak diizinkan.');
    $jalur = "uploads/$folder/" . date('Ymd') . '_' . bin2hex(random_bytes(16)) . '.' . $ext;
    q("INSERT INTO berkas (jalur, mime, isi, pemilik_id) VALUES (?, ?, decode(?, 'base64'), ?)", [$jalur, $mime, base64_encode((string)file_get_contents($f['tmp_name'])), user()['id'] ?? null]);
    return $jalur;
}
/** Hapus berkas unggahan lama. */
function buang_berkas(?string $p): void { if ($p) q('DELETE FROM berkas WHERE jalur=?', [$p]); }

/* ---------- pengaturan & notifikasi ---------- */
function setting(string $k, $def = null)
{
    static $c = null;
    if ($c === null) { $c = []; foreach (all('SELECT k, v FROM pengaturan') as $r) $c[$r['k']] = $r['v']; }
    return $c[$k] ?? $def;
}
function notify(int $uid, string $judul, string $isi): void { q('INSERT INTO notifikasi (user_id, judul, isi) VALUES (?,?,?)', [$uid, mb_substr($judul, 0, 120), mb_substr($isi, 0, 255)]); }

/* ---------- kode ---------- */
function kode_pinjaman(): string
{
    $y = date('Y');
    $n = (int)val("SELECT MAX(CAST(SUBSTRING(kode, 9) AS INTEGER)) FROM pinjaman WHERE kode LIKE ?", ["PJ-$y-%"]);
    return sprintf('PJ-%s-%04d', $y, max($n + 1, 1));
}
function kode_sengketa(): string
{
    $y = date('Y');
    $n = (int)val("SELECT MAX(CAST(SUBSTRING(kode, 9) AS INTEGER)) FROM sengketa WHERE kode LIKE ?", ["SG-$y-%"]);
    return sprintf('SG-%s-%03d', $y, max($n + 1, 1));
}
function kode_alat(string $risiko): string
{
    $n = (int)val('SELECT MAX(CAST(SUBSTRING(kode, 4, 3) AS INTEGER)) FROM alat');
    return sprintf('AK-%03d-%s', $n + 1, $risiko === 'tinggi' ? 'B' : 'A');
}
function kode6(): string { return str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT); }

/* ---------- pengguna ---------- */
function user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = !empty($_SESSION['uid']) ? one('SELECT * FROM users WHERE id = ? AND aktif = 1', [$_SESSION['uid']]) : null;
        if ($u && !hash_equals(versi_sandi($u['password']), (string)($_SESSION['pwv'] ?? ''))) $u = null;   // sandi sudah diganti: sesi lama gugur
    }
    return $u;
}
function versi_sandi(string $hash): string { return substr(hash('sha256', $hash), 0, 24); }
/** Kabari admin. */
function notify_admin(string $judul, string $isi): void { foreach (all("SELECT id FROM users WHERE role='pengelola' AND aktif=1") as $a) notify((int)$a['id'], $judul, $isi); }
function require_role(array $roles): array
{
    $u = user();
    if (!$u) { flash('Silakan masuk dulu.', 'err'); redirect(in_array('peminjam', $roles, true) ? 'login.php' : 'login.php?pintu=petugas'); }
    if (!in_array($u['role'], $roles, true)) { halaman_pesan(403, 'Bukan untuk akun ini', 'Halaman ini hanya untuk ' . (in_array('peminjam', $roles, true) ? 'akun peminjam dan Mitra.' : 'admin.')); }
    return $u;
}
function unread_notif(int $uid): int { return (int)val('SELECT COUNT(*) FROM notifikasi WHERE user_id = ? AND dibaca = 0', [$uid]); }

/* ---------- aturan bisnis ---------- */
const STATUS_LABEL = [
    'diajukan' => ['Menunggu Mitra', 'warn'], 'cek_dokter' => ['Cek surat dokter', 'warn'], 'menunggu_bayar' => ['Menunggu bayar', 'warn'],
    'verifikasi_bayar' => ['Bayar dicek', 'info'], 'siap_serah' => ['Siap diserahkan', 'info'], 'dipinjam' => ['Dipakai', 'pink'],
    'dikembalikan' => ['Dikembalikan', 'info'], 'selesai' => ['Selesai', 'ok'], 'ditolak' => ['Ditolak', 'err'], 'dibatalkan' => ['Dibatalkan', 'err'], 'sengketa' => ['Sengketa', 'err'],
];
const ALAT_STATUS = ['verifikasi' => ['Menunggu verifikasi', 'gold'], 'tersedia' => ['Tersedia', 'ok'], 'dipinjam' => ['Dipinjam', 'info'], 'dibersihkan' => ['Menunggu dibersihkan', 'mud'], 'nonaktif' => ['Disembunyikan', 'mute'], 'ditolak' => ['Ditolak', 'err']];
/** Tulis satu baris CSV; sel yang diawali = + - @ dinetralkan supaya tidak dijalankan Excel sebagai rumus. */
function baris_csv($o, array $r): void { fputcsv($o, array_map(fn($x) => is_string($x) && preg_match('/^[=+\-@\t\r]/', $x) ? "'" . $x : $x, $r), ',', '"', ''); }
function bulan_label(string $ym): string
{
    $n = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $n[(int)substr($ym, 5, 2) - 1] . ' ' . substr($ym, 0, 4);
}
function pill(string $label, string $tone): string { return '<span class="pill ' . e($tone) . '">' . e($label) . '</span>'; }
function status_pill(string $s): string { [$l, $t] = STATUS_LABEL[$s] ?? [$s, 'mute']; return pill($l, $t); }
function alat_pill(string $s): string { [$l, $t] = ALAT_STATUS[$s] ?? [$s, 'mute']; return pill($l, $t); }

/** Bagian uang dari tarif sewa sesuai pengaturan Admin (BR-03). */
function bagi(int $sewa): array
{
    return [
        'mitra' => (int)round($sewa * (int)setting('bagi_mitra', 60) / 100),
        'rodakes' => (int)round($sewa * (int)setting('bagi_rodakes', 25) / 100),
        'sosial' => (int)round($sewa * (int)setting('bagi_sosial', 10) / 100),
        'lindung' => (int)round($sewa * (int)setting('bagi_lindung', 5) / 100),
    ];
}
/** Persentase deposit menurut level (BR-05). */
function deposit_pct(string $level): int { return ['Tunas' => 100, 'Kuncup' => 80, 'Mekar' => 60][$level] ?? 100; }

const ICON = [
    'Mobilitas' => 'M7 4h3l2 8h6M10 9h6M9 21a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM18 21a2 2 0 1 0 0-4',
    'Pernapasan' => 'M4 10h12v9H4zM16 13h3a2 2 0 0 0 0-4h-1M8 10V6h4v4',
    'Alat ukur' => 'M12 21a8 8 0 1 0 0-16 8 8 0 0 0 0 16zM12 13l3-3M12 3v2',
    'Perawatan' => 'M12 3v18M3 12h18',
];
function icon_alat(array $a): string
{
    $n = strtolower($a['nama']);
    $p = ICON[$a['kategori']] ?? ICON['Mobilitas'];
    if (str_contains($n, 'walker')) $p = 'M6 21V8a3 3 0 0 1 3-3h6a3 3 0 0 1 3 3v13M6 13h12';
    elseif (str_contains($n, 'kruk')) $p = 'M8 3h4M10 3v18M7 21h6M10 12h3';
    elseif (str_contains($n, 'tongkat')) $p = 'M12 3a3 3 0 0 1 3 3v15M9 21h6';
    elseif (str_contains($n, 'oksigen')) $p = 'M9 7h6v14H9zM10 3h4v4h-4zM12 11v6';
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $p . '"/></svg>';
}
require __DIR__ . '/layout.php';
require __DIR__ . '/public_nav.php';
require __DIR__ . '/flow.php';

csrf_check();
