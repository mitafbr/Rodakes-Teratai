<?php
/**
 * RODAKES — inti aplikasi: sesi, koneksi PDO, helper, keamanan.
 * Copyright © 2026 RODAKES · mitafbr. All Rights Reserved.
 */
declare(strict_types=1);

$CFG = require __DIR__ . '/../config.php';
date_default_timezone_set($CFG['timezone']);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

define('APP_ROOT', realpath(__DIR__ . '/..'));

/** URL dasar aplikasi, otomatis ("/" di Docker, "/rodakes/" di XAMPP). */
function base_url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
        $rel = str_replace('\\', '/', substr(APP_ROOT, strlen($doc)));
        $base = '/' . trim($rel, '/');
        $base = $base === '/' ? '/' : $base . '/';
    }
    return $base . ltrim($path, '/');
}

function db(): PDO
{
    static $pdo = null;
    global $CFG;
    if ($pdo === null) {
        $dsn = "mysql:host={$CFG['db_host']};port={$CFG['db_port']};dbname={$CFG['db_name']};charset=utf8mb4";
        try {
            $pdo = new PDO($dsn, $CFG['db_user'], $CFG['db_pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec("SET time_zone = '+07:00'");
        } catch (PDOException $e) {
            http_response_code(500);
            echo '<h2 style="font-family:sans-serif">Database belum siap</h2><p style="font-family:sans-serif">Docker: tunggu ±30 detik saat pertama kali jalan (database sedang dibuat), lalu refresh. Masih gagal? Jalankan <b>docker compose down -v</b> lalu <b>docker compose up -d</b>.<br>XAMPP: impor <b>database/rodakes.sql</b> lewat phpMyAdmin, lalu cek <b>config.php</b>.<br><small>' . htmlspecialchars($e->getMessage()) . '</small></p>';
            exit;
        }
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
            http_response_code(419);
            exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        }
    }
}
csrf_check();

function post(string $k, $d = '') { $v = $_POST[$k] ?? $d; return is_string($v) ? trim($v) : $v; }
function get(string $k, $d = '') { $v = $_GET[$k] ?? $d; return is_string($v) ? trim($v) : $v; }

/* ---------- pesan sekali tampil ---------- */
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$msg, $type]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function redirect(string $path): never { header('Location: ' . (str_starts_with($path, 'http') || str_starts_with($path, '/') ? $path : base_url($path))); exit; }
function back(): never { $r = $_SERVER['HTTP_REFERER'] ?? base_url(); header('Location: ' . $r); exit; }

/* ---------- unggah berkas (gambar/PDF tervalidasi) ---------- */
function upload(string $field, string $folder, array $allow = ['jpg', 'jpeg', 'png', 'webp', 'pdf'], bool $required = true): ?string
{
    global $CFG;
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        if ($required) throw new RuntimeException('Berkas belum dipilih.');
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Unggahan gagal (kode ' . $f['error'] . ').');
    if ($f['size'] > $CFG['upload_max']) throw new RuntimeException('Ukuran berkas maksimal ' . round($CFG['upload_max'] / 1048576) . ' MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf', 'video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];
    $ext = $map[$mime] ?? null;
    if (!$ext || !in_array($ext, $allow, true) && !($ext === 'jpg' && in_array('jpeg', $allow, true))) throw new RuntimeException('Format berkas tidak diizinkan.');
    $dir = APP_ROOT . '/uploads/' . $folder;
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) throw new RuntimeException('Berkas tidak bisa disimpan.');
    return "uploads/$folder/$name";
}

/* ---------- pengaturan & notifikasi ---------- */
function setting(string $k, $def = null)
{
    static $c = null;
    if ($c === null) { $c = []; foreach (all('SELECT k, v FROM pengaturan') as $r) $c[$r['k']] = $r['v']; }
    return $c[$k] ?? $def;
}
function notify(int $uid, string $judul, string $isi): void { q('INSERT INTO notifikasi (user_id, judul, isi) VALUES (?,?,?)', [$uid, $judul, $isi]); }

/* ---------- kode ---------- */
function kode_pinjaman(): string
{
    $y = date('Y');
    $n = (int)val("SELECT MAX(CAST(SUBSTRING(kode, 9) AS UNSIGNED)) FROM pinjaman WHERE kode LIKE ?", ["PJ-$y-%"]);
    return sprintf('PJ-%s-%04d', $y, max($n + 1, 1));
}
function kode_sengketa(): string
{
    $y = date('Y');
    $n = (int)val("SELECT MAX(CAST(SUBSTRING(kode, 9) AS UNSIGNED)) FROM sengketa WHERE kode LIKE ?", ["SG-$y-%"]);
    return sprintf('SG-%s-%03d', $y, max($n + 1, 1));
}
function kode_alat(string $risiko): string
{
    $n = (int)val('SELECT MAX(CAST(SUBSTRING(kode, 4, 3) AS UNSIGNED)) FROM alat');
    return sprintf('AK-%03d-%s', $n + 1, $risiko === 'tinggi' ? 'B' : 'A');
}
function kode6(): string { return str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT); }

/* ---------- pengguna ---------- */
function user(): ?array
{
    static $u = false;
    if ($u === false) { $u = !empty($_SESSION['uid']) ? one('SELECT * FROM users WHERE id = ? AND aktif = 1', [$_SESSION['uid']]) : null; }
    return $u;
}
function require_role(array $roles): array
{
    $u = user();
    if (!$u) { flash('Silakan masuk dulu.', 'err'); redirect(in_array('peminjam', $roles, true) ? 'login.php' : 'login.php?pintu=petugas'); }
    if (!in_array($u['role'], $roles, true)) { http_response_code(403); exit('Halaman ini bukan untuk peranmu.'); }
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
function bulan_label(string $ym): string
{
    $n = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $n[(int)substr($ym, 5, 2) - 1] . ' ' . substr($ym, 0, 4);
}
function pill(string $label, string $tone): string { return '<span class="pill ' . e($tone) . '">' . e($label) . '</span>'; }
function status_pill(string $s): string { [$l, $t] = STATUS_LABEL[$s] ?? [$s, 'mute']; return pill($l, $t); }
function alat_pill(string $s): string { [$l, $t] = ALAT_STATUS[$s] ?? [$s, 'mute']; return pill($l, $t); }

/** Bagian uang dari tarif sewa sesuai pengaturan Pengelola (BR-03). */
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
