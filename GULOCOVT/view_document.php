<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get unread notification count
$stmt = $pdo->prepare("SELECT COUNT(*) as unread FROM notifications WHERE user_id = ? AND is_read = FALSE");
$stmt->execute([$_SESSION['user_id']]);
$unread_count = $stmt->fetch()['unread'];

$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Get document details with category
$stmt = $pdo->prepare("
    SELECT d.*, u.full_name as uploaded_by_name, u.username,
           c.category_name, c.color as category_color
    FROM documents d
    JOIN users u ON d.uploaded_by = u.id
    LEFT JOIN categories c ON d.category_id = c.id
    WHERE d.id = ?
");
$stmt->execute([$id]);
$doc = $stmt->fetch();

// Log the view activity
if ($doc) {
    $log_stmt = $pdo->prepare("
        INSERT INTO activity_logs (user_id, username, action, document_id, document_title, ip_address, user_agent) 
        VALUES (?, ?, 'viewed', ?, ?, ?, ?)
    ");
    $log_stmt->execute([
        $_SESSION['user_id'], 
        $_SESSION['username'], 
        $id, 
        $doc['title'],
        $_SERVER['REMOTE_ADDR'],
        $_SERVER['HTTP_USER_AGENT']
    ]);
}

if (!$doc) {
    header('Location: search.php');
    exit();
}

// Determine expiry status
$expiry_status = '';
$expiry_class = '';
$expiry_label = '';

if (!empty($doc['expiry_date'])) {
    $expiry_date = new DateTime($doc['expiry_date']);
    $today = new DateTime();
    $days_left = $today->diff($expiry_date)->days;
    
    if ($expiry_date < $today) {
        $expiry_status = 'Expired';
        $expiry_class = 'expiry-expired';
        $expiry_label = 'This document has EXPIRED on ' . date('F j, Y', strtotime($doc['expiry_date']));
    } elseif ($days_left <= 7) {
        $expiry_status = 'Expiring Soon';
        $expiry_class = 'expiry-warning';
        $expiry_label = 'Expires in ' . $days_left . ' days (on ' . date('F j, Y', strtotime($doc['expiry_date'])) . ')';
    } else {
        $expiry_status = 'Valid';
        $expiry_class = 'expiry-ok';
        $expiry_label = 'Expires on ' . date('F j, Y', strtotime($doc['expiry_date'])) . ' (' . $days_left . ' days left)';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>View Document - Local Government Document Management System</title>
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
        
        .user-role {
            font-size: 12px;
            opacity: 0.9;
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
        
        .logout-link a:hover {
            background: #dc3545;
            color: white;
        }
        
        .container {
            max-width: 900px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .document-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .document-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
        }
        
        .document-header h2 {
            margin-bottom: 10px;
        }
        
        .document-body {
            padding: 25px;
        }
        
        .info-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }
        
        .info-label {
            width: 150px;
            font-weight: bold;
            color: #1e3c72;
        }
        
        .info-value {
            flex: 1;
            color: #333;
        }
        
        .description-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
            line-height: 1.6;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 2px solid #eee;
        }
        
        .btn-primary {
            background: #28a745;
            color: white;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
        }
        
        .btn-primary:hover {
            background: #218838;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .file-preview {
            margin-top: 20px;
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        
        .file-icon {
            font-size: 60px;
            margin-bottom: 10px;
        }
        
        .category-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 5px;
            color: white;
            font-weight: bold;
            font-size: 14px;
        }
        
        .expiry-badge {
            padding: 5px 12px;
            border-radius: 5px;
            font-weight: bold;
            display: inline-block;
        }
        
        .expiry-ok {
            background: #28a745;
            color: white;
        }
        
        .expiry-warning {
            background: #ffc107;
            color: #333;
        }
        
        .expiry-expired {
            background: #dc3545;
            color: white;
        }
        
        .expiry-info {
            padding: 12px;
            border-radius: 5px;
            margin-top: 10px;
        }
        
        .expiry-info-warning {
            background: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
        }
        
        .expiry-info-danger {
            background: #f8d7da;
            border: 1px solid #dc3545;
            color: #721c24;
        }
        
        .expiry-info-success {
            background: #d4edda;
            border: 1px solid #28a745;
            color: #155724;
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
                <a href="notifications.php">Notifications <?php if($unread_count > 0): ?><span class="badge-count"><?php echo $unread_count; ?></span><?php endif; ?></a>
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
        <div class="document-card">
            <div class="document-header">
                <h2><?php echo htmlspecialchars($doc['title']); ?></h2>
                <p>Document ID: #<?php echo $doc['id']; ?></p>
            </div>
            
            <div class="document-body">
                <div class="info-row">
                    <div class="info-label">Document Type:</div>
                    <div class="info-value"><?php echo $doc['document_type'] ?: 'Not specified'; ?></div>
                </div>
                
                <div class="info-row">
                    <div class="info-label">Category:</div>
                    <div class="info-value">
                        <?php if($doc['category_name']): ?>
                            <span class="category-badge" style="background:<?php echo $doc['category_color'] ?: '#1e3c72'; ?>;">
                                <?php echo htmlspecialchars($doc['category_name']); ?>
                            </span>
                        <?php else: ?>
                            <span style="color:#999;">Uncategorized</span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="info-row">
                    <div class="info-label">Uploaded By:</div>
                    <div class="info-value"><?php echo $doc['uploaded_by_name']; ?></div>
                </div>
                
                <div class="info-row">
                    <div class="info-label">Upload Date:</div>
                    <div class="info-value"><?php echo date('F j, Y g:i A', strtotime($doc['created_at'])); ?></div>
                </div>
                
                <?php if(!empty($doc['expiry_date'])): ?>
                <div class="info-row">
                    <div class="info-label">Expiry Date:</div>
                    <div class="info-value">
                        <span class="expiry-badge <?php echo $expiry_class; ?>">
                            <?php echo date('F j, Y', strtotime($doc['expiry_date'])); ?>
                        </span>
                        <div class="expiry-info <?php 
                            if ($expiry_class == 'expiry-expired') echo 'expiry-info-danger';
                            elseif ($expiry_class == 'expiry-warning') echo 'expiry-info-warning';
                            else echo 'expiry-info-success';
                        ?>">
                            <?php echo $expiry_label; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="info-row">
                    <div class="info-label">File Size:</div>
                    <div class="info-value"><?php echo round($doc['file_size'] / 1024, 2); ?> KB</div>
                </div>
                
                <div class="info-row">
                    <div class="info-label">Original Filename:</div>
                    <div class="info-value"><?php echo htmlspecialchars($doc['file_name']); ?></div>
                </div>
                
                <?php if($doc['description']): ?>
                <div class="description-box">
                    <strong>Description:</strong><br>
                    <?php echo nl2br(htmlspecialchars($doc['description'])); ?>
                </div>
                <?php endif; ?>
                
                <div class="file-preview">
                    <div class="file-icon">📄</div>
                    <p><strong><?php echo htmlspecialchars($doc['file_name']); ?></strong></p>
                </div>
                
                <div class="action-buttons">
                    <a href="<?php echo $doc['file_path']; ?>" class="btn-primary" target="_blank">📖 Open Document</a>
                    <a href="download.php?id=<?php echo $doc['id']; ?>" class="btn-primary">⬇️ Download Document</a>
                    <a href="search.php" class="btn-secondary">← Back to Search</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>