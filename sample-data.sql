-- Sample data for ecommerce-vuln database

USE ecommerce_vuln_db;

-- Insert sample categories
INSERT INTO product_categories (name, slug, description, created_at) VALUES
('Electronics', 'electronics', 'Electronic devices and gadgets', NOW()),
('Clothing', 'clothing', 'Fashion and apparel', NOW()),
('Books', 'books', 'Books and literature', NOW()),
('Home & Kitchen', 'home-kitchen', 'Home and kitchen appliances', NOW()),
('Sports', 'sports', 'Sports and fitness equipment', NOW())
ON DUPLICATE KEY UPDATE name=name;

-- Insert sample products
INSERT INTO products (category_id, name, slug, short_description, description, price, stock, created_at) VALUES

ON DUPLICATE KEY UPDATE name=name;

-- Insert product images
INSERT INTO product_images (product_id, image_url, is_primary, created_at) VALUES
(1, 'https://via.placeholder.com/600x400/667eea/ffffff?text=Smartphone+Pro+Max', 1, NOW()),
(2, 'https://via.placeholder.com/600x400/764ba2/ffffff?text=Wireless+Earbuds', 1, NOW()),
(3, 'https://via.placeholder.com/600x400/f093fb/ffffff?text=Smart+Watch', 1, NOW()),
(4, 'https://via.placeholder.com/600x400/4facfe/ffffff?text=Cotton+T-Shirt', 1, NOW()),
(5, 'https://via.placeholder.com/600x400/00f2fe/ffffff?text=Denim+Jeans', 1, NOW()),
(6, 'https://via.placeholder.com/600x400/43e97b/ffffff?text=Running+Shoes', 1, NOW()),
(7, 'https://via.placeholder.com/600x400/38f9d7/ffffff?text=Programming+Guide', 1, NOW()),
(8, 'https://via.placeholder.com/600x400/fad961/ffffff?text=Design+Patterns', 1, NOW()),
(9, 'https://via.placeholder.com/600x400/f093fb/ffffff?text=Coffee+Maker', 1, NOW()),
(10, 'https://via.placeholder.com/600x400/f5576c/ffffff?text=Air+Fryer', 1, NOW()),
(11, 'https://via.placeholder.com/600x400/4facfe/ffffff?text=Yoga+Mat', 1, NOW()),
(12, 'https://via.placeholder.com/600x400/00f2fe/ffffff?text=Dumbbell+Set', 1, NOW())
ON DUPLICATE KEY UPDATE product_id=product_id;

-- Insert admin user (password: admin123)
INSERT INTO users (username, name, email, password_hash, role, created_at) VALUES
('admin', 'Administrator', 'admin@vulnshop.com', '$2y$10$ARkUNsN4KHrMJ3HdtZeRzOzH2.qJ/Rm4RQR/JH2NpPNaQ8fB.lKQW', 'admin', NOW())
ON DUPLICATE KEY UPDATE username=username;

-- Insert sample user (password: user123)
INSERT INTO users (username, name, email, password_hash, role, created_at) VALUES
('testuser', 'Test User', 'test@example.com', '$2y$10$r63.QvKaU7lXYcEoiwkrweQyDmH3R8.Ec5b34d.HF7.bv2mP87Hl.', 'user', NOW())
ON DUPLICATE KEY UPDATE username=username;