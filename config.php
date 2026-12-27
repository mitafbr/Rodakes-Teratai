<?php
/**
 * RODAKES — konfigurasi. Semua rahasia diambil dari environment variable
 * (Vercel: Project Settings → Environment Variables; lokal: docker-compose.yml).
 * Copyright © 2026 RODAKES · mitafbr. All Rights Reserved.
 */
$env = static fn(string $k, $def) => ($v = getenv($k)) !== false && $v !== '' ? $v : $def;

return [
    'db_host' => $env('DB_HOST', '127.0.0.1'),
    'db_port' => (int)$env('DB_PORT', 5432),
    'db_name' => $env('DB_NAME', 'rodakes'),
    'db_user' => $env('DB_USER', 'rodakes'),
    'db_pass' => $env('DB_PASS', ''),
    'db_ssl' => $env('DB_SSL', 'require'),
    'app_name' => 'RODAKES',
    'timezone' => 'Asia/Jakarta',
    // Batas satu permintaan di Vercel 4,5 MB. Foto dikecilkan dulu di browser (public/assets/js/app.js).
    'upload_max' => 4 * 1024 * 1024,
];
