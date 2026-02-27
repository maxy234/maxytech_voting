<?php
// Only start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'election_system');

// Turn off mysqli exceptions for better error handling
mysqli_report(MYSQLI_REPORT_OFF);

// Create connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
// At the top of config.php, after connection
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
error_reporting(E_ALL);
ini_set('display_errors', 1);
// Select database (it will create if not exists)
$db_selected = mysqli_select_db($conn, DB_NAME);

if (!$db_selected) {
    // Try to create database
    $sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME;
    if (mysqli_query($conn, $sql)) {
        mysqli_select_db($conn, DB_NAME);
        
        // Create tables if they don't exist
        createTables($conn);
    } else {
        die("Error creating database: " . mysqli_error($conn));
    }
}

// Set timezone
date_default_timezone_set('Asia/Kolkata');

// Site configuration
define('SITE_NAME', 'School Election System');
define('SITE_URL', 'http://localhost/election-system/');

// File upload configuration
define('UPLOAD_PATH', $_SERVER['DOCUMENT_ROOT'] . '/election-system/assets/uploads/');
define('UPLOAD_URL', SITE_URL . 'assets/uploads/');

// Create uploads directory if it doesn't exist
if (!file_exists(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0777, true);
}

// Function to create tables
function createTables($conn) {
    $queries = [
        "CREATE TABLE IF NOT EXISTS students (
            id INT PRIMARY KEY AUTO_INCREMENT,
            fullname VARCHAR(100) NOT NULL,
            student_id VARCHAR(20) UNIQUE NOT NULL,
            class VARCHAR(20) NOT NULL,
            password VARCHAR(255) NOT NULL,
            has_voted TINYINT DEFAULT 0,
            is_approved TINYINT DEFAULT 0,
            registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        "CREATE TABLE IF NOT EXISTS positions (
            id INT PRIMARY KEY AUTO_INCREMENT,
            position_name VARCHAR(50) NOT NULL,
            display_order INT DEFAULT 0
        )",
        
        "CREATE TABLE IF NOT EXISTS candidates (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            position_id INT,
            image VARCHAR(255),
            campaign_message TEXT,
            votes INT DEFAULT 0,
            FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE CASCADE
        )",
        
        "CREATE TABLE IF NOT EXISTS admin (
            id INT PRIMARY KEY AUTO_INCREMENT,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL
        )",
        
        "CREATE TABLE IF NOT EXISTS election_settings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            setting_name VARCHAR(50) UNIQUE NOT NULL,
            setting_value TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )"
    ];
    
    foreach ($queries as $query) {
        mysqli_query($conn, $query);
    }
    
    // Insert default admin if not exists
    $check_admin = mysqli_query($conn, "SELECT * FROM admin WHERE username = 'admin'");
    if (mysqli_num_rows($check_admin) == 0) {
        mysqli_query($conn, "INSERT INTO admin (username, password) VALUES ('admin', '" . md5('admin123') . "')");
    }
    
    // Insert default positions if not exists
    $check_positions = mysqli_query($conn, "SELECT * FROM positions");
    if (mysqli_num_rows($check_positions) == 0) {
        mysqli_query($conn, "INSERT INTO positions (position_name, display_order) VALUES 
            ('President', 1),
            ('Vice President', 2),
            ('Secretary', 3),
            ('Treasurer', 4)");
    }
}
?>