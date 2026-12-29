<?php
/**
 * RODAKES — masuk dengan Google (OpenID Connect, authorization code + PKCE).
 * Copyright © 2026 RODAKES · mitafbr. All Rights Reserved.
 */
function google_siap(): bool { global $CFG; return $CFG['google_id'] !== '' && $CFG['google_secret'] !== '' && $CFG['admin_email'] !== ''; }
function google_kembali(): string { return (https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/google'; }
function b64url(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }

/** Mulai: simpan state, nonce, dan PKCE di sesi, lalu kembalikan alamat halaman masuk Google. */
function google_mulai(): string
{
    global $CFG;
    $g = ['state' => b64url(random_bytes(24)), 'nonce' => b64url(random_bytes(24)), 'pkce' => b64url(random_bytes(48)), 'waktu' => time()];
    $_SESSION['google_mulai'] = $g;
    return $CFG['google_auth_url'] . '?' . http_build_query([
        'client_id' => $CFG['google_id'], 'redirect_uri' => google_kembali(), 'response_type' => 'code', 'scope' => 'openid email profile',
        'state' => $g['state'], 'nonce' => $g['nonce'], 'code_challenge' => b64url(hash('sha256', $g['pkce'], true)), 'code_challenge_method' => 'S256',
        'prompt' => 'select_account',
    ]);
}

/** Selesai: tukar kode dengan identitas. Hasil: ['sub', 'email', 'nama']. */
function google_selesai(string $state, string $kode): array
{
    global $CFG;
    $g = $_SESSION['google_mulai'] ?? null; unset($_SESSION['google_mulai']);
    if (!$g || $kode === '' || !hash_equals($g['state'], $state) || time() - $g['waktu'] > 900) throw new RuntimeException('Proses masuk sudah kedaluwarsa. Coba lagi.');
    $c = curl_init($CFG['google_token_url']);
    curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_TIMEOUT => 12, CURLOPT_POSTFIELDS => http_build_query([
        'grant_type' => 'authorization_code', 'code' => $kode, 'client_id' => $CFG['google_id'], 'client_secret' => $CFG['google_secret'],
        'redirect_uri' => google_kembali(), 'code_verifier' => $g['pkce'],
    ])]);
    $isi = curl_exec($c); $http = curl_getinfo($c, CURLINFO_RESPONSE_CODE); $err = curl_error($c);
    $j = is_string($isi) ? json_decode($isi, true) : null;
    if ($http !== 200 || !is_string($j['id_token'] ?? null)) {
        error_log('[RODAKES] Google token gagal: HTTP ' . $http . ' ' . $err . ' ' . (is_string($j['error'] ?? null) ? $j['error'] : ''));
        throw new RuntimeException('Google belum bisa dihubungi. Coba lagi sebentar.');
    }
    // id_token diterima langsung dari Google lewat HTTPS, jadi cukup isinya yang diperiksa.
    $k = json_decode((string)base64_decode(strtr(explode('.', $j['id_token'])[1] ?? '', '-_', '+/')), true);
    $sah = is_array($k) && in_array($k['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true) && ($k['aud'] ?? '') === $CFG['google_id']
        && (int)($k['exp'] ?? 0) > time() && hash_equals($g['nonce'], (string)($k['nonce'] ?? '')) && ($k['sub'] ?? '') !== '';
    if (!$sah) { error_log('[RODAKES] id_token Google tidak sah'); throw new RuntimeException('Identitas dari Google tidak bisa dipastikan. Coba lagi.'); }
    if (($k['email_verified'] ?? false) !== true || !filter_var($k['email'] ?? '', FILTER_VALIDATE_EMAIL) || strlen($k['email']) > 120) throw new RuntimeException('Email akun Google ini belum terverifikasi.');
    return ['sub' => (string)$k['sub'], 'email' => strtolower($k['email']), 'nama' => mb_substr(trim((string)($k['name'] ?? '')), 0, 100)];
}

/** Masukkan pengguna ke sesi baru. */
function masukkan(int $id): void
{
    session_regenerate_id(true);
    unset($_SESSION['google_baru'], $_SESSION['isian']);
    $_SESSION['uid'] = $id;
}
function tombol_google(string $kelas = 'ghost'): string
{
    return '<form method="post" action="' . base_url('google') . '">' . csrf_field() . '<button class="btn ' . e($kelas) . ' block" style="min-height:54px;font-size:16px;gap:12px">'
        . '<span style="display:inline-flex;background:#fff;border-radius:50%;padding:5px"><svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg></span>Masuk dengan Google</button></form>';
}
