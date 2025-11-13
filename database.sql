-- สร้างฐานข้อมูล
CREATE DATABASE IF NOT EXISTS autoparts_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE autoparts_db;

-- ตาราง users (ผู้ใช้งาน)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ตาราง categories (หมวดหมู่สินค้า - Catalog)
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ตาราง products (สินค้า/อะไหล่)
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_code TEXT NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    category_id INT,
    price DECIMAL(10,2) NOT NULL DEFAULT 0,
    stock_quantity INT DEFAULT 0,
    oc_quantity INT DEFAULT 0,
    bo_quantity INT DEFAULT 0,
    min_stock INT DEFAULT 10,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- ตาราง oc_transactions (ประวัติการเพิ่ม OC)
CREATE TABLE oc_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    delivery_date DATE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ตาราง invoice_transactions (ประวัติการเพิ่ม Invoice)
CREATE TABLE invoice_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ตาราง activity_logs (ประวัติการใช้งาน)
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    username VARCHAR(50) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    action_type VARCHAR(50) NOT NULL,
    action_detail TEXT NOT NULL,
    table_name VARCHAR(50),
    record_id INT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- เพิ่มข้อมูลผู้ใช้
INSERT INTO users (username, password, full_name, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ผู้ดูแลระบบ', 'admin'),
('user1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'พนักงานขาย', 'user');
-- รหัสผ่านทั้งหมดคือ: password

-- เพิ่มหมวดหมู่
INSERT INTO categories (category_name, description) VALUES
('เครื่องยนต์', 'อะไหล่เครื่องยนต์และระบบส่งกำลัง'),
('ช่วงล่าง', 'อะไหล่ช่วงล่างและระบบกันสะเทือน'),
('ไฟฟ้า', 'อุปกรณ์ไฟฟ้าและอิเล็กทรอนิกส์'),
('เบรก', 'ระบบเบรกและชิ้นส่วน'),
('ตัวถัง', 'อะไหล่ตัวถังและกระจก');

-- เพิ่มสินค้า
INSERT INTO products (product_code, product_name, category_id, price, stock_quantity, oc_quantity, bo_quantity, min_stock, description) VALUES
('ENG-001', 'กรองน้ำมันเครื่อง Toyota', 1, 150.00, 50, 0, 0, 10, 'กรองน้ำมันเครื่องสำหรับรถยนต์ Toyota'),
('ENG-002', 'หม้อน้ำ Honda Civic', 1, 2500.00, 15, 0, 0, 5, 'หม้อน้ำสำหรับ Honda Civic'),
('SUS-001', 'โช๊คอัพหน้า Isuzu', 2, 1800.00, 20, 0, 0, 5, 'โช๊คอัพหน้าสำหรับ Isuzu D-Max'),
('ELC-001', 'แบตเตอรี่ 12V 60Ah', 3, 2200.00, 30, 0, 0, 8, 'แบตเตอรี่รถยนต์ทั่วไป'),
('BRK-001', 'ผ้าเบรกหน้า Mazda', 4, 850.00, 40, 0, 0, 10, 'ผ้าเบรกหน้าสำหรับ Mazda 3'),
('BDY-001', 'กระจกมองข้าง Toyota Vios', 5, 1200.00, 12, 0, 0, 5, 'กระจกมองข้างขวาพร้อมมอเตอร์');
