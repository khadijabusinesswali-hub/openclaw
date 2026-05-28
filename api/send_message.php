<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$senderId = $_SESSION['user_id'];
$receiverId = $_POST['receiver_id'] ?? null;
$groupId = $_POST['group_id'] ?? null;
$message = $_POST['message'] ?? '';
$type = $_POST['type'] ?? 'text';

try {
    // Handle Image Upload
    if (isset($_FILES['image'])) {
        $file = $_FILES['image'];
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'assets/images/chats/' . uniqid() . '.' . $ext;

        if (!is_dir('../assets/images/chats/')) {
            mkdir('../assets/images/chats/', 0777, true);
        }

        if (move_uploaded_file($file['tmp_name'], '../' . $filename)) {
            $message = $filename;
            $type = 'image';
        } else {
            echo json_encode(['success' => false, 'message' => 'Upload failed']);
            exit;
        }
    }

    if (empty($message) && !isset($_FILES['image'])) {
        echo json_encode(['success' => false, 'message' => 'Message is empty']);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, group_id, message, type) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$senderId, $receiverId, $groupId, $message, $type]);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>