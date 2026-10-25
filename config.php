<?php
/**
 * RODAKES — konfigurasi
 * Copyright © 2026 RODAKES · mitafbr. All Rights Reserved.
 *
 * Nilai diambil dari environment variable (diisi otomatis oleh docker-compose.yml).
 * Kalau dijalankan tanpa Docker (mis. XAMPP), dipakai nilai cadangan di kanan.
 */
$env = static fn(string $k, $def) => ($v = getenv($k)) !== false && $v !== '' ? $v : $def;

return [
    'db_host' => $env('DB_HOST', '127.0.0.1'),
    'db_port' => (int)$env('DB_PORT', 3306),
    'db_name' => $env('DB_NAME', 'rodakes'),
    'db_user' => $env('DB_USER', 'root'),
    'db_pass' => $env('DB_PASS', ''),
    'app_name' => 'RODAKES',
    'timezone' => $env('TZ', 'Asia/Jakarta'),
    'upload_max' => 8 * 1024 * 1024, // 8 MB per file
];
