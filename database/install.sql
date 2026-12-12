-- COCOCHÓ: estructura. Importar una sola vez en una base vacía.
CREATE DATABASE IF NOT EXISTS cococho CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cococho;
CREATE TABLE users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL, email VARCHAR(120) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL, role ENUM('admin','operator') NOT NULL,
 active TINYINT NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE login_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 identity_hash CHAR(64) NOT NULL, attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX(identity_hash,attempted_at)
) ENGINE=InnoDB;
CREATE TABLE products (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 sku VARCHAR(30) NOT NULL UNIQUE, name VARCHAR(100) NOT NULL,
 variety ENUM('Geisha','Sarchi','Marsellesa') NOT NULL,
 price DECIMAL(9,2) NOT NULL, stock DECIMAL(9,3) NOT NULL DEFAULT 0,
 min_stock DECIMAL(9,3) NOT NULL DEFAULT 2, active TINYINT NOT NULL DEFAULT 1,
 CHECK(price>0), CHECK(stock>=0), CHECK(min_stock>=0)
) ENGINE=InnoDB;
CREATE TABLE clients (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL, document VARCHAR(20) NULL UNIQUE,
 phone VARCHAR(30) NOT NULL DEFAULT '', email VARCHAR(120) NOT NULL DEFAULT '',
 address VARCHAR(240) NOT NULL DEFAULT '', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE sales (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 client_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL,
 payment ENUM('Efectivo','Yape','Plin','Transferencia','Tarjeta') NOT NULL,
 total DECIMAL(9,2) NOT NULL, request_key CHAR(64) NOT NULL UNIQUE,
 notes VARCHAR(240) NOT NULL DEFAULT '', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(client_id) REFERENCES clients(id), FOREIGN KEY(user_id) REFERENCES users(id),
 CHECK(total>0), INDEX(created_at), INDEX(client_id,created_at)
) ENGINE=InnoDB;
CREATE TABLE sale_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 sale_id BIGINT UNSIGNED NOT NULL, product_id INT UNSIGNED NOT NULL,
 product_name VARCHAR(100) NOT NULL,
 quantity DECIMAL(9,3) NOT NULL, price DECIMAL(9,2) NOT NULL, subtotal DECIMAL(9,2) NOT NULL,
 FOREIGN KEY(sale_id) REFERENCES sales(id), FOREIGN KEY(product_id) REFERENCES products(id),
 UNIQUE(sale_id,product_id), CHECK(quantity>0), CHECK(price>0), CHECK(subtotal>=0)
) ENGINE=InnoDB;
CREATE TABLE inventory_movements (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 product_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL, sale_id BIGINT UNSIGNED NULL,
 type ENUM('entrada','salida','venta') NOT NULL,
 quantity DECIMAL(9,3) NOT NULL, balance DECIMAL(9,3) NOT NULL,
 reason VARCHAR(240) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(product_id) REFERENCES products(id), FOREIGN KEY(user_id) REFERENCES users(id),
 FOREIGN KEY(sale_id) REFERENCES sales(id), CHECK(balance>=0), CHECK(quantity<>0),
 INDEX(created_at), INDEX(product_id,created_at)
) ENGINE=InnoDB;

-- Tabla de sesiones para despliegue serverless (Vercel) o SESSION_DRIVER=database
CREATE TABLE IF NOT EXISTS web_sessions (
  id VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
  payload LONGBLOB NOT NULL,
  expires_at BIGINT NOT NULL,
  INDEX(expires_at)
) ENGINE=InnoDB;
