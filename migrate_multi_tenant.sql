-- Migration to Multi-Tenant Architecture

-- 1. Create facilities table
CREATE TABLE IF NOT EXISTS facilities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    address TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert a default facility for existing data
INSERT INTO facilities (id, name, address) VALUES (1, 'Main Facility', 'Default System Address');

-- 2. Modify users table
ALTER TABLE users 
    ADD COLUMN facility_id INT NULL AFTER id,
    MODIFY COLUMN role ENUM('super_admin', 'admin', 'attendant') DEFAULT 'attendant',
    ADD FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE SET NULL;

-- Update existing users to belong to the default facility, except the first admin which becomes a super_admin
UPDATE users SET facility_id = 1;
UPDATE users SET role = 'super_admin', facility_id = NULL WHERE username = 'admin' LIMIT 1;

-- 3. Modify parking_rates table
ALTER TABLE parking_rates
    ADD COLUMN facility_id INT NOT NULL DEFAULT 1 AFTER id,
    ADD FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE CASCADE;

-- Drop unique index on vehicle_type if it exists to allow same vehicle types in different facilities
ALTER TABLE parking_rates DROP INDEX vehicle_type;
ALTER TABLE parking_rates ADD UNIQUE INDEX idx_facility_vehicle (facility_id, vehicle_type);

-- 4. Modify parking_slots table
ALTER TABLE parking_slots
    ADD COLUMN facility_id INT NOT NULL DEFAULT 1 AFTER id,
    ADD FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE CASCADE;

-- Drop unique index on slot_code if it exists
ALTER TABLE parking_slots DROP INDEX slot_code;
ALTER TABLE parking_slots ADD UNIQUE INDEX idx_facility_slot (facility_id, slot_code);

-- 5. Modify parking_sessions table
ALTER TABLE parking_sessions
    ADD COLUMN facility_id INT NOT NULL DEFAULT 1 AFTER id,
    ADD FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE CASCADE;

-- 6. Modify payments table
ALTER TABLE payments
    ADD COLUMN facility_id INT NOT NULL DEFAULT 1 AFTER id,
    ADD FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE CASCADE;

-- 7. Modify audit_logs table
ALTER TABLE audit_logs
    ADD COLUMN facility_id INT NOT NULL DEFAULT 1 AFTER id,
    ADD FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE CASCADE;
