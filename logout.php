<?php
/** RODAKES — Keluar. Copyright © 2026 RODAKES · mitafbr. */
require __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION = [];
    session_regenerate_id(true);
    flash('Kamu sudah keluar. Sampai jumpa!');
}
redirect('login.php');
