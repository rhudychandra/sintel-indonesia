-- Schema for sintel-indonesia minimal inventory
CREATE DATABASE IF NOT EXISTS sintel_indonesia DEFAULT CHARACTER SET utf8mb4;
USE sintel_indonesia;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role VARCHAR(50) NOT NULL,
  display_name VARCHAR(150),
  branches TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS stocks (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  branch VARCHAR(200) NOT NULL,
  sku VARCHAR(200) NOT NULL,
  description TEXT,
  qty INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS sales (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  branch VARCHAR(200) NOT NULL,
  sku VARCHAR(200) NOT NULL,
  qty INT NOT NULL,
  price DECIMAL(14,2) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert example users
INSERT IGNORE INTO users (username,password,role,display_name,branches) VALUES
('admin', '$2y$10$XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX', 'Administrator', 'Administrator', 'all'),
('manager', '$2y$10$YYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYYY', 'Manager', 'Manager', 'all');
