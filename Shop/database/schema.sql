-- ============================================================
-- Textile Shop Billing App - Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS textile_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE textile_shop;

-- Settings Table
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shop_name VARCHAR(255) NOT NULL DEFAULT 'Textile Shop',
    shop_address TEXT,
    shop_phone VARCHAR(20),
    shop_email VARCHAR(100),
    shop_gst VARCHAR(20),
    currency_symbol VARCHAR(5) DEFAULT '₹',
    invoice_prefix VARCHAR(10) DEFAULT 'INV',
    invoice_counter INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Taxes Table
CREATE TABLE IF NOT EXISTS taxes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    type ENUM('GST', 'IGST', 'NONE') DEFAULT 'GST',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products Table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    category VARCHAR(100),
    sku VARCHAR(50),
    unit ENUM('Pcs', 'Meter', 'Kg', 'Yard', 'Roll') DEFAULT 'Meter',
    rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    stock DECIMAL(10,2) DEFAULT 0.00,
    tax_id INT,
    description TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tax_id) REFERENCES taxes(id) ON DELETE SET NULL
);

-- Customers Table
CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    gstin VARCHAR(20),
    balance DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Invoices Table
CREATE TABLE IF NOT EXISTS invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_no VARCHAR(50) NOT NULL UNIQUE,
    customer_id INT,
    customer_name VARCHAR(255),
    customer_phone VARCHAR(20),
    invoice_date DATE NOT NULL,
    subtotal DECIMAL(10,2) DEFAULT 0.00,
    discount_type ENUM('%', '₹') DEFAULT '%',
    discount_value DECIMAL(10,2) DEFAULT 0.00,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    tax_total DECIMAL(10,2) DEFAULT 0.00,
    grand_total DECIMAL(10,2) DEFAULT 0.00,
    notes TEXT,
    payment_mode ENUM('Cash', 'UPI', 'Card', 'Credit') DEFAULT 'Cash',
    status ENUM('paid', 'unpaid', 'partial') DEFAULT 'paid',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
);

-- Invoice Items Table
CREATE TABLE IF NOT EXISTS invoice_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_id INT NOT NULL,
    product_id INT,
    product_name VARCHAR(255) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
    unit VARCHAR(20) DEFAULT 'Pcs',
    rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    tax_id INT,
    tax_name VARCHAR(50),
    tax_rate DECIMAL(5,2) DEFAULT 0.00,
    tax_amount DECIMAL(10,2) DEFAULT 0.00,
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
    FOREIGN KEY (tax_id) REFERENCES taxes(id) ON DELETE SET NULL
);

-- ============================================================
-- Seed Data
-- ============================================================

-- Insert default settings
INSERT INTO settings (shop_name, shop_address, shop_phone, shop_email, shop_gst)
VALUES ('Shree Textile', '123, Cloth Market, Gandhi Road, Ahmedabad - 380001', '+91 98765 43210', 'shreeatextile@gmail.com', '24AABCS1234N1Z5')
ON DUPLICATE KEY UPDATE id=id;

-- Insert default taxes
INSERT INTO taxes (name, rate, type) VALUES
('No Tax', 0.00, 'NONE'),
('GST 5%', 5.00, 'GST'),
('GST 12%', 12.00, 'GST'),
('GST 18%', 18.00, 'GST'),
('GST 28%', 28.00, 'GST'),
('IGST 5%', 5.00, 'IGST'),
('IGST 12%', 12.00, 'IGST'),
('IGST 18%', 18.00, 'IGST'),
('IGST 28%', 28.00, 'IGST');

-- Insert sample products
INSERT INTO products (name, category, unit, rate, stock, tax_id) VALUES
('Cotton Fabric', 'Cotton', 'Meter', 120.00, 500, 2),
('Silk Fabric', 'Silk', 'Meter', 850.00, 200, 3),
('Polyester Fabric', 'Synthetic', 'Meter', 75.00, 1000, 2),
('Denim Fabric', 'Denim', 'Meter', 180.00, 350, 3),
('Linen Fabric', 'Linen', 'Meter', 220.00, 150, 3),
('Chiffon Fabric', 'Synthetic', 'Meter', 320.00, 250, 3),
('Velvet Fabric', 'Velvet', 'Meter', 550.00, 100, 4),
('Georgette Fabric', 'Synthetic', 'Meter', 280.00, 180, 3),
('Wool Fabric', 'Wool', 'Meter', 680.00, 80, 4),
('Satin Fabric', 'Synthetic', 'Meter', 420.00, 120, 3),
('Plain T-Shirt', 'Readymade', 'Pcs', 250.00, 200, 2),
('Formal Shirt', 'Readymade', 'Pcs', 580.00, 100, 3),
('Cotton Thread', 'Accessories', 'Roll', 45.00, 500, 1),
('Elastic Band 1in', 'Accessories', 'Meter', 8.00, 1000, 1),
('Buttons (Pack)', 'Accessories', 'Pcs', 25.00, 300, 1);

-- Insert sample customers
INSERT INTO customers (name, phone, email, address) VALUES
('Walk-in Customer', '', '', ''),
('Raj Traders', '9876543210', 'raj@traders.com', 'Shop No. 12, Market Road'),
('Priya Garments', '8765432109', 'priya@garments.com', '45, Textile Hub, Surat'),
('Kumar Fabrics', '7654321098', 'kumar@fabrics.com', '78, Cloth Lane, Mumbai');
