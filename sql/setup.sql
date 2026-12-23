CREATE DATABASE IF NOT EXISTS passenger_ticketing_db;
USE passenger_ticketing_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    phone VARCHAR(25) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'passenger') DEFAULT 'passenger',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coach_name VARCHAR(80) NOT NULL,
    coach_class ENUM('Standard', 'VIP') DEFAULT 'Standard',
    origin VARCHAR(80) NOT NULL,
    destination VARCHAR(80) NOT NULL,
    travel_date DATE NOT NULL,
    departure_time VARCHAR(20) NOT NULL,
    fare DECIMAL(10, 2) NOT NULL,
    total_seats INT NOT NULL DEFAULT 32
);

CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_code VARCHAR(30) NOT NULL UNIQUE,
    schedule_id INT NOT NULL,
    user_id INT NULL,
    passenger_name VARCHAR(100) NOT NULL,
    passenger_phone VARCHAR(25) NOT NULL,
    seat_number INT NOT NULL,
    trip_type ENUM('One Way', 'Round Trip') DEFAULT 'One Way',
    payment_method VARCHAR(50) DEFAULT 'Lipa na M-Pesa',
    mpesa_code VARCHAR(30) NULL,
    receipt_path VARCHAR(255) NULL,
    status ENUM('Confirmed', 'Cancelled') DEFAULT 'Confirmed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_name VARCHAR(100) NOT NULL,
    sender_email VARCHAR(120) NOT NULL,
    sender_phone VARCHAR(25) NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO schedules (coach_name, coach_class, origin, destination, travel_date, departure_time, fare, total_seats)
SELECT * FROM (
    SELECT 'SwiftCoach Express 01', 'VIP', 'KAKAMEGA', 'MARIAKANI', CURDATE(), '07:30 PM', 2800.00, 32
    UNION ALL
    SELECT 'SwiftCoach Liner 04', 'Standard', 'KAKAMEGA', 'MARIAKANI', CURDATE(), '08:30 PM', 2200.00, 32
    UNION ALL
    SELECT 'SwiftCoach Express 02', 'VIP', 'KAKAMEGA', 'NAIROBI', CURDATE(), '08:00 AM', 1800.00, 32
    UNION ALL
    SELECT 'SwiftCoach Nightliner', 'Standard', 'KAKAMEGA', 'MOMBASA', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '07:00 PM', 2500.00, 32
    UNION ALL
    SELECT 'SwiftCoach Coastal', 'VIP', 'NAIROBI', 'MOMBASA', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:00 AM', 2000.00, 32
    UNION ALL
    SELECT 'SwiftCoach Kitale 01', 'VIP', 'KAKAMEGA', 'KITALE', CURDATE(), '09:00 AM', 600.00, 32
    UNION ALL
    SELECT 'SwiftCoach Kitale 02', 'Standard', 'KITALE', 'NAIROBI', CURDATE(), '08:00 PM', 1700.00, 32
    UNION ALL
    SELECT 'SwiftCoach Kitale 03', 'VIP', 'NAIROBI', 'KITALE', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '08:30 AM', 2100.00, 32
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM schedules);

-- Sample passenger & admin user (Password for both: Admin@123)
INSERT IGNORE INTO users (full_name, email, phone, password_hash, role) VALUES
(
    'Demo Passenger',
    'passenger@example.com',
    '0712345678',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'passenger'
),
(
    'System Admin',
    'admin@swiftcoach.co.ke',
    '0700000000',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'admin'
);
