<?php
require_once '../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = $_POST['phone'] ?? '';
    $countryCode = $_POST['code'] ?? '';
    $name = $_POST['name'] ?? '';
    $fullNumber = $countryCode . $phone;

    if (empty($phone) || empty($countryCode)) {
        echo json_encode(['success' => false, 'message' => 'Phone number is required']);
        exit;
    }

    // Check if user exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE phone_number = ?");
    $stmt->execute([$phone]);
    $user = $stmt->fetch();

    if ($name && $user) {
        echo json_encode(['success' => false, 'message' => 'User already exists. Please login.']);
        exit;
    }

    if (!$name && !$user) {
        echo json_encode(['success' => false, 'message' => 'User not found. Please sign up.']);
        exit;
    }

    // Generate 6-digit OTP
    $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    try {
        if ($name) {
            // New user (Signup)
            $stmt = $pdo->prepare("INSERT INTO users (name, phone_number, country_code, otp_code, otp_expires_at) VALUES (?, ?, ?, ?, ?) 
                                 ON DUPLICATE KEY UPDATE otp_code = VALUES(otp_code), otp_expires_at = VALUES(otp_expires_at)");
            $stmt->execute([$name, $phone, $countryCode, $otp, $expires]);
        } else {
            // Existing user (Login)
            $stmt = $pdo->prepare("UPDATE users SET otp_code = ?, otp_expires_at = ? WHERE phone_number = ?");
            $stmt->execute([$otp, $expires, $phone]);
        }

        // Trigger Node.js WhatsApp Service
        // We assume the Node.js service is running on port 3000
        $ch = curl_init('http://localhost:3000/send-message');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            'number' => $fullNumber,
            'message' => "🔐 Your Phoneopia verification code:\n\n$otp\n\nValid for 10 minutes. Do not share this code with anyone."
        ]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Even if Node.js fails (e.g. admin not connected), we return success for UI flow
        // In real production, you'd handle the Node.js error
        echo json_encode(['success' => true, 'otp' => $otp]); // otp included for testing
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?>