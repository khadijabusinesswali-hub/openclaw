<?php
// Force HTTPS for secure calling (WebRTC requires HTTPS)
if ((empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === "off") && $_SERVER['HTTP_HOST'] !== 'localhost') {
    header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
    exit;
}
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$userName = $_SESSION['user_name'] ?? 'User';
$userId = $_SESSION['user_id'];

// Fetch current user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$currentUser = $stmt->fetch();

// Auto-migration check (ensures columns exist)
try {
    // Ensure basic columns exist in users table
    if (!isset($currentUser['profile_pic'])) {
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS status_text VARCHAR(255) DEFAULT 'Available'");
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_pic VARCHAR(255) DEFAULT 'assets/images/default-avatar.png'");
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS bio TEXT DEFAULT NULL");
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS email VARCHAR(255) DEFAULT NULL");
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS username VARCHAR(100) DEFAULT NULL");
    }

    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS last_seen_privacy ENUM('everyone', 'contacts', 'nobody') DEFAULT 'everyone'");
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_pic_privacy ENUM('everyone', 'contacts', 'nobody') DEFAULT 'everyone'");
    $pdo->exec("ALTER TABLE groups ADD COLUMN IF NOT EXISTS description TEXT DEFAULT NULL");

    // Create contacts table
    $pdo->exec("CREATE TABLE IF NOT EXISTS contacts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        contact_user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY (user_id, contact_user_id)
    )");

    // Create calls table
    $pdo->exec("CREATE TABLE IF NOT EXISTS calls (
        id INT AUTO_INCREMENT PRIMARY KEY,
        caller_id INT NOT NULL,
        receiver_id INT NOT NULL,
        type ENUM('audio', 'video') NOT NULL,
        status ENUM('ringing', 'accepted', 'rejected', 'ended') DEFAULT 'ringing',
        peer_id VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        ended_at TIMESTAMP NULL
    )");
} catch (Exception $e) {
    // Silent fail if something is wrong with ALTER
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phoneopia - Messaging</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://unpkg.com/peerjs@1.4.7/dist/peerjs.min.js"></script>
    <style>
        body {
            background: #fdfdfd;
            color: #1e293b;
            display: flex;
            height: 100vh;
            overflow: hidden;
            margin: 0;
            align-items: stretch !important;
            justify-content: flex-start !important;
        }

        /* App Layout */
        .app-sidebar {
            width: 380px;
            background: white;
            border-right: 1px solid #f1f5f9;
            display: flex;
            flex-direction: column;
            z-index: 10;
        }

        .app-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: #fdfdfd;
            position: relative;
        }

        /* Sidebar Header */
        .sidebar-header {
            padding: 6px 16px;
            background: #ffffff;
            border-bottom: 1px solid #f8fafc;
        }

        .user-profile {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }

        .user-info-box {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
        }

        .user-avatar {
            width: 52px;
            height: 52px;
            background: #E8523A;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 22px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(232, 82, 58, 0.15);
            border: 2px solid white;
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .user-details h3 {
            font-size: 17px;
            font-weight: 800;
            margin: 0;
            color: #0f172a;
        }

        .user-details p {
            font-size: 13px;
            color: #94a3b8;
            margin: 2px 0 0 0;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 180px;
        }

        .status-indicator {
            position: absolute;
            bottom: 2px;
            right: 2px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            border: 2.5px solid white;
            background: #22c55e;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .action-btn-circle {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            border: 2px solid #fff1f0;
            background: #ffffff;
            color: #E8523A;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            box-shadow: 0 4px 10px rgba(232, 82, 58, 0.05);
        }

        .action-btn-circle:hover {
            background: #fff1f0;
            transform: scale(1.05);
        }

        .action-btn {
            background: none;
            border: none;
            color: #64748b;
            font-size: 22px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 8px;
        }

        .action-btn:hover {
            color: #E8523A;
            transform: scale(1.1);
        }

        .settings-btn-ghost {
            background: none;
            border: none;
            color: #64748b;
            font-size: 20px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .settings-btn-ghost:hover {
            color: #1e293b;
            transform: rotate(30deg);
        }

        .search-bar {
            position: relative;
        }

        .search-bar i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
        }

        .search-bar input {
            width: 100%;
            padding: 14px 16px 14px 48px;
            background: #f1f5f9;
            border: none;
            border-radius: 16px;
            outline: none;
            font-size: 15px;
            font-weight: 500;
            transition: all 0.2s;
            color: #1e293b;
        }

        .search-bar input::placeholder {
            color: #94a3b8;
        }

        .search-bar input:focus {
            background: #e2e8f0;
            box-shadow: 0 0 0 4px rgba(232, 82, 58, 0.05);
        }

        /* Tabs */
        .sidebar-tabs {
            display: flex;
            padding: 0 24px;
            gap: 12px;
            margin: 20px 0;
        }

        .tab-btn {
            flex: 1;
            padding: 12px;
            border: none;
            background: transparent;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 700;
            color: #64748b;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.2s;
        }

        .tab-btn i {
            font-size: 18px;
        }

        .tab-btn.active {
            background: #E8523A;
            color: white;
            box-shadow: 0 8px 20px rgba(232, 82, 58, 0.2);
        }

        .tab-btn:not(.active):hover {
            color: #E8523A;
            background: #fff5f5;
        }

        /* Conversation List */
        .conv-list {
            flex: 1;
            overflow-y: auto;
            scrollbar-width: thin;
        }

        .conv-item {
            padding: 18px 24px;
            display: flex;
            align-items: center;
            gap: 16px;
            cursor: pointer;
            transition: all 0.2s;
            border-bottom: 1px solid #fdfdfd;
        }

        .conv-item:hover {
            background: #fdfdfd;
            background: linear-gradient(to right, #ffffff, #fffafa);
        }

        .conv-item.active {
            background: #fff5f5;
            border-right: 4px solid #E8523A;
        }

        .conv-avatar {
            width: 54px;
            height: 54px;
            border-radius: 16px;
            background: #f1f5f9;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: #64748b;
            overflow: hidden;
        }

        .conv-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .conv-info {
            flex: 1;
            min-width: 0;
        }

        .conv-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 4px;
        }

        .conv-name {
            font-weight: 800;
            font-size: 15px;
            color: #0f172a;
        }

        .conv-time {
            font-size: 11px;
            color: #94a3b8;
        }

        .conv-msg {
            font-size: 13px;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Welcome Screen */
        .welcome-screen {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            padding: 40px;
            padding-top: 15vh;
            text-align: center;
            background: #fdfdfd;
        }

        .welcome-icon {
            width: 140px;
            height: 140px;
            background: #fff1f0;
            border-radius: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 32px;
            box-shadow: 0 15px 35px rgba(232, 82, 58, 0.08);
            border: 1px solid #fff1f0;
        }

        .welcome-icon svg {
            width: 70px;
            height: 70px;
            fill: #E8523A;
        }

        .welcome-screen h2 {
            font-size: 48px;
            font-weight: 800;
            color: #ff6b52;
            margin-bottom: 16px;
            letter-spacing: -1.5px;
        }

        .welcome-screen p {
            color: #64748b;
            max-width: 340px;
            line-height: 1.6;
            font-size: 16px;
            font-weight: 500;
        }

        /* Main Chat Area */
        .chat-container {
            display: none;
            flex-direction: column;
            height: 100%;
        }

        .chat-header {
            padding: 20px 32px;
            background: white;
            border-bottom: 1px solid #f8fafc;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
            z-index: 5;
        }

        .chat-header .user-avatar {
            width: 46px;
            height: 46px;
            border-radius: 50%;
        }

        .chat-header .user-details h3 {
            font-size: 16px;
            font-weight: 800;
        }

        .chat-header .user-details p {
            font-size: 12px;
            color: #22c55e;
            font-weight: 600;
        }

        .chat-header .header-actions {
            margin-left: auto;
            gap: 12px;
        }

        .chat-body {
            flex: 1;
            padding: 32px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 16px;
            background: #fdfdfd;
            background-image: radial-gradient(#E8523A05 1px, transparent 1px);
            background-size: 20px 20px;
        }

        .msg-bubble {
            max-width: 65%;
            padding: 12px 18px;
            border-radius: 18px;
            font-size: 14px;
            line-height: 1.5;
            position: relative;
        }

        .msg-sent {
            align-self: flex-end;
            background: #E8523A;
            color: white;
            border-bottom-right-radius: 4px;
            box-shadow: 0 4px 15px rgba(232, 82, 58, 0.2);
        }

        .msg-received {
            align-self: flex-start;
            background: white;
            color: #1e293b;
            border-bottom-left-radius: 4px;
            border: 1px solid #f1f5f9;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.02);
        }

        .msg-time {
            font-size: 10px;
            opacity: 0.7;
            display: block;
            margin-top: 4px;
            text-align: right;
        }

        .chat-footer {
            padding: 24px 32px;
            background: white;
            border-top: 1px solid #f1f5f9;
            display: flex;
            gap: 16px;
            align-items: center;
        }

        .chat-input {
            flex: 1;
            background: #f8fafc;
            border: 1.5px solid #f1f5f9;
            border-radius: 16px;
            padding: 14px 20px;
            outline: none;
            transition: all 0.2s;
        }

        .chat-input:focus {
            border-color: #E8523A;
            background: white;
        }

        .btn-send {
            width: 48px;
            height: 48px;
            background: #E8523A;
            color: white;
            border: none;
            border-radius: 16px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            box-shadow: 0 8px 20px rgba(232, 82, 58, 0.2);
        }

        /* Modals */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(8px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            animation: fadeIn 0.2s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        .modal-content {
            background: white;
            width: 480px;
            max-height: 90vh;
            border-radius: 28px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 25px 70px rgba(0, 0, 0, 0.2);
            animation: slideUp 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        @keyframes slideUp {
            from {
                transform: translateY(30px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            padding: 20px 24px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            font-size: 18px;
            font-weight: 800;
            color: #1e293b;
            margin: 0;
        }

        .modal-body {
            padding: 24px;
            overflow-y: auto;
            flex: 1;
            scrollbar-width: thin;
        }

        .modal-footer {
            padding: 20px 24px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            gap: 12px;
            background: #ffffff;
        }

        /* Modal Elements */
        .modal-label {
            display: block;
            font-size: 11px;
            font-weight: 800;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .modal-input {
            width: 100%;
            padding: 14px 18px;
            background: #f8fafc;
            border: 1.5px solid #f1f5f9;
            border-radius: 14px;
            font-size: 15px;
            font-weight: 500;
            outline: none;
            transition: all 0.2s;
            margin-bottom: 20px;
            color: #1e293b;
        }

        .modal-input:focus {
            border-color: #ff6b52;
            background: white;
            box-shadow: 0 0 0 4px rgba(232, 82, 58, 0.05);
        }

        .modal-textarea {
            width: 100%;
            padding: 14px 18px;
            background: #f8fafc;
            border: 1.5px solid #f1f5f9;
            border-radius: 14px;
            font-size: 15px;
            font-weight: 500;
            outline: none;
            transition: all 0.2s;
            margin-bottom: 20px;
            min-height: 100px;
            resize: none;
        }

        .btn-modal-primary {
            width: 100%;
            padding: 14px;
            background: #ff6b52;
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.2s;
        }

        .btn-modal-primary:hover {
            background: #E8523A;
            box-shadow: 0 4px 12px rgba(232, 82, 58, 0.2);
        }

        .btn-modal-secondary {
            flex: 1;
            padding: 14px;
            background: #f1f5f9;
            color: #64748b;
            border: none;
            border-radius: 14px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-modal-outline {
            flex: 1;
            padding: 14px;
            background: white;
            color: #ff6b52;
            border: 1.5px solid #f1f5f9;
            border-radius: 14px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
        }

        /* Settings Specific */
        .settings-avatar-area {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 30px;
            position: relative;
        }

        .profile-preview-large {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            background: #7c3aed;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 40px;
            font-weight: 800;
            border: 4px solid white;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
        }

        .profile-preview-large img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .upload-badge-float {
            position: absolute;
            bottom: 0;
            right: calc(50% - 55px);
            width: 32px;
            height: 32px;
            background: #ff6b52;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 3px solid white;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .settings-user-info {
            text-align: center;
            margin-top: 15px;
        }

        .settings-user-info h3 {
            font-size: 20px;
            font-weight: 800;
            margin: 0;
            color: #1e293b;
        }

        .settings-user-info p {
            font-size: 13px;
            color: #94a3b8;
            margin: 4px 0 0 0;
        }

        .settings-section-title {
            font-size: 11px;
            font-weight: 800;
            color: #ff6b52;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 24px 0 12px;
            display: block;
        }

        .privacy-option {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #f8fafc;
        }

        .privacy-option label {
            font-size: 14px;
            font-weight: 600;
            color: #475569;
        }

        .privacy-option select {
            background: #f1f5f9;
            border: none;
            padding: 8px 12px;
            border-radius: 8px;
            font-weight: 700;
            color: #1e293b;
        }

        .notification-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
        }

        /* Toggle Switch */
        .switch {
            position: relative;
            display: inline-block;
            width: 44px;
            height: 24px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #e2e8f0;
            transition: .4s;
            border-radius: 24px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked+.slider {
            background-color: #ff6b52;
        }

        input:checked+.slider:before {
            transform: translateX(20px);
        }

        /* Call UI */
        .call-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            color: white;
            display: none;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 3000;
        }

        .call-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: #E8523A;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 60px;
            font-weight: 800;
            box-shadow: 0 0 50px rgba(232, 82, 58, 0.4);
            overflow: hidden;
        }

        .call-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .call-status {
            font-size: 18px;
            opacity: 0.8;
            margin-bottom: 60px;
            z-index: 3500;
            position: relative;
        }

        #callName {
            z-index: 3500;
            position: relative;
        }

        #callAvatar {
            z-index: 3500;
            position: relative;
        }

        .call-actions {
            display: flex;
            gap: 40px;
            z-index: 3500;
            position: relative;
        }

        .call-btn {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .call-btn:hover {
            transform: scale(1.1);
        }

        .btn-accept {
            background: #22c55e;
            color: white;
        }

        .btn-reject {
            background: #ef4444;
            color: white;
        }

        .btn-mute {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }

        #remoteVideo {
            width: 100%;
            height: 100%;
            position: absolute;
            top: 0;
            left: 0;
            object-fit: cover;
        }

        #localVideo {
            width: 120px;
            height: 160px;
            position: absolute;
            bottom: 100px;
            right: 30px;
            border-radius: 16px;
            border: 2px solid white;
            object-fit: cover;
            z-index: 10;
        }
    </style>
</head>

<body>
    <!-- Sidebar -->
    <aside class="app-sidebar">
        <div class="sidebar-header">
            <div class="user-profile">
                <div class="user-info-box" onclick="openModal('settingsModal')" style="cursor: pointer;">
                    <div class="user-avatar" id="myAvatar">
                        <?php if ($currentUser['profile_pic'] && $currentUser['profile_pic'] != 'assets/images/default-avatar.png'): ?>
                            <img src="<?php echo $currentUser['profile_pic']; ?>" alt="">
                        <?php else: ?>
                            <div class="avatar-letter"><?php echo substr($userName, 0, 1); ?></div>
                        <?php endif; ?>
                        <div class="status-indicator online"></div>
                    </div>
                    <div class="user-details">
                        <h3 id="sidebarMyName"><?php echo htmlspecialchars($userName); ?></h3>
                        <p id="sidebarMyStatus">
                            <?php echo htmlspecialchars($currentUser['status_text'] ?? 'Available'); ?>
                        </p>
                    </div>
                </div>
                <div class="header-actions">
                    <button class="action-btn-circle" onclick="openModal('addContactModal')" title="Add Contact">
                        <i class="fas fa-plus"></i>
                    </button>
                    <button class="settings-btn-ghost" onclick="openModal('settingsModal')" title="Settings">
                        <i class="fas fa-cog"></i>
                    </button>
                </div>
            </div>
            <div class="search-bar">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Search chats or contacts..." id="sidebarSearch">
            </div>
        </div>

        <div class="sidebar-tabs">
            <button class="tab-btn active" id="btnShowChats" onclick="switchTab('chats')">
                <i class="far fa-comment-dots"></i> Chats
            </button>
            <button class="tab-btn" id="btnShowContacts" onclick="switchTab('contacts')">
                <i class="fas fa-user-friends"></i> Contacts
            </button>
        </div>

        <div class="conv-list" id="conversationList">
            <!-- Loaded by JS -->
            <p style="text-align: center; color: #94a3b8; padding: 40px;">Loading chats...</p>
        </div>

        <!-- Contacts List (Hidden by default) -->
        <div class="conv-list" id="contactsList" style="display: none;">
            <div class="contacts-header"
                style="padding: 20px 24px; display: flex; justify-content: space-between; align-items: center;">
                <span
                    style="font-weight: 800; color: #1e293b; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">My
                    Contacts</span>
                <button class="btn-add-small" onclick="openModal('addContactModal')"
                    style="background: #E8523A; color: white; border: none; padding: 8px 16px; border-radius: 10px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 6px;">
                    <i class="fas fa-plus"></i> Add
                </button>
            </div>
            <div id="contactsItems">
                <!-- Contacts loaded here -->
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="app-main">
        <div class="welcome-screen" id="welcomeScreen">
            <div class="welcome-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z" />
                </svg>
            </div>
            <h2>Welcome to Phoneopia</h2>
            <p>Select a conversation to start chatting or add someone new.</p>
        </div>

        <div class="chat-container" id="chatContainer">
            <div class="chat-header">
                <div class="user-avatar" id="activeChatAvatar">?</div>
                <div class="user-details">
                    <h3 id="activeChatName">Loading...</h3>
                    <p id="activeChatStatus"></p>
                </div>
                <div class="header-actions">
                    <button class="action-btn" onclick="startCall('audio')" title="Voice Call"><i
                            class="fas fa-phone"></i></button>
                    <button class="action-btn" onclick="startCall('video')" title="Video Call"><i
                            class="fas fa-video"></i></button>
                    <button class="action-btn" onclick="clearChat()" title="Clear Chat" style="color: #ef4444;"><i
                            class="fas fa-broom"></i></button>
                </div>
            </div>

            <div class="chat-body" id="chatBody">
                <!-- Messages loaded here -->
            </div>

            <div class="chat-footer">
                <button class="action-btn" onclick="document.getElementById('chatImageInput').click()"><i
                        class="fas fa-image"></i></button>
                <input type="file" id="chatImageInput" style="display: none;" accept="image/*"
                    onchange="sendImage(this)">
                <input type="text" class="chat-input" id="messageInput" placeholder="Type a message..."
                    onkeypress="if(event.key === 'Enter') sendMessage()">
                <button class="btn-send" onclick="sendMessage()"><i class="fas fa-paper-plane"></i></button>
            </div>
        </div>
    </main>

    <!-- Settings Modal -->
    <div class="modal-overlay" id="settingsModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Settings</h2>
                <button class="settings-btn-ghost" onclick="closeModal('settingsModal')"><i
                        class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="settings-avatar-area">
                    <div class="profile-preview-large" id="settingsAvatarPreview">
                        <?php if ($currentUser['profile_pic'] && $currentUser['profile_pic'] != 'assets/images/default-avatar.png'): ?>
                            <img src="<?php echo $currentUser['profile_pic']; ?>" alt="">
                        <?php else: ?>
                            <div class="avatar-letter-large"><?php echo substr($userName, 0, 1); ?></div>
                        <?php endif; ?>
                    </div>
                    <label class="upload-badge-float" for="profilePicInput">
                        <i class="fas fa-camera"></i>
                    </label>
                    <input type="file" id="profilePicInput" style="display: none;" accept="image/*"
                        onchange="previewImage(this)">

                    <div class="settings-user-info">
                        <h3><?php echo htmlspecialchars($userName); ?></h3>
                        <p>@user_<?php echo $userId; ?></p>
                    </div>
                </div>

                <div class="settings-sections">
                    <span class="settings-section-title">Profile</span>

                    <label class="modal-label">Display Name</label>
                    <input type="text" class="modal-input" id="settingsName"
                        value="<?php echo htmlspecialchars($userName); ?>" placeholder="Your name">

                    <label class="modal-label">Status Message</label>
                    <input type="text" class="modal-input" id="settingsStatusText"
                        value="<?php echo htmlspecialchars($currentUser['status_text'] ?? 'Hey there! I am using Phoneopia.'); ?>"
                        placeholder="Status">

                    <label class="modal-label">Bio</label>
                    <textarea class="modal-input modal-textarea" id="settingsBio"
                        placeholder="Tell us about yourself..."><?php echo htmlspecialchars($currentUser['bio'] ?? ''); ?></textarea>

                    <label class="modal-label">Email</label>
                    <input type="email" class="modal-input" id="settingsEmail"
                        value="<?php echo htmlspecialchars($currentUser['email'] ?? ''); ?>"
                        placeholder="Email address">

                    <span class="settings-section-title">Privacy</span>

                    <div class="privacy-option">
                        <label>Last Seen</label>
                        <select id="privacyLastSeen">
                            <option value="everyone" <?php echo $currentUser['last_seen_privacy'] == 'everyone' ? 'selected' : ''; ?>>Everyone</option>
                            <option value="contacts" <?php echo $currentUser['last_seen_privacy'] == 'contacts' ? 'selected' : ''; ?>>Contacts</option>
                            <option value="nobody" <?php echo $currentUser['last_seen_privacy'] == 'nobody' ? 'selected' : ''; ?>>Nobody</option>
                        </select>
                    </div>

                    <div class="privacy-option">
                        <label>Profile Photo</label>
                        <select id="privacyProfilePic">
                            <option value="everyone" <?php echo $currentUser['profile_pic_privacy'] == 'everyone' ? 'selected' : ''; ?>>Everyone</option>
                            <option value="contacts" <?php echo $currentUser['profile_pic_privacy'] == 'contacts' ? 'selected' : ''; ?>>Contacts</option>
                            <option value="nobody" <?php echo $currentUser['profile_pic_privacy'] == 'nobody' ? 'selected' : ''; ?>>Nobody</option>
                        </select>
                    </div>

                    <span class="settings-section-title">Notifications</span>
                    <div class="notification-row">
                        <label style="font-size: 14px; font-weight: 600; color: #475569;">Browser Notifications</label>
                        <label class="switch">
                            <input type="checkbox" checked>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn-modal-outline" onclick="window.location.href='logout.php'">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </button>
                <button class="btn-modal-primary" style="flex: 2;" onclick="saveSettings()">Save Changes</button>
            </div>
        </div>
    </div>

    <!-- Add Contact Modal -->
    <div class="modal-overlay" id="addContactModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add Contact</h2>
                <button class="settings-btn-ghost" onclick="closeModal('addContactModal')"><i
                        class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <label class="modal-label">ENTER PHONE NUMBER (WITH COUNTRY CODE)</label>
                <input type="text" class="modal-input" id="userSearchInput" placeholder="e.g. +923001234567"
                    onkeypress="if(event.key === 'Enter') searchUsers(this.value)">

                <button class="btn-modal-primary"
                    onclick="searchUsers(document.getElementById('userSearchInput').value)">
                    <i class="fas fa-search"></i> Find Contact
                </button>

                <div id="userSearchResults" class="search-results-area" style="margin-top: 20px;">
                    <!-- Results appear here -->
                </div>

                <hr style="border: 0; border-top: 1px solid #f1f5f9; margin: 24px 0;">

                <button class="btn-modal-primary" style="background: #ff7e67;"
                    onclick="openModal('createGroupModal'); closeModal('addContactModal');">
                    <i class="fas fa-users"></i> Create Group Chat
                </button>
            </div>
        </div>
    </div>

    <!-- Create Group Modal -->
    <div class="modal-overlay" id="createGroupModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Create Group</h2>
                <button class="settings-btn-ghost" onclick="closeModal('createGroupModal')"><i
                        class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <label class="modal-label">GROUP NAME *</label>
                <input type="text" class="modal-input" id="groupNameInput" placeholder="Enter group name">

                <label class="modal-label">DESCRIPTION</label>
                <textarea class="modal-input modal-textarea" id="groupDescriptionInput"
                    placeholder="Optional description"></textarea>

                <label class="modal-label">ADD MEMBERS</label>
                <div id="groupMembersList"
                    style="margin-top: 10px; background: white; border: 1px solid #fff1f0; border-radius: 16px; min-height: 100px; padding: 12px;">
                    <p style="text-align: center; color: #94a3b8; font-size: 14px; padding: 20px;">No contacts. Add some
                        first.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn-modal-secondary" onclick="closeModal('createGroupModal')">Cancel</button>
                <button class="btn-modal-primary" style="flex: 2;" onclick="createGroup()">Create Group</button>
            </div>
        </div>
    </div>

    <!-- Call Overlay -->
    <div class="call-overlay" id="callOverlay">
        <video id="remoteVideo" autoplay playsinline></video>
        <video id="localVideo" autoplay muted playsinline></video>

        <div class="call-avatar" id="callAvatar">?</div>
        <h2 id="callName">User Name</h2>
        <p class="call-status" id="callStatusText">Ringing...</p>

        <div class="call-actions">
            <button class="call-btn btn-accept" id="btnAccept" style="display: none;" onclick="acceptCall()"><i
                    class="fas fa-phone"></i></button>
            <button class="call-btn btn-reject" onclick="endCall()"><i class="fas fa-phone-slash"></i></button>
            <button class="call-btn btn-mute" id="btnMute" onclick="toggleMute()"><i
                    class="fas fa-microphone"></i></button>
        </div>
    </div>

    <audio id="ringtone" src="https://assets.mixkit.co/active_storage/sfx/2358/2358-preview.mp3" loop></audio>

    <script>
        // Global error handler to find hidden bugs
        window.onerror = function (msg, url, lineNo, columnNo, error) {
            alert("System Error Found!\n\nMessage: " + msg + "\nLine: " + lineNo);
            return false;
        };

        let activeConversation = null;
        let myId = <?php echo $userId; ?>;
        let peer = null;
        let currentCall = null;
        let localStream = null;
        let currentTab = 'chats';
        let isMuted = false;
        let callPollInterval = null;

        // Initialize App
        document.addEventListener('DOMContentLoaded', () => {
            loadConversations();
            initPeer();

            // Poll for messages
            setInterval(() => {
                if (activeConversation) loadMessages(activeConversation);
                if (currentTab === 'chats') loadConversations();
                checkIncomingCalls();
            }, 3000);

            // Sidebar Search Filtering
            document.getElementById('sidebarSearch').addEventListener('input', (e) => {
                const query = e.target.value.toLowerCase();
                filterList(query);
            });
        });

        function filterList(query) {
            const items = document.querySelectorAll('.conv-item, .contact-item');
            items.forEach(item => {
                const name = item.querySelector('h3, span').innerText.toLowerCase();
                const match = name.includes(query);
                item.style.display = match ? 'flex' : 'none';
            });
        }

        function openModal(id) { document.getElementById(id).style.display = 'flex'; }
        function closeModal(id) { document.getElementById(id).style.display = 'none'; }

        function switchTab(tab) {
            currentTab = tab;
            document.getElementById('btnShowChats').classList.toggle('active', tab === 'chats');
            document.getElementById('btnShowContacts').classList.toggle('active', tab === 'contacts');

            document.getElementById('conversationList').style.display = tab === 'chats' ? 'block' : 'none';
            document.getElementById('contactsList').style.display = tab === 'contacts' ? 'block' : 'none';

            if (tab === 'chats') {
                loadConversations();
            } else {
                loadContacts();
            }
        }

        function initPeer() {
            peer = new Peer('phoneopia_' + myId);

            peer.on('open', (id) => {
                console.log('My peer ID is: ' + id);
            });

            peer.on('call', (call) => {
                incomingCall(call);
            });

            peer.on('error', (err) => {
                console.error('PeerJS error:', err);
                if (err.type === 'unavailable-id') {
                    alert('You are already logged in on another tab/device. Please close it.');
                }
            });
        }

        async function loadConversations() {
            const res = await fetch('api/get_conversations.php');
            const data = await res.json();
            const list = document.getElementById('conversationList');
            if (currentTab !== 'chats') return;
            list.innerHTML = '';

            if (data.length === 0) {
                list.innerHTML = `
                    <div style="text-align: center; color: #94a3b8; padding: 40px;">
                        <i class="far fa-comment-dots" style="font-size: 40px; margin-bottom: 15px; display: block; opacity: 0.3;"></i>
                        <p>No chats yet.<br>Start one by clicking +</p>
                    </div>
                `;
                return;
            }

            data.forEach(c => {
                const div = document.createElement('div');
                div.className = `conv-item ${activeConversation && activeConversation.id == c.id ? 'active' : ''}`;
                div.onclick = () => selectConversation(c);

                const avatar = c.profile_pic && c.profile_pic != 'assets/images/default-avatar.png'
                    ? `<img src="${c.profile_pic}">`
                    : `<div class="avatar-letter">${c.name[0]}</div>`;

                div.innerHTML = `
                    <div class="conv-avatar">${avatar}</div>
                    <div class="conv-info">
                        <div class="conv-top">
                            <span class="conv-name">${c.name}</span>
                            <span class="conv-time">${c.last_time ? formatTime(c.last_time) : ''}</span>
                        </div>
                        <p class="conv-msg">${c.last_msg || 'Start chatting...'}</p>
                    </div>
                `;
                list.appendChild(div);
            });
        }

        async function loadContacts() {
            const res = await fetch('api/manage_contacts.php?action=get');
            const data = await res.json();
            const list = document.getElementById('contactsItems');
            list.innerHTML = '';

            if (data.length === 0) {
                list.innerHTML = `
                    <div style="text-align: center; color: #94a3b8; padding: 60px 40px; display: flex; flex-direction: column; align-items: center;">
                        <div style="width: 80px; height: 80px; background: #fff5f5; border-radius: 24px; display: flex; align-items: center; justify-content: center; margin-bottom: 20px;">
                            <i class="far fa-address-book" style="font-size: 32px; color: #E8523A; opacity: 0.6;"></i>
                        </div>
                        <p style="font-weight: 600; font-size: 16px; color: #64748b; margin-bottom: 8px;">No contacts yet.</p>
                        <p style="font-size: 14px; opacity: 0.8;">Search and add people to start chatting.</p>
                    </div>
                `;
                return;
            }

            data.forEach(c => {
                const div = document.createElement('div');
                div.className = `conv-item ${activeConversation && activeConversation.id == c.id ? 'active' : ''}`;
                div.style.position = 'relative';

                const avatar = c.profile_pic && c.profile_pic != 'assets/images/default-avatar.png'
                    ? `<img src="${c.profile_pic}">`
                    : `<div class="avatar-letter">${c.name[0]}</div>`;

                div.innerHTML = `
                    <div class="conv-avatar" onclick="selectConversation(${JSON.stringify(c).replace(/"/g, '&quot;')})">${avatar}</div>
                    <div class="conv-info" onclick="selectConversation(${JSON.stringify(c).replace(/"/g, '&quot;')})">
                        <div class="conv-top">
                            <span class="conv-name">${c.name}</span>
                        </div>
                        <p class="conv-msg">${c.status_text || 'Available'}</p>
                    </div>
                    <button class="delete-contact-btn" onclick="deleteContact(event, ${c.id})" 
                            style="background: none; border: none; color: #94a3b8; padding: 10px; cursor: pointer; transition: color 0.2s;">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                `;
                list.appendChild(div);
            });
        }

        function selectConversation(c) {
            activeConversation = c;
            if (!activeConversation.type) activeConversation.type = 'user'; // Default to user

            document.getElementById('welcomeScreen').style.display = 'none';
            document.getElementById('chatContainer').style.display = 'flex';

            document.getElementById('activeChatName').innerText = c.name;
            document.getElementById('activeChatStatus').innerText = c.phone_number || 'Available';

            const avatar = document.getElementById('activeChatAvatar');
            if (c.profile_pic && c.profile_pic != 'assets/images/default-avatar.png') {
                avatar.innerHTML = `<img src="${c.profile_pic}">`;
            } else {
                avatar.innerHTML = `<div class="avatar-letter">${c.name[0]}</div>`;
            }

            // Scroll to bottom after loading messages
            loadMessages(c).then(() => {
                const body = document.getElementById('chatBody');
                body.scrollTop = body.scrollHeight;
            });
            if (currentTab === 'chats') loadConversations();
            else loadContacts();
        }

        function toggleEmojiPicker() {
            const picker = document.getElementById('emojiPicker');
            picker.classList.toggle('active');
        }

        function addEmoji(emoji) {
            const input = document.getElementById('messageInput');
            input.value += emoji;
            input.focus();
            toggleEmojiPicker();
        }

        async function sendImage(input) {
            if (!input.files || !input.files[0] || !activeConversation) return;

            const formData = new FormData();
            formData.append('receiver_id', activeConversation.id);
            formData.append('image', input.files[0]);
            formData.append('type', 'image');

            try {
                const res = await fetch('api/send_message.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                if (data.success) {
                    loadMessages(activeConversation);
                    input.value = '';
                }
            } catch (e) {
                console.error(e);
            }
        }

        async function loadMessages(c) {
            if (!c) return;
            try {
                const res = await fetch(`api/get_messages.php?receiver_id=${c.id}`);
                const data = await res.json();
                const body = document.getElementById('chatBody');

                if (data.error) {
                    console.error('API Error:', data.error);
                    body.innerHTML = `<div style="text-align:center; padding:20px; color:red;">Error: ${data.error}</div>`;
                    return;
                }

                if (!Array.isArray(data) || data.length === 0) {
                    body.innerHTML = `
                        <div style="height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; opacity: 0.4;">
                            <i class="far fa-comments" style="font-size: 48px; margin-bottom: 15px;"></i>
                            <p style="font-size: 15px; font-weight: 500;">No messages here yet</p>
                            <p style="font-size: 13px;">Start the conversation!</p>
                        </div>
                    `;
                    return;
                }

                body.innerHTML = '';
                data.forEach(m => {
                    const div = document.createElement('div');
                    div.className = `msg-bubble ${m.sender_id == myId ? 'msg-sent' : 'msg-received'}`;

                    let content = '';
                    if (m.type === 'image') {
                        content = `<img src="${m.message}" class="chat-image" style="max-width: 250px; border-radius: 12px; cursor: pointer;" onclick="window.open('${m.message}')">`;
                    } else {
                        content = `<p style="margin:0">${m.message}</p>`;
                    }

                    div.innerHTML = `${content} <span class="msg-time">${formatTime(m.created_at)}</span>`;
                    body.appendChild(div);
                });
                body.scrollTop = body.scrollHeight;
            } catch (e) {
                console.error('JS Error:', e);
            }
        }

        async function sendMessage() {
            const input = document.getElementById('messageInput');
            const msg = input.value.trim();
            if (!msg || !activeConversation) return;

            input.value = '';
            const res = await fetch('api/send_message.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `receiver_id=${activeConversation.id}&message=${encodeURIComponent(msg)}`
            });

            const data = await res.json();
            if (data.success) {
                loadMessages(activeConversation);
            }
        }

        // Settings
        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    document.getElementById('settingsAvatarPreview').innerHTML = `<img src="${e.target.result}">`;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        async function saveSettings() {
            const name = document.getElementById('settingsName').value;
            const bio = document.getElementById('settingsBio').value;
            const statusText = document.getElementById('settingsStatusText').value;
            const email = document.getElementById('settingsEmail').value;
            const lastSeen = document.getElementById('privacyLastSeen').value;
            const profilePic = document.getElementById('privacyProfilePic').value;
            const picInput = document.getElementById('profilePicInput');

            const formData = new FormData();
            formData.append('name', name);
            formData.append('bio', bio);
            formData.append('status_text', statusText);
            formData.append('email', email);
            formData.append('last_seen_privacy', lastSeen);
            formData.append('profile_pic_privacy', profilePic);
            if (picInput.files[0]) formData.append('profile_pic', picInput.files[0]);

            const btn = document.querySelector('#settingsModal .btn-modal-primary');
            const originalText = btn.innerText;
            btn.innerText = 'Saving...';
            btn.disabled = true;

            try {
                const res = await fetch('api/update_profile.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await res.json();
                if (result.success) {
                    // Update UI immediately
                    document.getElementById('sidebarMyName').innerText = name;
                    document.getElementById('sidebarMyStatus').innerText = statusText;

                    if (picInput.files[0]) {
                        const reader = new FileReader();
                        reader.onload = (e) => {
                            document.getElementById('myAvatar').querySelector('img, .avatar-letter').outerHTML = `<img src="${e.target.result}">`;
                        };
                        reader.readAsDataURL(picInput.files[0]);
                    }

                    closeModal('settingsModal');
                } else {
                    alert(result.message || 'Error saving settings');
                }
            } catch (e) {
                console.error(e);
            } finally {
                btn.innerText = originalText;
                btn.disabled = false;
            }
        }

        // Search Users
        async function searchUsers(query) {
            const results = document.getElementById('userSearchResults');
            if (query.length < 2) {
                results.innerHTML = '<p style="text-align: center; color: #94a3b8; padding: 20px;">Find people to chat with.</p>';
                return;
            }

            results.innerHTML = '<p style="text-align: center; color: #94a3b8; padding: 20px;">Searching...</p>';

            const res = await fetch(`api/find_user.php?q=${query}`);
            const users = await res.json();
            results.innerHTML = '';

            if (users.length === 0) {
                results.innerHTML = '<p style="text-align: center; color: #94a3b8; padding: 20px;">No users found.</p>';
                return;
            }

            users.forEach(u => {
                const div = document.createElement('div');
                div.style = 'display: flex; align-items: center; gap: 12px; padding: 12px; background: #f8fafc; border-radius: 16px; margin-bottom: 10px; border: 1px solid #f1f5f9;';

                const avatar = u.profile_pic && u.profile_pic != 'assets/images/default-avatar.png'
                    ? `<img src="${u.profile_pic}" style="width:100%; height:100%; object-fit:cover;">`
                    : `<div class="avatar-letter" style="font-size:14px; font-weight:800;">${u.name[0]}</div>`;

                div.innerHTML = `
                    <div class="user-avatar" style="width:44px; height:44px; background: #E8523A; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; overflow:hidden;">${avatar}</div>
                    <div style="flex:1">
                        <div style="font-weight:800; font-size:15px; color:#1e293b;">${u.name}</div>
                        <div style="font-size:12px; color:#94a3b8; font-weight:500;">${u.phone_number}</div>
                    </div>
                    <button class="btn-modal-primary" style="width:auto; padding: 8px 16px; font-size: 13px; border-radius: 10px;" onclick="addContact(${u.id})">
                        <i class="fas fa-plus"></i> Add
                    </button>
                `;
                results.appendChild(div);
            });
        }

        async function deleteContact(event, id) {
            event.stopPropagation();
            if (!confirm('Are you sure you want to delete this contact?')) return;

            try {
                const res = await fetch(`api/manage_contacts.php?action=delete&contact_id=${id}`);
                const data = await res.json();
                if (data.success) {
                    loadContacts();
                    if (activeConversation && activeConversation.id == id) {
                        document.getElementById('chatContainer').style.display = 'none';
                        document.getElementById('welcomeScreen').style.display = 'flex';
                        activeConversation = null;
                    }
                }
            } catch (e) {
                console.error(e);
            }
        }

        async function clearChat() {
            if (!activeConversation) return;
            if (!confirm('Are you sure you want to clear this chat history? This cannot be undone.')) return;

            try {
                const res = await fetch('api/manage_messages.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=clear&receiver_id=${activeConversation.id}`
                });
                const data = await res.json();
                if (data.success) {
                    loadMessages(activeConversation);
                }
            } catch (e) {
                console.error(e);
            }
        }

        async function addContact(id) {
            console.log('Adding contact:', id);
            try {
                const res = await fetch('api/manage_contacts.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=add&contact_id=${id}`
                });
                const data = await res.json();
                if (data.success) {
                    alert('Contact added successfully!');
                    closeModal('addContactModal');
                    switchTab('contacts'); // Show contacts tab
                    loadContacts();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (e) {
                console.error(e);
                alert('Connection error');
            }
        }


        async function startCall(type) {
            if (!activeConversation) return;

            const overlay = document.getElementById('callOverlay');
            overlay.style.display = 'flex';
            document.getElementById('callName').innerText = activeConversation.name;
            document.getElementById('callStatusText').innerText = 'Calling...';

            // Start Ringtone for Caller
            const ringtone = document.getElementById('ringtone');
            ringtone.currentTime = 0;
            ringtone.play().catch(e => console.log('Caller audio blocked:', e));

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                console.warn('MediaDevices not supported/blocked');
            }

            try {
                const constraints = { audio: true };
                if (type === 'video') constraints.video = true;

                try {
                    localStream = await navigator.mediaDevices.getUserMedia(constraints);
                } catch (mediaErr) {
                    console.warn('getUserMedia failed, using silent fallback:', mediaErr);
                    localStream = new MediaStream(); // Minimal fallback
                    alert('Microphone Access Denied: The call will connect but you will be silent.');
                }

                document.getElementById('localVideo').srcObject = localStream;
                if (type === 'audio') document.getElementById('localVideo').style.display = 'none';
                else document.getElementById('localVideo').style.display = 'block';

                if (peer && !peer.destroyed) {
                    const call = peer.call('phoneopia_' + activeConversation.id, localStream);
                    setupCall(call);
                }

                // Signal incoming call to DB
                fetch('api/call_handler.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=start&receiver_id=${activeConversation.id}&type=${type}&peer_id=phoneopia_${myId}`
                });

                startCallPolling();

            } catch (err) {
                console.error('Call initialization error:', err);
                endCall();
            }
        }

        function incomingCall(call) {
            console.log('Incoming call from:', call.peer);
            currentCall = call;
            const overlay = document.getElementById('callOverlay');
            overlay.style.display = 'flex';
            document.getElementById('btnAccept').style.display = 'flex';
            document.getElementById('callStatusText').innerText = 'Incoming Call...';

            const ringtone = document.getElementById('ringtone');
            ringtone.play().catch(e => console.log('Audio play blocked'));

            // Fetch caller name
            const callerId = call.peer.replace('phoneopia_', '');
            fetch(`api/find_user.php?id=${callerId}`)
                .then(r => r.json())
                .then(u => {
                    if (u) {
                        document.getElementById('callName').innerText = u.name;
                        if (u.profile_pic && u.profile_pic != 'assets/images/default-avatar.png') {
                            document.getElementById('callAvatar').innerHTML = `<img src="${u.profile_pic}">`;
                        } else {
                            document.getElementById('callAvatar').innerHTML = `<div class="avatar-letter">${u.name[0]}</div>`;
                        }
                    }
                });
        }

        async function acceptCall() {
            document.getElementById('ringtone').pause();
            document.getElementById('btnAccept').style.display = 'none';
            document.getElementById('callStatusText').innerText = 'Connected';

            // Notify DB
            fetch('api/call_handler.php?action=accept', { method: 'POST' });

            try {
                const constraints = { audio: true };
                if (document.getElementById('remoteVideo').srcObject) constraints.video = true;

                localStream = await navigator.mediaDevices.getUserMedia(constraints);
                document.getElementById('localVideo').srcObject = localStream;
                currentCall.answer(localStream);
                setupCall(currentCall);
            } catch (err) {
                console.error('Failed to get local stream', err);
                endCall();
            }
        }

        function setupCall(call) {
            currentCall = call;
            call.on('stream', (remoteStream) => {
                document.getElementById('remoteVideo').srcObject = remoteStream;
                document.getElementById('callAvatar').style.display = 'none';
                document.getElementById('callStatusText').innerText = 'Connected';
                stopCallPolling();
            });
            call.on('close', () => endCall());
            call.on('error', (err) => {
                console.error('PeerJS error:', err);
                endCall();
            });
        }

        function endCall() {
            alert('Hangup button clicked');
            console.log('Button Clicked: End Call');
            stopCallPolling();
            if (currentCall) {
                try { currentCall.close(); } catch (e) { }
                currentCall = null;
            }
            if (localStream) {
                localStream.getTracks().forEach(track => track.stop());
                localStream = null;
            }

            document.getElementById('callOverlay').style.display = 'none';
            document.getElementById('remoteVideo').srcObject = null;
            document.getElementById('localVideo').srcObject = null;

            const ringtone = document.getElementById('ringtone');
            if (ringtone) {
                ringtone.pause();
                ringtone.currentTime = 0;
            }

            document.getElementById('btnAccept').style.display = 'none';
            document.getElementById('callAvatar').style.display = 'flex';

            fetch('api/call_handler.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=end`
            });
        }

        function toggleMute() {
            alert('Mute button clicked');
            console.log('Button Clicked: Toggle Mute');
            if (!localStream) {
                console.warn('Mute failed: No local stream');
                return;
            }
            isMuted = !isMuted;
            localStream.getAudioTracks().forEach(track => track.enabled = !isMuted);
            document.getElementById('btnMute').innerHTML = isMuted ? '<i class="fas fa-microphone-slash"></i>' : '<i class="fas fa-microphone"></i>';
            document.getElementById('btnMute').style.background = isMuted ? '#ef4444' : 'rgba(255,255,255,0.1)';
        }

        function startCallPolling() {
            stopCallPolling();
            callPollInterval = setInterval(async () => {
                const res = await fetch('api/call_handler.php?action=check');
                const data = await res.json();

                if (data.call) {
                    if (data.call.status === 'accepted') {
                        document.getElementById('callStatusText').innerText = 'Connected';
                        document.getElementById('ringtone').pause();
                        stopCallPolling();
                    } else if (data.call.status === 'rejected' || data.call.status === 'ended') {
                        endCall();
                    }
                }
            }, 2000);
        }

        function stopCallPolling() {
            if (callPollInterval) clearInterval(callPollInterval);
            callPollInterval = null;
        }

        async function checkIncomingCalls() {
            if (currentCall || document.getElementById('callOverlay').style.display === 'flex' && !callPollInterval) {
                // Already in a call or calling someone
                return;
            }

            const res = await fetch('api/call_handler.php?action=check');
            const data = await res.json();

            if (data.incoming && data.call && data.call.status === 'ringing') {
                // This is an incoming call we haven't answered yet
                if (document.getElementById('callOverlay').style.display !== 'flex') {
                    document.getElementById('callOverlay').style.display = 'flex';
                    document.getElementById('callName').innerText = data.call.caller_name || 'Incoming Call';
                    document.getElementById('callStatusText').innerText = 'Ringing...';
                    document.getElementById('btnAccept').style.display = 'flex';
                    document.getElementById('ringtone').play().catch(e => { });
                }
            } else if (!data.incoming && document.getElementById('callOverlay').style.display === 'flex' && !callPollInterval) {
                // Call was ended by the other side or timed out
                endCall();
            }
        }

        // Groups
        async function loadContactsForGroup() {
            const res = await fetch('api/manage_contacts.php?action=get');
            const data = await res.json();
            const list = document.getElementById('groupMembersList');
            list.innerHTML = '';

            data.forEach(u => {
                const div = document.createElement('div');
                div.style = 'display: flex; align-items: center; gap: 10px; margin-bottom: 10px; padding: 10px; border-radius: 12px; background: #f8fafc;';
                div.innerHTML = `
                    <input type="checkbox" name="groupMember" value="${u.id}" style="width: 18px; height: 18px;">
                    <div class="user-avatar" style="width:30px; height:30px; font-size:12px; background: #E8523A; color: white; display: flex; align-items: center; justify-content: center; border-radius: 8px;">${u.name[0]}</div>
                    <span style="font-weight: 600; font-size: 14px;">${u.name}</span>
                `;
                list.appendChild(div);
            });
        }

        // Override openModal for group members
        const originalOpenModal = openModal;
        window.openModal = function (id) {
            if (id === 'createGroupModal') loadContactsForGroup();
            originalOpenModal(id);
        };

        async function createGroup() {
            const name = document.getElementById('groupNameInput').value;
            const description = document.getElementById('groupDescriptionInput').value;
            const checkboxes = document.querySelectorAll('input[name="groupMember"]:checked');
            const members = Array.from(checkboxes).map(cb => cb.value);

            if (!name) { alert('Enter group name'); return; }
            if (members.length === 0) { alert('Select at least one member'); return; }

            const btn = document.querySelector('#createGroupModal .btn-modal-primary');
            const originalText = btn.innerText;
            btn.innerText = 'Creating...';
            btn.disabled = true;

            try {
                const res = await fetch('api/manage_groups.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=create&name=${encodeURIComponent(name)}&description=${encodeURIComponent(description)}&members=${JSON.stringify(members)}`
                });

                const data = await res.json();
                if (data.success) {
                    closeModal('createGroupModal');
                    loadConversations();
                } else {
                    alert(data.message || 'Error creating group');
                }
            } catch (e) {
                console.error(e);
            } finally {
                btn.innerText = originalText;
                btn.disabled = false;
            }
        }

        // Utils
        function formatTime(ts) {
            const date = new Date(ts);
            return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }
    </script>
</body>

</html>