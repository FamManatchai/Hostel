-- =====================================================
-- Hostel Monthly Room Booking System
-- Database Schema
-- =====================================================
CREATE DATABASE IF NOT EXISTS hostel_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hostel_db;

-- =====================================================
-- Table: rooms
-- =====================================================
CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(20) NOT NULL UNIQUE,
    floor INT NOT NULL DEFAULT 1,
    type ENUM('standard','deluxe','suite') NOT NULL DEFAULT 'standard',
    monthly_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    deposit_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    status ENUM('available','occupied','maintenance') NOT NULL DEFAULT 'available',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- Table: tenants
-- =====================================================
CREATE TABLE IF NOT EXISTS tenants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    id_card VARCHAR(20),
    start_date DATE,
    end_date DATE,
    payment_due_day TINYINT NOT NULL DEFAULT 1 COMMENT 'Day of month payment is due (1-28)',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL
);

-- =====================================================
-- Table: payments
-- =====================================================
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    room_id INT NOT NULL,
    type ENUM('deposit','monthly','other') NOT NULL DEFAULT 'monthly',
    amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    due_date DATE NOT NULL,
    paid_date DATE NULL,
    status ENUM('pending','paid','overdue','partial') NOT NULL DEFAULT 'pending',
    qr_ref VARCHAR(100),
    note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

-- =====================================================
-- Table: settings
-- =====================================================
CREATE TABLE IF NOT EXISTS settings (
    `key` VARCHAR(50) PRIMARY KEY,
    `value` TEXT
);

-- =====================================================
-- Default Settings
-- =====================================================
INSERT INTO settings (`key`, `value`) VALUES 
    ('hostel_name', 'หอพักสุขสันต์'),
    ('promptpay_number', '0812345678'),
    ('admin_username', 'admin'),
    ('admin_password', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
    ('currency', 'THB'),
    ('late_fee_per_day', '50')
ON DUPLICATE KEY UPDATE `key`=`key`;

-- Note: Default password is 'admin123'
-- Change via admin panel or update hash

-- =====================================================
-- Sample Data (optional - comment out for production)
-- =====================================================
INSERT INTO rooms (room_number, floor, type, monthly_price, deposit_amount, status, description) VALUES
    ('101', 1, 'standard', 3500.00, 7000.00, 'available', 'ห้องมาตรฐาน ชั้น 1 พร้อมเฟอร์นิเจอร์'),
    ('102', 1, 'standard', 3500.00, 7000.00, 'available', 'ห้องมาตรฐาน ชั้น 1 ห้องน้ำในตัว'),
    ('201', 2, 'deluxe', 5000.00, 10000.00, 'available', 'ห้องดีลักซ์ ชั้น 2 แอร์ กาต้มน้ำ ตู้เย็น'),
    ('202', 2, 'deluxe', 5000.00, 10000.00, 'available', 'ห้องดีลักซ์ ชั้น 2 วิวสวน'),
    ('301', 3, 'suite', 8000.00, 16000.00, 'available', 'ห้องสวีท ชั้น 3 ห้องนั่งเล่นแยก');
