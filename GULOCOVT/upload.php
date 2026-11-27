<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

// Create uploads directory if it doesn't exist
if (!file_exists('uploads')) {
    mkdir('uploads', 0777, true);
}

// Get categories for dropdown
$categories = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $document_type = $_POST['document_type'];
    $category_id = $_POST['category_id'] ?: null;
    $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
    
    // Handle file upload
    if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] == 0) {
        $filename = $_FILES['document_file']['name'];
        $file_tmp = $_FILES['document_file']['tmp_name'];
        $file_size = $_FILES['document_file']['size'];

        if ($file_size <= 20 * 1024 * 1024) {
            // Create unique filename
            $new_filename = time() . '_' . preg_replace('/[^a-zA-Z0-9.]/', '_', $filename);
            $filepath = 'uploads/' . $new_filename;
            
            // Move uploaded file
            if (move_uploaded_file($file_tmp, $filepath)) {
                // Save to database with expiry date
                $stmt = $pdo->prepare("
                    INSERT INTO documents (title, description, document_type, category_id, expiry_date, file_name, file_path, file_size, uploaded_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                if ($stmt->execute([$title, $description, $document_type, $category_id, $expiry_date, $filename, $filepath, $file_size, $_SESSION['user_id']])) {
                    $doc_id = $pdo->lastInsertId();
                    
                    // Log the upload activity
                    $log_stmt = $pdo->prepare("
                        INSERT INTO activity_logs (user_id, username, action, document_id, document_title, ip_address, user_agent) 
                        VALUES (?, ?, 'uploaded', ?, ?, ?, ?)
                    ");
                    $log_stmt->execute([
                        $_SESSION['user_id'], 
                        $_SESSION['username'], 
                        $doc_id, 
                        $title,
                        $_SERVER['REMOTE_ADDR'],
                        $_SERVER['HTTP_USER_AGENT']
                    ]);
                    
                    $message = 'Document uploaded successfully!';
                } else {
                    $error = 'Database error occurred.';
                }
            } else {
                $error = 'Failed to upload file.';
            }
        } else {
            $error = 'File is too large. Maximum upload size is 20 MB.';
        }
    } else {
        $error = 'Please select a file to upload.';
    }
}

// Get user's uploaded documents count
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM documents WHERE uploaded_by = ?");
$stmt->execute([$_SESSION['user_id']]);
$my_docs_count = $stmt->fetch()['count'];

// Get unread notification count
$stmt = $pdo->prepare("SELECT COUNT(*) as unread FROM notifications WHERE user_id = ? AND is_read = FALSE");
$stmt->execute([$_SESSION['user_id']]);
$unread_count = $stmt->fetch()['unread'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Upload Document - Local Government Document Management System</title>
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
            position: sticky;
            top: 0;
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
            transition: all 0.3s;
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
        
        .logout-link a:hover {
            background: #dc3545;
            color: white;
        }
        
        .container {
            max-width: 800px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .upload-form {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .upload-form h2 {
            color: #1e3c72;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #1e3c72;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        
        input[type="text"],
        input[type="file"],
        input[type="date"],
        select,
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        textarea {
            resize: vertical;
        }
        
        button {
            background: #1e3c72;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            width: 100%;
        }
        
        button:hover {
            background: #2a5298;
        }
        
        .alert {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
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
        
        .info-box {
            background: #e8f4f8;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            text-align: center;
        }
        
        .file-info {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        .category-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 12px;
            margin-top: 5px;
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
                <a href="upload.php" class="active">Upload Document</a>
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
        <div class="upload-form">
            <h2>Upload New Document</h2>
            
            <?php if($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Document Title *</label>
                    <input type="text" name="title" placeholder="Enter document title" required>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3" placeholder="Enter document description (optional)"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Document Category</label>
                    <select name="category_id">
                        <option value="">-- Select Category --</option>
                        <?php foreach($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>" style="color: <?php echo $category['color']; ?>">
                                <?php echo htmlspecialchars($category['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Document Type</label>
                    <select name="document_type">
                        <option value="">Select type</option>
                        <option value="Report">Report</option>
                        <option value="Letter">Letter</option>
                        <option value="Invoice">Invoice</option>
                        <option value="Contract">Contract</option>
                        <option value="Policy">Policy</option>
                        <option value="Minutes">Meeting Minutes</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Expiry Date (Optional)</label>
                    <input type="date" name="expiry_date">
                    <div class="file-info">If set, system will notify you when document is about to expire.</div>
                </div>
                
                <div class="form-group">
                    <label>Select File *</label>
                    <input type="file" name="document_file" required>
                    <div class="file-info">
                        Any document format (Max size: 20MB)
                    </div>
                </div>
                
                <button type="submit">Upload Document</button>
            </form>
            
            <div class="info-box">
                <strong>Your Stats</strong><br>
                You have uploaded <strong><?php echo $my_docs_count; ?></strong> document(s) so far.
            </div>
        </div>
    </div>
</body>
</html>