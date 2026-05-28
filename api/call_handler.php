<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false]);
    exit;
}

$me = $_SESSION['user_id'];
$action = $_REQUEST['action'] ?? '';

try {
    if ($action === 'start') {
        $receiverId = $_POST['receiver_id'];
        $type = $_POST['type'];
        $peerId = $_POST['peer_id'];

        $stmt = $pdo->prepare("INSERT INTO calls (caller_id, receiver_id, type, status, peer_id) VALUES (?, ?, ?, 'ringing', ?)");
        $stmt->execute([$me, $receiverId, $type, $peerId]);
        echo json_encode(['success' => true]);

    } elseif ($action === 'check') {
        // Check for incoming calls (for receiver)
        $stmt = $pdo->prepare("SELECT c.*, u.name as caller_name FROM calls c 
                               JOIN users u ON c.caller_id = u.id 
                               WHERE receiver_id = ? AND status = 'ringing' AND created_at > DATE_SUB(NOW(), INTERVAL 30 SECOND)
                               ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$me]);
        $incoming = $stmt->fetch();

        // Check for latest outgoing call status (for caller)
        $stmt = $pdo->prepare("SELECT * FROM calls WHERE caller_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE) ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$me]);
        $outgoing = $stmt->fetch();

        echo json_encode([
            'incoming' => $incoming ? true : false,
            'call' => $incoming ?: $outgoing,
            'is_caller' => $outgoing && !$incoming ? true : false
        ]);

    } elseif ($action === 'accept') {
        $stmt = $pdo->prepare("UPDATE calls SET status = 'accepted' WHERE receiver_id = ? AND status = 'ringing'");
        $stmt->execute([$me]);
        echo json_encode(['success' => true]);

    } elseif ($action === 'reject') {
        $stmt = $pdo->prepare("UPDATE calls SET status = 'rejected', ended_at = NOW() WHERE receiver_id = ? AND status = 'ringing'");
        $stmt->execute([$me]);
        echo json_encode(['success' => true]);

    } elseif ($action === 'end') {
        $stmt = $pdo->prepare("UPDATE calls SET status = 'ended', ended_at = NOW() WHERE (caller_id = ? OR receiver_id = ?) AND status IN ('ringing', 'accepted')");
        $stmt->execute([$me, $me]);
        echo json_encode(['success' => true]);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>