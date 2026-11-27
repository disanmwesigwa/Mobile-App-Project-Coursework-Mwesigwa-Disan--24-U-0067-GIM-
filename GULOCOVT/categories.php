<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';
$edit_category = null;

// Handle Delete
if (isset($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$delete_id]);
    $message = "Category deleted successfully!";
}

// Handle Edit - Load category data
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_category = $stmt->fetch();
}

// Handle Add/Edit Category Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $category_name = $_POST['category_name'];
    $description = $_POST['description'];
    $color = $_POST['color'];
    $category_id = $_POST['category_id'] ?? 0;
    
    if ($category_id > 0) {
        // Update existing category
        $stmt = $pdo->prepare("UPDATE categories SET category_name=?, description=?, color=? WHERE id=?");
        $stmt->execute([$category_name, $description, $color, $category_id]);
        $message = "Category updated successfully!";
        $edit_category = null;
    } else {
        // Add new category
        $stmt = $pdo->prepare("INSERT INTO categories (category_name, description, color) VALUES (?, ?, ?)");
        $stmt->execute([$category_name, $description, $color]);
        $message = "Category added successfully!";
    }
}

// Get all categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Categories - Local Government Document Management System</title>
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
        
        .container {
            max-width: 1000px;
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
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        input[type="text"],
        input[type="color"],
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        textarea {
            resize: vertical;
            height: 80px;
        }
        
        button {
            background: #1e3c72;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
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
        }
        
        .color-preview {
            width: 30px;
            height: 30px;
            border-radius: 5px;
            display: inline-block;
        }
        
        .actions a {
            margin: 0 5px;
            text-decoration: none;
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 12px;
        }
        
        .edit-btn {
            background: #ffc107;
            color: #333;
        }
        
        .delete-btn {
            background: #dc3545;
            color: white;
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
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <?php echo $edit_category ? 'Edit Category' : 'Add New Category'; ?>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="category_id" value="<?php echo $edit_category['id'] ?? 0; ?>">
                    
                    <div class="form-group">
                        <label>Category Name *</label>
                        <input type="text" name="category_name" value="<?php echo htmlspecialchars($edit_category['category_name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description"><?php echo htmlspecialchars($edit_category['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Color</label>
                        <input type="color" name="color" value="<?php echo $edit_category['color'] ?? '#1e3c72'; ?>">
                    </div>
                    
                    <button type="submit"><?php echo $edit_category ? 'Update Category' : 'Add Category'; ?></button>
                    <?php if($edit_category): ?>
                        <a href="categories.php" style="margin-left:10px; background:#6c757d; color:white; padding:10px 20px; text-decoration:none; border-radius:5px;">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">Document Categories</div>
            <div class="card-body">
                 <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Color</th>
                            <th>Category Name</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($categories as $cat): ?>
                        <tr>
                            <td><?php echo $cat['id']; ?></td>
                            <td><div class="color-preview" style="background:<?php echo $cat['color']; ?>;"></div></td>
                            <td><?php echo htmlspecialchars($cat['category_name']); ?></td>
                            <td><?php echo htmlspecialchars($cat['description']); ?></td>
                            <td class="actions">
                                <a href="?edit=<?php echo $cat['id']; ?>" class="edit-btn">Edit</a>
                                <a href="?delete=<?php echo $cat['id']; ?>" class="delete-btn" onclick="return confirm('Delete this category?')">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                 </table>
            </div>
        </div>
    </div>
</body>
</html>