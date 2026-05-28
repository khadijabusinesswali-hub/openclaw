<?php
require_once '../config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Get Stats
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$verifiedUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE is_verified = 1")->fetchColumn();
$pendingUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE is_verified = 0")->fetchColumn();

$search = $_GET['search'] ?? '';
$query = "SELECT * FROM users";
if ($search) {
    $query .= " WHERE phone_number LIKE :search OR country_code LIKE :search";
}
$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
if ($search) {
    $stmt->execute(['search' => "%$search%"]);
} else {
    $stmt->execute();
}
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Phoneopia</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        body {
            background: #f8fafc;
            color: #1e293b;
            padding: 0;
            display: block;
        }

        .sidebar-header {
            background: white;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e2e8f0;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .admin-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 800;
            font-size: 24px;
            color: #0f172a;
        }

        .admin-logo i {
            color: #E8523A;
        }

        .btn-logout {
            padding: 8px 16px;
            background: #fff1f2;
            color: #ef4444;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }

        .btn-logout:hover {
            background: #ef4444;
            color: white;
        }

        .dashboard-container {
            max-width: 1300px;
            margin: 40px auto;
            padding: 0 40px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 20px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }

        .stat-card h4 {
            color: #64748b;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .stat-card .value {
            font-size: 32px;
            font-weight: 800;
            color: #0f172a;
        }

        .main-card {
            background: white;
            border-radius: 24px;
            padding: 32px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.03);
            border: 1px solid #e2e8f0;
            margin-bottom: 40px;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .card-header h3 {
            font-size: 20px;
            font-weight: 800;
        }

        .search-wrapper {
            position: relative;
            width: 300px;
        }

        .search-wrapper i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
        }

        .search-wrapper input {
            width: 100%;
            padding: 12px 16px 12px 45px;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            outline: none;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 16px;
            color: #64748b;
            font-size: 13px;
            text-transform: uppercase;
            border-bottom: 1px solid #f1f5f9;
        }

        td {
            padding: 20px 16px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 15px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #0f172a;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
        }

        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .badge-verified {
            background: #dcfce7;
            color: #166534;
        }

        .badge-pending {
            background: #fef9c3;
            color: #854d0e;
        }

        .btn-delete {
            width: 36px;
            height: 36px;
            background: #fff1f2;
            color: #ef4444;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-delete:hover {
            background: #ef4444;
            color: white;
        }

        .wa-section {
            padding: 30px;
        }

        .qr-generator-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
        }

        .btn-generate {
            padding: 10px 20px;
            background: #E8523A;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-generate:hover {
            background: #d4442e;
        }

        #qrBox img {
            border-radius: 8px;
        }
    </style>
</head>

<body>
    <header class="sidebar-header">
        <div class="admin-logo">
            <i class="fas fa-bolt"></i> Admin Panel
        </div>
        <a href="logout.php" class="btn-logout">
            <i class="fas fa-power-off"></i> Logout
        </a>
    </header>

    <div class="dashboard-container">
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h4>Total Users</h4>
                <div class="value"><?php echo $totalUsers; ?></div>
            </div>
            <div class="stat-card">
                <h4>Active Users</h4>
                <div class="value" style="color: #E8523A;"><?php echo $verifiedUsers; ?></div>
            </div>
            <div class="stat-card">
                <h4>Pending Verification</h4>
                <div class="value" style="color: #f59e0b;"><?php echo $pendingUsers; ?></div>
            </div>
        </div>

        <!-- WhatsApp QR Code Card -->
        <div class="main-card">
            <div class="card-header">
                <h3><i class="fab fa-whatsapp" style="color:#25D366;margin-right:10px;"></i>WhatsApp Connection</h3>
                <button class="btn-generate" onclick="refreshQR()" id="btnRefresh">
                    <i class="fas fa-sync-alt"></i> Refresh QR
                </button>
            </div>
            <div class="wa-section">
                <div class="qr-generator-wrap">
                    <!-- Service URL Setting -->
                    <div
                        style="width:100%;max-width:600px;background:#f8fafc;border-radius:12px;padding:16px 20px;border:1px solid #e2e8f0;">
                        <p style="font-size:13px;font-weight:700;color:#64748b;margin-bottom:10px;"><i
                                class="fas fa-link" style="margin-right:6px;"></i>WhatsApp Service URL (ngrok URL ya
                            localhost:3000)</p>
                        <div style="display:flex;gap:10px;">
                            <input type="text" id="waServiceUrl" placeholder="https://xxxx.ngrok.io"
                                style="flex:1;padding:10px 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:14px;outline:none;">
                            <button onclick="saveServiceUrl()" class="btn-generate" style="padding:10px 18px;">
                                <i class="fas fa-save"></i> Save
                            </button>
                        </div>
                        <p style="font-size:12px;color:#94a3b8;margin-top:8px;">Agar service locally chal rahi hai to
                            ngrok se tunnel banao aur URL yahan paste karo.</p>
                    </div>

                    <div id="waStatusBadge"
                        style="padding:10px 24px;border-radius:20px;font-weight:700;font-size:14px;background:#fef9c3;color:#854d0e;">
                        <i class="fas fa-circle-notch fa-spin"></i> Checking Status...
                    </div>
                    <div id="qrBox"
                        style="padding:20px;background:white;border-radius:16px;box-shadow:0 10px 30px rgba(0,0,0,0.08);display:flex;align-items:center;justify-content:center;min-width:260px;min-height:260px;">
                        <p style="color:#94a3b8;"><i class="fas fa-circle-notch fa-spin"></i> Loading...</p>
                    </div>
                    <p style="color:#94a3b8;font-size:13px;">Scan this QR code with WhatsApp to connect your number.</p>
                </div>
            </div>
        </div>

        <!-- Users Management Card -->
        <div class="main-card">
            <div class="card-header">
                <h3>Manage Platform Users</h3>
                <div class="search-wrapper">
                    <i class="fas fa-search"></i>
                    <form method="GET">
                        <input type="text" name="search" placeholder="Search users by number or country..."
                            value="<?php echo htmlspecialchars($search); ?>">
                    </form>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Account Info</th>
                        <th>Phone Number</th>
                        <th>Country</th>
                        <th>Joined Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #94a3b8; padding: 40px;">No users found.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($users as $user): ?>
                        <tr id="user-row-<?php echo $user['id']; ?>">
                            <td>
                                <div class="user-info">
                                    <div class="avatar"
                                        style="background: <?php echo '#' . substr(md5($user['phone_number']), 0, 6); ?>">
                                        <?php echo substr($user['name'], 0, 1) ?: substr($user['phone_number'], -2); ?>
                                    </div>
                                    <div>
                                        <div style="font-weight: 700;"><?php echo htmlspecialchars($user['name']); ?></div>
                                        <div style="font-size: 12px; color: #94a3b8;">Platform User</div>
                                    </div>
                                </div>
                            </td>
                            <td><span
                                    style="font-weight: 600;"><?php echo htmlspecialchars($user['phone_number']); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($user['country_code']); ?></td>
                            <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                            <td>
                                <span
                                    class="badge <?php echo $user['is_verified'] ? 'badge-verified' : 'badge-pending'; ?>">
                                    <?php echo $user['is_verified'] ? 'Verified' : 'Pending'; ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn-delete" onclick="deleteUser(<?php echo $user['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Load saved service URL on page load
        async function loadSettings() {
            try {
                const res = await fetch('manage_settings.php?action=get');
                const data = await res.json();
                if (data.success && data.settings.wa_service_url) {
                    document.getElementById('waServiceUrl').value = data.settings.wa_service_url;
                }
            } catch (e) { }
        }

        // Save service URL to DB
        async function saveServiceUrl() {
            const url = document.getElementById('waServiceUrl').value.trim();
            if (!url) { alert('URL daalen pehle'); return; }
            try {
                const res = await fetch('manage_settings.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=save&key=wa_service_url&value=${encodeURIComponent(url)}`
                });
                const data = await res.json();
                if (data.success) {
                    alert('URL save ho gaya! Ab QR refresh karein.');
                    refreshQR();
                } else {
                    alert('Save failed: ' + data.message);
                }
            } catch (e) {
                alert('Error: ' + e.message);
            }
        }

        async function checkWAStatus() {
            try {
                const res = await fetch('../api/wa_proxy.php');
                const data = await res.json();
                const badge = document.getElementById('waStatusBadge');
                const qrBox = document.getElementById('qrBox');

                if (data.status === 'CONNECTED') {
                    badge.style.background = '#dcfce7';
                    badge.style.color = '#166534';
                    badge.innerHTML = '<i class="fas fa-check-circle"></i> Connected';
                    qrBox.innerHTML = '<div style="text-align:center;color:#166534;"><i class="fas fa-check-circle" style="font-size:60px;margin-bottom:16px;"></i><p style="font-weight:700;font-size:18px;">WhatsApp Connected!</p></div>';
                    document.getElementById('btnRefresh').style.display = 'none';
                } else if (data.status === 'QR_READY' && data.qr) {
                    badge.style.background = '#fef9c3';
                    badge.style.color = '#854d0e';
                    badge.innerHTML = '<i class="fas fa-qrcode"></i> Scan QR Code to Connect';
                    qrBox.innerHTML = `<img src="${data.qr}" style="width:220px;height:220px;border-radius:8px;" alt="WhatsApp QR">`;
                    document.getElementById('btnRefresh').style.display = 'flex';
                } else {
                    badge.style.background = '#fee2e2';
                    badge.style.color = '#991b1b';
                    badge.innerHTML = '<i class="fas fa-exclamation-circle"></i> Service Offline — URL check karein ya wa-service.js chalayein';
                    qrBox.innerHTML = '<p style="color:#94a3b8;text-align:center;">WhatsApp service se connect nahi ho saka.<br>Pehle URL save karein, phir <code>node wa-service.js</code> chalayein.</p>';
                    document.getElementById('btnRefresh').style.display = 'flex';
                }
            } catch (e) {
                const badge = document.getElementById('waStatusBadge');
                badge.style.background = '#fee2e2';
                badge.style.color = '#991b1b';
                badge.innerHTML = '<i class="fas fa-exclamation-circle"></i> Service Offline';
            }
        }

        function refreshQR() {
            document.getElementById('waStatusBadge').innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Refreshing...';
            document.getElementById('qrBox').innerHTML = '<p style="color:#94a3b8;"><i class="fas fa-circle-notch fa-spin"></i> Loading...</p>';
            checkWAStatus();
        }

        async function deleteUser(id) {
            if (!confirm('Are you sure you want to delete this user?')) return;

            const res = await fetch('delete_user.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `id=${id}`
            });
            const data = await res.json();
            if (data.success) {
                document.getElementById('user-row-' + id).remove();
            } else {
                alert('Delete failed');
            }
        }

        // Init
        loadSettings();
        setInterval(checkWAStatus, 5000);
        checkWAStatus();
    </script>
</body>

</html>