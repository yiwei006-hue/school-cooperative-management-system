-- Database schema for School Cooperative Management System
-- Create database (uncomment if needed)
-- CREATE DATABASE IF NOT EXISTS school_coop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Select the database (required before creating tables)
USE school_coop;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    role ENUM('admin','teacher','student') NOT NULL DEFAULT 'teacher',
    is_protected TINYINT(1) NOT NULL DEFAULT 0,
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin account: username='admin', password='admin123'
INSERT INTO users (username, password_hash, full_name, role, is_protected, created_at, updated_at)
VALUES (
    'admin',
    '$2y$10$kvNI9UCNQujV7XXLwftbeu/pegodcXvTFzrUXDtZjdXZsWl7kbwBO',
    'Permanent Administrator',
    'admin',
    1,
    NOW(),
    NOW()
);

-- Sample teacher account: username='teacher1', password='teacher123'
INSERT INTO users (username, password_hash, full_name, role, is_protected, created_at, updated_at)
VALUES (
    'teacher1',
    '$2y$10$Gx7XQ3LIkB./xSNGuxGLl.wY.l8WpsDqjxLqjT1RkV7Zhm0tCiz3O',
    'Sample Teacher',
    'teacher',
    0,
    NOW(),
    NOW()
);

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    image_path VARCHAR(255) NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    stock_quantity INT NOT NULL DEFAULT 0,
    low_stock_threshold INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    class_name VARCHAR(50) NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_no VARCHAR(50) NOT NULL UNIQUE,
    sold_at DATETIME NOT NULL,
    cashier_id INT NOT NULL,
    student_id INT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash','transfer') NOT NULL DEFAULT 'cash',
    received_amount DECIMAL(10,2) NOT NULL,
    change_amount DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_sales_cashier FOREIGN KEY (cashier_id) REFERENCES users(id),
    CONSTRAINT fk_sales_student FOREIGN KEY (student_id) REFERENCES students(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sale_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    line_total DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_sale_items_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    CONSTRAINT fk_sale_items_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample products for testing
INSERT INTO products (product_code, name, description, price, stock_quantity, low_stock_threshold, is_active, created_at, updated_at)
VALUES
    ('P001', 'Notebook A4', 'Standard A4 size notebook, 80 pages', 3.50, 100, 20, 1, NOW(), NOW()),
    ('P002', 'Pen Blue', 'Blue ballpoint pen', 1.20, 200, 30, 1, NOW(), NOW()),
    ('P003', 'Pencil 2B', '2B graphite pencil', 0.80, 150, 25, 1, NOW(), NOW()),
    ('P004', 'Eraser', 'White rubber eraser', 0.50, 80, 15, 1, NOW(), NOW()),
    ('P005', 'Ruler 30cm', '30cm plastic ruler', 2.00, 60, 10, 1, NOW(), NOW()),
    ('P006', 'Calculator Basic', 'Basic scientific calculator', 15.00, 25, 5, 1, NOW(), NOW()),
    ('P007', 'Water Bottle', '500ml plastic water bottle', 5.50, 40, 8, 1, NOW(), NOW()),
    ('P008', 'Snack Bar', 'Chocolate snack bar', 2.50, 120, 20, 1, NOW(), NOW());

-- Sample student records
INSERT INTO students (student_id, name, class_name, created_at, updated_at)
VALUES
    ('S001', 'Ahmad bin Ali', '2K1', NOW(), NOW()),
    ('S002', 'Siti Nurhaliza', '2K1', NOW(), NOW()),
    ('S003', 'Muhammad Hafiz', '2K2', NOW(), NOW()),
    ('S004', 'Nurul Aina', '2K2', NOW(), NOW()),
    ('S005', 'Lee Wei Ming', '2K3', NOW(), NOW());
