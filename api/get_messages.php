<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit;
}

$me = $_SESSION['user_id'];
$receiverId = $_GET['receiver_id'] ?? null;
$groupId = $_GET['group_id'] ?? null;

try {
    if ($groupId) {
        $stmt = $pdo->prepare("SELECT m.*, u.name as sender_name FROM messages m 
                               JOIN users u ON m.sender_id = u.id 
                               WHERE m.group_id = ? 
                               ORDER BY m.created_at ASC");
        $stmt->execute([$groupId]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM messages 
                               WHERE (sender_id = ? AND receiver_id = ?) 
                               OR (sender_id = ? AND receiver_id = ?) 
                               ORDER BY created_at ASC");
        $stmt->execute([$me, $receiverId, $receiverId, $me]);
    }
    $messages = $stmt->fetchAll();
    echo json_encode($messages);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
