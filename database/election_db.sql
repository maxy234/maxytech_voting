CREATE DATABASE IF NOT EXISTS election_system;
USE election_system;

-- Students Table
CREATE TABLE students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    fullname VARCHAR(100) NOT NULL,
    student_id VARCHAR(20) UNIQUE NOT NULL,
    class VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    has_voted TINYINT DEFAULT 0,
    is_approved TINYINT DEFAULT 0,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Positions Table
CREATE TABLE positions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    position_name VARCHAR(50) NOT NULL,
    display_order INT DEFAULT 0
);

-- Candidates Table
CREATE TABLE candidates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    position_id INT,
    image VARCHAR(255),
    campaign_message TEXT,
    votes INT DEFAULT 0,
    FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE CASCADE
);

-- Admin Table
CREATE TABLE admin (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL
);

-- Election Settings Table
CREATE TABLE election_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_name VARCHAR(50) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default admin
INSERT INTO admin (username, password) VALUES ('admin', MD5('admin123'));

-- Insert sample positions
INSERT INTO positions (position_name, display_order) VALUES 
('President', 1),
('Vice President', 2),
('Secretary', 3),
('Treasurer', 4);

-- Insert election settings
INSERT INTO election_settings (setting_name, setting_value) VALUES 
('election_title', 'SRC Election 2026'),
('election_start', '2026-03-01 08:00:00'),
('election_end', '2026-03-05 17:00:00'),
('election_status', 'active');