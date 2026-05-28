<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$me = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$receiverId = $_POST['receiver_id'] ?? '';

try {
    if ($action === 'clear') {
        if (!$receiverId) {
            echo json_encode(['success' => false, 'message' => 'Missing receiver ID']);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM messages WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)");
        $stmt->execute([$me, $receiverId, $receiverId, $me]);

        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>