<?php
require_once 'config.php';

echo "<h2>Database Migration</h2>";

$queries = [
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS status_text VARCHAR(255) DEFAULT 'Available'",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_pic VARCHAR(255) DEFAULT 'assets/images/default-avatar.png'",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS bio TEXT DEFAULT NULL",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS email VARCHAR(255) DEFAULT NULL",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS password VARCHAR(255) DEFAULT NULL",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS last_seen_privacy ENUM('everyone', 'contacts', 'nobody') DEFAULT 'everyone'",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_pic_privacy ENUM('everyone', 'contacts', 'nobody') DEFAULT 'everyone'",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS username VARCHAR(100) DEFAULT NULL",
    "ALTER TABLE users ADD UNIQUE IF NOT EXISTS (username)",
    "ALTER TABLE groups ADD COLUMN IF NOT EXISTS description TEXT DEFAULT NULL"
];

foreach ($queries as $query) {
    try {
        $pdo->exec($query);
        echo "<p style='color: green;'>Success: $query</p>";
    } catch (PDOException $e) {
        // Some versions of MySQL don't support ADD COLUMN IF NOT EXISTS
        if (strpos($e->getMessage(), "Duplicate column name") !== false) {
            echo "<p style='color: blue;'>Column already exists: $query</p>";
        } else {
            echo "<p style='color: red;'>Error: " . $e->getMessage() . " (Query: $query)</p>";
        }
    }
}

echo "<h3>Migration Finished</h3>";
?>