<?php
require_once '../config.php';
header('Content-Type: application/json');

// Read WA service URL from settings table (admin can update via panel)
try {
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'wa_service_url'");
    $stmt->execute();
    $row = $stmt->fetch();
    $waUrl = $row ? rtrim($row['setting_value'], '/') : 'http://localhost:3000';
} catch (Exception $e) {
    $waUrl = 'http://localhost:3000';
}

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $waUrl . '/status');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response === false || $httpCode !== 200) {
    echo json_encode(['status' => 'OFFLINE', 'message' => 'WhatsApp service unreachable.']);
} else {
    echo $response;
}
?>