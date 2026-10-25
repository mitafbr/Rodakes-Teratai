<?php
/** RODAKES — helper bersama ruang petugas. Copyright © 2026 RODAKES · mitafbr. */
if (!defined('APP_ROOT')) exit;

/** Pratinjau berkas unggahan (gambar tampil, PDF jadi tautan). */
function berkas(?string $path, string $label): string
{
    if (!$path) return '<div class="glass" style="border-radius:16px;padding:18px;text-align:center"><small class="muted">' . e($label) . ': belum ada</small></div>';
    $url = e(base_url($path));
    if (preg_match('/\.pdf$/i', $path)) return '<a class="glass" href="' . $url . '" target="_blank" rel="noopener" style="display:block;border-radius:16px;padding:18px;text-align:center;font-weight:800;text-decoration:none;color:var(--blue)">📄 ' . e($label) . ' (PDF)</a>';
    if (preg_match('/\.(mp4|webm|mov)$/i', $path)) return '<video src="' . $url . '" controls style="width:100%;border-radius:16px;max-height:200px;background:#000"></video>';
    return '<a href="' . $url . '" target="_blank" rel="noopener" title="Buka ' . e($label) . '" style="display:block"><img src="' . $url . '" alt="' . e($label) . '" style="width:100%;aspect-ratio:4/3;object-fit:contain;background:#fff;border-radius:16px;box-shadow:0 6px 20px rgba(15,60,80,.15)"><small class="muted" style="display:block;margin-top:4px;font-weight:700">' . e($label) . '</small></a>';
}

/** Hitung umur dari tanggal lahir. */
function umur(?string $tgl): string
{
    if (!$tgl) return '-';
    return (string)(new DateTime($tgl))->diff(new DateTime())->y . ' th';
}
