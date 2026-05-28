<?php
require_once '../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullNumber = $_POST['phone'] ?? '';
    $otp = $_POST['otp'] ?? '';

    if (empty($fullNumber) || empty($otp)) {
        echo json_encode(['success' => false, 'message' => 'OTP is required']);
        exit;
    }

    try {
        // Find most recent OTP for this number
        $stmt = $pdo->prepare("SELECT * FROM users WHERE CONCAT(country_code, phone_number) = ? AND otp_code = ? AND otp_expires_at > NOW() ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$fullNumber, $otp]);
        $user = $stmt->fetch();

        if ($user) {
            $update = $pdo->prepare("UPDATE users SET is_verified = 1, otp_code = NULL WHERE id = ?");
            $update->execute([$user['id']]);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];

            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid or expired code']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}
?>