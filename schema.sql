CREATE DATABASE IF NOT EXISTS product_inventory_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE product_inventory_db;

CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sku VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  category VARCHAR(80) NOT NULL,
  brand VARCHAR(80) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  stock_qty INT NOT NULL DEFAULT 0,
  reorder_level INT NOT NULL DEFAULT 5,
  status ENUM('In Stock', 'Low Stock', 'Out of Stock') NOT NULL DEFAULT 'In Stock',
  supplier VARCHAR(100) NOT NULL,
  notes VARCHAR(255) NOT NULL DEFAULT '',
  image_mime VARCHAR(50) NOT NULL,
  image_data MEDIUMBLOB NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO products
  (sku, name, category, brand, price, stock_qty, reorder_level, status, supplier, notes, image_mime, image_data)
VALUES
  (
    'SKU-1001',
    'Wireless Mechanical Keyboard',
    'Peripherals',
    'KeyChronix',
    84.99,
    24,
    8,
    'In Stock',
    'Lahore Tech Distributors',
    'Hot-swappable switches, USB-C cable included',
    'image/png',
    UNHEX('89504E470D0A1A0A0000000D49484452000000010000000108060000001F15C4890000000D49444154789C63F8CFC000000301010018DD8DB40000000049454E44AE426082')
  ),
  (
    'SKU-1002',
    'Ergonomic Vertical Mouse',
    'Peripherals',
    'ErgoWave',
    39.50,
    4,
    6,
    'Low Stock',
    'Apex Office Supplies',
    'Adjustable DPI up to 4000, quiet clicks',
    'image/png',
    UNHEX('89504E470D0A1A0A0000000D49484452000000010000000108060000001F15C4890000000D49444154789C63F8CFC000000301010018DD8DB40000000049454E44AE426082')
  ),
  (
    'SKU-1003',
    'USB-C 7-in-1 Hub',
    'Adapters',
    'PortBridge',
    54.00,
    0,
    5,
    'Out of Stock',
    'Prime Hardware Co.',
    'HDMI 4K, PD 100W pass-through, SD card slot',
    'image/png',
    UNHEX('89504E470D0A1A0A0000000D49484452000000010000000108060000001F15C4890000000D49444154789C63F8CFC000000301010018DD8DB40000000049454E44AE426082')
  );