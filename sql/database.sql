-- Restaurant Menu & Ordering System Database
-- Drop existing database if exists and create new
-- College server: database already exists, so skip DROP/CREATE DATABASE
USE np03cs4a240222;

-- Users table for authentication
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'user', 'guest') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories table for menu organization
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    image VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Menu items table
CREATE TABLE menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    image VARCHAR(255),
    cuisine_type VARCHAR(50),
    is_available BOOLEAN DEFAULT TRUE,
    preparation_time INT DEFAULT 15 COMMENT 'In minutes',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- Orders table
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_number VARCHAR(20) UNIQUE NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'confirmed', 'preparing', 'ready', 'delivered', 'cancelled') DEFAULT 'pending',
    customer_name VARCHAR(100) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    delivery_address TEXT,
    notes TEXT,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Order items table (junction table)
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    menu_item_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    price DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id)
);

-- =====================================================
-- INSERT USERS (Password for all users: 'password123')
-- =====================================================
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@restaurant.com', '$2y$10$Ese0GIB90rX.PzXXdim25OFE4KlLCcTyZak5FrHmgHTr5Yt5es886', 'Admin User', 'admin'),
('john_doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Doe', 'user'),
('jane_smith', 'jane@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane Smith', 'user');

-- Insert sample categories
INSERT INTO categories (name, description, image, is_active) VALUES
('Appetizers', 'Start your meal with our delicious starters', 'appetizers.jpg', TRUE),
('Main Course', 'Hearty and satisfying main dishes', 'maincourse.jpg', TRUE),
('Desserts', 'Sweet treats to end your meal', 'desserts.jpg', TRUE),
('Beverages', 'Refreshing drinks and beverages', 'beverages.jpg', TRUE),
('Salads', 'Fresh and healthy salad options', 'salads.jpg', TRUE);

-- Insert sample menu items
INSERT INTO menu_items (category_id, name, description, price, cuisine_type, is_available, preparation_time) VALUES
-- Appetizers
(1, 'Spring Rolls', 'Crispy vegetable spring rolls served with sweet chili sauce', 8.99, 'Asian', TRUE, 10),
(1, 'Garlic Bread', 'Toasted bread with garlic butter and herbs', 5.99, 'Italian', TRUE, 8),
(1, 'Chicken Wings', 'Spicy buffalo wings with ranch dressing', 12.99, 'American', TRUE, 15),
(1, 'Bruschetta', 'Grilled bread with tomatoes, basil, and olive oil', 9.99, 'Italian', TRUE, 10),

-- Main Course
(2, 'Grilled Chicken Breast', 'Tender chicken breast with roasted vegetables', 18.99, 'American', TRUE, 25),
(2, 'Spaghetti Carbonara', 'Classic Italian pasta with creamy sauce and bacon', 16.99, 'Italian', TRUE, 20),
(2, 'Beef Burger', 'Juicy beef patty with lettuce, tomato, and cheese', 14.99, 'American', TRUE, 15),
(2, 'Vegetable Stir Fry', 'Mixed vegetables in Asian sauce with rice', 13.99, 'Asian', TRUE, 18),
(2, 'Fish and Chips', 'Battered fish with crispy fries', 17.99, 'British', TRUE, 22),
(2, 'Margherita Pizza', 'Classic pizza with tomato, mozzarella, and basil', 15.99, 'Italian', TRUE, 20),

-- Desserts
(3, 'Chocolate Brownie', 'Warm chocolate brownie with vanilla ice cream', 7.99, 'American', TRUE, 12),
(3, 'Tiramisu', 'Classic Italian coffee-flavored dessert', 8.99, 'Italian', TRUE, 5),
(3, 'Cheesecake', 'Creamy New York style cheesecake', 9.99, 'American', TRUE, 5),
(3, 'Ice Cream Sundae', 'Three scoops with toppings of your choice', 6.99, 'American', TRUE, 8),

-- Beverages
(4, 'Fresh Orange Juice', 'Freshly squeezed orange juice', 4.99, 'Beverage', TRUE, 5),
(4, 'Coffee', 'Hot brewed coffee', 2.99, 'Beverage', TRUE, 5),
(4, 'Iced Tea', 'Refreshing iced tea with lemon', 3.99, 'Beverage', TRUE, 5),
(4, 'Soft Drink', 'Choice of cola, sprite, or fanta', 2.49, 'Beverage', TRUE, 2),

-- Salads
(5, 'Caesar Salad', 'Romaine lettuce with Caesar dressing and croutons', 10.99, 'American', TRUE, 12),
(5, 'Greek Salad', 'Fresh vegetables with feta cheese and olives', 11.99, 'Greek', TRUE, 12),
(5, 'Garden Salad', 'Mixed greens with vegetables and vinaigrette', 8.99, 'American', TRUE, 10);

-- Insert sample orders
INSERT INTO orders (user_id, order_number, total_amount, status, customer_name, customer_phone, delivery_address, notes) VALUES
(2, 'ORD-2024-0001', 45.96, 'delivered', 'John Doe', '+1234567890', '123 Main Street, Apt 4B', 'Please ring doorbell'),
(3, 'ORD-2024-0002', 62.95, 'preparing', 'Jane Smith', '+0987654321', '456 Oak Avenue', 'No onions please'),
(2, 'ORD-2024-0003', 28.97, 'pending', 'John Doe', '+1234567890', '123 Main Street, Apt 4B', NULL);

-- Insert sample order items
INSERT INTO order_items (order_id, menu_item_id, quantity, price, subtotal) VALUES
-- Order 1
(1, 1, 2, 8.99, 17.98),
(1, 7, 1, 14.99, 14.99),
(1, 11, 1, 7.99, 7.99),
(1, 15, 2, 2.49, 4.98),

-- Order 2
(2, 3, 1, 12.99, 12.99),
(2, 5, 2, 18.99, 37.98),
(2, 12, 1, 8.99, 8.99),
(2, 16, 1, 2.99, 2.99),

-- Order 3
(3, 6, 1, 16.99, 16.99),
(3, 19, 1, 10.99, 10.99),
(3, 17, 1, 0.99, 0.99);