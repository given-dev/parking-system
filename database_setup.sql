-- Parking System Database Setup

CREATE DATABASE IF NOT EXISTS parking_system;
USE parking_system;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    role ENUM('admin', 'attendant') DEFAULT 'attendant',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Parking Rates Table
CREATE TABLE IF NOT EXISTS parking_rates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_type VARCHAR(50) UNIQUE NOT NULL,
    hourly_rate DECIMAL(10, 2) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Parking Slots Table
CREATE TABLE IF NOT EXISTS parking_slots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slot_code VARCHAR(20) UNIQUE NOT NULL,
    slot_type VARCHAR(50) DEFAULT 'General',
    vehicle_type_id INT,
    status ENUM('available', 'occupied', 'maintenance') DEFAULT 'available',
    FOREIGN KEY (vehicle_type_id) REFERENCES parking_rates(id) ON DELETE SET NULL
);

-- 4. Parking Sessions Table
CREATE TABLE IF NOT EXISTS parking_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_no VARCHAR(30) UNIQUE NOT NULL,
    plate_number VARCHAR(20) NOT NULL,
    vehicle_type VARCHAR(50) NOT NULL,
    driver_name VARCHAR(100),
    driver_phone VARCHAR(20),
    slot_id INT,
    attendant_id INT,
    entry_time DATETIME NOT NULL,
    exit_time DATETIME,
    duration_minutes INT,
    amount_charged DECIMAL(10, 2) DEFAULT 0.00,
    payment_status ENUM('pending', 'paid') DEFAULT 'pending',
    payment_method VARCHAR(50),
    transaction_ref VARCHAR(100),
    ticket_missing BOOLEAN DEFAULT FALSE,
    approved_by INT,
    approval_note TEXT,
    status ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (slot_id) REFERENCES parking_slots(id),
    FOREIGN KEY (attendant_id) REFERENCES users(id),
    FOREIGN KEY (approved_by) REFERENCES users(id)
);

-- 5. Payments Table
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parking_session_id INT,
    amount DECIMAL(10, 2) NOT NULL,
    payment_method VARCHAR(50),
    transaction_ref VARCHAR(100),
    received_by INT,
    paid_at DATETIME NOT NULL,
    FOREIGN KEY (parking_session_id) REFERENCES parking_sessions(id),
    FOREIGN KEY (received_by) REFERENCES users(id)
);

-- 6. Audit Logs Table
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(255) NOT NULL,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Initial Data
INSERT IGNORE INTO users (full_name, username, password, role) VALUES 
('System Admin', 'admin', '$2y$10$b0Nr3EJeb8sluklMSEy7Iu2cNW4NDRmxr7mjbasxxFy3O6Lx2Rrre', 'admin'); -- password: 123456

INSERT IGNORE INTO parking_rates (vehicle_type, hourly_rate) VALUES 
('Car', 2000),
('Motorcycle', 1000),
('Truck', 5000),
('Bus', 4000);

-- Add some default slots
INSERT IGNORE INTO parking_slots (slot_code, status) VALUES 
('A1', 'available'), ('A2', 'available'), ('A3', 'available'), ('A4', 'available'), ('A5', 'available'),
('B1', 'available'), ('B2', 'available'), ('B3', 'available'), ('B4', 'available'), ('B5', 'available');
