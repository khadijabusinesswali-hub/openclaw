<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$me = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

try {
    if ($action === 'create') {
        $name = $_POST['name'] ?? 'New Group';
        $description = $_POST['description'] ?? '';
        $members = json_decode($_POST['members'] ?? '[]'); // Array of user IDs

        $stmt = $pdo->prepare("INSERT INTO groups (name, description, creator_id) VALUES (?, ?, ?)");
        $stmt->execute([$name, $description, $me]);
        $groupId = $pdo->lastInsertId();

        // Add creator as admin
        $stmt = $pdo->prepare("INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, 'admin')");
        $stmt->execute([$groupId, $me]);

        // Add members
        $stmt = $pdo->prepare("INSERT INTO group_members (group_id, user_id) VALUES (?, ?)");
        foreach ($members as $memberId) {
            $stmt->execute([$groupId, $memberId]);
        }

        echo json_encode(['success' => true, 'group_id' => $groupId]);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>