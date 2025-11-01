<?php
session_start();
require_once __DIR__ . '/../../models/UserModel.php';
$userModel = new UserModel();

// Check if user is logged in
if (!isset($_SESSION['id'])) {
    header("Location: /facoms/app/views/auth/login.php");
    exit;
}

$id = $_SESSION['id'];
$user = $userModel->getById($id);

// Initialize notification variables with defaults
$recentNotifications = [];
$unreadCount = 0;

// Load notifications safely
if (file_exists(__DIR__ . '/../../controllers/NotificationController.php')) {
    try {
        require_once __DIR__ . '/../../controllers/NotificationController.php';
        $notificationController = new NotificationController();
        $recentNotifications = $notificationController->getUserNotifications($id, 3);
        $unreadCount = $notificationController->getUnreadCount($id);
    } catch (Exception $e) {
        // Silently handle any errors
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Dashboard - Faculty Companion</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f7f9;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background-color: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .profile-section {
            display: flex;
            align-items: center;
        }
        .profile-info {
            margin-left: 15px;
        }
        .profile-name {
            font-size: 24px;
            margin: 0;
        }
        .profile-role {
            color: #6c757d;
            margin: 5px 0 0 0;
        }
        .profile-image {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
        }
        .logout-btn {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
        }
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
        }
        .action-cards {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        .card {
            background-color: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .action-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 30px 20px;
            transition: transform 0.2s;
            text-decoration: none;
            color: inherit;
        }
        .action-card:hover {
            transform: translateY(-5px);
        }
        .card-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        .card-title {
            font-size: 18px;
            margin: 0 0 10px 0;
        }
        .card-description {
            color: #6c757d;
            margin: 0;
        }
        .notification-card {
            margin-bottom: 20px;
        }
        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        .view-all {
            color: #0056b3;
            text-decoration: none;
        }
        .notification-list {
            list-style-type: none;
            padding: 0;
            margin: 0;
        }
        .notification-item {
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .notification-item:last-child {
            border-bottom: none;
        }
        .notification-message {
            margin: 0 0 5px 0;
        }
        .notification-time {
            color: #6c757d;
            font-size: 12px;
        }
        .no-notifications {
            color: #6c757d;
            text-align: center;
            padding: 20px 0;
        }
        .notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: #dc3545;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 12px;
            font-weight: bold;
            min-width: 18px;
            text-align: center;
        }
        .notification-link {
            position: relative;
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="profile-section">
                <?php if (!empty($user['photo'])): ?>
                    <img src="/facoms/public/assets/uploads/<?= htmlspecialchars($user['photo']) ?>" class="profile-image">
                <?php else: ?>
                    <img src="/facoms/public/assets/uploads/default.png" class="profile-image">
                <?php endif; ?>
                
                <div class="profile-info">
                    <h1 class="profile-name">Welcome, <?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></h1>
                    <p class="profile-role">Faculty Member</p>
                </div>
            </div>
            
            <div style="display: flex; align-items: center;">
                <a href="/facoms/app/views/faculty/notifications.php" class="notification-link" style="margin-right: 20px; font-size: 20px;">
                    <i class="fa fa-bell"></i>
                    <?php if (isset($unreadCount) && $unreadCount > 0): ?>
                        <span class="notification-badge"><?= $unreadCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="/facoms/app/public/logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
        
        <!-- Dashboard -->
        <div class="dashboard-grid">
            <div class="action-cards">
                <a href="/facoms/app/views/faculty/scan_qr.php" class="card action-card">
                    <div class="card-icon">📱</div>
                    <h3 class="card-title">Scan QR Code</h3>
                    <p class="card-description">Start or end a class by scanning room QR code</p>
                </a>
                
                <a href="/facoms/app/views/faculty/view_schedule.php" class="card action-card">
                    <div class="card-icon">📅</div>
                    <h3 class="card-title">View Schedule</h3>
                    <p class="card-description">Check your weekly class schedule</p>
                </a>
                
                <a href="/facoms/app/views/faculty/find_room.php" class="card action-card">
                    <div class="card-icon">🔍</div>
                    <h3 class="card-title">Find Room</h3>
                    <p class="card-description">Search for available rooms and make reservations</p>
                </a>

                <!-- ✅ NEW Adjust Schedule Button -->
                <a href="/facoms/app/views/faculty/adjust_schedule.php" class="card action-card">
                    <div class="card-icon">🗓️</div>
                    <h3 class="card-title">Adjust Schedule</h3>
                    <p class="card-description">Modify your class schedule based on leave request</p>
                </a>
            </div>
            
            <!-- Notifications Side -->
            <div class="notification-card card">
                <div class="notification-header">
                    <h3 class="card-title">Recent Notifications</h3>
                    <a href="/facoms/app/views/faculty/notifications.php" class="view-all">View All</a>
                </div>
                
                <?php if (empty($recentNotifications)): ?>
                    <div class="no-notifications">No notifications yet</div>
                <?php else: ?>
                    <ul class="notification-list">
                        <?php foreach ($recentNotifications as $notification): ?>
                            <li class="notification-item <?= $notification['is_read'] ? '' : 'unread' ?>">
                                <p class="notification-message"><?= htmlspecialchars($notification['message']) ?></p>
                                <span class="notification-time"><?= date('M d, Y h:i A', strtotime($notification['created_at'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</body>
</html>
