SET FOREIGN_KEY_CHECKS = 0;

/* =========================
   CREATE DATABASE
   ========================= */
CREATE DATABASE IF NOT EXISTS appointment;
USE appointment;

/* =========================
   ADMIN USERS
   - System admin login
   ========================= */
DROP TABLE IF EXISTS admin_users;
CREATE TABLE admin_users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(255) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* Default admin account */
INSERT INTO admin_users (id, username, password) VALUES
(1, 'admin', '$2y$10$8RpFDN1gaNOCRlJvU.35Ku.BAds1aHGzjqbL6VpB3N.Tl0Gw7Fb/y');

/* =========================
   USERS (PATIENTS)
   - Filled at runtime
   ========================= */
DROP TABLE IF EXISTS users;
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  phone VARCHAR(15) NOT NULL UNIQUE,
  gender ENUM('Male','Female') NOT NULL,
  password VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* =========================
   DOCTORS INFO
   - Doctor profile & timing
   ========================= */
DROP TABLE IF EXISTS doctors_info;
CREATE TABLE doctors_info (
  doctor_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  doctor_name VARCHAR(255) NOT NULL,
  qualification VARCHAR(255) NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  is_disabled TINYINT(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* Seed doctors */
INSERT INTO doctors_info VALUES
(1,'Dr. Priya Bhusal','MD Dermatologist','11:00:00','16:00:00',0),
(2,'Dr. Mohan Bhusal','MBBS, MD, Dermatologist, Venerologist and Aesthetician','16:00:00','18:00:00',0),
(3,'Dr. Jebina Lama','MD Dermatologist','13:00:00','16:00:00',1);

/* =========================
   DOCTOR LOGIN ACCOUNTS
   - Authentication table
   ========================= */
DROP TABLE IF EXISTS doctors;
CREATE TABLE doctors (
  id INT UNSIGNED PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  CONSTRAINT fk_doctor_info
    FOREIGN KEY (id) REFERENCES doctors_info(doctor_id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* Seed doctor login accounts */
INSERT INTO doctors VALUES
(1,'Dr. Priya Bhusal','priya','$2y$10$A3ryiQLWbMx4NSd6bB.CY.0h/6rXkf92S.0Z0XwaevexgbIO/2Wi2'),
(2,'Dr. Mohan Bhusal','mohan','$2y$10$2qAf3OXrslkL9rlfUg5et.aXsSfQbtOLQvFkNz5Yz5DH742NxA56u'),
(3,'Dr. Jebina Lama','jebina','$2y$10$.broVxwbYdoz.9oU7zjRNu5JilVw231QjoQPNOzm2bvZ0RhEs3zPG');

/* =========================
   DOCTOR SLOTS
   - Auto-managed availability
   ========================= */
DROP TABLE IF EXISTS doctor_slots;
CREATE TABLE doctor_slots (
  doctor_id INT UNSIGNED NOT NULL,
  slot_date DATE NOT NULL,
  slot_time TIME NOT NULL,
  is_active TINYINT DEFAULT 1,
  PRIMARY KEY (doctor_id, slot_date, slot_time),
  FOREIGN KEY (doctor_id) REFERENCES doctors_info(doctor_id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* =========================
   BOOKED APPOINTMENTS
   - Filled when users book
   ========================= */
DROP TABLE IF EXISTS booked_appointments;
CREATE TABLE booked_appointments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  doctor VARCHAR(255) NOT NULL,
  appointment_date DATE NOT NULL,
  appointment_time TIME NOT NULL,
  procedure_name VARCHAR(255) NOT NULL,
  status VARCHAR(255) NOT NULL,
  paid TINYINT(1) DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* =========================
   COMMENTS
   - Doctor post-appointment notes
   ========================= */
DROP TABLE IF EXISTS comments;
CREATE TABLE comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  appointment_id INT NOT NULL,
  doctor_id INT UNSIGNED NOT NULL,
  comment TEXT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (appointment_id) REFERENCES booked_appointments(id)
    ON DELETE CASCADE,
  FOREIGN KEY (doctor_id) REFERENCES doctors_info(doctor_id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* =========================
   NOTIFICATIONS
   - User/admin alerts
   ========================= */
DROP TABLE IF EXISTS notifications;
CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admin_id INT DEFAULT NULL,
  appointment_id INT DEFAULT NULL,
  doctor_id INT DEFAULT NULL,
  user_id INT DEFAULT NULL,
  type VARCHAR(50),
  message TEXT NOT NULL,
  is_read TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (admin_id) REFERENCES admin_users(id) ON DELETE SET NULL,
  FOREIGN KEY (appointment_id) REFERENCES booked_appointments(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* =========================
   FOLLOW-UP REMINDERS
   ========================= */
DROP TABLE IF EXISTS follow_up_reminders;
CREATE TABLE follow_up_reminders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  appointment_id INT,
  follow_up_date DATE,
  reminder_sent TINYINT(1) DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (appointment_id) REFERENCES booked_appointments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* =========================
   OTP VERIFICATION
   ========================= */
DROP TABLE IF EXISTS otps;
CREATE TABLE otps (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) NOT NULL,
  otp VARCHAR(6) NOT NULL,
  expires DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/* =========================
   PASSWORD RESET TOKENS
   ========================= */
DROP TABLE IF EXISTS password_resets;
CREATE TABLE password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token VARCHAR(255) NOT NULL,
  expires DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;


