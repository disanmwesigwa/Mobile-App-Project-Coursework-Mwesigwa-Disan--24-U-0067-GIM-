<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$search_results = [];
$search_term = '';
$search_type = '';

// Get unread notification count
$stmt = $pdo->prepare("SELECT COUNT(*) as unread FROM notifications WHERE user_id = ? AND is_read = FALSE");
$stmt->execute([$_SESSION['user_id']]);
$unread_count = $stmt->fetch()['unread'];

if (isset($_GET['search'])) {
    $search_term = trim($_GET['search']);
    $search_type = $_GET['type'] ?? 'all';
    
    if (!empty($search_term)) {
        if ($search_type == 'my') {
            // Search only user's documents
            $stmt = $pdo->prepare("
                SELECT d.*, u.full_name as uploaded_by_name 
                FROM documents d
                JOIN users u ON d.uploaded_by = u.id
                WHERE (d.title LIKE ? OR d.description LIKE ? OR d.document_type LIKE ? OR d.file_name LIKE ?)
                AND d.uploaded_by = ?
                ORDER BY d.created_at DESC
            ");
            $search_param = "%$search_term%";
            $stmt->execute([$search_param, $search_param, $search_param, $search_param, $_SESSION['user_id']]);
        } else {
            // Search all documents
            $stmt = $pdo->prepare("
                SELECT d.*, u.full_name as uploaded_by_name 
                FROM documents d
                JOIN users u ON d.uploaded_by = u.id
                WHERE d.title LIKE ? OR d.description LIKE ? OR d.document_type LIKE ? OR d.file_name LIKE ?
                ORDER BY d.created_at DESC
            ");
            $search_param = "%$search_term%";
            $stmt->execute([$search_param, $search_param, $search_param, $search_param]);
        }
        $search_results = $stmt->fetchAll();
    }
}

// Get recent documents for display
$stmt = $pdo->prepare("
    SELECT d.*, u.full_name as uploaded_by_name 
    FROM documents d
    JOIN users u ON d.uploaded_by = u.id
    ORDER BY d.created_at DESC 
    LIMIT 10
");
$stmt->execute();
$recent_docs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Search Documents - Local Government Document Mangement System LOCAL GOVERNMENT</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #e8edf5 0%, #d5dde8 100%);
            min-height: 100vh;
        }
        
        .header {
            background: linear-gradient(135deg, #0c2d5c 0%, #1a4a7a 40%, #2a6ba8 100%);
            color: white;
            padding: 18px 0;
            box-shadow: 0 4px 20px rgba(26, 74, 122, 0.3);
            position: sticky;
            top: 0;
            z-index: 100;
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
            position: sticky;
            top: 72px;
            z-index: 99;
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
        
        .search-box {
            background: white;
            padding: 30px 35px;
            border-radius: 14px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.06);
            margin-bottom: 30px;
        }
        
        .search-box h2 {
            color: #0c2d5c;
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .search-form {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        
        .search-form input[type="text"] {
            flex: 2;
            padding: 14px 18px;
            border: 2px solid #e0e6ed;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: #f7f9fc;
        }
        
        .search-form input[type="text"]:focus {
            outline: none;
            border-color: #1a4a7a;
            box-shadow: 0 0 0 4px rgba(26, 74, 122, 0.10);
            background: white;
        }
        
        .search-form select {
            padding: 14px 18px;
            border: 2px solid #e0e6ed;
            border-radius: 12px;
            font-size: 15px;
            background: #f7f9fc;
            color: #2c3e50;
            transition: all 0.3s ease;
            min-width: 180px;
        }
        
        .search-form select:focus {
            outline: none;
            border-color: #1a4a7a;
            box-shadow: 0 0 0 4px rgba(26, 74, 122, 0.10);
        }
        
        .search-form button {
            padding: 14px 30px;
            background: linear-gradient(135deg, #1a4a7a, #2a6ba8);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .search-form button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(26, 74, 122, 0.25);
        }
        
        .results-section, .recent-section {
            background: white;
            padding: 25px 30px;
            border-radius: 14px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.06);
            margin-bottom: 30px;
        }
        
        .results-section h3, .recent-section h3 {
            color: #0c2d5c;
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 18px;
            padding-bottom: 12px;
            border-bottom: 2px solid #e8edf5;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            overflow-x: auto;
            display: block;
        }
        
        thead {
            display: table-header-group;
        }
        
        tbody {
            display: table-row-group;
        }
        
        tr {
            display: table-row;
        }
        
        th, td {
            padding: 12px 14px;
            text-align: left;
            border-bottom: 1px solid #eee;
            display: table-cell;
        }
        
        th {
            background: #f0f4fa;
            color: #0c2d5c;
            font-weight: 600;
            font-size: 13px;
            white-space: nowrap;
        }
        
        tr:hover {
            background: #f8f9fc;
        }
        
        .view-btn {
            background: #28a745;
            color: white;
            padding: 5px 12px;
            text-decoration: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s;
            display: inline-block;
        }
        
        .view-btn:hover {
            background: #218838;
            transform: translateY(-1px);
        }
        
        .download-btn {
            background: #17a2b8;
            color: white;
            padding: 5px 12px;
            text-decoration: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s;
            display: inline-block;
        }
        
        .download-btn:hover {
            background: #138496;
            transform: translateY(-1px);
        }
        
        .no-results {
            text-align: center;
            color: #95a5a6;
            padding: 40px 20px;
            font-size: 16px;
        }
        
        .no-results .icon {
            font-size: 48px;
            display: block;
            margin-bottom: 15px;
        }
        
        .badge {
            background: #e8f4f8;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            color: #1a4a7a;
            font-weight: 600;
            display: inline-block;
        }
        
        .file-size {
            font-size: 12px;
            color: #7f8c8d;
        }
        
        .category-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            color: white;
            display: inline-block;
            font-weight: 500;
        }
        
        .expiry-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 10px;
            display: inline-block;
            font-weight: 600;
            text-align: center;
            min-width: 70px;
        }
        
        .expiry-ok {
            background: #27ae60;
            color: white;
        }
        
        .expiry-warning {
            background: #f39c12;
            color: white;
        }
        
        .expiry-expired {
            background: #e74c3c;
            color: white;
        }
        
        .expiry-none {
            background: #bdc3c7;
            color: #2c3e50;
        }
        
        .action-cell {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        
        .doc-title {
            font-weight: 600;
            color: #0c2d5c;
        }
        
        .doc-desc {
            font-size: 12px;
            color: #7f8c8d;
            display: block;
            margin-top: 2px;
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
            
            .search-form {
                flex-direction: column;
            }
            
            .search-form input[type="text"] {
                flex: 1;
            }
            
            .search-form select {
                width: 100%;
            }
            
            .search-box {
                padding: 20px;
            }
            
            .results-section, .recent-section {
                padding: 15px;
                overflow-x: auto;
            }
            
            th, td {
                padding: 8px 10px;
                font-size: 13px;
            }
        }
        
        @media (max-width: 480px) {
            .search-box {
                padding: 15px;
            }
            
            .search-form button {
                width: 100%;
                justify-content: center;
            }
            
            th, td {
                padding: 6px 8px;
                font-size: 12px;
            }
            
            .action-cell {
                flex-direction: column;
            }
            
            .view-btn, .download-btn {
                text-align: center;
                padding: 4px 10px;
                font-size: 11px;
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
                <div class="user-role">Role: <?php echo ucfirst(htmlspecialchars($_SESSION['role'])); ?></div>
            </div>
        </div>
    </div>
    
    <div class="nav">
        <div class="nav-content">
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="upload.php">Upload Document</a>
                <a href="search.php" class="active">Search Documents</a>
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
        <div class="search-box">
            <h2>🔍 Search Documents</h2>
            <form class="search-form" method="GET">
                <input type="text" name="search" placeholder="Search by title, description, document type, or file name..." value="<?php echo htmlspecialchars($search_term); ?>">
                <select name="type">
                    <option value="all" <?php echo $search_type == 'all' ? 'selected' : ''; ?>>All Documents</option>
                    <option value="my" <?php echo $search_type == 'my' ? 'selected' : ''; ?>>My Documents Only</option>
                </select>
                <button type="submit">🔍 Search</button>
            </form>
        </div>
        
        <?php if($search_term): ?>
        <div class="results-section">
            <h3>📋 Search Results for: "<?php echo htmlspecialchars($search_term); ?>"</h3>
            <?php if(count($search_results) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Category</th>
                            <th>Uploaded By</th>
                            <th>Date</th>
                            <th>Expiry</th>
                            <th>Size</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($search_results as $doc): ?>
                        <?php
                        // Determine expiry status
                        $expiry_class = 'expiry-none';
                        $expiry_label = 'No Expiry';
                        
                        if (!empty($doc['expiry_date'])) {
                            $expiry_date = new DateTime($doc['expiry_date']);
                            $today = new DateTime();
                            $diff = $today->diff($expiry_date);
                            $days_left = (int)$diff->format('%r%a');
                            
                            if ($days_left < 0) {
                                $expiry_label = 'Expired';
                                $expiry_class = 'expiry-expired';
                            } elseif ($days_left <= 7) {
                                $expiry_label = $days_left . ' days';
                                $expiry_class = 'expiry-warning';
                            } else {
                                $expiry_label = $days_left . ' days';
                                $expiry_class = 'expiry-ok';
                            }
                        }
                        ?>
                        <tr>
                            <td><?php echo $doc['id']; ?></td>
                            <td>
                                <span class="doc-title"><?php echo htmlspecialchars($doc['title']); ?></span>
                                <?php if(!empty($doc['description'])): ?>
                                    <span class="doc-desc"><?php echo htmlspecialchars(substr($doc['description'], 0, 60)); ?>...</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge"><?php echo $doc['document_type'] ?: 'N/A'; ?></span></td>
                            <td>
                                <?php
                                $cat_stmt = $pdo->prepare("SELECT category_name, color FROM categories WHERE id = ?");
                                $cat_stmt->execute([$doc['category_id']]);
                                $category = $cat_stmt->fetch();
                                if($category): ?>
                                    <span class="category-badge" style="background:<?php echo $category['color']; ?>;">
                                        <?php echo htmlspecialchars($category['category_name']); ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color:#999; font-size:12px;">Uncategorized</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $doc['uploaded_by_name']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($doc['created_at'])); ?></td>
                            <td>
                                <span class="expiry-badge <?php echo $expiry_class; ?>">
                                    <?php echo !empty($doc['expiry_date']) ? date('M d, Y', strtotime($doc['expiry_date'])) . '<br><small>' . $expiry_label . '</small>' : 'Never'; ?>
                                </span>
                            </td>
                            <td class="file-size"><?php echo round($doc['file_size'] / 1024, 2); ?> KB</td>
                            <td>
                                <div class="action-cell">
                                    <a href="view_document.php?id=<?php echo $doc['id']; ?>" class="view-btn">View</a>
                                    <a href="download.php?id=<?php echo $doc['id']; ?>" class="download-btn">Download</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="margin-top:15px; color:#7f8c8d; font-size:13px;">
                    Found <strong><?php echo count($search_results); ?></strong> document(s)
                </div>
            <?php else: ?>
                <div class="no-results">
                    <span class="icon">🔍</span>
                    No documents found matching "<strong><?php echo htmlspecialchars($search_term); ?></strong>"
                    <br><small style="color:#bdc3c7;">Try adjusting your search terms or browse all documents below.</small>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <div class="recent-section">
            <h3>📄 Recent Documents</h3>
            <?php if(count($recent_docs) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Category</th>
                            <th>Uploaded By</th>
                            <th>Date</th>
                            <th>Expiry</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recent_docs as $doc): ?>
                        <?php
                        $expiry_class = 'expiry-none';
                        $expiry_label = 'No Expiry';
                        
                        if (!empty($doc['expiry_date'])) {
                            $expiry_date = new DateTime($doc['expiry_date']);
                            $today = new DateTime();
                            $diff = $today->diff($expiry_date);
                            $days_left = (int)$diff->format('%r%a');
                            
                            if ($days_left < 0) {
                                $expiry_label = 'Expired';
                                $expiry_class = 'expiry-expired';
                            } elseif ($days_left <= 7) {
                                $expiry_label = $days_left . ' days';
                                $expiry_class = 'expiry-warning';
                            } else {
                                $expiry_label = $days_left . ' days';
                                $expiry_class = 'expiry-ok';
                            }
                        }
                        ?>
                        <tr>
                            <td><?php echo $doc['id']; ?></td>
                            <td><span class="doc-title"><?php echo htmlspecialchars($doc['title']); ?></span></td>
                            <td><span class="badge"><?php echo $doc['document_type'] ?: 'N/A'; ?></span></td>
                            <td>
                                <?php
                                $cat_stmt = $pdo->prepare("SELECT category_name, color FROM categories WHERE id = ?");
                                $cat_stmt->execute([$doc['category_id']]);
                                $category = $cat_stmt->fetch();
                                if($category): ?>
                                    <span class="category-badge" style="background:<?php echo $category['color']; ?>;">
                                        <?php echo htmlspecialchars($category['category_name']); ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color:#999; font-size:12px;">Uncategorized</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $doc['uploaded_by_name']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($doc['created_at'])); ?></td>
                            <td>
                                <span class="expiry-badge <?php echo $expiry_class; ?>">
                                    <?php echo !empty($doc['expiry_date']) ? date('M d, Y', strtotime($doc['expiry_date'])) . '<br><small>' . $expiry_label . '</small>' : 'Never'; ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-cell">
                                    <a href="view_document.php?id=<?php echo $doc['id']; ?>" class="view-btn">View</a>
                                    <a href="download.php?id=<?php echo $doc['id']; ?>" class="download-btn">Download</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="margin-top:15px; color:#7f8c8d; font-size:13px;">
                    Showing last <strong><?php echo count($recent_docs); ?></strong> uploaded documents
                </div>
            <?php else: ?>
                <div class="no-results">
                    <span class="icon">📂</span>
                    No documents uploaded yet.
                    <br><a href="upload.php" style="color:#1a4a7a; font-weight:600; text-decoration:none;">Upload your first document →</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>