<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Get document details
$stmt = $pdo->prepare("
    SELECT d.*, u.full_name as uploaded_by_name 
    FROM documents d
    JOIN users u ON d.uploaded_by = u.id
    WHERE d.id = ?
");
$stmt->execute([$id]);
$doc = $stmt->fetch();

if (!$doc) {
    header('Location: search.php');
    exit();
}

// Log the download activity
$log_stmt = $pdo->prepare("
    INSERT INTO activity_logs (user_id, username, action, document_id, document_title, ip_address, user_agent) 
    VALUES (?, ?, 'downloaded', ?, ?, ?, ?)
");
$log_stmt->execute([
    $_SESSION['user_id'], 
    $_SESSION['username'], 
    $id, 
    $doc['title'],
    $_SERVER['REMOTE_ADDR'],
    $_SERVER['HTTP_USER_AGENT']
]);

// Get the file path
$file_path = $doc['file_path'];

// Check if file exists
if (file_exists($file_path)) {
    // Set headers for download
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($doc['file_name']) . '"');
    header('Content-Length: ' . filesize($file_path));
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    
    // Clear output buffer
    ob_clean();
    flush();
    
    // Read file and output to browser
    readfile($file_path);
    exit();
} else {
    echo "File not found.";
    exit();
}
?>