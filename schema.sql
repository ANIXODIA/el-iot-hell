-- Water Usage Alert: database schema (Kode 3.6, Tabel 3.4)
CREATE DATABASE IF NOT EXISTS water_db;
USE water_db;

CREATE TABLE IF NOT EXISTS readings (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  device_id  VARCHAR(20),
  flow_lpm   DOUBLE,
  total_l    DOUBLE,
  wet        TINYINT,
  valve      TINYINT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_readings_created (created_at)
);

CREATE TABLE IF NOT EXISTS alerts (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  device_id  VARCHAR(20),
  type       ENUM('continuous','night','floor','unknown'),
  flow_lpm   DOUBLE,
  status     ENUM('active','acknowledged','resolved') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
