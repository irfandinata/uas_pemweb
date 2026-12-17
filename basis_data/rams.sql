-- RAMS — Recognition and Achievement Management System
-- Schema (spec section 9) + seed data for local testing.
--
-- Re-importing this file DROPS and recreates the four tables (all data is lost).
--
-- Test accounts (local testing only):
--   Tim Media : media@undiksha.ac.id  / Media#2026
--   Mahasiswa : irfan@undiksha.ac.id  / Mahasiswa#2026
--   Mahasiswa : dibya@undiksha.ac.id   / Mahasiswa#2026

CREATE DATABASE IF NOT EXISTS rams_5_b_sgr CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE rams_5_b_sgr;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS publikasi;
DROP TABLE IF EXISTS riwayat_verifikasi;
DROP TABLE IF EXISTS pengajuan;
DROP TABLE IF EXISTS pengguna;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE pengguna (
  id_pengguna INT AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap VARCHAR(150) NOT NULL,
  nomor_identitas VARCHAR(30) UNIQUE,
  surel VARCHAR(150) NOT NULL UNIQUE,
  kata_sandi VARCHAR(255) NOT NULL,
  peran ENUM('mahasiswa','media') NOT NULL,
  dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE pengajuan (
  id_pengajuan INT AUTO_INCREMENT PRIMARY KEY,
  id_pengguna INT NOT NULL,
  kategori ENUM('akademik','nonakademik') NOT NULL,
  subkategori VARCHAR(100) NOT NULL,
  judul VARCHAR(255) NOT NULL,
  nama_kegiatan VARCHAR(255) NOT NULL,
  penyelenggara VARCHAR(150) NOT NULL,
  tanggal_kegiatan DATE NOT NULL,
  lokasi VARCHAR(150),
  tingkat_kegiatan ENUM('institusi','kabupaten_kota',
    'provinsi','nasional','internasional') NOT NULL,
  capaian VARCHAR(150) NOT NULL,
  deskripsi TEXT NOT NULL,
  tautan_bukti VARCHAR(500),
  status ENUM('terkirim','tolak','terbit')
    NOT NULL DEFAULT 'terkirim',
  dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP,
  diubah_pada DATETIME DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY(id_pengguna) REFERENCES pengguna(id_pengguna)
) ENGINE=InnoDB;

CREATE TABLE riwayat_verifikasi (
  id_verifikasi INT AUTO_INCREMENT PRIMARY KEY,
  id_pengajuan INT NOT NULL,
  id_pemeriksa INT NOT NULL,
  keputusan ENUM('tolak','terbit') NOT NULL,
  catatan TEXT,
  diperiksa_pada DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(id_pengajuan)
    REFERENCES pengajuan(id_pengajuan),
  FOREIGN KEY(id_pemeriksa) REFERENCES pengguna(id_pengguna)
) ENGINE=InnoDB;

CREATE TABLE publikasi (
  id_publikasi INT AUTO_INCREMENT PRIMARY KEY,
  id_pengajuan INT NOT NULL,
  id_penerbit INT NOT NULL,
  media_publikasi ENUM('instagram','situs_web',
    'facebook','lainnya') NOT NULL,
  tautan_publikasi VARCHAR(500) NOT NULL,
  diterbitkan_pada DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(id_pengajuan)
    REFERENCES pengajuan(id_pengajuan),
  FOREIGN KEY(id_penerbit) REFERENCES pengguna(id_pengguna)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------------
-- Seed data
-- ---------------------------------------------------------------------------

INSERT INTO pengguna (id_pengguna, nama_lengkap, nomor_identitas, surel, kata_sandi, peran, dibuat_pada) VALUES
(1, 'Tim Media Prodi SI', NULL, 'media@undiksha.ac.id',
 '$2y$10$M9YKyg0RUlrGv2D.KmvMD.nPjeWZH8jM45t9gIvsUP4JnVUU4JX4u', 'media', '2026-09-01 08:00:00'),
(2, 'Irfandinata', '2515091020', 'irfan@undiksha.ac.id',
 '$2y$10$UKKO1T9nsVj/2bCQWqNZCurRzPCCN69kPC1bdmOcHbLj5SlWi1M2y', 'mahasiswa', '2026-09-02 09:15:00'),
(3, 'Dibya', '2515091071', 'dibya@undiksha.ac.id',
 '$2y$10$UKKO1T9nsVj/2bCQWqNZCurRzPCCN69kPC1bdmOcHbLj5SlWi1M2y', 'mahasiswa', '2026-09-03 10:30:00');

-- 1: terkirim, no decision yet      -> student may still edit / delete
-- 2: tolak with reason              -> student may fix and resubmit
-- 3: terkirim after a rejection     -> has history, no longer editable
-- 4: terbit with two links          -> locked for the student
-- 5: terbit (nonakademik, Siti)
-- 6: terkirim (nonakademik, Siti)
INSERT INTO pengajuan (id_pengajuan, id_pengguna, kategori, subkategori, judul, nama_kegiatan, penyelenggara,
  tanggal_kegiatan, lokasi, tingkat_kegiatan, capaian, deskripsi, tautan_bukti, status, dibuat_pada, diubah_pada) VALUES
(1, 2, 'akademik', 'Kompetisi pemrograman', 'Juara II Lomba Pemrograman Web',
 'Gemastik Regional 2026', 'Kemendikbudristek', '2026-10-12', 'Surabaya', 'provinsi', 'Juara II',
 'Membangun aplikasi web pemantauan kualitas air bersama dua anggota tim.',
 'https://example.org/sertifikat/gemastik-andi', 'terkirim', '2026-10-20 13:00:00', '2026-10-20 13:00:00'),
(2, 2, 'akademik', 'Karya tulis ilmiah', 'Finalis Lomba Karya Tulis Ilmiah Nasional',
 'LKTI Nasional Teknologi Hijau', 'Universitas Contoh', '2026-09-20', NULL, 'nasional', 'Finalis',
 'Makalah tentang pemanfaatan IoT untuk efisiensi energi kampus.',
 NULL, 'tolak', '2026-09-25 10:00:00', '2026-09-27 09:00:00'),
(3, 2, 'akademik', 'Desain UI/UX', 'Juara I Kompetisi Desain UI/UX',
 'UI/UX Challenge 2026', 'Himpunan Mahasiswa SI', '2026-08-15', 'Kampus Utama', 'institusi', 'Juara I',
 'Merancang ulang aplikasi layanan akademik mahasiswa.',
 'https://example.org/bukti/uiux-andi', 'terkirim', '2026-08-20 08:00:00', '2026-08-25 14:00:00'),
(4, 2, 'akademik', 'Olimpiade', 'Medali Perunggu Olimpiade Sains Nasional',
 'ONMIPA-PT 2026', 'Pusat Prestasi Nasional', '2026-07-05', 'Jakarta', 'nasional', 'Medali Perunggu',
 'Bidang komputer, babak final nasional.',
 'https://example.org/bukti/onmipa-andi', 'terbit', '2026-07-10 09:00:00', '2026-07-15 11:00:00'),
(5, 3, 'nonakademik', 'Olahraga', 'Juara I Bulu Tangkis Tunggal Putri',
 'Pekan Olahraga Mahasiswa Kota', 'Dispora Kota', '2026-06-18', 'GOR Kota', 'kabupaten_kota', 'Juara I',
 'Kategori tunggal putri, mewakili kampus.',
 NULL, 'terbit', '2026-06-22 10:00:00', '2026-06-24 16:00:00'),
(6, 3, 'nonakademik', 'Kewirausahaan', 'Juara III Business Plan Competition',
 'Business Plan Competition 2026', 'Inkubator Bisnis Kampus', '2026-11-08', 'Kampus Utama', 'institusi', 'Juara III',
 'Rencana usaha katering sehat berbasis langganan.',
 'https://example.org/bukti/bpc-siti', 'terkirim', '2026-11-10 12:00:00', '2026-11-10 12:00:00');

INSERT INTO riwayat_verifikasi (id_pengajuan, id_pemeriksa, keputusan, catatan, diperiksa_pada) VALUES
(2, 1, 'tolak', 'Tautan bukti pendukung belum dicantumkan dan deskripsi capaian kurang jelas.', '2026-09-27 09:00:00'),
(3, 1, 'tolak', 'Nama penyelenggara tidak sesuai dengan sertifikat.', '2026-08-22 10:00:00'),
(4, 1, 'terbit', NULL, '2026-07-15 11:00:00'),
(5, 1, 'terbit', NULL, '2026-06-24 16:00:00');

INSERT INTO publikasi (id_pengajuan, id_penerbit, media_publikasi, tautan_publikasi, diterbitkan_pada) VALUES
(4, 1, 'instagram', 'https://www.instagram.com/p/contoh-onmipa', '2026-07-15 11:00:00'),
(4, 1, 'situs_web', 'https://example.org/berita/onmipa-2026', '2026-07-16 08:00:00'),
(5, 1, 'situs_web', 'https://example.org/berita/porma-2026', '2026-06-24 16:00:00');
