-- Migrasi satu kali untuk database yang sudah dibuat sebelum master kecamatan/
-- tautan target pengaduan ditambahkan. Jalankan pada database aplikasi yang aktif.
CREATE TABLE IF NOT EXISTS kecamatan (
  id INT PRIMARY KEY AUTO_INCREMENT,
  nama_kecamatan VARCHAR(100) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT IGNORE INTO kecamatan (nama_kecamatan)
SELECT DISTINCT kecamatan FROM desa WHERE kecamatan <> '';

ALTER TABLE desa
  ADD CONSTRAINT fk_desa_kecamatan FOREIGN KEY (kecamatan)
  REFERENCES kecamatan(nama_kecamatan) ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE pengaduan
  ADD COLUMN desa_id INT DEFAULT NULL AFTER user_id,
  ADD COLUMN lkd_id INT DEFAULT NULL AFTER desa_id,
  ADD CONSTRAINT fk_pengaduan_desa FOREIGN KEY (desa_id) REFERENCES desa(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_pengaduan_lkd FOREIGN KEY (lkd_id) REFERENCES lkd(id) ON DELETE SET NULL;
