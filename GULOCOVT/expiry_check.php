<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit();
}

$result = '';

if (isset($_GET['run'])) {
    // Run the expiry check
    ob_start();
    include 'check_expiry.php';
    $result = ob_get_clean();
}

// Get last run time
$settings = $pdo->query("SELECT last_run FROM expiry_settings LIMIT 1")->fetch();
$last_run = $settings['last_run'] ?? 'Never';

// Get statistics
$expiring_count = $pdo->query("
    SELECT COUNT(*) as count 
    FROM documents 
    WHERE expiry_date IS NOT NULL 
    AND is_expired = FALSE 
    AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    AND expiry_date >= CURDATE()
")->fetch()['count'];

$expired_count = $pdo->query("
    SELECT COUNT(*) as count 
    FROM documents 
    WHERE expiry_date IS NOT NULL 
    AND is_expired = FALSE 
    AND expiry_date < CURDATE()
")->fetch()['count'];

$notification_count = $pdo->query("
    SELECT COUNT(*) as count 
    FROM notifications 
    WHERE type IN ('expiry_warning', 'expired') 
    AND is_read = FALSE
")->fetch()['count'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Expiry Check - Local Government Document Mangement System LOCAL GOVERNMENT</title>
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
            background: linear-gradient(135deg, #0c2d5c 0%, #1a4a7a 40%, #2a6ba8 100%);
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
            font-size: 22px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        
        .header h1 span {
            color: #ffd700;
        }
        
        .user-info {
            text-align: right;
        }
        
        .user-name {
            font-weight: 600;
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
        
        .nav-links a:hover {
            background: #1e3c72;
            color: white;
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
            margin-bottom: 20px;
        }
        
        .card-header {
            background: #0c2d5c;
            color: white;
            padding: 15px 20px;
            font-size: 18px;
            font-weight: bold;
        }
        
        .card-body {
            padding: 25px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #1a4a7a;
        }
        
        .stat-number-warning {
            color: #e67e22;
        }
        
        .stat-number-danger {
            color: #e74c3c;
        }
        
        .stat-number-success {
            color: #27ae60;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
            margin-top: 5px;
        }
        
        .btn {
            background: #1a4a7a;
            color: white;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
        }
        
        .btn:hover {
            background: #2a6ba8;
        }
        
        .btn-success {
            background: #27ae60;
        }
        
        .btn-success:hover {
            background: #219a52;
        }
        
        .result-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            font-family: monospace;
            white-space: pre-wrap;
            max-height: 400px;
            overflow-y: auto;
            border: 1px solid #ddd;
            font-size: 13px;
        }
        
        .info-box {
            background: #e8f4f8;
            padding: 15px;
            border-radius: 5px;
            margin-top: 15px;
        }
        
        .back-link {
            display: inline-block;
            margin-top: 15px;
            color: #1a4a7a;
            text-decoration: none;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>Local Government Document Mangement System <span>LOCAL GOVERNMENT</span></h1>
            <div class="user-info">
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
                <div class="user-role">Administrator</div>
            </div>
        </div>
    </div>
    
    <div class="nav">
        <div class="nav-content">
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="upload.php">Upload Document</a>
                <a href="search.php">Search Documents</a>
                <a href="notifications.php">Notifications</a>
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
            <div class="card-header">📅 Document Expiry Check</div>
            <div class="card-body">
                <div class="stats-grid">
                    <div class="stat-box">
                        <div class="stat-number <?php echo $expiring_count > 0 ? 'stat-number-warning' : ''; ?>"><?php echo $expiring_count; ?></div>
                        <div class="stat-label">⚠️ Expiring Soon</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number <?php echo $expired_count > 0 ? 'stat-number-danger' : ''; ?>"><?php echo $expired_count; ?></div>
                        <div class="stat-label">🚨 Expired Documents</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number <?php echo $notification_count > 0 ? 'stat-number-success' : ''; ?>"><?php echo $notification_count; ?></div>
                        <div class="stat-label">🔔 Unread Notifications</div>
                    </div>
                </div>
                
                <div class="info-box">
                    <strong>Last run:</strong> <?php echo date('F j, Y h:i A', strtotime($last_run)); ?>
                </div>
                
                <br>
                
                <form method="GET">
                    <button type="submit" name="run" value="1" class="btn btn-success">▶️ Run Expiry Check Now</button>
                </form>
                
                <?php if($result): ?>
                    <div class="result-box"><?php echo $result; ?></div>
                <?php endif; ?>
                
                <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">⏰ Setting Up Automatic Checks</div>
            <div class="card-body">
                <h3>For Automatic Daily Checks:</h3>
                <p>You can set up a cron job (on Linux) or scheduled task (on Windows) to run:</p>
                <pre style="background:#f8f9fa; padding:15px; border-radius:5px; margin:10px 0;">
php C:\xampp\htdocs\GULOCOVT\check_expiry.php
                </pre>
                <p style="color:#666; font-size:14px;">This will automatically check for expiring documents daily and create notifications.</p>
            </div>
        </div>
    </div>
</body>
</html>