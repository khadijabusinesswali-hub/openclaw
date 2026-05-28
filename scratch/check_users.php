<?php
require_once 'config.php';
try {
    $stmt = $pdo->query("SELECT id, name, phone_number FROM users LIMIT 10");
    $users = $stmt->fetchAll();
    echo json_encode($users, JSON_PRETTY_PRINT);
} catch (Exception $e) {
    echo $e->getMessage();
}
?>