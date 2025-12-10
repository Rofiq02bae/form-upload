-- ========================================
-- DATABASE SETUP UNTUK KELOMPOK 3
-- ========================================

-- 1. Buat Database
CREATE DATABASE IF NOT EXISTS kelompok3_db;
USE kelompok3_db;

-- 2. Buat Tabel Users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    nama_lengkap VARCHAR(100),
    alamat TEXT,
    nomor_hp VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Buat Tabel Files
CREATE TABLE IF NOT EXISTS files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_size BIGINT,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Insert Data Users (Password: 1234 untuk semua user)
-- Password di-hash menggunakan password_hash() PHP
INSERT INTO users (username, password, role, nama_lengkap) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Administrator'),
('user1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'User 1'),
('user2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'User 2'),
('user3', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'User 3');

-- 5. Verifikasi data
SELECT * FROM users;

-- ========================================
-- INFORMASI AKUN
-- ========================================
-- Username: admin  | Password: 1234 | Role: admin (Full Access + Dashboard)
-- Username: user1  | Password: 1234 | Role: user  (Hanya melihat file sendiri)
-- Username: user2  | Password: 1234 | Role: user  (Hanya melihat file sendiri)
-- Username: user3  | Password: 1234 | Role: user  (Hanya melihat file sendiri)
