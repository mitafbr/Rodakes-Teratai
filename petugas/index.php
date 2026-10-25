<?php
/** RODAKES — Pintu ruang petugas: arahkan sesuai peran. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role(['verifikator', 'keuangan', 'pengelola']);
redirect(['verifikator' => 'petugas/identitas.php', 'keuangan' => 'petugas/pembayaran.php', 'pengelola' => 'petugas/laporan.php'][$u['role']]);
