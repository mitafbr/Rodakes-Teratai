# 🌸 RODAKES — Rotasi Optimal Distribusi Alat Kesehatan

Platform perantara pinjam-meminjam alat kesehatan antarwarga Semarang. Warga yang punya alat (kursi roda, walker, nebulizer, tabung oksigen, dll.) yang menganggur bisa meminjamkannya sebagai **Mitra**, dan warga yang membutuhkan bisa meminjam dengan biaya terjangkau. Uang ditahan di **rekening bersama** sampai alat kembali dengan aman.

Filosofi **teratai**: tumbuh dari lumpur tetapi tetap bersih dan mekar. Begitu juga alat kesehatan: dari satu rumah ke rumah lain, selalu dibersihkan (*Mekar Bersih*) sebelum dipakai lagi.

**🌐 Lihat tampilannya:** https://mitafbr.github.io/Rodakes-Teratai/ (versi pajangan: Beranda, Katalog, dan galeri semua dashboard. Sistem lengkap dijalankan dengan Docker, lihat di bawah.)

> Tugas mata kuliah Rekayasa Perangkat Lunak (dosen: Pak Feri). Dibuat dengan *vibe coding*: analisis proses bisnis → SKPL/SRS → generate sistem.

---

## ✨ Fitur

| Aktor | Fitur |
|---|---|
| **Publik** | Beranda interaktif (air WebGL, teratai mekar, koi, musik “Riak Teratai”), katalog + filter + pencarian, detail alat, daftar tunggu |
| **Peminjam** | Daftar 3 langkah (KTP + swafoto + OTP simulasi), ajukan pinjam dengan kalkulator biaya, bayar ke rekening bersama + unggah bukti, kode serah & kode kembali, perpanjang 7 hari, beri nilai, kartu anggota ber-QR, ajukan Prioritas A/B, lapor masalah & banding |
| **Mitra** (peminjam yang punya alat) | Daftarkan alat (foto berkode verifikasi + video), atur tarif & tampil/sembunyi, terima/tolak permintaan, serah terima & pengembalian (kode 6 digit + foto kondisi), checklist **Mekar Bersih**, pendapatan + unduh CSV, rekening pencairan |
| **Verifikator** | Verifikasi identitas (cek NIK ganda), verifikasi alat baru, **kelola alat** (tambah alat, ubah data, unggah/ganti foto), periksa surat dokter, tetapkan status Prioritas |
| **Admin Keuangan** | Cocokkan pembayaran dengan mutasi (nominal unik 3 digit), pencairan dana Mitra & pengembalian deposit, putus sengketa (potongan + strike) |
| **Pengelola** | Laporan bulanan + CSV, **kelola alat** (tambah alat, ubah data, unggah/ganti foto), atur pembagian sewa / biaya layanan / ongkir / batas tarif, putus banding (final), kelola akun petugas, cabut pembekuan |

Semua tampilan responsif (desktop & HP), memakai efek kaca bening (*clear glass*), suara klik, dan animasi.

---

## 🧰 Teknologi

| Bagian | Dipakai |
|---|---|
| Backend | PHP 8.3 native (PDO, tanpa framework) |
| Database | MariaDB 11.4 (kompatibel MySQL) |
| Server | Apache, semuanya di dalam **Docker** |
| Frontend | HTML, CSS, JavaScript murni + WebGL (efek air) + Web Audio (suara) |
| Alat bantu | phpMyAdmin, VS Code |

Kamu **tidak perlu XAMPP**. Cukup **Docker Desktop**, **VS Code**, dan **Git/GitHub Desktop**.

## 🐳 Cara menjalankan (Docker)

1. Buka **Docker Desktop** dan tunggu sampai tulisan *Engine running* (ikon paus hijau).
2. Buka folder `rodakes` di **VS Code** (*File → Open Folder…*). Kalau muncul tawaran memasang ekstensi yang disarankan, klik **Install**.
3. Buka terminal VS Code (**Ctrl + `**) lalu jalankan:
   ```bash
   docker compose up -d --build
   ```
   Atau tanpa mengetik: **Terminal → Run Task… → RODAKES: Nyalakan**.
4. Pertama kali butuh beberapa menit karena Docker mengunduh image (±1,5 GB). Setelah selesai, buka:

| Alamat | Isi |
|---|---|
| **http://localhost:8080** | Web RODAKES |
| **http://localhost:8081** | phpMyAdmin (langsung masuk, tanpa login) |
| `localhost:3307` | Database. User `rodakes`, sandi `rodakes123`. Juga bisa dibuka di VS Code lewat ekstensi SQLTools |

Database dan data contoh **dibuat otomatis** dari `database/rodakes.sql` saat pertama kali menyala. Kalau halaman bilang *Database belum siap*, tunggu ±30 detik lalu refresh.

Kode di folder ini langsung dipakai container. Jadi cukup **edit di VS Code → simpan → refresh browser**, tidak perlu build ulang.

### Perintah Docker yang sering dipakai

| Perintah | Gunanya | Task VS Code |
|---|---|---|
| `docker compose up -d --build` | Menyalakan semua (web, database, phpMyAdmin) | RODAKES: Nyalakan |
| `docker compose down` | Mematikan (data tetap tersimpan) | RODAKES: Matikan |
| `docker compose down -v` lalu `up -d` | Menghapus database dan mengisi ulang data contoh | RODAKES: Reset data contoh |
| `docker compose ps` | Melihat container yang menyala | RODAKES: Status container |
| `docker compose logs -f web` | Melihat log/error PHP & Apache | RODAKES: Lihat log web |
| `docker compose exec db mariadb -urodakes -prodakes123 rodakes` | Masuk ke konsol SQL | — |

> 💡 Laptop dengan drive C sempit: di Docker Desktop buka **Settings → Resources → Advanced → Disk image location** lalu pindahkan ke drive lain (mis. `E:\Docker`). Simpan juga folder proyek di drive lain, misalnya `E:\Projects\rodakes`.
>
> Port 8080/8081/3307 sudah dipakai aplikasi lain? Ganti angka di kiri tanda `:` pada `docker-compose.yml` (mis. `"8090:80"`).

### Alternatif: XAMPP

Masih bisa, asal **PHP-nya 8.1 atau lebih baru**. Salin folder ke `C:\xampp\htdocs\rodakes`, impor `database/rodakes.sql` lewat phpMyAdmin, lalu buka `http://localhost/rodakes`. Tanpa Docker, `config.php` otomatis memakai user `root` tanpa sandi.

## 🐙 Upload ke GitHub

Folder ini **sudah berupa repositori Git** dengan commit pertama, jadi tinggal dipublikasikan.

**Pakai GitHub Desktop**
1. **File → Add local repository…** lalu pilih folder `rodakes`.
2. Klik **Publish repository**, isi nama `rodakes`, hilangkan centang *Keep this code private* kalau mau publik, lalu **Publish**.

**Pakai VS Code**
1. Buka ikon **Source Control** (Ctrl + Shift + G) lalu klik **Publish Branch**.
2. Pilih **Publish to GitHub public repository**, lalu masuk ke akun GitHub kalau diminta.

Setelah itu, setiap ada perubahan: **Commit** (tulis pesan singkat) → **Push**.
Berkas unggahan pengguna di `uploads/` tidak ikut ke GitHub (diatur `.gitignore`), kecuali gambar contoh.

## 🔑 Akun demo (sudah terisi otomatis di halaman masuk)

**Pintu “Pinjam Alat”** — kata sandi semua: `rodakes123`

| Email | Peran demo |
|---|---|
| `rina@contoh.id` | Peminjam level Kuncup **dan** Mitra (punya alat, ada pinjaman aktif) |
| `ani@contoh.id` | Peminjam level Kuncup |
| `darto@contoh.id`, `sari@contoh.id` | Mitra level Mekar |
| `sumarni@contoh.id` | Peminjam yang mengajukan Prioritas B |
| `dimas@contoh.id` | Pendaftar baru, menunggu verifikasi |
| `hendra@contoh.id` | Peminjam level Kuncup |

**Pintu “Masuk Petugas”** — kata sandi semua: `petugas123`

| Username | Peran |
|---|---|
| `verif01` | Verifikator |
| `keuangan01` | Admin Keuangan |
| `pengelola01` | Pengelola |

## 🔄 Alur pinjam (untuk demo ke dosen)

1. **Hendra** (`hendra@contoh.id`) masuk → Katalog → pilih **Walker Lipat** (milik Rina) → *Ajukan pinjam*.
2. **Rina** (mode Mitra) → *Permintaan* → **Terima**.
3. **Hendra** → *Pembayaran* → pilih metode, unggah bukti (pakai gambar di `uploads/contoh/`).
4. **keuangan01** → *Cocokkan bayar* → **Verifikasi** (mutasi otomatis cocok).
5. **Hendra** → *Pinjaman saya* → lihat **kode serah** → **Rina** → *Serah terima* → masukkan kode + 2 foto.
6. Saat kembali: **Hendra** tunjukkan **kode kembali** → Rina masukkan kode + foto → otomatis ke *Mekar Bersih*.
7. **Rina** centang 6 langkah Mekar Bersih + 2 foto → alat **Tersedia** lagi.
8. **keuangan01** → *Pencairan & deposit* → **Cairkan** → status **Selesai**, level peminjam bisa naik.

Untuk alat **risiko tinggi** (nebulizer, oksigen) ada langkah tambahan: **verif01** memeriksa surat dokter.

## 📏 Aturan bisnis

| Kode | Aturan |
|---|---|
| BR-01 | Tarif per hari ditentukan Mitra, maksimal batas per kategori yang diatur Pengelola |
| BR-02 | Biaya layanan Rp2.000 per transaksi |
| BR-03 | Pembagian sewa: Mitra 60% · RODAKES 25% · Dana Sosial 10% · Dana Perlindungan 5% |
| BR-04 | Prioritas A sewa gratis, Prioritas B diskon 50% (ditanggung Dana Sosial) |
| BR-05 | Deposit menurut level: Tunas 100%, Kuncup 80%, Mekar 60% |
| BR-06 | Maksimal 14 hari; perpanjang 1× 7 hari bila tidak ada daftar tunggu |
| BR-07 | Denda telat = tarif harian × hari terlambat (dipotong dari deposit) |
| BR-08 | Alat risiko tinggi wajib surat dokter yang disahkan Verifikator |
| BR-09 | Alat yang kembali wajib checklist Mekar Bersih sebelum tampil lagi |
| BR-10 | Level Tunas hanya boleh pinjam alat risiko rendah; maksimal 2 pinjaman aktif |
| BR-11 | 1 NIK = 1 akun |
| BR-12 | Dilarang: alat sekali pakai, alat yang masuk tubuh, obat |
| BR-13 | Naik level: Kuncup setelah 3 transaksi lancar, Mekar setelah 5 |
| BR-14 | Kode: pinjaman `PJ-YYYY-NNNN`, alat `AK-NNN-A/B`, sengketa `SG-YYYY-NNN`; 3 strike = akun dibekukan 30 hari |

Status pinjaman: `diajukan → (cek_dokter) → menunggu_bayar → verifikasi_bayar → siap_serah → dipinjam → dikembalikan → selesai` (cabang: `ditolak`, `dibatalkan`, `sengketa`).

## 🗂️ Struktur folder

```
rodakes/
├── index.php, katalog.php, alat.php     halaman publik
├── login.php, daftar.php, logout.php    akun
├── notifikasi.php
├── peminjam/    beranda, ajukan, pinjaman, bayar, kartu, bantuan & sengketa
├── mitra/       beranda, alat, daftar_alat, permintaan, serah, mekar, pendapatan
├── petugas/     identitas, alat_baru, dokter, prioritas (Verifikator)
│                pembayaran, pencairan, sengketa (Keuangan)
│                laporan, tarif, banding, akun (Pengelola)
├── includes/    bootstrap.php (DB, keamanan, helper), layout.php (tampilan), flow.php (aturan bisnis)
├── assets/      css, js (air WebGL, suara, animasi), img (teratai, koi, daun, kelopak, foto alat contoh di img/alat/)
├── database/    rodakes.sql (skema + data contoh)
├── uploads/     berkas unggahan (contoh/ berisi gambar contoh untuk demo)
├── docs/        versi pajangan untuk GitHub Pages (HTML statis + galeri tangkapan layar)
├── docker/      php.ini untuk container
├── .vscode/     ekstensi yang disarankan, tugas Docker, koneksi SQLTools
├── Dockerfile, docker-compose.yml       resep container (web + database + phpMyAdmin)
└── config.php   pengaturan koneksi database (dibaca dari environment Docker)
```

## 🔒 Keamanan

- Kata sandi di-*hash* (`password_hash` / bcrypt), sesi diperbarui saat masuk, batas percobaan masuk.
- Semua form memakai **token CSRF**; semua query memakai **PDO prepared statement**.
- Unggahan dicek jenis aslinya (`finfo`), maks 4 MB, nama acak, dan folder `uploads/` tidak bisa menjalankan PHP.
- Setiap halaman memeriksa peran pengguna.

## ℹ️ Catatan simulasi

Karena ini prototipe tugas kuliah: **OTP** ditampilkan di layar (tidak dikirim SMS), dan **mutasi rekening bersama** tercatat otomatis saat bukti bayar diunggah (tidak tersambung ke bank).

---

Copyright © 2026 RODAKES · mitafbr. All Rights Reserved. Lihat [LICENSE](LICENSE).
