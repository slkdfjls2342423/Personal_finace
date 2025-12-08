-- Tạo database
CREATE DATABASE IF NOT EXISTS personal_finance;
USE personal_finance;

-- Bảng người dùng
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
);

-- Bảng danh mục
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    name VARCHAR(50) NOT NULL,
    type ENUM('income', 'expense') NOT NULL,
    color VARCHAR(7) DEFAULT '#007bff',
    icon VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Bảng giao dịch
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    type ENUM('income', 'expense') NOT NULL,
    description TEXT,
    transaction_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- Bảng liên hệ
CREATE TABLE contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_read BOOLEAN DEFAULT FALSE
);

-- Chèn dữ liệu mẫu
-- Mật khẩu mẫu: 123456 (đã được hash)
INSERT INTO users (username, email, password, full_name, phone) VALUES 
('admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User', '0123456789');

-- Danh mục mẫu
INSERT INTO categories (user_id, name, type, color, icon) VALUES
(1, 'Lương', 'income', '#28a745', 'fas fa-money-bill-wave'),
(1, 'Đầu tư', 'income', '#20c997', 'fas fa-chart-line'),
(1, 'Quà tặng', 'income', '#17a2b8', 'fas fa-gift'),
(1, 'Ăn uống', 'expense', '#dc3545', 'fas fa-utensils'),
(1, 'Nhà ở', 'expense', '#fd7e14', 'fas fa-home'),
(1, 'Đi lại', 'expense', '#6f42c1', 'fas fa-car'),
(1, 'Giải trí', 'expense', '#e83e8c', 'fas fa-gamepad'),
(1, 'Mua sắm', 'expense', '#ffc107', 'fas fa-shopping-cart');