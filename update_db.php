<?php
require_once 'config.php';

try {
    // Add username, email, password columns
    $pdo->exec("ALTER TABLE users ADD COLUMN username VARCHAR(255) UNIQUE AFTER name");
    $pdo->exec("ALTER TABLE users ADD COLUMN email VARCHAR(255) UNIQUE AFTER username");
    $pdo->exec("ALTER TABLE users ADD COLUMN password VARCHAR(255) AFTER email");

    echo "Database updated successfully!";
} catch (Exception $e) {
    echo "Error updating database: " . $e->getMessage();
}
?>