CREATE DATABASE IF NOT EXISTS complaint_db;
USE complaint_db;
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    student_id VARCHAR(30) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    is_verified TINYINT DEFAULT 0,
    otp_code VARCHAR(255) NULL,
    otp_expires DATETIME NULL,
    otp_tries TINYINT DEFAULT 0,
    otp_sent_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(10) NOT NULL DEFAULT 'admin'
);
CREATE TABLE complaints (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    category VARCHAR(50) NOT NULL,
    location VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    status VARCHAR(20) DEFAULT 'Pending',
    admin_reply TEXT NULL,
    reply_at DATETIME NULL,
    deadline DATE NULL,
    reminder_sent TINYINT DEFAULT 0,
    overdue_sent TINYINT DEFAULT 0,
    is_late TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);
CREATE TABLE notices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    deadline DATE NOT NULL,
    after_deadline VARCHAR(10) DEFAULT 'late',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
-- Default admin: username =admin, password = admin123
-- role = 'super' mane main admin. Shudhu main admin ee notun admin add korte pare
INSERT INTO admin (username, password, role) VALUES ('admin', '$2y$10$35wyLiEz6UUGjvsHUhpvVefWOCHMW8QqSePOSABIUKjyS2/8RuPhm', 'super');