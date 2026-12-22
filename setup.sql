-- Skema lengkap untuk instalasi database baru.
CREATE DATABASE IF NOT EXISTS dpmd_app_2_test;
USE dpmd_app_2_test;

-- Akun dan peran yang digunakan config/login.php serta halaman administrasi.
CREATE TABLE IF NOT EXISTS users (
  id INT PRIMARY KEY AUTO_INCREMENT,
  username VARCHAR(50) UNIQUE NOT NULL,
  email VARCHAR(100) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  nama_lengkap VARCHAR(100) NOT NULL,
  role ENUM('admin', 'user') DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Akun contoh untuk lingkungan lokal; password disimpan sebagai hash.
INSERT IGNORE INTO users (username, email, password, nama_lengkap, role) VALUES
('admin', 'admin@kuningan.go.id', '$2y$10$v3rHEE.10OMrFcEEOiiTG.c5Lyusu1bdV8mI3uZqFL2M9IqGnZCwS', 'Administrator LKD', 'admin'),
('user1', 'user1@kuningan.go.id', '$2y$10$v3rHEE.10OMrFcEEOiiTG.c5Lyusu1bdV8mI3uZqFL2M9IqGnZCwS', 'User Test 1', 'user');

-- Kecamatan adalah induk data desa dan dicatat sebelum desa/LKD.
CREATE TABLE IF NOT EXISTS kecamatan (
  id INT PRIMARY KEY AUTO_INCREMENT,
  nama_kecamatan VARCHAR(100) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT IGNORE INTO kecamatan (nama_kecamatan) VALUES
('Kuningan'), ('Cigugur'), ('Cipicung');

-- Data wilayah menjadi induk LKD; penghapusan desa menghapus LKD terkait.
CREATE TABLE IF NOT EXISTS desa (
  id INT PRIMARY KEY AUTO_INCREMENT,
  nama_desa VARCHAR(100) NOT NULL,
  kecamatan VARCHAR(100) NOT NULL,
  lengkap TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_desa (nama_desa, kecamatan),
  CONSTRAINT fk_desa_kecamatan FOREIGN KEY (kecamatan) REFERENCES kecamatan(nama_kecamatan)
    ON UPDATE CASCADE ON DELETE RESTRICT
);

-- Tautan Google Maps yang ditampilkan pada halaman pemetaan per kecamatan.
CREATE TABLE IF NOT EXISTS peta_kecamatan (
  id INT PRIMARY KEY AUTO_INCREMENT,
  kecamatan VARCHAR(100) NOT NULL,
  url VARCHAR(2048) NOT NULL
);

-- Unit organisasi kemasyarakatan yang menjadi sumber ringkasan LKD di dashboard.
CREATE TABLE IF NOT EXISTS lkd (
  id INT PRIMARY KEY AUTO_INCREMENT,
  desa_id INT NOT NULL,
  jenis ENUM('RT', 'RW', 'PKK', 'Posyandu', 'LPM', 'Karang Taruna') NOT NULL,
  status ENUM('aktif', 'tidak_aktif') NOT NULL DEFAULT 'aktif',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_lkd (desa_id, jenis),
  CONSTRAINT fk_lkd_desa FOREIGN KEY (desa_id) REFERENCES desa(id) ON DELETE CASCADE
);

-- Program yang diringkas pada beranda dan dirinci di pages/program.php.
CREATE TABLE IF NOT EXISTS program_lkd (
  id INT PRIMARY KEY AUTO_INCREMENT,
  nama_program VARCHAR(255) NOT NULL,
  jumlah_desa INT NOT NULL DEFAULT 0,
  status VARCHAR(50) NOT NULL DEFAULT 'Berjalan',
  ikon VARCHAR(50) NOT NULL DEFAULT 'bi-people',
  UNIQUE KEY uq_program (nama_program)
);

-- Informasi berita untuk pratinjau beranda dan pages/berita.php.
CREATE TABLE IF NOT EXISTS berita (
  id INT PRIMARY KEY AUTO_INCREMENT,
  judul VARCHAR(255) NOT NULL,
  tanggal DATE NOT NULL,
  ringkasan TEXT DEFAULT NULL,
  url VARCHAR(2048) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_berita (judul, tanggal)
);

-- Agregat kegiatan bulanan per jenis LKD untuk grafik, monitoring, dan statistik.
CREATE TABLE IF NOT EXISTS kegiatan_lkd (
  id INT PRIMARY KEY AUTO_INCREMENT,
  jenis ENUM('RT', 'RW', 'PKK', 'Posyandu', 'LPM', 'Karang Taruna') NOT NULL,
  bulan TINYINT NOT NULL,
  tahun YEAR NOT NULL,
  jumlah INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_kegiatan (jenis, bulan, tahun)
);

-- Indikator yang ditampilkan pada kartu statistik dan halaman monitoring.
CREATE TABLE IF NOT EXISTS indikator_kinerja (
  id INT PRIMARY KEY AUTO_INCREMENT,
  nama VARCHAR(100) NOT NULL,
  nilai DECIMAL(5, 2) NOT NULL,
  status VARCHAR(50) NOT NULL,
  ikon VARCHAR(50) NOT NULL,
  warna VARCHAR(30) NOT NULL,
  UNIQUE KEY uq_indikator (nama)
);

-- Pendanaan ditautkan ke program; nama_program opsional dipertahankan untuk catatan lama.
CREATE TABLE IF NOT EXISTS pendanaan_lkd (
  id INT PRIMARY KEY AUTO_INCREMENT,
  program_id INT NOT NULL,
  nama_program VARCHAR(255) DEFAULT NULL,
  sumber_dana VARCHAR(150) NOT NULL,
  jumlah_anggaran DECIMAL(15, 2) NOT NULL DEFAULT 0,
  tahun YEAR NOT NULL,
  status ENUM('direncanakan', 'aktif', 'selesai') NOT NULL DEFAULT 'direncanakan',
  keterangan TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pendanaan_lkd_program_id (program_id),
  CONSTRAINT fk_pendanaan_lkd_program FOREIGN KEY (program_id) REFERENCES program_lkd(id)
    ON UPDATE CASCADE ON DELETE RESTRICT
);

-- Aspirasi pengguna dan tindak lanjut admin; relasi pengguna boleh kosong setelah akun dihapus.
CREATE TABLE IF NOT EXISTS pengaduan (
  id INT PRIMARY KEY AUTO_INCREMENT,
  user_id INT DEFAULT NULL,
  desa_id INT DEFAULT NULL,
  lkd_id INT DEFAULT NULL,
  judul VARCHAR(150) NOT NULL,
  kategori VARCHAR(50) NOT NULL,
  isi TEXT NOT NULL,
  status ENUM('baru', 'diproses', 'selesai') NOT NULL DEFAULT 'baru',
  respon_admin TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_pengaduan_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_pengaduan_desa FOREIGN KEY (desa_id) REFERENCES desa(id) ON DELETE SET NULL,
  CONSTRAINT fk_pengaduan_lkd FOREIGN KEY (lkd_id) REFERENCES lkd(id) ON DELETE SET NULL
);

-- Sampel minimal agar halaman dashboard berisi data setelah instalasi lokal.
INSERT IGNORE INTO desa (nama_desa, kecamatan, lengkap) VALUES
('Kuningan', 'Kuningan', 1), ('Cigugur', 'Cigugur', 1), ('Cipicung', 'Cipicung', 0);

INSERT IGNORE INTO lkd (desa_id, jenis, status) VALUES
(1, 'RT', 'aktif'), (1, 'RW', 'aktif'), (1, 'PKK', 'aktif'),
(2, 'RT', 'aktif'), (2, 'RW', 'aktif'), (2, 'Posyandu', 'aktif'),
(3, 'RT', 'tidak_aktif'), (3, 'LPM', 'aktif'), (3, 'Karang Taruna', 'aktif');

INSERT IGNORE INTO program_lkd (nama_program, jumlah_desa, status, ikon) VALUES
('Pemberdayaan Keluarga & Masyarakat', 3, 'Berjalan', 'bi-people'),
('Gotong Royong & Lingkungan', 2, 'Berjalan', 'bi-tree'),
('Kesehatan & Posyandu', 2, 'Berjalan', 'bi-heart-pulse'),
('Kepemudaan & Olahraga', 1, 'Berjalan', 'bi-trophy'),
('Ekonomi & Kewirausahaan', 1, 'Berjalan', 'bi-shop');

INSERT IGNORE INTO kegiatan_lkd (jenis, bulan, tahun, jumlah) VALUES
('RT', 1, 2025, 180), ('RT', 2, 2025, 320), ('RT', 3, 2025, 480), ('RT', 4, 2025, 680), ('RT', 5, 2025, 560), ('RT', 6, 2025, 1040),
('RW', 1, 2025, 150), ('RW', 2, 2025, 260), ('RW', 3, 2025, 400), ('RW', 4, 2025, 520), ('RW', 5, 2025, 620), ('RW', 6, 2025, 780),
('PKK', 1, 2025, 120), ('PKK', 2, 2025, 220), ('PKK', 3, 2025, 340), ('PKK', 4, 2025, 460), ('PKK', 5, 2025, 500), ('PKK', 6, 2025, 620),
('Posyandu', 1, 2025, 100), ('Posyandu', 2, 2025, 180), ('Posyandu', 3, 2025, 300), ('Posyandu', 4, 2025, 360), ('Posyandu', 5, 2025, 400), ('Posyandu', 6, 2025, 470),
('LPM', 1, 2025, 80), ('LPM', 2, 2025, 130), ('LPM', 3, 2025, 190), ('LPM', 4, 2025, 220), ('LPM', 5, 2025, 250), ('LPM', 6, 2025, 330),
('Karang Taruna', 1, 2025, 60), ('Karang Taruna', 2, 2025, 90), ('Karang Taruna', 3, 2025, 130), ('Karang Taruna', 4, 2025, 150), ('Karang Taruna', 5, 2025, 170), ('Karang Taruna', 6, 2025, 220);

INSERT IGNORE INTO indikator_kinerja (nama, nilai, status, ikon, warna) VALUES
('Partisipasi Masyarakat', 78.40, 'Tinggi', 'bi-people-fill', 'blue'),
('Kualitas Kelembagaan', 72.60, 'Baik', 'bi-award-fill', 'green'),
('Keterlaksanaan Program', 81.20, 'Sangat Baik', 'bi-clipboard2-check-fill', 'teal'),
('Dampak terhadap Masyarakat', 76.80, 'Baik', 'bi-people-fill', 'amber');