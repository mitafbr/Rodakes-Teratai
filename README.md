# 🌸 RODAKES: Rotasi Optimal Distribusi Alat Kesehatan

Web pinjam-meminjam alat kesehatan antarwarga Semarang. Warga yang punya alat menganggur (kursi roda, walker, nebulizer, tabung oksigen) meminjamkannya sebagai **Mitra**, warga lain meminjamnya dengan identitas terverifikasi dan uang yang ditahan sampai alat kembali.

> Berawal dari tugas Rekayasa Perangkat Lunak, Teknik Informatika UDINUS.

## ✨ Peran

| Peran | Yang bisa dilakukan |
|---|---|
| **Pengunjung** | Beranda, katalog, detail alat |
| **Peminjam / Mitra** (satu akun) | Daftar dengan KTP + selfie, ajukan pinjam, bayar + unggah bukti, serah terima dengan kode 6 digit, perpanjang, nilai, lapor, banding; daftarkan alat, terima permintaan, Mekar Bersih, lihat pendapatan |
| **Admin** (hanya satu akun) | Verifikasi identitas dan alat, periksa surat dokter dan status Prioritas, cocokkan pembayaran, cairkan dana, putus sengketa dan banding, atur tarif dan rekening, kelola pengguna |

Database menolak admin kedua (indeks unik `satu_admin`). Tidak ada akun demo.

## 🧰 Teknologi

| Bagian | Dipakai |
|---|---|
| Backend | PHP 8.4 tanpa framework, berjalan di Vercel lewat [`vercel-php`](https://github.com/vercel-community/php) |
| Database | PostgreSQL (Supabase), skema `rodakes`; sesi dan foto unggahan juga disimpan di sini |
| Tampilan | HTML, CSS, JavaScript murni, WebGL, Web Audio |

## 🚀 Pemasangan di Vercel

Setiap push ke `main` otomatis dipasang ke produksi. Environment variable yang wajib ada:

| Nama | Isi |
|---|---|
| `DB_HOST`, `DB_PORT` | Alamat *transaction pooler* Supabase dan port `6543` |
| `DB_NAME` | `postgres` |
| `DB_USER` | `rodakes_app.<id proyek Supabase>` |
| `DB_PASS` | Kata sandi role `rodakes_app` (jangan pernah ditulis di repo) |
| `DB_SSL` | `require` |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Client OAuth dari Google Cloud Console |
| `ADMIN_EMAIL` | Email Google milik admin (jangan ditulis di repo) |

`/rawat` dipanggil cron Vercel sekali sehari untuk membuang sesi kedaluwarsa.

## 🐳 Menjalankan di laptop

```bash
GOOGLE_CLIENT_ID=... GOOGLE_CLIENT_SECRET=... ADMIN_EMAIL=... docker compose up -d --build
```

Buka http://localhost:8080. Untuk mengulang dari database kosong: `docker compose down -v`.

## 🔑 Masuk dengan Google

Semua orang masuk hanya dengan akun Google, tanpa kata sandi RODAKES. Akun baru melengkapi data diri dulu (NIK, KTP, selfie).

Admin adalah **satu** akun Google, yaitu yang emailnya sama dengan `ADMIN_EMAIL`. Kalau nilainya diganti, admin lama langsung tidak bisa masuk.

Client OAuth dibuat di [Google Cloud Console](https://console.cloud.google.com/auth/clients) dengan jenis *Web application* dan *Authorized redirect URI* `https://<domain>/google` (lokal: `http://localhost:8080/google`).

Sebelum menerima pinjaman pertama, isi **Tarif & rekening**: rekening bersama, e-wallet, dan kontak admin. Selama kosong, peminjam belum bisa membayar.

## 📏 Aturan bisnis

| Kode | Aturan |
|---|---|
| BR-01 | Tarif per hari ditentukan Mitra, maksimal batas per kategori yang diatur admin |
| BR-02 | Biaya layanan Rp2.000 per transaksi |
| BR-03 | Pembagian sewa: Mitra 60% · RODAKES 25% · Dana Sosial 10% · Dana Perlindungan 5% |
| BR-04 | Prioritas A sewa gratis, Prioritas B diskon 50% (ditanggung Dana Sosial) |
| BR-05 | Deposit menurut level: Tunas 100%, Kuncup 80%, Mekar 60% |
| BR-06 | Maksimal 14 hari; perpanjang 1× 7 hari bila tidak ada daftar tunggu |
| BR-07 | Denda telat = tarif harian × hari terlambat (dipotong dari deposit) |
| BR-08 | Alat risiko tinggi wajib surat dokter yang disahkan admin |
| BR-09 | Alat yang kembali wajib checklist Mekar Bersih sebelum tampil lagi |
| BR-10 | Level Tunas hanya boleh pinjam alat risiko rendah; maksimal 2 pinjaman aktif |
| BR-11 | 1 NIK = 1 akun |
| BR-12 | Dilarang: alat sekali pakai, alat yang masuk tubuh, obat |
| BR-13 | Naik level: Kuncup setelah 3 transaksi lancar, Mekar setelah 5 |
| BR-14 | Kode: pinjaman `PJ-YYYY-NNNN`, alat `AK-NNN-A/B`, sengketa `SG-YYYY-NNN`; 3 strike = akun dibekukan 30 hari |

Status pinjaman: `diajukan → (cek_dokter) → menunggu_bayar → verifikasi_bayar → siap_serah → dipinjam → dikembalikan → selesai` (cabang: `ditolak`, `dibatalkan`, `sengketa`).

## 🗂️ Struktur folder

```
api/index.php        pintu masuk tunggal, hanya halaman terdaftar yang bisa dibuka
public/assets/       gambar, CSS, JavaScript
includes/            koneksi, sesi, alur pinjam, tata letak
peminjam/ mitra/     halaman pengguna
petugas/             halaman admin
database/skema.sql   skema PostgreSQL
```

## 🔒 Keamanan

- Masuk lewat Google (OpenID Connect dengan state, nonce, dan PKCE). RODAKES tidak menyimpan kata sandi.
- Percobaan masuk dan pendaftaran dibatasi. Akun yang dinonaktifkan langsung keluar.
- Semua form memakai token CSRF; semua query memakai prepared statement.
- Foto KTP, selfie, surat dokter, dan bukti bayar hanya bisa dibuka pemiliknya dan admin.
- Aplikasi masuk ke database dengan role yang hanya punya akses ke skema `rodakes`.

## ℹ️ Batasan

- Tidak tersambung ke bank. Admin harus mencocokkan sendiri mutasi rekening sebelum memverifikasi pembayaran, dan mentransfer sendiri dana yang dicairkan.
- Belum ada OTP atau notifikasi lewat SMS, WhatsApp, maupun email. Notifikasi hanya muncul di dalam web.

---

Copyright © 2026 RODAKES · mitafbr. All Rights Reserved. Lihat [LICENSE](LICENSE).
