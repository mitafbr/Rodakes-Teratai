<?php
/** RODAKES — buat tautan aktivasi admin sekali pakai (lokal):  docker compose exec web php bin/aktivasi.php */
if (PHP_SAPI !== 'cli') exit(1);
$c = require __DIR__ . '/../config.php';
$pdo = new PDO("pgsql:host={$c['db_host']};port={$c['db_port']};dbname={$c['db_name']};sslmode={$c['db_ssl']}", $c['db_user'], $c['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$token = bin2hex(random_bytes(24));
$pdo->prepare("INSERT INTO rodakes.pengaturan (k, v) VALUES ('aktivasi_admin', ?) ON CONFLICT (k) DO UPDATE SET v = EXCLUDED.v")->execute([hash('sha256', $token)]);
echo "Buka di browser untuk membuat sandi admin: /aktivasi?token=$token\n";
