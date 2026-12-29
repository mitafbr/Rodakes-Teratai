<?php
/** RODAKES — perawatan harian (dipanggil Vercel Cron): buang sesi & catatan percobaan lama. Aman dipanggil siapa pun. */
require __DIR__ . '/includes/bootstrap.php';
q('DELETE FROM sesi WHERE kedaluwarsa < now()');
q("DELETE FROM percobaan WHERE waktu < now() - INTERVAL '2 days'");
header('Content-Type: text/plain; charset=utf-8');
echo 'ok';
