<?php
require_once 'config.php';

try {
    // Check if 'name' column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'name'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE users ADD COLUMN name VARCHAR(255) AFTER id");
        echo "Added 'name' column.<br>";
    }

    // Check if other columns exist
    $cols = [
        'bio' => "TEXT",
        'last_seen_privacy' => "ENUM('everyone', 'contacts', 'nobody') DEFAULT 'everyone'",
        'profile_pic_privacy' => "ENUM('everyone', 'contacts', 'nobody') DEFAULT 'everyone'",
        'is_verified' => "BOOLEAN DEFAULT TRUE"
    ];

    foreach ($cols as $col => $def) {
        $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE '$col'");
        if (!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE users ADD COLUMN $col $def");
            echo "Added '$col' column.<br>";
        }
    }

    // Create calls table if not exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS calls (
        id INT AUTO_INCREMENT PRIMARY KEY,
        caller_id INT NOT NULL,
        receiver_id INT NOT NULL,
        type ENUM('audio', 'video') NOT NULL,
        status ENUM('ringing', 'answered', 'rejected', 'missed', 'ended') DEFAULT 'ringing',
        peer_id VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        ended_at TIMESTAMP NULL,
        FOREIGN KEY (caller_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    echo "Calls table checked.<br>";

    echo "Database fix completed!";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
