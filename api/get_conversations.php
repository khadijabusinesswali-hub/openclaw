<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit;
}

$userId = $_SESSION['user_id'];

try {
    // Get distinct users the user has messaged or has in contacts
    // We fetch all users who are either in contacts OR have exchanged messages with 'me'
    $stmt = $pdo->prepare("SELECT DISTINCT u.id, u.name, u.profile_pic, u.status_text, u.phone_number,
                          (SELECT message FROM messages WHERE (sender_id = u.id AND receiver_id = :me) OR (sender_id = :me AND receiver_id = u.id) ORDER BY created_at DESC LIMIT 1) as last_msg,
                          (SELECT created_at FROM messages WHERE (sender_id = u.id AND receiver_id = :me) OR (sender_id = :me AND receiver_id = u.id) ORDER BY created_at DESC LIMIT 1) as last_time
                          FROM users u
                          WHERE u.id != :me AND (
                              u.id IN (SELECT contact_user_id FROM contacts WHERE user_id = :me)
                              OR u.id IN (SELECT sender_id FROM messages WHERE receiver_id = :me)
                              OR u.id IN (SELECT receiver_id FROM messages WHERE sender_id = :me)
                          )
                          ORDER BY last_time DESC");
    $stmt->execute(['me' => $userId]);
    $conversations = $stmt->fetchAll();

    echo json_encode($conversations);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>