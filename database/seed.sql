-- =====================================================================
-- Bantaran Kost - Seed Data
-- Jalankan SETELAH schema.sql.
-- Konfigurasi proyek: 1 lantai, 2 kamar (101 & 102), harga Rp800.000.
-- Akun seed: 1 resepsionis.
-- =====================================================================

USE bantaran_kost;

-- ---------------------------------------------------------------------
-- Akun resepsionis
--   email    : resepsionis@bantarankost.test
--   password : resepsionis123   (hash bcrypt di bawah)
-- ---------------------------------------------------------------------
INSERT INTO users (nama, email, password_hash, role) VALUES
('Resepsionis Bantaran Kost',
 'resepsionis@bantarankost.test',
 '$2y$10$IBx1C7BayPlU9bn/a1lRxOwFY0Yq22f9GYbuYTNgfSjS6Kp2gK9qW',
 'resepsionis');

-- ---------------------------------------------------------------------
-- Kamar (Lantai 1, 2 kamar, harga seragam Rp800.000)
-- ---------------------------------------------------------------------
INSERT INTO kamar (nomor_kamar, lantai, harga_bulanan, status, deskripsi, fasilitas, foto_path) VALUES
('101', 1, 800000, 'free',
 'Kamar standar lantai 1, dekat tangga.',
 JSON_ARRAY('Kasur', 'Lemari', 'Meja Belajar', 'Wi-Fi', 'Kamar Mandi Dalam'),
 'uploads/kamar/101.jpg'),
('102', 1, 800000, 'free',
 'Kamar standar lantai 1, dekat area parkir.',
 JSON_ARRAY('Kasur', 'Lemari', 'Meja Belajar', 'Wi-Fi', 'Kamar Mandi Dalam'),
 'uploads/kamar/102.jpg');
