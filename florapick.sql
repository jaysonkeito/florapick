-- FloraPick Flower Shop Management System
-- Database: florapick

CREATE DATABASE IF NOT EXISTS florapick CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE florapick;

-- Users table (admin + customer, role-based)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','customer') NOT NULL DEFAULT 'customer',
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Product categories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Flower products
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    image VARCHAR(255),
    is_available TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Orders
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    status ENUM('pending','confirmed','preparing','out_for_delivery','delivered','cancelled') DEFAULT 'pending',
    delivery_date DATE,
    delivery_address TEXT,
    special_note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Order items (supports custom bouquet notes)
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    customization TEXT,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Inventory log
CREATE TABLE inventory_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    change_qty INT NOT NULL,
    reason VARCHAR(255),
    logged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Calendar reminders (unique feature)
CREATE TABLE reminders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    occasion ENUM('birthday','anniversary','valentines','mothers_day','christmas','other') DEFAULT 'other',
    remind_date DATE NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- -----------------------------------------------
-- SEED DATA
-- -----------------------------------------------

INSERT INTO users (name, email, password, role) VALUES
('Admin Owner', 'admin@florapick.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Maria Santos', 'maria@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer'),
('John Dela Cruz', 'john@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer');
-- Default password for all: password

INSERT INTO categories (name) VALUES ('Roses'),('Bouquets'),('Tulips'),('Sunflowers'),('Mixed Arrangements');

INSERT INTO products (category_id, name, description, price, stock, image) VALUES
(1, 'Red Rose Dozen', 'Classic romantic red roses, fresh-cut and beautifully arranged.', 550.00, 30, 'red-rose.jpg'),
(1, 'Pink Rose Bouquet', 'Soft pink roses symbolizing gratitude and admiration.', 480.00, 25, 'pink-rose.jpg'),
(2, 'Sweetheart Bouquet', 'A romantic mix of roses and baby breath, perfect for anniversaries.', 750.00, 15, 'sweetheart.jpg'),
(3, 'Purple Tulip Set', 'Elegant purple tulips in a premium wrap.', 420.00, 20, 'tulip.jpg'),
(4, 'Sunshine Sunflowers', 'Bright sunflowers that spread joy and warmth.', 390.00, 35, 'sunflower.jpg'),
(5, 'Grand Mixed Arrangement', 'A luxurious arrangement of seasonal flowers in a vase.', 1200.00, 10, 'grand.jpg'),
(2, 'Custom Bridal Bouquet', 'Tailored to your dream wedding — choose your flowers and colors.', 1800.00, 5, 'bridal.jpg');

INSERT INTO orders (user_id, total, status, delivery_date, delivery_address, special_note) VALUES
(2, 550.00, 'delivered', '2025-04-10', '123 Mabolo St, Cebu City', 'Please include a card that says Happy Birthday!'),
(3, 1200.00, 'confirmed', '2025-05-15', '45 Escario St, Cebu City', NULL),
(2, 750.00, 'pending', '2025-05-20', '123 Mabolo St, Cebu City', 'Add extra baby breath please.');

INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES
(1, 1, 1, 550.00),
(2, 6, 1, 1200.00),
(3, 3, 1, 750.00);

INSERT INTO reminders (user_id, title, occasion, remind_date, notes) VALUES
(2, 'Mom Birthday', 'birthday', '2025-06-15', 'Get her favorite pink roses'),
(2, 'Wedding Anniversary', 'anniversary', '2025-07-22', 'Sweetheart bouquet + dinner reservation'),
(3, "Valentine's Day", 'valentines', '2026-02-14', 'Order red roses early!');
