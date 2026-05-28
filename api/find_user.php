<?php
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit;
}

$query = $_GET['q'] ?? '';
$id = $_GET['id'] ?? '';
$userId = $_SESSION['user_id'];

try {
    if ($id) {
        $stmt = $pdo->prepare("SELECT id, name, phone_number, profile_pic FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        echo json_encode($user);
    } elseif ($query) {
        // Strip non-numeric characters for phone number search
        $cleanQuery = preg_replace('/[^0-9]/', '', $query);

        // Base search on name, username, email, and exact phone number
        $sql = "SELECT id, name, phone_number, profile_pic, username, status_text FROM users 
                WHERE (name LIKE :q 
                OR phone_number LIKE :q 
                OR username LIKE :q 
                OR email LIKE :q";

        $params = ['q' => "%$query%", 'me' => $userId];

        // If it looks like a phone number, search by cleaned phone number (match last 10 digits)
        if (!empty($cleanQuery) && strlen($cleanQuery) >= 7) {
            $last10 = substr($cleanQuery, -10);
            $sql .= " OR REPLACE(REPLACE(REPLACE(REPLACE(phone_number, '+', ''), ' ', ''), '-', ''), '(', '') LIKE :cq";
            $params['cq'] = "%$last10%";
        }

        $sql .= ") AND id != :me LIMIT 10";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll();

        // Also include status_text for the UI
        echo json_encode($users);
    } else {
        echo json_encode([]);
    }
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>