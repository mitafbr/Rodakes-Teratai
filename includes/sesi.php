<?php
/**
 * RODAKES — sesi disimpan di database, karena server Vercel berganti-ganti dan tidak punya disk tetap.
 * Copyright © 2026 RODAKES · mitafbr. All Rights Reserved.
 */
final class SesiDatabase implements SessionHandlerInterface
{
    public const UMUR = 14 * 86400;
    private string $awal = '';

    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }

    public function read(string $id): string
    {
        $isi = val('SELECT isi FROM sesi WHERE id=? AND kedaluwarsa > now()', [hash('sha256', $id)]);
        return $this->awal = $isi === null ? '' : (string)base64_decode($isi);
    }
    public function write(string $id, string $data): bool
    {
        if ($data === '' && $this->awal === '') return true;   // pengunjung biasa tidak perlu baris sesi
        q("INSERT INTO sesi (id, isi, kedaluwarsa) VALUES (?, ?, now() + INTERVAL '14 days')
           ON CONFLICT (id) DO UPDATE SET isi = EXCLUDED.isi, kedaluwarsa = EXCLUDED.kedaluwarsa", [hash('sha256', $id), base64_encode($data)]);
        return true;
    }
    public function destroy(string $id): bool { q('DELETE FROM sesi WHERE id=?', [hash('sha256', $id)]); return true; }
    public function gc(int $max): int { return 0; }            // dibersihkan harian oleh rawat.php
}
