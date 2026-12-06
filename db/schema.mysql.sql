-- VIZORA Clinic — مخطط قاعدة البيانات (MySQL 5.7+ / MariaDB)
-- الاستيراد:  mysql -u root -p vizora_clinic < db/schema.mysql.sql
CREATE DATABASE IF NOT EXISTS vizora_clinic CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vizora_clinic;

CREATE TABLE IF NOT EXISTS settings (
  skey   VARCHAR(64) NOT NULL PRIMARY KEY,
  svalue TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS services (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  name             VARCHAR(160) NOT NULL,
  description      TEXT NOT NULL,
  duration_minutes INT NOT NULL DEFAULT 20,
  price            DECIMAL(10,2) NOT NULL DEFAULT 0,
  sort_order       INT NOT NULL DEFAULT 0,
  is_active        TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hours (
  weekday   TINYINT NOT NULL PRIMARY KEY,
  is_open   TINYINT(1) NOT NULL DEFAULT 1,
  open_from TIME NOT NULL DEFAULT '10:00:00',
  open_to   TIME NOT NULL DEFAULT '18:00:00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appointments (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  ref        VARCHAR(32) NOT NULL UNIQUE,
  name       VARCHAR(160) NOT NULL,
  phone      VARCHAR(32) NOT NULL,
  service_id INT NOT NULL,
  date       DATE NOT NULL,
  time       TIME NOT NULL,
  status     ENUM('pending','confirmed','done','cancelled') NOT NULL DEFAULT 'pending',
  notes      TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_date_time (date, time),
  INDEX idx_phone (phone),
  CONSTRAINT fk_appt_service FOREIGN KEY (service_id) REFERENCES services(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(64) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  display_name  VARCHAR(160) NOT NULL DEFAULT '',
  created_at    DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings (skey, svalue) VALUES
 ('clinic_name','عيادة VIZORA'),('clinic_phone','+20 100 000 0000'),
 ('clinic_whatsapp','201000000000'),('clinic_address','شارع الجيش، كفر الزيات، الغربية'),
 ('slot_minutes','30'),('capacity_per_slot','1'),('booking_days_ahead','21');

INSERT IGNORE INTO services (id,name,description,duration_minutes,price,sort_order,is_active) VALUES
 (1,'كشف عام','فحص شامل مع قياس الضغط والسكر ومتابعة الحالة.',20,150,1,1),
 (2,'استشارة متخصصة','استشارة تفصيلية مع مراجعة التحاليل والأشعة.',30,250,2,1),
 (3,'متابعة','زيارة متابعة لخطة العلاج بعد الكشف.',15,100,3,1),
 (4,'تطعيم أو حقن','إعطاء التطعيمات والحقن حسب الوصفة.',10,75,4,1);

INSERT IGNORE INTO hours (weekday,is_open,open_from,open_to) VALUES
 (0,1,'10:00:00','18:00:00'),(1,1,'10:00:00','18:00:00'),(2,1,'10:00:00','18:00:00'),
 (3,1,'10:00:00','18:00:00'),(4,1,'10:00:00','18:00:00'),(5,0,'10:00:00','18:00:00'),
 (6,1,'10:00:00','18:00:00');

-- كلمة المرور الافتراضية: admin123  (غيّرها فوراً من صفحة الإعدادات)
INSERT IGNORE INTO users (username,password_hash,display_name,created_at) VALUES
 ('admin','$2y$10$6sZQb2Yc1o0mQm3oXQ7YQe0n4Q1yq7XKQ9v1m0o5M4b3Q2y1Q0e6S','مدير العيادة',NOW());
