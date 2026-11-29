-- ============================================
-- KRIDAYA – Database Schema Khusus InfinityFree / cPanel
-- (Tanpa CREATE DATABASE / USE agar tidak error #1044 saat Import)
-- Cara pakai: Pilih database kamu di phpMyAdmin InfinityFree -> tab Import -> pilih file ini
-- ============================================

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  no_wa VARCHAR(30) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('event', 'sponsor') NOT NULL,
  otp_code VARCHAR(6) DEFAULT NULL,
  otp_verified TINYINT(1) DEFAULT 0,
  verification_status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
  plan ENUM('free', 'pro') DEFAULT 'free',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  nama_event VARCHAR(180) NOT NULL,
  kategori VARCHAR(80) NOT NULL,
  lokasi VARCHAR(120) NOT NULL,
  deskripsi TEXT NOT NULL,
  organisasi VARCHAR(150) NOT NULL,
  sosial_media VARCHAR(255) DEFAULT NULL,
  file_izin VARCHAR(255) DEFAULT NULL,
  file_kepanitiaan VARCHAR(255) DEFAULT NULL,
  file_rab VARCHAR(255) DEFAULT NULL,
  file_proposal VARCHAR(255) DEFAULT NULL,
  file_dokumentasi VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sponsors (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  nama_usaha VARCHAR(180) NOT NULL,
  kategori VARCHAR(80) NOT NULL,
  tahun_berdiri YEAR DEFAULT NULL,
  lokasi VARCHAR(120) NOT NULL,
  deskripsi TEXT NOT NULL,
  nib VARCHAR(30) NOT NULL,
  file_nib VARCHAR(255) DEFAULT NULL,
  website VARCHAR(255) DEFAULT NULL,
  jenis_sponsorship VARCHAR(255) DEFAULT NULL,
  rating DECIMAL(2,1) DEFAULT 5.0,
  total_kerjasama INT DEFAULT 0,
  is_verified TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS wishlists (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  sponsor_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_wishlist (event_id, sponsor_id),
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  FOREIGN KEY (sponsor_id) REFERENCES sponsors(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS matches (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  sponsor_id INT NOT NULL,
  match_score INT DEFAULT 0,
  alasan_cocok VARCHAR(255) DEFAULT NULL,
  status ENUM('pending', 'matched', 'rejected', 'expired') DEFAULT 'pending',
  approve_deadline DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  FOREIGN KEY (sponsor_id) REFERENCES sponsors(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  match_id INT NOT NULL,
  sender_id INT NOT NULL,
  isi_pesan TEXT,
  file_url VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS demo_chat_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room VARCHAR(80) NOT NULL,
  sender_role ENUM('event', 'sponsor') NOT NULL,
  sender_name VARCHAR(120) NOT NULL,
  isi_pesan TEXT,
  file_name VARCHAR(255) DEFAULT NULL,
  file_url VARCHAR(255) DEFAULT NULL,
  file_size VARCHAR(40) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS milestones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  match_id INT NOT NULL,
  mou_number VARCHAR(80) DEFAULT NULL,
  mou_signed_event TINYINT(1) DEFAULT 0,
  mou_signed_sponsor TINYINT(1) DEFAULT 0,
  nilai_kesepakatan BIGINT DEFAULT 0,
  deadline_pemenuhan DATE DEFAULT NULL,
  aset_sponsor_url VARCHAR(255) DEFAULT NULL,
  bukti_event_url VARCHAR(255) DEFAULT NULL,
  status ENUM('negosiasi', 'mou_signed', 'pemenuhan', 'selesai') DEFAULT 'negosiasi',
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  match_id INT NOT NULL,
  valuasi_event BIGINT DEFAULT 0,
  valuasi_sponsor BIGINT DEFAULT 0,
  roi_multiplier DECIMAL(4,2) DEFAULT 1.00,
  peserta_hadir INT DEFAULT 0,
  rating_event TINYINT DEFAULT NULL,
  rating_sponsor TINYINT DEFAULT NULL,
  ulasan_event TEXT,
  ulasan_sponsor TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data contoh sponsor terverifikasi
INSERT INTO users (nama, email, no_wa, password_hash, role, otp_verified, verification_status) VALUES
('Budi Santoso', 'sponsor@foodnest.id', '082112345678', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'sponsor', 1, 'verified'),
('Andi Tech', 'partnership@techspace.co', '081212345678', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'sponsor', 1, 'verified'),
('Sari Batik', 'collab@batikraft.id', '085612345678', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'sponsor', 1, 'verified');

INSERT INTO sponsors (user_id, nama_usaha, kategori, tahun_berdiri, lokasi, deskripsi, nib, website, jenis_sponsorship, rating, total_kerjasama, is_verified) VALUES
(1, 'FoodNest Indonesia', 'F&B', 2019, 'Jawa Barat', 'Platform kuliner lokal yang aktif mensponsori event mahasiswa di Jawa Barat.', '1234567890123', 'foodnest.id', 'Produk/Sampling,Branding,Media Partner', 4.8, 12, 1),
(2, 'TechSpace Co.', 'Teknologi', 2018, 'DKI Jakarta', 'Menyediakan solusi teknologi untuk mahasiswa dan startup. Fokus pada seminar IT dan kompetisi.', '2345678901234', 'techspace.co', 'Cash Sponsor,Produk Tech,Workshop', 4.6, 8, 1),
(3, 'BatiKraft Studio', 'Fashion', 2020, 'DI Yogyakarta', 'Brand fashion batik modern untuk anak muda. Cocok untuk event budaya, festival, dan pameran kreatif.', '3456789012345', 'batikraft.id', 'Produk Fashion,Branding,Endorsement', 4.9, 5, 1);
