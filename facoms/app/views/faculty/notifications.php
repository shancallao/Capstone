<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'faculty') {
    header("Location: /facoms/index.php");
    exit;
}

require_once __DIR__ . '/../../controllers/NotificationController.php';
$notificationController = new NotificationController();

// Get user notifications
$notifications = $notificationController->getUserNotifications($_SESSION['id'], 50);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Faculty Companion</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f7f9;
        }
        .container {
            max-width: 1000px;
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
        .back-btn {
            background-color: #0056b3;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
        }
        .notifications-container {
            background-color: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .notification-actions {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 20px;
        }
        .action-btn {
            background-color: #0056b3;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            margin-left: 10px;
            text-decoration: none;
        }
        .notification-list {
            list-style-type: none;
            padding: 0;
            margin: 0;
        }
        .notification-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: flex-start;
            transition: background-color 0.2s;
        }
        .notification-item:last-child {
            border-bottom: none;
        }
        .notification-item:hover {
            background-color: #f9f9f9;
        }
        .notification-unread {
            background-color: #f0f7ff;
        }
        .notification-icon {
            width: 40px;
            height: 40px;
            background-color: #0056b3;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            margin-right: 15px;
            flex-shrink: 0;
        }
        .notification-content {
            flex-grow: 1;
        }
        .notification-message {
            margin: 0 0 5px 0;
            font-size: 16px;
        }
        .notification-time {
            color: #6c757d;
            font-size: 12px;
        }
        .notification-actions-item {
            display: flex;
            margin-left: auto;
        }
        .notification-btn {
            background: none;
            border: none;
            color: #0056b3;
            cursor: pointer;
            margin-left: 15px;
            font-size: 14px;
        }
        .notification-btn:hover {
            text-decoration: underline;
        }
        .no-notifications {
            text-align: center;
            padding: 30px;
            color: #6c757d;
        }
        .notification-type-icon {
            font-size: 18px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Notifications</h1>
            <a href="/facoms/app/views/faculty/dashboard.php" class="back-btn">Back to Dashboard</a>
        </div>
        
        <div class="notifications-container">
            <div class="notification-actions">
                <a href="/facoms/app/controllers/NotificationController.php?action=mark_all_read&user_id=<?php echo $_SESSION['id']; ?>" class="action-btn">Mark All as Read</a>
            </div>
            
            <?php if (empty($notifications)): ?>
                <div class="no-notifications">
                    <h3>No notifications</h3>
                    <p>You don't have any notifications at the moment.</p>
                </div>
            <?php else: ?>
                <ul class="notification-list">
                    <?php foreach ($notifications as $notification): ?>
                        <li class="notification-item <?php echo $notification['is_read'] ? '' : 'notification-unread'; ?>">
                            <?php
                            // Set icon based on notification type
                            $iconText = '📢';
                            switch ($notification['type']) {
                                case 'reservation':
                                    $iconText = '🏢';
                                    break;
                                case 'reservation_update':
                                    $iconText = '🔑';
                                    break;
                                case 'schedule':
                                    $iconText = '📅';
                                    break;
                                case 'attendance':
                                    $iconText = '✓';
                                    break;
                                case 'leave':
                                    $iconText = '🏖️';
                                    break;
                            }
                            ?>
                            <div class="notification-icon">
                                <span class="notification-type-icon"><?php echo $iconText; ?></span>
                            </div>
                            <div class="notification-content">
                                <p class="notification-message"><?php echo $notification['message']; ?></p>
                                <p class="notification-time"><?php echo date('F d, Y h:i A', strtotime($notification['created_at'])); ?></p>
                            </div>
                            <div class="notification-actions-item">
                                <?php if (!$notification['is_read']): ?>
                                    <a href="/facoms/app/controllers/NotificationController.php?action=mark_read&id=<?php echo $notification['id']; ?>" class="notification-btn">Mark as Read</a>
                                <?php endif; ?>
                                <a href="/facoms/app/controllers/NotificationController.php?action=delete&id=<?php echo $notification['id']; ?>" class="notification-btn">Delete</a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>