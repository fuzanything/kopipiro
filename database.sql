CREATE DATABASE IF NOT EXISTS kopipiro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kopipiro;
CREATE TABLE IF NOT EXISTS users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('owner','cashier','customer') NOT NULL DEFAULT 'customer',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS products (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL, category ENUM('coffee','non-coffee','food') NOT NULL,
 description TEXT NOT NULL, price INT UNSIGNED NOT NULL,
 rating DECIMAL(2,1) NOT NULL DEFAULT 0,
 image VARCHAR(255) NOT NULL DEFAULT 'assets/default.svg',
 active TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS orders (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 customer_id INT UNSIGNED NULL, cashier_id INT UNSIGNED NOT NULL,
 customer_name VARCHAR(100) NOT NULL,
 subtotal INT UNSIGNED NOT NULL, discount INT UNSIGNED NOT NULL, total INT UNSIGNED NOT NULL,
 status ENUM('pending','processing','completed','cancelled') NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE SET NULL,
 FOREIGN KEY (cashier_id) REFERENCES users(id) ON DELETE RESTRICT,
 INDEX idx_cashier_status (cashier_id,status), INDEX idx_created (created_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS order_items (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id INT UNSIGNED NOT NULL, product_id INT UNSIGNED NOT NULL,
 product_name VARCHAR(120) NOT NULL, unit_price INT UNSIGNED NOT NULL, quantity INT UNSIGNED NOT NULL,
 FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
 FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
INSERT IGNORE INTO users (id,name,email,password_hash,role) VALUES
(1,'Owner Kopipiro','owner@kopipiro.test','$2y$12$mDRNQoREM8V05WbfBfrx8eKmpvHY/COScVmCn1hZ7TjQ7vArNCCLi','owner'),
(2,'Kasir Satu','kasir1@kopipiro.test','$2y$12$mDRNQoREM8V05WbfBfrx8eKmpvHY/COScVmCn1hZ7TjQ7vArNCCLi','cashier'),
(3,'Kasir Dua','kasir2@kopipiro.test','$2y$12$mDRNQoREM8V05WbfBfrx8eKmpvHY/COScVmCn1hZ7TjQ7vArNCCLi','cashier'),
(4,'Customer Demo','customer@kopipiro.test','$2y$12$mDRNQoREM8V05WbfBfrx8eKmpvHY/COScVmCn1hZ7TjQ7vArNCCLi','customer');
INSERT IGNORE INTO products (id,name,category,description,price,rating,image) VALUES
(1,'Kopi Susu Aren','coffee','Espresso, susu segar, dan gula aren yang lembut.',25000,4.8,'assets/aren.svg'),
(2,'Americano','coffee','Espresso dengan air, ringan dan tetap bold.',20000,4.6,'assets/americano.svg'),
(3,'Caffe Latte','coffee','Espresso dengan susu creamy dan foam lembut.',28000,4.7,'assets/latte.svg'),
(4,'Chocolate Milk','non-coffee','Cokelat pekat dan susu segar tanpa tambahan kopi.',26000,4.8,'assets/chocolate.svg'),
(5,'Strawberry Milk','non-coffee','Susu segar dengan rasa stroberi yang menyegarkan.',27000,4.7,'assets/strawberry.svg'),
(6,'Butter Toast','food','Roti panggang renyah dengan butter.',18000,4.5,'assets/toast.svg');
