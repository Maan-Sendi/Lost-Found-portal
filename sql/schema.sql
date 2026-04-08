CREATE DATABASE IF NOT EXISTS lostfound
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lostfound;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  username VARCHAR(60) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('staff','admin') NOT NULL DEFAULT 'staff',
  phone VARCHAR(30) NULL,
  email VARCHAR(120) NULL,
  photo_path VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE terminals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE
);

CREATE TABLE items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  terminal_id INT NOT NULL,
  status ENUM('lost','found') NOT NULL DEFAULT 'lost',
  photo_path VARCHAR(255) NULL,

  created_by INT NOT NULL,   -- user who added item
  found_by INT NULL,         -- optional (dropdown selection)

  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,

  FOREIGN KEY (terminal_id) REFERENCES terminals(id),
  FOREIGN KEY (created_by) REFERENCES users(id),
  FOREIGN KEY (found_by) REFERENCES users(id)
);

CREATE TABLE status_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT NOT NULL,
  from_status ENUM('lost','found') NOT NULL,
  to_status ENUM('lost','found') NOT NULL,
  note VARCHAR(255) NULL,
  changed_by INT NOT NULL,
  changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  FOREIGN KEY (item_id) REFERENCES items(id),
  FOREIGN KEY (changed_by) REFERENCES users(id)
);
