<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get user info from session
$full_name = $_SESSION['full_name'];
$username = $_SESSION['username'];
$role = $_SESSION['role'];

// Get statistics from database
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$total_users = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM documents");
$total_docs = $stmt->fetch()['total'];

// Get documents expiring soon (within 7 days)
$stmt = $pdo->prepare("
    SELECT COUNT(*) as count 
    FROM documents 
    WHERE expiry_date IS NOT NULL 
    AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    AND expiry_date >= CURDATE()
");
$stmt->execute();
$expiring_soon = $stmt->fetch()['count'];

// Get expired documents
$stmt = $pdo->prepare("
    SELECT COUNT(*) as count 
    FROM documents 
    WHERE expiry_date IS NOT NULL 
    AND expiry_date < CURDATE()
");
$stmt->execute();
$expired_count = $stmt->fetch()['count'];

// Get unread notification count
$stmt = $pdo->prepare("SELECT COUNT(*) as unread FROM notifications WHERE user_id = ? AND is_read = FALSE");
$stmt->execute([$_SESSION['user_id']]);
$unread_count = $stmt->fetch()['unread'];

// Get recent notifications (last 5)
$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$recent_notifications = $stmt->fetchAll();

// Get recent documents (last 5)
$stmt = $pdo->prepare("
    SELECT d.*, u.full_name as uploaded_by_name 
    FROM documents d
    JOIN users u ON d.uploaded_by = u.id
    ORDER BY d.created_at DESC 
    LIMIT 5
");
$stmt->execute();
$recent_docs = $stmt->fetchAll();

// Get current date
$current_date = date('F j, Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Local Government Document Mangement System</title>
    <style>
        /* ============================================
               RESET & BASE
               ============================================ */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', 'Segoe UI', Roboto, system-ui, -apple-system, sans-serif;
            background: #f0f2f5;
            color: #1a2332;
            display: flex;
            min-height: 100vh;
        }

        /* ============================================
               SIDEBAR NAVIGATION
               ============================================ */
        .sidebar {
            width: 260px;
            background: #0a1a2f;
            color: #e8edf4;
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 1000;
            transition: transform 0.3s ease;
            box-shadow: 2px 0 12px rgba(0, 0, 0, 0.08);
        }

        .sidebar-brand {
            padding: 24px 20px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        .sidebar-brand .logo-text {
            font-size: 18px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: 0.3px;
        }

        .sidebar-brand .logo-text span {
            color: #f5b342;
        }

        .sidebar-brand .logo-sub {
            font-size: 11px;
            font-weight: 400;
            color: rgba(255, 255, 255, 0.5);
            letter-spacing: 1.2px;
            text-transform: uppercase;
            margin-top: 2px;
        }

        .sidebar-nav {
            flex: 1;
            padding: 20px 12px;
            overflow-y: auto;
        }

        .sidebar-nav .nav-label {
            font-size: 11px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.3);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 0 12px 8px;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 16px;
            border-radius: 8px;
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
            margin-bottom: 2px;
        }

        .sidebar-nav a:hover {
            background: rgba(255, 255, 255, 0.06);
            color: #ffffff;
        }

        .sidebar-nav a.active {
            background: rgba(255, 255, 255, 0.10);
            color: #ffffff;
            box-shadow: inset 3px 0 0 #f5b342;
        }

        .sidebar-nav a .nav-icon {
            font-size: 18px;
            width: 24px;
            text-align: center;
            flex-shrink: 0;
        }

        .sidebar-nav a .nav-badge {
            margin-left: auto;
            background: #dc3545;
            color: #fff;
            font-size: 11px;
            font-weight: 600;
            padding: 1px 10px;
            border-radius: 20px;
        }

        .sidebar-footer {
            padding: 16px 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            font-size: 12px;
            color: rgba(255, 255, 255, 0.3);
            text-align: center;
        }

        /* ============================================
               MAIN CONTENT
               ============================================ */
        .main-content {
            margin-left: 260px;
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* ---- TOP BAR ---- */
        .topbar {
            background: #ffffff;
            padding: 14px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #e9edf4;
            position: sticky;
            top: 0;
            z-index: 900;
            flex-wrap: wrap;
            gap: 12px;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .topbar-left .page-title h2 {
            font-size: 18px;
            font-weight: 600;
            color: #1a2332;
        }

        .topbar-left .page-title p {
            font-size: 13px;
            color: #6b7a8f;
            margin-top: 1px;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .topbar-right .user-greeting {
            text-align: right;
            line-height: 1.3;
        }

        .topbar-right .user-greeting .name {
            font-weight: 600;
            font-size: 14px;
            color: #1a2332;
        }

        .topbar-right .user-greeting .role {
            font-size: 12px;
            color: #6b7a8f;
        }

        .topbar-right .notification-bell {
            position: relative;
            font-size: 20px;
            cursor: pointer;
            color: #4a5a72;
            transition: color 0.2s;
            text-decoration: none;
        }

        .topbar-right .notification-bell:hover {
            color: #1a2332;
        }

        .topbar-right .notification-bell .bell-badge {
            position: absolute;
            top: -6px;
            right: -8px;
            background: #dc3545;
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .topbar-right .logout-link {
            color: #6b7a8f;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            padding: 6px 14px;
            border-radius: 6px;
            transition: all 0.2s;
        }

        .topbar-right .logout-link:hover {
            background: #f0f2f5;
            color: #dc3545;
        }

        /* ---- PAGE CONTENT ---- */
        .page-content {
            padding: 28px 32px 40px;
            flex: 1;
        }

        /* ---- WELCOME BANNER ---- */
        .welcome-banner {
            background: linear-gradient(135deg, #0c2d5c 0%, #1a4a7a 60%, #2a6ba8 100%);
            color: #fff;
            padding: 28px 34px;
            border-radius: 12px;
            margin-bottom: 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }

        .welcome-banner .welcome-text h2 {
            font-size: 22px;
            font-weight: 600;
        }

        .welcome-banner .welcome-text h2 span {
            color: #f5b342;
        }

        .welcome-banner .welcome-text p {
            font-size: 14px;
            opacity: 0.8;
            margin-top: 4px;
        }

        .welcome-banner .welcome-date {
            background: rgba(255, 255, 255, 0.12);
            padding: 8px 18px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            backdrop-filter: blur(4px);
            border: 1px solid rgba(255, 255, 255, 0.06);
        }

        /* ---- STATS GRID ---- */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 20px 24px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            border: 1px solid #e9edf4;
            transition: box-shadow 0.2s ease;
        }

        .stat-card:hover {
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
        }

        .stat-card .stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 6px;
        }

        .stat-card .stat-icon {
            font-size: 28px;
            opacity: 0.7;
        }

        .stat-card .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: #1a2332;
            line-height: 1.2;
        }

        .stat-card .stat-number.danger {
            color: #dc3545;
        }

        .stat-card .stat-number.warning {
            color: #e67e22;
        }

        .stat-card .stat-number.success {
            color: #27ae60;
        }

        .stat-card .stat-label {
            font-size: 14px;
            color: #6b7a8f;
            font-weight: 500;
        }

        .stat-card .stat-change {
            font-size: 12px;
            font-weight: 500;
            margin-top: 6px;
            display: inline-block;
            padding: 2px 10px;
            border-radius: 20px;
        }

        .stat-card .stat-change.positive {
            background: #e6f5ed;
            color: #27ae60;
        }

        .stat-card .stat-change.negative {
            background: #fde8e8;
            color: #dc3545;
        }

        /* ---- TWO-COLUMN LAYOUT ---- */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
        }

        .dashboard-card {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid #e9edf4;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            overflow: hidden;
        }

        .dashboard-card .card-header {
            padding: 16px 22px;
            border-bottom: 1px solid #e9edf4;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .dashboard-card .card-header h3 {
            font-size: 15px;
            font-weight: 600;
            color: #1a2332;
        }

        .dashboard-card .card-header .card-link {
            font-size: 13px;
            color: #2a6ba8;
            text-decoration: none;
            font-weight: 500;
        }

        .dashboard-card .card-header .card-link:hover {
            text-decoration: underline;
        }

        .dashboard-card .card-body {
            padding: 6px 0;
        }

        /*  TABLE STYLES  */
        .table-wrap {
            overflow-x: auto;
        }

        .table-wrap table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .table-wrap table th {
            text-align: left;
            padding: 12px 22px;
            font-weight: 600;
            color: #4a5a72;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            border-bottom: 1px solid #e9edf4;
            background: #f8fafc;
        }

        .table-wrap table td {
            padding: 12px 22px;
            border-bottom: 1px solid #f0f2f5;
            color: #1a2332;
        }

        .table-wrap table tr:last-child td {
            border-bottom: none;
        }

        .table-wrap table tr:hover td {
            background: #f8fafc;
        }

        .table-wrap .badge {
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }

        .badge-admin {
            background: #dc3545;
            color: #fff;
        }
        .badge-head {
            background: #e67e22;
            color: #fff;
        }
        .badge-clerk {
            background: #27ae60;
            color: #fff;
        }
        .badge-viewer {
            background: #6b7a8f;
            color: #fff;
        }

        .badge-active {
            background: #e6f5ed;
            color: #27ae60;
        }

        .badge-inactive {
            background: #fde8e8;
            color: #dc3545;
        }

        .badge-expiry-warning {
            background: #fef3e2;
            color: #e67e22;
        }

        .badge-expired {
            background: #fde8e8;
            color: #dc3545;
        }

        .badge-valid {
            background: #e6f5ed;
            color: #27ae60;
        }

        .table-wrap .action-link {
            color: #2a6ba8;
            text-decoration: none;
            font-weight: 500;
            font-size: 13px;
        }

        .table-wrap .action-link:hover {
            text-decoration: underline;
        }

        /* ---- EMPTY STATE ---- */
        .empty-state {
            padding: 32px 22px;
            text-align: center;
            color: #6b7a8f;
        }

        .empty-state .empty-icon {
            font-size: 36px;
            margin-bottom: 8px;
        }

        .empty-state p {
            font-size: 14px;
        }

        /* ---- NOTIFICATION ITEMS ---- */
        .notification-list .notif-item {
            padding: 14px 22px;
            border-bottom: 1px solid #f0f2f5;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            transition: background 0.15s;
        }

        .notification-list .notif-item:last-child {
            border-bottom: none;
        }

        .notification-list .notif-item:hover {
            background: #f8fafc;
        }

        .notification-list .notif-item .notif-icon {
            font-size: 18px;
            margin-top: 2px;
            flex-shrink: 0;
        }

        .notification-list .notif-item .notif-content {
            flex: 1;
        }

        .notification-list .notif-item .notif-content .notif-text {
            font-size: 14px;
            color: #1a2332;
        }

        .notification-list .notif-item .notif-content .notif-time {
            font-size: 12px;
            color: #8a9bb0;
            margin-top: 2px;
        }

        .notification-list .notif-item .notif-badge {
            font-size: 10px;
            font-weight: 600;
            padding: 2px 10px;
            border-radius: 20px;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .notif-badge.warning {
            background: #fef3e2;
            color: #e67e22;
        }

        .notif-badge.danger {
            background: #fde8e8;
            color: #dc3545;
        }

        .notif-badge.info {
            background: #e3ecf7;
            color: #2a6ba8;
        }

        .notif-unread {
            border-left: 3px solid #2a6ba8;
        }

        /* ---- RESPONSIVE ---- */
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 640px) {
            .topbar {
                padding: 12px 16px;
            }

            .page-content {
                padding: 16px;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 12px;
            }

            .stat-card {
                padding: 16px;
            }

            .stat-card .stat-number {
                font-size: 24px;
            }

            .welcome-banner {
                padding: 20px;
                flex-direction: column;
                align-items: flex-start;
            }

            .welcome-banner .welcome-date {
                align-self: flex-start;
            }

            .topbar-left .page-title h2 {
                font-size: 16px;
            }

            .dashboard-card .card-header {
                padding: 14px 16px;
                flex-wrap: wrap;
                gap: 8px;
            }

            .table-wrap table th,
            .table-wrap table td {
                padding: 10px 14px;
                font-size: 13px;
            }

            .notification-list .notif-item {
                padding: 12px 16px;
            }

            .topbar-right .user-greeting .name {
                font-size: 13px;
            }
        }

        @media (max-width: 400px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .stat-card .stat-number {
                font-size: 20px;
            }

            .stat-card .stat-label {
                font-size: 12px;
            }
        }

        /* Mobile hamburger toggle */
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #1a2332;
            padding: 4px;
        }

        @media (max-width: 992px) {
            .menu-toggle {
                display: block;
            }
        }

        /* Overlay for mobile sidebar */
        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.3);
            z-index: 999;
        }

        .sidebar-overlay.active {
            display: block;
        }
    </style>
</head>
<body>

    <!-- ==========================================
    SIDEBAR
    ========================================== -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="logo-text">Local Government Document Mnagement System</div>
            <div class="logo-sub">Local Government Document Management System</div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-label">Main</div>
            <a href="dashboard.php" class="active">
                <span class="nav-icon">&#128202;</span> Dashboard
            </a>
            <a href="upload.php">
                <span class="nav-icon">&#128228;</span> Upload Document
            </a>
            <a href="search.php">
                <span class="nav-icon">&#128269;</span> Search Documents
            </a>
            <a href="notifications.php">
                <span class="nav-icon">&#128276;</span> Notifications
                <?php if($unread_count > 0): ?>
                    <span class="nav-badge"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="activity_logs.php">
                <span class="nav-icon">&#128203;</span> Activity Logs
            </a>

            <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                <div class="nav-label" style="margin-top:16px;">Administration</div>
                <a href="user_management.php">
                    <span class="nav-icon">&#128101;</span> User Management
                </a>
                <a href="categories.php">
                    <span class="nav-icon">&#127991;</span> Categories
                </a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer">
            &copy; <?php echo date('Y'); ?> Local Government Document Mangement System
        </div>
    </aside>

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- ==========================================
    MAIN CONTENT
    ========================================== -->
    <div class="main-content">

        <!-- TOP BAR -->
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle" aria-label="Toggle menu">&#9776;</button>
                <div class="page-title">
                    <h2>Dashboard</h2>
                    <p><?php echo $current_date; ?></p>
                </div>
            </div>
            <div class="topbar-right">
                <div class="user-greeting">
                    <div class="name"><?php echo htmlspecialchars($full_name); ?></div>
                    <div class="role"><?php echo ucfirst(htmlspecialchars($role)); ?></div>
                </div>
                <a href="notifications.php" class="notification-bell">
                    &#128276;
                    <?php if($unread_count > 0): ?>
                        <span class="bell-badge"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="logout.php" class="logout-link">Logout</a>
            </div>
        </header>

        <!-- PAGE CONTENT -->
        <div class="page-content">

            <!-- WELCOME BANNER -->
            <div class="welcome-banner">
                <div class="welcome-text">
                    <h2>Welcome back, <?php echo htmlspecialchars($full_name); ?> &#128075;</h2>
                    <p>Manage your district documents efficiently from this central dashboard.</p>
                </div>
                <div class="welcome-date">&#128197; <?php echo $current_date; ?></div>
            </div>

            <!-- STATS GRID -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-top">
                        <span class="stat-icon">&#128196;</span>
                    </div>
                    <div class="stat-number"><?php echo $total_docs; ?></div>
                    <div class="stat-label">Total Documents</div>
                </div>
                <div class="stat-card">
                    <div class="stat-top">
                        <span class="stat-icon">&#128101;</span>
                    </div>
                    <div class="stat-number success"><?php echo $total_users; ?></div>
                    <div class="stat-label">System Users</div>
                </div>
                <div class="stat-card">
                    <div class="stat-top">
                        <span class="stat-icon">&#9202;</span>
                    </div>
                    <div class="stat-number <?php echo $expiring_soon > 0 ? 'warning' : ''; ?>"><?php echo $expiring_soon; ?></div>
                    <div class="stat-label">Expiring Soon</div>
                    <?php if($expiring_soon > 0): ?>
                        <span class="stat-change warning">&#9888; Needs attention</span>
                    <?php endif; ?>
                </div>
                <div class="stat-card">
                    <div class="stat-top">
                        <span class="stat-icon">&#128680;</span>
                    </div>
                    <div class="stat-number <?php echo $expired_count > 0 ? 'danger' : ''; ?>"><?php echo $expired_count; ?></div>
                    <div class="stat-label">Expired Documents</div>
                    <?php if($expired_count > 0): ?>
                        <span class="stat-change negative">Action required</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- DASHBOARD GRID: Recent Documents + Notifications -->
            <div class="dashboard-grid">

                <!-- LEFT COLUMN: Recent Documents -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3>&#128196; Recent Documents</h3>
                        <a href="search.php" class="card-link">View all &#8594;</a>
                    </div>
                    <div class="card-body">
                        <?php if(count($recent_docs) > 0): ?>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Type</th>
                                            <th>Uploaded By</th>
                                            <th>Date</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($recent_docs as $doc): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($doc['title']); ?></strong></td>
                                            <td><span class="badge badge-viewer"><?php echo $doc['document_type'] ?: 'N/A'; ?></span></td>
                                            <td><?php echo $doc['uploaded_by_name']; ?></td>
                                            <td><?php echo date('M d, Y', strtotime($doc['created_at'])); ?></td>
                                            <td><a href="view_document.php?id=<?php echo $doc['id']; ?>" class="action-link">View</a></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <div class="empty-icon">&#128193;</div>
                                <p>No documents uploaded yet.</p>
                                <a href="upload.php" style="color:#2a6ba8; text-decoration:none; font-weight:500;">Upload your first document &#8594;</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- RIGHT COLUMN: Notifications -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3>&#128276; Recent Notifications</h3>
                        <a href="notifications.php" class="card-link">View all &#8594;</a>
                    </div>
                    <div class="card-body">
                        <?php if(count($recent_notifications) > 0): ?>
                            <div class="notification-list">
                                <?php foreach($recent_notifications as $notif): ?>
                                <div class="notif-item <?php echo $notif['is_read'] ? '' : 'notif-unread'; ?>">
                                    <span class="notif-icon">
                                        <?php if($notif['type'] == 'expiry_warning'): ?>
                                            &#9888;
                                        <?php elseif($notif['type'] == 'expired'): ?>
                                            &#128680;
                                        <?php else: ?>
                                            &#8505;
                                        <?php endif; ?>
                                    </span>
                                    <div class="notif-content">
                                        <div class="notif-text"><?php echo htmlspecialchars($notif['message']); ?></div>
                                        <div class="notif-time"><?php echo date('M d, Y h:i A', strtotime($notif['created_at'])); ?></div>
                                    </div>
                                    <span class="notif-badge <?php echo $notif['type']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $notif['type'])); ?>
                                    </span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <div class="empty-icon">&#10024;</div>
                                <p>No notifications yet. You're all caught up!</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div><!-- /page-content -->

        <!-- FOOTER -->
        <footer style="padding:16px 32px; border-top:1px solid #e9edf4; background:#fff; text-align:center; font-size:13px; color:#6b7a8f;">
            &copy; <?php echo date('Y'); ?> <strong>Local Government Document Mangement System LOCAL GOVERNMENT</strong> &bull; Local Government Document Management System
        </footer>

    </div><!-- /main-content -->

    <!-- ==========================================
    MOBILE SIDEBAR TOGGLE
    ========================================== -->
    <script>
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');

        function toggleSidebar() {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('active');
        }

        menuToggle.addEventListener('click', toggleSidebar);
        overlay.addEventListener('click', toggleSidebar);

        // Close sidebar on window resize if open
        window.addEventListener('resize', function() {
            if (window.innerWidth > 992 && sidebar.classList.contains('open')) {
                sidebar.classList.remove('open');
                overlay.classList.remove('active');
            }
        });
    </script>
</body>
</html>