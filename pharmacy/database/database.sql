-- Create database
CREATE DATABASE IF NOT EXISTS pharmacy_pos;
USE pharmacy_pos;

-- Users table (Admin & Cashiers)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    role ENUM('admin', 'cashier') DEFAULT 'cashier',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    barcode VARCHAR(50) UNIQUE,
    name VARCHAR(100) NOT NULL,
    category_id INT,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    cost DECIMAL(10,2) NOT NULL,
    quantity INT DEFAULT 0,
    min_stock INT DEFAULT 10,
    expiry_date DATE,
    requires_prescription BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Sales table
CREATE TABLE sales (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_no VARCHAR(50) UNIQUE NOT NULL,
    cashier_id INT NOT NULL,
    customer_name VARCHAR(100),
    customer_phone VARCHAR(20),
    subtotal DECIMAL(10,2) NOT NULL,
    discount DECIMAL(10,2) DEFAULT 0,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'momo') NOT NULL,
    payment_reference VARCHAR(100),
    sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cashier_id) REFERENCES users(id)
);

-- Sale items table
CREATE TABLE sale_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Insert default admin (username: admin, password: admin123)
INSERT INTO users (username, password, full_name, role) 
VALUES ('admin', MD5('admin123'), 'System Administrator', 'admin');

-- Insert sample categories
INSERT INTO categories (name, description) VALUES
('Antibiotics', 'Antibacterial medications'),
('Pain Relief', 'Pain management drugs'),
('Vitamins', 'Dietary supplements'),
('First Aid', 'First aid supplies'),
('Antimalarial', 'Malaria treatment drugs'),
('Blood Pressure', 'Hypertension medications');

-- Insert sample products
INSERT INTO products (barcode, name, category_id, price, cost, quantity, min_stock, expiry_date, requires_prescription) VALUES
('MED001', 'Paracetamol 500mg', 2, 5.99, 3.50, 100, 20, '2025-12-31', FALSE),
('MED002', 'Amoxicillin 250mg', 1, 15.99, 8.00, 50, 15, '2025-10-31', TRUE),
('MED003', 'Vitamin C 1000mg', 3, 12.99, 7.00, 75, 10, '2026-06-30', FALSE),
('MED004', 'Bandages Pack', 4, 4.99, 2.50, 200, 30, NULL, FALSE),
('MED005', 'Artemether/Lumefantrine', 5, 25.99, 15.00, 40, 10, '2025-08-31', TRUE),
('MED006', 'Amlodipine 5mg', 6, 18.99, 10.00, 60, 15, '2025-09-30', TRUE);