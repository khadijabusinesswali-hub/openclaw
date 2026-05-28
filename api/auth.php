<?php
require_once '../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $countryCode = $_POST['code'] ?? '';
    $name = $_POST['name'] ?? '';
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $identifier = $_POST['identifier'] ?? ''; // For login (username or email)

    // Auto-fix DB (Robustness)
    try {
        $pdo->query("SELECT username FROM users LIMIT 1");
    } catch (Exception $e) {
        try {
            $pdo->exec("ALTER TABLE users ADD COLUMN username VARCHAR(255) UNIQUE AFTER name");
            $pdo->exec("ALTER TABLE users ADD COLUMN email VARCHAR(255) UNIQUE AFTER username");
            $pdo->exec("ALTER TABLE users ADD COLUMN password VARCHAR(255) AFTER email");
        } catch (Exception $ex) {
        }
    }

    if ($action === 'signup') {
        if (empty($phone) || empty($countryCode) || empty($name) || empty($username) || empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            exit;
        }

        try {
            // Check if phone exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE phone_number = ?");
            $stmt->execute([$phone]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Phone number already registered']);
                exit;
            }

            // Check if username exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Username already taken']);
                exit;
            }

            // Check if email exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Email already registered']);
                exit;
            }

            // Hash password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // Create user
            $stmt = $pdo->prepare("INSERT INTO users (name, username, email, password, phone_number, country_code, is_verified) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$name, $username, $email, $hashedPassword, $phone, $countryCode]);
            $userId = $pdo->lastInsertId();

            $_SESSION['user_id'] = $userId;
            $_SESSION['user_name'] = $name;
            $_SESSION['phone'] = $phone;

            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    } else {
        // Login
        if (empty($identifier) || empty($phone) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            exit;
        }

        try {
            // Login by identifier (username or email) and phone
            $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND phone_number = ?");
            $stmt->execute([$identifier, $identifier, $phone]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['phone'] = $user['phone_number'];
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid credentials or phone number']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    }
}
?>