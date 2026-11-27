<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Mark notification as read
if (isset($_GET['mark_read'])) {
    $notif_id = $_GET['mark_read'];
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
    $stmt->execute([$notif_id, $_SESSION['user_id']]);
    header('Location: notifications.php');
    exit();
}

// Mark all as read
if (isset($_GET['mark_all_read'])) {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    header('Location: notifications.php');
    exit();
}

// Get notifications for current user
$stmt = $pdo->prepare("
    SELECT n.*, d.title as document_title 
    FROM notifications n
    LEFT JOIN documents d ON n.document_id = d.id
    WHERE n.user_id = ? 
    ORDER BY n.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$notifications = $stmt->fetchAll();

// Count unread
$stmt = $pdo->prepare("SELECT COUNT(*) as unread FROM notifications WHERE user_id = ? AND is_read = FALSE");
$stmt->execute([$_SESSION['user_id']]);
$unread_count = $stmt->fetch()['unread'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Notifications - Local Government Document Management System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
        }
        
        .header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            font-size: 24px;
        }
        
        .user-info {
            text-align: right;
        }
        
        .user-name {
            font-weight: bold;
        }
        
        .nav {
            background: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .nav-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
        }
        
        .nav-links a {
            display: inline-block;
            padding: 15px 20px;
            color: #333;
            text-decoration: none;
        }
        
        .nav-links a:hover, .nav-links a.active {
            background: #1e3c72;
            color: white;
        }
        
        .badge-count {
            background: #dc3545;
            color: white;
            border-radius: 50%;
            padding: 2px 8px;
            font-size: 11px;
            margin-left: 5px;
        }
        
        .logout-link a {
            display: inline-block;
            padding: 15px 20px;
            color: #dc3545;
            text-decoration: none;
        }
        
        .container {
            max-width: 900px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .card-header {
            background: #1e3c72;
            color: white;
            padding: 15px 20px;
            font-size: 18px;
            font-weight: bold;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-body {
            padding: 20px;
        }
        
        .notification-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .notification-item:hover {
            background: #f8f9fa;
        }
        
        .notification-unread {
            border-left: 4px solid #1e3c72;
            background: #f0f4ff;
        }
        
        .notification-message {
            flex: 1;
        }
        
        .notification-message .message-text {
            font-size: 14px;
        }
        
        .notification-time {
            font-size: 12px;
            color: #999;
            margin-top: 3px;
        }
        
        .notification-type-badge {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 10px;
            color: white;
            margin-right: 10px;
        }
        
        .type-expiry_warning {
            background: #ffc107;
            color: #333;
        }
        
        .type-expired {
            background: #dc3545;
        }
        
        .type-info {
            background: #17a2b8;
        }
        
        .mark-read-btn {
            background: #28a745;
            color: white;
            padding: 5px 12px;
            text-decoration: none;
            border-radius: 3px;
            font-size: 11px;
        }
        
        .mark-read-btn:hover {
            background: #218838;
        }
        
        .view-doc-link {
            color: #1e3c72;
            text-decoration: none;
            font-weight: bold;
        }
        
        .view-doc-link:hover {
            text-decoration: underline;
        }
        
        .no-notifications {
            text-align: center;
            color: #666;
            padding: 40px;
            font-size: 16px;
        }
        
        .no-notifications .icon {
            font-size: 48px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>Local Government Document Management System</h1>
            <div class="user-info">
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
                <div class="user-role">Role: <?php echo ucfirst(htmlspecialchars($_SESSION['role'])); ?></div>
            </div>
        </div>
    </div>
    
    <div class="nav">
        <div class="nav-content">
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="upload.php">Upload Document</a>
                <a href="search.php">Search Documents</a>
                <a href="notifications.php" class="active">Notifications <?php if($unread_count > 0): ?><span class="badge-count"><?php echo $unread_count; ?></span><?php endif; ?></a>
                <a href="activity_logs.php">Activity Logs</a>
                <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                    <a href="user_management.php">User Management</a>
                    <a href="categories.php">Categories</a>
                <?php endif; ?>
            </div>
            <div class="logout-link">
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="card">
            <div class="card-header">
                <span>📫 Notifications <?php if($unread_count > 0): ?><span class="badge-count"><?php echo $unread_count; ?> unread</span><?php endif; ?></span>
                <?php if($unread_count > 0): ?>
                    <a href="?mark_all_read=1" style="color:white; text-decoration:none; background:rgba(255,255,255,0.2); padding:5px 15px; border-radius:5px;">Mark all as read</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if(count($notifications) > 0): ?>
                    <?php foreach($notifications as $notif): ?>
                    <div class="notification-item <?php echo $notif['is_read'] ? '' : 'notification-unread'; ?>">
                        <div class="notification-message">
                            <div class="message-text">
                                <span class="notification-type-badge type-<?php echo $notif['type']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $notif['type'])); ?>
                                </span>
                                <?php echo htmlspecialchars($notif['message']); ?>
                                <?php if($notif['document_id']): ?>
                                    <a href="view_document.php?id=<?php echo $notif['document_id']; ?>" class="view-doc-link">View Document →</a>
                                <?php endif; ?>
                            </div>
                            <div class="notification-time"><?php echo date('F j, Y h:i A', strtotime($notif['created_at'])); ?></div>
                        </div>
                        <?php if(!$notif['is_read']): ?>
                            <a href="?mark_read=<?php echo $notif['id']; ?>" class="mark-read-btn">Mark as read</a>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-notifications">
                        <div class="icon">✨</div>
                        <p>No notifications yet. You're all caught up!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>