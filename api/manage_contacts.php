<?php
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit;
}

header('Content-Type: application/json');

$userId = $_SESSION['user_id'];
$action = $_REQUEST['action'] ?? '';
$contactId = $_REQUEST['contact_id'] ?? '';

try {
    if ($action === 'get') {
        $stmt = $pdo->prepare("
            SELECT u.id, u.name, u.phone_number, u.profile_pic, u.status_text, u.username
            FROM contacts c
            JOIN users u ON c.contact_user_id = u.id
            WHERE c.user_id = ?
            ORDER BY u.name ASC
        ");
        $stmt->execute([$userId]);
        $contacts = $stmt->fetchAll();
        echo json_encode($contacts);
    } elseif ($action === 'add') {
        if (!$contactId) {
            echo json_encode(['success' => false, 'message' => 'Missing contact ID']);
            exit;
        }
        $stmt = $pdo->prepare("INSERT IGNORE INTO contacts (user_id, contact_user_id) VALUES (?, ?)");
        $stmt->execute([$userId, $contactId]);
        echo json_encode(['success' => true]);
    } elseif ($action === 'delete') {
        if (!$contactId) {
            echo json_encode(['success' => false, 'message' => 'Missing contact ID']);
            exit;
        }
        $stmt = $pdo->prepare("DELETE FROM contacts WHERE user_id = ? AND contact_user_id = ?");
        $stmt->execute([$userId, $contactId]);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>