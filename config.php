<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'rsk2_rsk231_53');
define('DB_USER', 'rsk2_rsk231_53');
define('DB_PASS', '123456');

// Create connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auto-migration (Ensures tables exist for all API calls)
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255),
        username VARCHAR(255) UNIQUE,
        email VARCHAR(255) UNIQUE,
        password VARCHAR(255),
        phone_number VARCHAR(20) NOT NULL UNIQUE,
        country_code VARCHAR(10) NOT NULL DEFAULT '',
        otp_code VARCHAR(6),
        otp_expires_at DATETIME,
        is_verified BOOLEAN DEFAULT FALSE,
        profile_pic VARCHAR(255) DEFAULT 'assets/images/default-avatar.png',
        status_text VARCHAR(255) DEFAULT 'Available',
        last_login TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $e) { /* ignore if exists */ }

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS contacts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        contact_user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY (user_id, contact_user_id)
    )");
} catch (Exception $e) { /* error_log($e->getMessage()); */
}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS calls (
        id INT AUTO_INCREMENT PRIMARY KEY,
        caller_id INT NOT NULL,
        receiver_id INT NOT NULL,
        type ENUM('audio', 'video') NOT NULL,
        status ENUM('ringing', 'accepted', 'rejected', 'ended') DEFAULT 'ringing',
        peer_id VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        ended_at TIMESTAMP NULL
    )");
} catch (Exception $e) { /* error_log($e->getMessage()); */
}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT NOT NULL,
        receiver_id INT NULL,
        group_id INT NULL,
        message TEXT NOT NULL,
        type ENUM('text', 'image', 'file', 'voice') DEFAULT 'text',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $e) {
}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    // Insert default WA service URL if not set
    $pdo->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('wa_service_url', 'http://localhost:3000')");
} catch (Exception $e) {
}
?>