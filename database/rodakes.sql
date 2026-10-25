-- =====================================================================
--  RODAKES — Rotasi Optimal Distribusi Alat Kesehatan
--  Database MySQL / MariaDB (XAMPP)
--  Copyright © 2026 RODAKES · mitafbr. All Rights Reserved.
-- =====================================================================
SET NAMES utf8mb4;
DROP DATABASE IF EXISTS rodakes;
CREATE DATABASE rodakes CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rodakes;
SET NAMES utf8mb4;

-- ---------- Pengguna (peminjam/mitra + petugas) ----------
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(120) NULL UNIQUE,
  hp VARCHAR(20) NULL UNIQUE,
  username VARCHAR(40) NULL UNIQUE,              -- khusus petugas
  password VARCHAR(255) NOT NULL,
  role ENUM('peminjam','verifikator','keuangan','pengelola') NOT NULL DEFAULT 'peminjam',
  nik CHAR(16) NULL UNIQUE,                      -- 1 NIK = 1 akun (BR-11)
  tgl_lahir DATE NULL,
  kecamatan VARCHAR(60) NULL,
  alamat VARCHAR(255) NULL,
  ktp_foto VARCHAR(255) NULL,
  selfie_foto VARCHAR(255) NULL,
  otp_ok TINYINT(1) NOT NULL DEFAULT 0,
  status_verif ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  catatan_verif VARCHAR(255) NULL,
  level ENUM('Tunas','Kuncup','Mekar') NOT NULL DEFAULT 'Tunas',
  transaksi_lancar INT NOT NULL DEFAULT 0,
  prioritas ENUM('Reguler','A','B') NOT NULL DEFAULT 'Reguler',
  prioritas_ajuan ENUM('A','B') NULL,
  prioritas_dok VARCHAR(255) NULL,
  prioritas_status ENUM('tidak','menunggu','disetujui','ditolak') NOT NULL DEFAULT 'tidak',
  strike TINYINT NOT NULL DEFAULT 0,
  bank VARCHAR(30) NULL,
  rekening VARCHAR(40) NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  dibekukan_sampai DATE NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- Alat kesehatan milik Mitra ----------
CREATE TABLE alat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(12) NOT NULL UNIQUE,              -- AK-NNN-X (BR-14)
  mitra_id INT NOT NULL,
  nama VARCHAR(100) NOT NULL,
  kategori ENUM('Mobilitas','Pernapasan','Alat ukur','Perawatan') NOT NULL,
  risiko ENUM('rendah','tinggi') NOT NULL DEFAULT 'rendah',
  merek VARCHAR(60) NULL,
  tarif INT NOT NULL,
  deposit INT NOT NULL,
  deskripsi TEXT NULL,
  kecamatan VARCHAR(60) NOT NULL,
  kit_opsi ENUM('beli_sendiri','disediakan') NOT NULL DEFAULT 'beli_sendiri',
  harga_kit INT NOT NULL DEFAULT 0,
  status ENUM('verifikasi','tersedia','dipinjam','dibersihkan','nonaktif','ditolak') NOT NULL DEFAULT 'verifikasi',
  tampil TINYINT(1) NOT NULL DEFAULT 1,
  foto1 VARCHAR(255) NULL, foto2 VARCHAR(255) NULL, foto3 VARCHAR(255) NULL, foto4 VARCHAR(255) NULL,
  video VARCHAR(255) NULL,
  kode_verif VARCHAR(12) NULL,
  catatan_verif VARCHAR(255) NULL,
  terbantu INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (mitra_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------- Pinjaman ----------
CREATE TABLE pinjaman (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(16) NOT NULL UNIQUE,              -- PJ-YYYY-NNNN
  alat_id INT NOT NULL,
  peminjam_id INT NOT NULL,
  mitra_id INT NOT NULL,
  hari INT NOT NULL,
  tipe_tarif ENUM('Reguler','A','B') NOT NULL DEFAULT 'Reguler',
  sewa INT NOT NULL,
  subsidi INT NOT NULL DEFAULT 0,
  deposit INT NOT NULL,
  biaya_layanan INT NOT NULL,
  ongkir INT NOT NULL DEFAULT 0,
  kit INT NOT NULL DEFAULT 0,
  nominal_unik INT NOT NULL,
  total INT NOT NULL,
  cara ENUM('cod','antar') NOT NULL DEFAULT 'cod',
  zona TINYINT NULL,
  jemput TINYINT(1) NOT NULL DEFAULT 0,
  tempat VARCHAR(150) NULL,
  waktu_temu VARCHAR(60) NULL,
  surat_dokter VARCHAR(255) NULL,
  dokter_status ENUM('tidak_perlu','menunggu','sah','ditolak') NOT NULL DEFAULT 'tidak_perlu',
  status ENUM('diajukan','cek_dokter','menunggu_bayar','verifikasi_bayar','siap_serah','dipinjam','dikembalikan','selesai','ditolak','dibatalkan','sengketa') NOT NULL DEFAULT 'diajukan',
  alasan_tolak VARCHAR(255) NULL,
  kode_serah CHAR(6) NULL,
  kode_kembali CHAR(6) NULL,
  tgl_mulai DATETIME NULL,
  tgl_jatuh_tempo DATETIME NULL,
  tgl_kembali DATETIME NULL,
  diperpanjang TINYINT(1) NOT NULL DEFAULT 0,
  denda INT NOT NULL DEFAULT 0,
  dicairkan TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (alat_id) REFERENCES alat(id),
  FOREIGN KEY (peminjam_id) REFERENCES users(id),
  FOREIGN KEY (mitra_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------- Pembayaran ke rekening bersama ----------
CREATE TABLE pembayaran (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pinjaman_id INT NOT NULL,
  jenis ENUM('awal','perpanjangan') NOT NULL DEFAULT 'awal',
  metode ENUM('Bank','E-wallet','QRIS') NULL,
  opsi VARCHAR(30) NULL,
  pengirim VARCHAR(100) NULL,
  ref VARCHAR(60) NULL,
  nominal INT NOT NULL,
  bukti VARCHAR(255) NULL,
  status ENUM('belum_bayar','menunggu','terverifikasi','ditolak') NOT NULL DEFAULT 'belum_bayar',
  catatan VARCHAR(255) NULL,
  verified_by INT NULL,
  verified_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pinjaman_id) REFERENCES pinjaman(id)
) ENGINE=InnoDB;

-- ---------- Mutasi rekening bersama (simulasi) ----------
CREATE TABLE mutasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nominal INT NOT NULL,
  keterangan VARCHAR(150) NULL,
  dipakai TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- ---------- Foto kondisi serah terima / pengembalian ----------
CREATE TABLE foto_kondisi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pinjaman_id INT NOT NULL,
  tahap ENUM('serah','kembali') NOT NULL,
  file VARCHAR(255) NOT NULL,
  diambil_oleh INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pinjaman_id) REFERENCES pinjaman(id)
) ENGINE=InnoDB;

-- ---------- Checklist Mekar Bersih ----------
CREATE TABLE mekar_bersih (
  id INT AUTO_INCREMENT PRIMARY KEY,
  alat_id INT NOT NULL,
  pinjaman_id INT NULL,
  checklist TEXT NOT NULL,
  foto TEXT NULL,
  selesai TINYINT(1) NOT NULL DEFAULT 0,
  selesai_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (alat_id) REFERENCES alat(id)
) ENGINE=InnoDB;

-- ---------- Rating dua arah ----------
CREATE TABLE rating (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pinjaman_id INT NOT NULL,
  dari_id INT NOT NULL,
  untuk_id INT NOT NULL,
  skor1 TINYINT NOT NULL,
  skor2 TINYINT NOT NULL,
  komentar VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY satu_rating (pinjaman_id, dari_id)
) ENGINE=InnoDB;

-- ---------- Sengketa & banding ----------
CREATE TABLE sengketa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(16) NOT NULL UNIQUE,
  pinjaman_id INT NOT NULL,
  pelapor_id INT NOT NULL,
  jenis VARCHAR(60) NOT NULL,
  deskripsi TEXT NOT NULL,
  bukti VARCHAR(255) NULL,
  tanggapan TEXT NULL,
  status ENUM('bukti','diputuskan','banding','final') NOT NULL DEFAULT 'bukti',
  keputusan VARCHAR(255) NULL,
  potongan INT NOT NULL DEFAULT 0,
  diputus_oleh INT NULL,
  banding_alasan TEXT NULL,
  banding_putusan VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pinjaman_id) REFERENCES pinjaman(id)
) ENGINE=InnoDB;

-- ---------- Pencairan dana Mitra & pengembalian deposit ----------
CREATE TABLE pencairan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pinjaman_id INT NOT NULL,
  user_id INT NOT NULL,
  jenis ENUM('mitra','deposit') NOT NULL,
  nominal INT NOT NULL,
  dibuat_oleh INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pinjaman_id) REFERENCES pinjaman(id)
) ENGINE=InnoDB;

-- ---------- Daftar tunggu ----------
CREATE TABLE daftar_tunggu (
  id INT AUTO_INCREMENT PRIMARY KEY,
  alat_id INT NOT NULL,
  user_id INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY sekali (alat_id, user_id)
) ENGINE=InnoDB;

-- ---------- Notifikasi ----------
CREATE TABLE notifikasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  judul VARCHAR(120) NOT NULL,
  isi VARCHAR(255) NOT NULL,
  dibaca TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- Pengaturan (diubah Pengelola) ----------
CREATE TABLE pengaturan (
  k VARCHAR(40) PRIMARY KEY,
  v VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

INSERT INTO pengaturan (k, v) VALUES
 ('bagi_mitra','60'),('bagi_rodakes','25'),('bagi_sosial','10'),('bagi_lindung','5'),
 ('biaya_layanan','2000'),('ongkir_z1','5000'),('ongkir_z2','10000'),('ongkir_z3','15000'),
 ('max_Mobilitas','10000'),('max_Pernapasan','15000'),('max_Alat ukur','5000'),('max_Perawatan','8000'),
 ('rek_bersama','BCA 8730 1123 45 a.n. RODAKES Escrow'),('ewallet','0812 3456 7890 a.n. RODAKES');

-- =====================================================================
--  DATA CONTOH  (kata sandi peminjam/mitra: rodakes123 · petugas: petugas123)
-- =====================================================================
INSERT INTO users (id,nama,email,hp,username,password,role,nik,tgl_lahir,kecamatan,ktp_foto,selfie_foto,otp_ok,status_verif,level,transaksi_lancar,prioritas,prioritas_status,bank,rekening) VALUES
 (1,'Mita F.',NULL,NULL,'pengelola01','$2y$10$j4pPSuS1Ql47z9XGxcxr.O/o4BlFL.MmvdLftNHfY8TkY6w.hskeW','pengelola',NULL,NULL,NULL,NULL,NULL,1,'disetujui','Mekar',0,'Reguler','tidak',NULL,NULL),
 (2,'Anisa N.',NULL,NULL,'verif01','$2y$10$j4pPSuS1Ql47z9XGxcxr.O/o4BlFL.MmvdLftNHfY8TkY6w.hskeW','verifikator',NULL,NULL,NULL,NULL,NULL,1,'disetujui','Mekar',0,'Reguler','tidak',NULL,NULL),
 (3,'Fajar R.',NULL,NULL,'keuangan01','$2y$10$j4pPSuS1Ql47z9XGxcxr.O/o4BlFL.MmvdLftNHfY8TkY6w.hskeW','keuangan',NULL,NULL,NULL,NULL,NULL,1,'disetujui','Mekar',0,'Reguler','tidak',NULL,NULL),
 (4,'Rina Wulandari','rina@contoh.id','081234560001',NULL,'$2y$10$2Go5uE.1GmtLd2BzXhOK/uI7M5d0fdZRE6p9c1LWpCQ6.ke7Wd/hC','peminjam','3374155403010021','2001-03-14','Semarang Barat','uploads/contoh/ktp.jpg','uploads/contoh/selfie.jpg',1,'disetujui','Kuncup',3,'Reguler','tidak','BCA','8730113377'),
 (5,'Pak Darto','darto@contoh.id','081234560002',NULL,'$2y$10$2Go5uE.1GmtLd2BzXhOK/uI7M5d0fdZRE6p9c1LWpCQ6.ke7Wd/hC','peminjam','3374101205700004','1970-05-12','Tembalang','uploads/contoh/ktp.jpg','uploads/contoh/selfie.jpg',1,'disetujui','Mekar',9,'Reguler','tidak','BRI','009101234567'),
 (6,'Bu Sari','sari@contoh.id','081234560003',NULL,'$2y$10$2Go5uE.1GmtLd2BzXhOK/uI7M5d0fdZRE6p9c1LWpCQ6.ke7Wd/hC','peminjam','3374086608800002','1980-08-26','Pedurungan','uploads/contoh/ktp.jpg','uploads/contoh/selfie.jpg',1,'disetujui','Mekar',7,'Reguler','tidak','Mandiri','1360012345678'),
 (7,'Dimas Saputra','dimas@contoh.id','081234560004',NULL,'$2y$10$2Go5uE.1GmtLd2BzXhOK/uI7M5d0fdZRE6p9c1LWpCQ6.ke7Wd/hC','peminjam','3374091209980003','1998-09-12','Ngaliyan','uploads/contoh/ktp.jpg','uploads/contoh/selfie.jpg',1,'menunggu','Tunas',0,'Reguler','tidak',NULL,NULL),
 (8,'Ani Yulianti','ani@contoh.id','081234560005',NULL,'$2y$10$2Go5uE.1GmtLd2BzXhOK/uI7M5d0fdZRE6p9c1LWpCQ6.ke7Wd/hC','peminjam','3374155403010007','2001-03-15','Semarang Barat','uploads/contoh/ktp.jpg','uploads/contoh/selfie.jpg',1,'disetujui','Kuncup',4,'Reguler','tidak','BNI','0234567890'),
 (9,'Sumarni','sumarni@contoh.id','081234560006',NULL,'$2y$10$2Go5uE.1GmtLd2BzXhOK/uI7M5d0fdZRE6p9c1LWpCQ6.ke7Wd/hC','peminjam','3374044107550001','1955-07-01','Gajahmungkur','uploads/contoh/ktp.jpg','uploads/contoh/selfie.jpg',1,'disetujui','Tunas',0,'Reguler','menunggu',NULL,NULL),
 (10,'Hendra G.','hendra@contoh.id','081234560007',NULL,'$2y$10$2Go5uE.1GmtLd2BzXhOK/uI7M5d0fdZRE6p9c1LWpCQ6.ke7Wd/hC','peminjam','3374020101900005','1990-01-01','Banyumanik','uploads/contoh/ktp.jpg','uploads/contoh/selfie.jpg',1,'disetujui','Kuncup',2,'Reguler','tidak',NULL,NULL);
UPDATE users SET prioritas_ajuan='B', prioritas_dok='uploads/contoh/dokumen.jpg' WHERE id=9;

INSERT INTO alat (id,kode,mitra_id,nama,kategori,risiko,merek,tarif,deposit,deskripsi,kecamatan,kit_opsi,harga_kit,status,foto1,kode_verif,terbantu) VALUES
 (1,'AK-001-A',5,'Kursi Roda Standar','Mobilitas','rendah','GEA FS809',5000,150000,'Kursi roda lipat rangka baja, cocok untuk kontrol rumah sakit dan pemulihan pasca operasi.','Tembalang','beli_sendiri',0,'dipinjam','assets/img/alat/kursi_roda_standar.webp','RDK-2K8P',9),
 (2,'AK-002-A',4,'Walker Lipat','Mobilitas','rendah','Sella',4000,100000,'Walker aluminium ringan dengan tinggi bisa diatur. Lolos Mekar Bersih 3 kali.','Semarang Barat','beli_sendiri',0,'tersedia','assets/img/alat/walker_lipat.webp','RDK-7Q4M',4),
 (3,'AK-003-B',5,'Nebulizer Portabel','Pernapasan','tinggi','Omron NE-C28',8000,150000,'Nebulizer kompresor. Masker, selang, dan tabung obat diganti baru setiap peminjaman.','Banyumanik','disediakan',25000,'tersedia','assets/img/alat/nebulizer_portabel.webp','RDK-3M1Z',6),
 (4,'AK-004-A',6,'Kruk Ketiak (sepasang)','Mobilitas','rendah','OneMed',3000,80000,'Kruk aluminium dengan karet anti selip, tinggi bisa diatur.','Pedurungan','beli_sendiri',0,'tersedia','assets/img/alat/kruk_ketiak.webp','RDK-9T2B',5),
 (5,'AK-005-B',6,'Tabung Oksigen 1 m³','Pernapasan','tinggi','Medisafe',15000,300000,'Tabung oksigen 1 m³ beserta regulator. Kanula diganti baru, isi ulang di depot resmi.','Gajahmungkur','disediakan',15000,'tersedia',NULL,'RDK-5Y6H',3),
 (6,'AK-006-A',4,'Tongkat Kaki Empat','Mobilitas','rendah','Sella',2000,50000,'Tongkat kaki empat dengan karet anti selip, tinggi 72–95 cm.','Ngaliyan','beli_sendiri',0,'verifikasi',NULL,'RDK-4H7C',0),
 (7,'AK-007-A',5,'Kursi Roda Lipat Ringan','Mobilitas','rendah','Avico',6000,200000,'Kursi roda aluminium ringan 11 kg, mudah masuk bagasi mobil.','Tembalang','beli_sendiri',0,'dibersihkan',NULL,'RDK-8N3D',6);

-- pinjaman aktif Rina (dipinjam), permintaan baru untuk Rina sebagai Mitra, antrean keuangan, cek dokter, kembali (Mekar Bersih), riwayat
INSERT INTO pinjaman (id,kode,alat_id,peminjam_id,mitra_id,hari,tipe_tarif,sewa,subsidi,deposit,biaya_layanan,ongkir,kit,nominal_unik,total,cara,tempat,waktu_temu,status,kode_serah,kode_kembali,tgl_mulai,tgl_jatuh_tempo,dokter_status,created_at) VALUES
 (1,'PJ-2026-0142',1,4,5,14,'Reguler',70000,0,150000,2000,0,0,381,222381,'cod','Indomaret Jl. Srinindito','pukul 08.00','dipinjam','482913','730285',NOW()-INTERVAL 10 DAY,NOW()+INTERVAL 4 DAY,'tidak_perlu',NOW()-INTERVAL 11 DAY),
 (2,'PJ-2026-0150',2,8,4,5,'Reguler',20000,0,100000,2000,0,0,164,122164,'cod','Indomaret Jl. Abdulrahman Saleh','Sabtu 09.00','diajukan',NULL,NULL,NULL,NULL,'tidak_perlu',NOW()-INTERVAL 3 HOUR),
 (3,'PJ-2026-0151',4,8,6,7,'Reguler',21000,0,80000,2000,10000,0,519,113519,'antar','Jl. Puspanjolo Tengah 12','Minggu 10.00','verifikasi_bayar',NULL,NULL,NULL,NULL,'tidak_perlu',NOW()-INTERVAL 1 DAY),
 (4,'PJ-2026-0152',3,10,5,6,'Reguler',48000,0,150000,2000,0,25000,207,225207,'cod','Apotek K24 Banyumanik','Senin 16.00','cek_dokter',NULL,NULL,NULL,NULL,'menunggu',NOW()-INTERVAL 5 HOUR),
 (5,'PJ-2026-0139',7,8,5,10,'Reguler',60000,0,200000,2000,0,0,412,262412,'cod','Masjid Al-Ikhlas Tembalang','pukul 07.00','dikembalikan',NULL,NULL,NOW()-INTERVAL 12 DAY,NOW()-INTERVAL 2 DAY,'tidak_perlu',NOW()-INTERVAL 13 DAY),
 (6,'PJ-2026-0098',4,4,6,10,'Reguler',30000,0,80000,2000,10000,0,0,122000,'antar',NULL,NULL,'selesai',NULL,NULL,NOW()-INTERVAL 53 DAY,NOW()-INTERVAL 43 DAY,'tidak_perlu',NOW()-INTERVAL 54 DAY),
 (7,'PJ-2026-0061',3,4,5,6,'Reguler',48000,0,150000,2000,0,0,0,200000,'cod',NULL,NULL,'selesai',NULL,NULL,NOW()-INTERVAL 72 DAY,NOW()-INTERVAL 66 DAY,'sah',NOW()-INTERVAL 73 DAY);
UPDATE pinjaman SET tgl_kembali = tgl_jatuh_tempo WHERE id IN (5,6,7);
UPDATE pinjaman SET surat_dokter='uploads/contoh/surat_dokter.jpg' WHERE id IN (4,7);
UPDATE pinjaman SET dicairkan=1 WHERE id IN (6,7);

INSERT INTO pembayaran (pinjaman_id,jenis,metode,opsi,pengirim,ref,nominal,bukti,status,verified_by,verified_at) VALUES
 (1,'awal','Bank','BCA','Rina Wulandari','2410-8821',222381,'uploads/contoh/bukti.jpg','terverifikasi',3,NOW()-INTERVAL 10 DAY),
 (3,'awal','E-wallet','DANA','Ani Yulianti','DN77Q1',113519,'uploads/contoh/bukti.jpg','menunggu',NULL,NULL),
 (5,'awal','QRIS','QRIS RODAKES','Ani Yulianti','QR-55102',262412,'uploads/contoh/bukti.jpg','terverifikasi',3,NOW()-INTERVAL 12 DAY),
 (6,'awal','QRIS','QRIS RODAKES','Rina Wulandari','QR-33018',122000,'uploads/contoh/bukti.jpg','terverifikasi',3,NOW()-INTERVAL 53 DAY),
 (7,'awal','E-wallet','GoPay','Rina Wulandari','GP-8812',200000,'uploads/contoh/bukti.jpg','terverifikasi',3,NOW()-INTERVAL 72 DAY);
INSERT INTO mutasi (tanggal,nominal,keterangan,dipakai) VALUES (NOW()-INTERVAL 20 HOUR,113519,'TRSF DANA ANI YULIANTI',0),(NOW()-INTERVAL 2 HOUR,87420,'TRSF BRI HENDRA',0);

INSERT INTO foto_kondisi (pinjaman_id,tahap,file,diambil_oleh) VALUES (1,'serah','uploads/contoh/kondisi.jpg',5),(5,'serah','uploads/contoh/kondisi.jpg',5),(5,'kembali','uploads/contoh/kondisi.jpg',5);
INSERT INTO mekar_bersih (alat_id,pinjaman_id,checklist,selesai) VALUES (7,5,'[1,1,0,0,0,0]',0);
INSERT INTO rating (pinjaman_id,dari_id,untuk_id,skor1,skor2,komentar) VALUES (6,4,6,5,5,'Kruk bersih dan diantar tepat waktu.'),(7,4,5,5,4,'Masker dan selang baru, terima kasih.');
INSERT INTO pencairan (pinjaman_id,user_id,jenis,nominal,dibuat_oleh) VALUES (6,6,'mitra',28000,3),(6,4,'deposit',80000,3),(7,5,'mitra',28800,3),(7,4,'deposit',150000,3);
INSERT INTO sengketa (kode,pinjaman_id,pelapor_id,jenis,deskripsi,bukti,tanggapan,status) VALUES
 ('SG-2026-031',5,5,'Alat rusak','Roda kiri kursi roda macet setelah dikembalikan. Foto pengembalian terlampir.','uploads/contoh/kondisi.jpg','Saat dipakai roda sudah agak berat, tidak ada benturan.','bukti');
INSERT INTO sengketa (kode,pinjaman_id,pelapor_id,jenis,deskripsi,status,keputusan,potongan,diputus_oleh,banding_alasan) VALUES
 ('SG-2026-024',6,6,'Alat rusak','Karet bawah kruk kanan sobek.','banding','Potong deposit Rp30.000 untuk ganti karet',30000,3,'Karet sudah aus sejak awal, terlihat di foto serah terima.');
INSERT INTO daftar_tunggu (alat_id,user_id) VALUES (1,8);
INSERT INTO notifikasi (user_id,judul,isi) VALUES
 (4,'Pengingat pengembalian','Kursi Roda Standar dikembalikan 4 hari lagi.'),
 (4,'Permintaan baru','Ani Yulianti ingin meminjam Walker Lipat selama 5 hari.'),
 (5,'Mekar Bersih','Kursi Roda Lipat Ringan sudah kembali. Lengkapi checklist Mekar Bersih.');
