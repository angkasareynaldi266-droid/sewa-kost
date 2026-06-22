-- =====================================================================
-- Bantaran Kost - Database Schema
-- Sistem Manajemen Kos + Kontrol Akses Pintu (Face Recognition)
-- Target: MySQL 8 / MariaDB (XAMPP). Engine InnoDB, charset utf8mb4.
-- =====================================================================

-- Re-run bersih: hapus database lama sepenuhnya lalu buat ulang.
-- (menghindari konflik dengan struktur tabel lama / legacy)
DROP DATABASE IF EXISTS bantaran_kost;

CREATE DATABASE bantaran_kost
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE bantaran_kost;

-- ---------------------------------------------------------------------
-- users : akun login (penyewa, resepsionis, admin)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama          VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('penyewa','resepsionis','admin') NOT NULL DEFAULT 'penyewa',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- penyewa_profil : data diri sesuai KTP (diisi saat booking)
-- ---------------------------------------------------------------------
CREATE TABLE penyewa_profil (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED NOT NULL,
    nik           VARCHAR(20)  NULL,
    tanggal_lahir DATE         NULL,
    asal          VARCHAR(150) NULL,
    status        ENUM('mahasiswa','pekerja') NULL,
    PRIMARY KEY (id),
    KEY idx_profil_user (user_id),
    CONSTRAINT fk_profil_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- kamar : daftar kamar kos + status ketersediaan
-- ---------------------------------------------------------------------
CREATE TABLE kamar (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nomor_kamar   VARCHAR(10)  NOT NULL,
    lantai        TINYINT UNSIGNED NOT NULL DEFAULT 1,
    harga_bulanan INT UNSIGNED NOT NULL,
    status        ENUM('free','booked','full') NOT NULL DEFAULT 'free',
    deskripsi     VARCHAR(255) NULL,
    fasilitas     JSON         NULL,
    foto_path     VARCHAR(255) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_kamar_nomor (nomor_kamar)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- booking : pemesanan kamar (siklus status sewa)
-- ---------------------------------------------------------------------
CREATE TABLE booking (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NOT NULL,
    kamar_id        INT UNSIGNED NOT NULL,
    tanggal_booking DATE NOT NULL,
    tanggal_masuk   DATE NOT NULL,
    tanggal_selesai DATE NULL,
    status          ENUM('menunggu_pembayaran','menunggu_checkin','aktif','selesai','batal')
                        NOT NULL DEFAULT 'menunggu_pembayaran',
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_booking_user (user_id),
    KEY idx_booking_kamar (kamar_id),
    KEY idx_booking_status (status),
    CONSTRAINT fk_booking_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_booking_kamar FOREIGN KEY (kamar_id)
        REFERENCES kamar (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- pembayaran : simulasi pembayaran (dummy, tanpa gateway nyata)
-- ---------------------------------------------------------------------
CREATE TABLE pembayaran (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id       INT UNSIGNED NOT NULL,
    metode           ENUM('transfer','ewallet','qris') NOT NULL,
    jumlah           INT UNSIGNED NOT NULL,
    status           ENUM('pending','berhasil','gagal') NOT NULL DEFAULT 'pending',
    waktu_transaksi  TIMESTAMP NULL,
    kode_booking     VARCHAR(30) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_bayar_booking (booking_id),
    UNIQUE KEY uq_bayar_kode (kode_booking),
    CONSTRAINT fk_bayar_booking FOREIGN KEY (booking_id)
        REFERENCES booking (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- wajah : penyimpanan embedding 128-dim (JSON array float)
-- tipe: referensi_online (registrasi) / final_verified (saat check-in)
-- ---------------------------------------------------------------------
CREATE TABLE wajah (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    booking_id INT UNSIGNED NULL,
    embedding  JSON NOT NULL,
    tipe       ENUM('referensi_online','final_verified') NOT NULL,
    pose       VARCHAR(30) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_wajah_user (user_id),
    KEY idx_wajah_booking (booking_id),
    KEY idx_wajah_tipe (tipe),
    CONSTRAINT fk_wajah_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_wajah_booking FOREIGN KEY (booking_id)
        REFERENCES booking (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- akses_log : audit setiap percobaan akses (resepsionis / pintu)
-- ---------------------------------------------------------------------
CREATE TABLE akses_log (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NULL,
    kamar_id        INT UNSIGNED NULL,
    lokasi          ENUM('resepsionis','pintu') NOT NULL,
    hasil           ENUM('granted','denied') NOT NULL,
    jarak_euclidean DECIMAL(8,6) NULL,
    alasan          VARCHAR(255) NULL,
    waktu           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_log_user (user_id),
    KEY idx_log_kamar (kamar_id),
    KEY idx_log_waktu (waktu),
    CONSTRAINT fk_log_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_log_kamar FOREIGN KEY (kamar_id)
        REFERENCES kamar (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
