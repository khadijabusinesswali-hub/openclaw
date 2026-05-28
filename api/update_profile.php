<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];
$name = $_POST['name'] ?? null;
$statusText = $_POST['status_text'] ?? $_POST['status'] ?? null;
$bio = $_POST['bio'] ?? null;
$email = $_POST['email'] ?? null;
$lastSeenPrivacy = $_POST['last_seen_privacy'] ?? null;
$profilePicPrivacy = $_POST['profile_pic_privacy'] ?? null;

try {
    $updates = [];
    $params = [];

    if ($name) {
        $updates[] = "name = ?";
        $params[] = $name;
        $_SESSION['user_name'] = $name;
    }
    if ($statusText) {
        $updates[] = "status_text = ?";
        $params[] = $statusText;
    }
    if ($bio !== null) {
        $updates[] = "bio = ?";
        $params[] = $bio;
    }
    if ($email) {
        $updates[] = "email = ?";
        $params[] = $email;
    }
    if ($lastSeenPrivacy) {
        $updates[] = "last_seen_privacy = ?";
        $params[] = $lastSeenPrivacy;
    }
    if ($profilePicPrivacy) {
        $updates[] = "profile_pic_privacy = ?";
        $params[] = $profilePicPrivacy;
    }

    // Handle File Upload
    if (isset($_FILES['profile_pic'])) {
        $file = $_FILES['profile_pic'];
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'assets/images/profiles/' . $userId . '_' . time() . '.' . $ext;

        if (!is_dir('../assets/images/profiles/')) {
            mkdir('../assets/images/profiles/', 0777, true);
        }

        if (move_uploaded_file($file['tmp_name'], '../' . $filename)) {
            $updates[] = "profile_pic = ?";
            $params[] = $filename;
        }
    }

    if (!empty($updates)) {
        $params[] = $userId;
        $stmt = $pdo->prepare("UPDATE users SET " . implode(", ", $updates) . " WHERE id = ?");
        $stmt->execute($params);
    }

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>