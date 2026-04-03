-- Secure Online Medicine Ordering System Database Schema
-- Created for Musanze District, Rwanda

-- Create database
CREATE DATABASE IF NOT EXISTS medicine_ordering_system;
USE medicine_ordering_system;

-- Users table (patients and pharmacists)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('patient', 'pharmacist') NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Pharmacies table
CREATE TABLE pharmacies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    address TEXT NOT NULL,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    phone VARCHAR(20),
    email VARCHAR(100),
    pharmacist_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pharmacist_id) REFERENCES users(id)
);

-- Medicines table
CREATE TABLE medicines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    category VARCHAR(50),
    price DECIMAL(10, 2) NOT NULL,
    quantity_in_stock INT NOT NULL DEFAULT 0,
    manufacturer VARCHAR(100),
    expiry_date DATE,
    pharmacy_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pharmacy_id) REFERENCES pharmacies(id)
);

-- Prescriptions table
CREATE TABLE prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
    notes TEXT,
    verified_by INT,
    verified_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (verified_by) REFERENCES users(id)
);

-- Orders table
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    medicine_id INT NOT NULL,
    prescription_id INT,
    quantity INT NOT NULL,
    total_price DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'processing', 'ready', 'completed', 'cancelled') DEFAULT 'pending',
    order_notes TEXT,
    pharmacy_id INT,
    processed_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (medicine_id) REFERENCES medicines(id),
    FOREIGN KEY (prescription_id) REFERENCES prescriptions(id),
    FOREIGN KEY (pharmacy_id) REFERENCES pharmacies(id),
    FOREIGN KEY (processed_by) REFERENCES users(id)
);

-- Notifications table
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Order status history
CREATE TABLE order_status_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    status VARCHAR(50) NOT NULL,
    changed_by INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (changed_by) REFERENCES users(id)
);

-- Insert sample data
-- Sample pharmacist
INSERT INTO users (name, email, password, role, phone, address) VALUES 
('Dr. Jean Mugisha', 'jean@pharmacy.rw', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pharmacist', '+250788123456', 'Musanze District, Near Hospital');

-- Sample patients
INSERT INTO users (name, email, password, role, phone, address) VALUES 
('Marie Uwimana', 'marie@email.rw', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient', '+250788234567', 'Musanze Town'),
('Jean Baptiste', 'jeanb@email.rw', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient', '+250788345678', 'Kinigi Sector');

-- Sample pharmacy
INSERT INTO pharmacies (name, address, latitude, longitude, phone, email, pharmacist_id) VALUES 
('Musanze Central Pharmacy', 'Main Road, Musanze Town', -1.5278, 29.6344, '+250788123456', 'info@musanzepharmacy.rw', 1);

-- Sample medicines
INSERT INTO medicines (name, description, category, price, quantity_in_stock, manufacturer, pharmacy_id) VALUES 
('Paracetamol 500mg', 'Pain relief medication', 'Analgesic', 50.00, 100, 'Rwanda Pharma', 1),
('Amoxicillin 500mg', 'Antibiotic for bacterial infections', 'Antibiotic', 150.00, 50, 'Rwanda Pharma', 1),
('Ibuprofen 400mg', 'Anti-inflammatory pain medication', 'Analgesic', 75.00, 75, 'Rwanda Pharma', 1),
('Vitamin C 1000mg', 'Vitamin supplement', 'Supplement', 30.00, 200, 'Rwanda Pharma', 1),
('Antihistamine Tablets', 'Allergy relief medication', 'Antihistamine', 120.00, 40, 'Rwanda Pharma', 1);

-- Indexes for better performance
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_medicines_pharmacy ON medicines(pharmacy_id);
CREATE INDEX idx_orders_user ON orders(user_id);
CREATE INDEX idx_orders_medicine ON orders(medicine_id);
CREATE INDEX idx_prescriptions_user ON prescriptions(user_id);
CREATE INDEX idx_notifications_user ON notifications(user_id);
