<?php
require_once 'config.php';
try {
    $stmt = $pdo->query("DESCRIBE messages");
    echo "Messages table exists!<br>";
    print_r($stmt->fetchAll());
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>