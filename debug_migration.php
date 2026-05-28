<?php
require_once 'config.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    echo "Attempting to create contacts table...<br>";
    $pdo->exec("CREATE TABLE IF NOT EXISTS contacts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        contact_user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY (user_id, contact_user_id)
    )");
    echo "Success for contacts!<br>";

    echo "Attempting to create calls table...<br>";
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
    echo "Success for calls!<br>";

    echo "Checking users table for columns...<br>";
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS status_text VARCHAR(255) DEFAULT 'Available'");
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_pic VARCHAR(255) DEFAULT 'assets/images/default-avatar.png'");
    echo "Success for users columns!<br>";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>