<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit();
}

// Get filter parameters
$filter_action = $_GET['action'] ?? '';
$filter_user = $_GET['user'] ?? '';
$filter_date = $_GET['date'] ?? '';

// Build query
$query = "
    SELECT al.*, u.full_name as user_full_name 
    FROM activity_logs al
    JOIN users u ON al.user_id = u.id
    WHERE 1=1
";

$params = [];

if ($filter_action) {
    $query .= " AND al.action = ?";
    $params[] = $filter_action;
}

if ($filter_user) {
    $query .= " AND al.user_id = ?";
    $params[] = $filter_user;
}

if ($filter_date) {
    $query .= " AND DATE(al.created_at) = ?";
    $params[] = $filter_date;
}

$query .= " ORDER BY al.created_at DESC LIMIT 100";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Get users for filter dropdown
$users = $pdo->query("SELECT id, username, full_name FROM users ORDER BY full_name")->fetchAll();

// Get unique actions for filter dropdown
$actions = $pdo->query("SELECT DISTINCT action FROM activity_logs ORDER BY action")->fetchAll();

// Get statistics
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total_logs,
        COUNT(DISTINCT user_id) as active_users,
        COUNT(DISTINCT document_id) as unique_documents
    FROM activity_logs
")->fetch();

$today_logs = $pdo->query("
    SELECT COUNT(*) as count 
    FROM activity_logs 
    WHERE DATE(created_at) = CURDATE()
")->fetch()['count'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Activity Logs - Local Government Document Management System</title>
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
        
        .nav-links a:hover, .nav-links a.active {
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
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .card-header {
            background: #1e3c72;
            color: white;
            padding: 15px 20px;
            font-size: 18px;
            font-weight: bold;
        }
        
        .card-body {
            padding: 20px;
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
            color: #1e3c72;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
        }
        
        .filter-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        
        .filter-form select, .filter-form input {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        .filter-form button {
            background: #1e3c72;
            color: white;
            padding: 8px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .filter-form button:hover {
            background: #2a5298;
        }
        
        .filter-form .btn-clear {
            background: #6c757d;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        th {
            background: #f8f9fa;
            color: #1e3c72;
        }
        
        .badge-viewed {
            background: #17a2b8;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
        }
        
        .badge-downloaded {
            background: #28a745;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
        }
        
        .badge-uploaded {
            background: #fd7e14;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
        }
        
        .badge-deleted {
            background: #dc3545;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
        }
        
        .time-ago {
            font-size: 12px;
            color: #666;
        }
        
        .no-logs {
            text-align: center;
            color: #666;
            padding: 30px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>Local Government Document Management System</h1>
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
                <a href="user_management.php">User Management</a>
                <a href="categories.php">Categories</a>
                <a href="activity_logs.php" class="active">Activity Logs</a>
            </div>
            <div class="logout-link">
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="card">
            <div class="card-header">📊 Activity Overview</div>
            <div class="card-body">
                <div class="stats-grid">
                    <div class="stat-box">
                        <div class="stat-number"><?php echo $stats['total_logs'] ?? 0; ?></div>
                        <div class="stat-label">Total Activities</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number"><?php echo $today_logs; ?></div>
                        <div class="stat-label">Today's Activities</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number"><?php echo $stats['active_users'] ?? 0; ?></div>
                        <div class="stat-label">Active Users</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number"><?php echo $stats['unique_documents'] ?? 0; ?></div>
                        <div class="stat-label">Unique Documents Accessed</div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">🔍 Filter Activity Logs</div>
            <div class="card-body">
                <form class="filter-form" method="GET">
                    <select name="action">
                        <option value="">All Actions</option>
                        <?php foreach($actions as $action): ?>
                            <option value="<?php echo $action['action']; ?>" <?php echo $filter_action == $action['action'] ? 'selected' : ''; ?>>
                                <?php echo ucfirst($action['action']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="user">
                        <option value="">All Users</option>
                        <?php foreach($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>" <?php echo $filter_user == $user['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($user['full_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <input type="date" name="date" value="<?php echo $filter_date; ?>">
                    
                    <button type="submit">Filter</button>
                    <a href="activity_logs.php" class="btn-clear" style="background:#6c757d; color:white; padding:8px 20px; text-decoration:none; border-radius:5px;">Clear</a>
                </form>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">📋 Activity Logs</div>
            <div class="card-body">
                <?php if(count($logs) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>User</th>
                                <th>Action</th>
                                <th>Document</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($logs as $log): ?>
                            <tr>
                                <td>
                                    <?php echo date('M d, Y h:i A', strtotime($log['created_at'])); ?>
                                    <div class="time-ago"><?php echo time_ago(strtotime($log['created_at'])); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($log['user_full_name']); ?></td>
                                <td>
                                    <span class="badge-<?php echo $log['action']; ?>">
                                        <?php echo ucfirst($log['action']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if($log['document_id']): ?>
                                        <a href="view_document.php?id=<?php echo $log['document_id']; ?>">
                                            <?php echo htmlspecialchars($log['document_title']); ?>
                                        </a>
                                    <?php else: ?>
                                        <span style="color:#999;">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $log['ip_address']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-logs">No activity logs found.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>

<?php
// Helper function for time ago
function time_ago($timestamp) {
    $diff = time() - $timestamp;
    
    if ($diff < 60) {
        return $diff . ' seconds ago';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . ' minutes ago';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . ' hours ago';
    } elseif ($diff < 604800) {
        return floor($diff / 86400) . ' days ago';
    } else {
        return date('M d, Y', $timestamp);
    }
}
?>