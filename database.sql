-- Database: banksampah
-- Sistem Bank Sampah Database Schema

CREATE DATABASE IF NOT EXISTS banksampah CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE banksampah;

-- Table: users (Pengguna)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    no_telp VARCHAR(20),
    alamat TEXT,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: lokasi_bank_sampah (Lokasi Bank Sampah)
CREATE TABLE IF NOT EXISTS lokasi_bank_sampah (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    alamat TEXT NOT NULL,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    deskripsi TEXT,
    no_telp VARCHAR(20),
    jam_operasional VARCHAR(100),
    status ENUM('aktif', 'tidak_aktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: pemesanan_mobil (Pemesanan Mobil Pengangkut)
CREATE TABLE IF NOT EXISTS pemesanan_mobil (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    lokasi_id INT,
    alamat_pengambilan TEXT NOT NULL,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    tanggal_pengambilan DATE NOT NULL,
    waktu_pengambilan TIME NOT NULL,
    jenis_sampah VARCHAR(100),
    estimasi_berat DECIMAL(10, 2),
    catatan TEXT,
    status ENUM('pending', 'dikonfirmasi', 'dalam_perjalanan', 'selesai', 'dibatalkan') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (lokasi_id) REFERENCES lokasi_bank_sampah(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: jadwal_pengangkutan (Jadwal Pengangkutan)
CREATE TABLE IF NOT EXISTS jadwal_pengangkutan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pemesanan_id INT NOT NULL,
    tanggal DATE NOT NULL,
    waktu TIME NOT NULL,
    driver_nama VARCHAR(100),
    no_kendaraan VARCHAR(20),
    status ENUM('terjadwal', 'berlangsung', 'selesai', 'dibatalkan') DEFAULT 'terjadwal',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pemesanan_id) REFERENCES pemesanan_mobil(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: pembayaran (Sistem Pembayaran)
CREATE TABLE IF NOT EXISTS pembayaran (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pemesanan_id INT NOT NULL,
    jumlah DECIMAL(10, 2) NOT NULL,
    metode_pembayaran ENUM('tunai', 'transfer', 'e_wallet') DEFAULT 'tunai',
    status ENUM('pending', 'lunas', 'gagal') DEFAULT 'pending',
    bukti_pembayaran VARCHAR(255),
    tanggal_pembayaran TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pemesanan_id) REFERENCES pemesanan_mobil(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin user (password: admin123)
INSERT INTO users (nama, email, password, role) VALUES 
('Administrator', 'admin@banksampah.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert sample waste bank locations in Medan
INSERT INTO lokasi_bank_sampah (nama, alamat, latitude, longitude, deskripsi, no_telp, jam_operasional) VALUES
('Bank Sampah Medan Selayang', 'Jl. Gatot Subroto No. 123, Medan Selayang, Medan', 3.5952, 98.6722, 'Bank sampah terpadu dengan fasilitas lengkap', '081234567890', '08:00 - 17:00'),
('Bank Sampah Medan Helvetia', 'Jl. Sisingamangaraja No. 45, Medan Helvetia, Medan', 3.5842, 98.6823, 'Bank sampah ramah lingkungan', '081234567891', '08:00 - 16:00'),
('Bank Sampah Medan Polonia', 'Jl. Jend. Sudirman No. 78, Medan Polonia, Medan', 3.5734, 98.6912, 'Bank sampah dengan sistem modern', '081234567892', '09:00 - 17:00'),
('Bank Sampah Medan Deli', 'Jl. Gatot Subroto Km 5, Medan Deli, Medan', 3.6123, 98.6534, 'Bank sampah terbesar di Medan', '081234567893', '07:00 - 18:00'),
('Bank Sampah Medan Baru', 'Jl. Letda Sujono No. 12, Medan Baru, Medan', 3.6012, 98.6645, 'Bank sampah dengan layanan cepat', '081234567894', '08:00 - 17:00');

