<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SESSION['role'] != 'admin') {
    header('Location: dashboard.php');
    exit();
}

$message = '';
$error = '';
$edit_user = null;

// Handle Delete User
if (isset($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    if ($delete_id != $_SESSION['user_id']) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$delete_id]);
        $message = "User deleted successfully!";
    } else {
        $error = "You cannot delete your own account!";
    }
}

// Handle Edit - Load user data
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_user = $stmt->fetch();
}

// Handle Add/Edit User Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $role = $_POST['role'];
    $department_id = !empty($_POST['department_id']) ? $_POST['department_id'] : null;
    $status = $_POST['status'];
    $user_id = $_POST['user_id'] ?? 0;
    
    if ($user_id > 0) {
        // Update existing user
        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET username=?, full_name=?, email=?, phone=?, role=?, department_id=?, status=?, password=? WHERE id=?");
            $stmt->execute([$username, $full_name, $email, $phone, $role, $department_id, $status, $password, $user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET username=?, full_name=?, email=?, phone=?, role=?, department_id=?, status=? WHERE id=?");
            $stmt->execute([$username, $full_name, $email, $phone, $role, $department_id, $status, $user_id]);
        }
        $message = "User updated successfully!";
    } else {
        // Add new user
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, email, phone, role, department_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$username, $password, $full_name, $email, $phone, $role, $department_id, $status]);
        $message = "User added successfully!";
    }
    
    // Clear edit mode
    $edit_user = null;
}

// Get all users
$stmt = $pdo->query("
    SELECT u.*, d.department_name 
    FROM users u
    LEFT JOIN departments d ON u.department_id = d.id
    ORDER BY u.id DESC
");
$users = $stmt->fetchAll();

// Get all departments
$departments = $pdo->query("SELECT * FROM departments ORDER BY department_name")->fetchAll();

// Get unread notification count
$stmt = $pdo->prepare("SELECT COUNT(*) as unread FROM notifications WHERE user_id = ? AND is_read = FALSE");
$stmt->execute([$_SESSION['user_id']]);
$unread_count = $stmt->fetch()['unread'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>User Management - Local Government Document Mangement System LOCAL GOVERNMENT</title>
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
            padding: 18px 0;
            box-shadow: 0 4px 20px rgba(26, 74, 122, 0.3);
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
        }
        
        .header h1 span {
            color: #ffd700;
        }
        
        .header h1 small {
            font-size: 12px;
            font-weight: 300;
            opacity: 0.8;
            display: block;
            letter-spacing: 2px;
        }
        
        .user-info {
            text-align: right;
        }
        
        .user-name {
            font-weight: 600;
            font-size: 16px;
        }
        
        .user-role {
            font-size: 12px;
            opacity: 0.85;
        }
        
        .nav {
            background: white;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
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
            padding: 14px 22px;
            color: #2c3e50;
            text-decoration: none;
            transition: all 0.3s;
            font-weight: 500;
            font-size: 14px;
            border-bottom: 3px solid transparent;
        }
        
        .nav-links a:hover {
            background: #f0f4fa;
            color: #1a4a7a;
            border-bottom-color: #1a4a7a;
        }
        
        .nav-links a.active {
            color: #1a4a7a;
            border-bottom-color: #1a4a7a;
        }
        
        .logout-link a {
            display: inline-block;
            padding: 14px 22px;
            color: #dc3545;
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }
        
        .logout-link a:hover {
            background: #fde8e8;
            border-bottom-color: #dc3545;
        }
        
        .badge-count {
            background: #dc3545;
            color: white;
            border-radius: 50%;
            padding: 2px 8px;
            font-size: 11px;
            margin-left: 5px;
        }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .card {
            background: white;
            border-radius: 14px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.06);
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .card-header {
            background: #0c2d5c;
            color: white;
            padding: 15px 20px;
            font-size: 18px;
            font-weight: bold;
        }
        
        .card-body {
            padding: 20px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #0c2d5c;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid #e0e6ed;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: #f7f9fc;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #1a4a7a;
            box-shadow: 0 0 0 4px rgba(26, 74, 122, 0.10);
            background: white;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }
        
        .btn-primary {
            background: #1a4a7a;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: #2a6ba8;
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(26, 74, 122, 0.3);
        }
        
        .btn-cancel {
            background: #6c757d;
            color: white;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 8px;
            display: inline-block;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-cancel:hover {
            background: #5a6268;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px 14px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background: #f0f4fa;
            color: #0c2d5c;
            font-weight: 600;
        }
        
        tr:hover {
            background: #f8f9fc;
        }
        
        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .badge-admin {
            background: #dc3545;
            color: white;
        }
        
        .badge-head {
            background: #fd7e14;
            color: white;
        }
        
        .badge-clerk {
            background: #28a745;
            color: white;
        }
        
        .badge-viewer {
            background: #6c757d;
            color: white;
        }
        
        .badge-active {
            background: #28a745;
            color: white;
        }
        
        .badge-inactive {
            background: #dc3545;
            color: white;
        }
        
        .actions a {
            margin: 0 5px;
            text-decoration: none;
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            display: inline-block;
            transition: all 0.2s;
        }
        
        .edit-btn {
            background: #ffc107;
            color: #333;
        }
        
        .edit-btn:hover {
            background: #e0a800;
        }
        
        .delete-btn {
            background: #dc3545;
            color: white;
        }
        
        .delete-btn:hover {
            background: #c82333;
        }
        
        .alert {
            padding: 12px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        small {
            color: #6a7b95;
            font-size: 12px;
        }
        
        .form-hint {
            font-size: 12px;
            color: #8a9bb5;
            margin-top: 4px;
            display: block;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }
            
            .user-info {
                text-align: center;
            }
            
            .header h1 {
                font-size: 18px;
            }
            
            .nav-content {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .nav-links a {
                padding: 10px 14px;
                font-size: 13px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>
                Local Government Document Mangement System <span>LOCAL GOVERNMENT</span>
                <small>Local Government Document Management System</small>
            </h1>
            <div class="user-info">
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
                <div class="user-role">Role: Admin</div>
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
                <a href="user_management.php" class="active">User Management</a>
                <a href="categories.php">Categories</a>
            </div>
            <div class="logout-link">
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <?php echo $edit_user ? '✏️ Edit User' : '➕ Add New User'; ?>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="user_id" value="<?php echo $edit_user['id'] ?? 0; ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Username *</label>
                            <input type="text" name="username" value="<?php echo htmlspecialchars($edit_user['username'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Password <?php echo $edit_user ? '(Leave blank to keep current)' : '*'; ?></label>
                            <input type="password" name="password" <?php echo $edit_user ? '' : 'required'; ?>>
                            <small class="form-hint">
                                <?php if($edit_user): ?>
                                    Enter new password only if you want to change it
                                <?php else: ?>
                                    User will use this password to login
                                <?php endif; ?>
                            </small>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="full_name" value="<?php echo htmlspecialchars($edit_user['full_name'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($edit_user['email'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="text" name="phone" value="<?php echo htmlspecialchars($edit_user['phone'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Department *</label>
                            <select name="department_id" required>
                                <option value="">-- Select Department --</option>
                                <?php foreach($departments as $dept): ?>
                                    <option value="<?php echo $dept['id']; ?>" <?php echo (($edit_user['department_id'] ?? '') == $dept['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($dept['department_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Role *</label>
                            <select name="role" required>
                                <option value="viewer" <?php echo (($edit_user['role'] ?? '') == 'viewer') ? 'selected' : ''; ?>>Viewer</option>
                                <option value="clerk" <?php echo (($edit_user['role'] ?? '') == 'clerk') ? 'selected' : ''; ?>>Clerk</option>
                                <option value="head" <?php echo (($edit_user['role'] ?? '') == 'head') ? 'selected' : ''; ?>>Department Head</option>
                                <option value="admin" <?php echo (($edit_user['role'] ?? '') == 'admin') ? 'selected' : ''; ?>>Administrator</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status">
                                <option value="active" <?php echo (($edit_user['status'] ?? 'active') == 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo (($edit_user['status'] ?? '') == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-primary"><?php echo $edit_user ? 'Update User' : 'Add User'; ?></button>
                    <?php if($edit_user): ?>
                        <a href="user_management.php" class="btn-cancel">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">👥 System Users</div>
            <div class="card-body">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Department</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($users) > 0): ?>
                            <?php foreach($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['department_name'] ?? 'Not assigned'); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $user['role']; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $user['status']; ?>">
                                        <?php echo ucfirst($user['status']); ?>
                                    </span>
                                </td>
                                <td class="actions">
                                    <a href="?edit=<?php echo $user['id']; ?>" class="edit-btn">Edit</a>
                                    <?php if($user['id'] != $_SESSION['user_id']): ?>
                                        <a href="?delete=<?php echo $user['id']; ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this user?')">Delete</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align:center; color:#999; padding:30px;">No users found. Add your first user above.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>