CREATE DATABASE IF NOT EXISTS qianse_furniture
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE qianse_furniture;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  mobile VARCHAR(20) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category VARCHAR(60) NOT NULL,
  name VARCHAR(120) NOT NULL,
  price VARCHAR(80) NOT NULL,
  image VARCHAR(255) NOT NULL,
  description TEXT,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  customer_name VARCHAR(80) NOT NULL,
  mobile VARCHAR(20) NOT NULL,
  category VARCHAR(60) NOT NULL,
  budget VARCHAR(80) DEFAULT '',
  address VARCHAR(255) DEFAULT '',
  requirements TEXT NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'new',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_orders_mobile (mobile),
  INDEX idx_orders_category (category),
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO products (category, name, price, image, description)
VALUES
('custom-sofa', '现代直排三人位沙发', '到店议价', 'assets/images/hero-furniture.png', '按客厅尺寸、面料和颜色定制。'),
('custom-sofa', '贵妃位组合沙发', '按尺寸报价', 'assets/images/hero-furniture.png', '支持左右贵妃位、坐深和靠背软硬调整。'),
('bed-mattress', '软包双人床', '门店报价', 'assets/images/hero-furniture.png', '卧室常用床架，可搭配床垫。'),
('dining', '岩板餐桌六椅', '门店报价', 'assets/images/hero-furniture.png', '家庭餐厅常用组合。'),
('tv-cabinet', '客厅电视柜组合', '门店报价', 'assets/images/hero-furniture.png', '电视柜、茶几、边柜可组合搭配。'),
('wardrobe', '卧室衣柜', '按尺寸报价', 'assets/images/hero-furniture.png', '成品或定制衣柜均可咨询。');
