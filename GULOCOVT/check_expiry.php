<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

// Get settings
$settings = $pdo->query("SELECT notification_days FROM expiry_settings LIMIT 1")->fetch();
$notification_days = $settings['notification_days'] ?? 7;

echo "🔍 Checking for documents expiring within $notification_days days...\n\n";

// Find documents expiring soon (within notification_days)
$stmt = $pdo->prepare("
    SELECT d.*, u.full_name as uploaded_by_name, u.id as user_id
    FROM documents d
    JOIN users u ON d.uploaded_by = u.id
    WHERE d.expiry_date IS NOT NULL
    AND d.is_expired = FALSE
    AND d.expiry_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
    AND d.expiry_date >= CURDATE()
");
$stmt->execute([$notification_days]);
$expiring_docs = $stmt->fetchAll();

// Find already expired documents
$stmt = $pdo->prepare("
    SELECT d.*, u.full_name as uploaded_by_name, u.id as user_id
    FROM documents d
    JOIN users u ON d.uploaded_by = u.id
    WHERE d.expiry_date IS NOT NULL
    AND d.is_expired = FALSE
    AND d.expiry_date < CURDATE()
");
$stmt->execute();
$expired_docs = $stmt->fetchAll();

$notifications_created = 0;

// Create notifications for expiring documents
foreach($expiring_docs as $doc) {
    $days_left = (strtotime($doc['expiry_date']) - time()) / (60 * 60 * 24);
    $days_left = ceil($days_left);
    
    $message = "Document '{$doc['title']}' will expire in {$days_left} days (on " . date('M d, Y', strtotime($doc['expiry_date'])) . ")";
    
    // Check if notification already exists for this document today
    $check_stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM notifications 
        WHERE document_id = ? AND type = 'expiry_warning' 
        AND DATE(created_at) = CURDATE()
    ");
    $check_stmt->execute([$doc['id']]);
    $exists = $check_stmt->fetch()['count'];
    
    if ($exists == 0) {
        $notif_stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, document_id, message, type) 
            VALUES (?, ?, ?, 'expiry_warning')
        ");
        $notif_stmt->execute([$doc['user_id'], $doc['id'], $message]);
        $notifications_created++;
        echo "✓ Created warning notification for: {$doc['title']}\n";
    }
}

// Create notifications for expired documents
foreach($expired_docs as $doc) {
    $message = "Document '{$doc['title']}' has EXPIRED on " . date('M d, Y', strtotime($doc['expiry_date'])) . ". Please review.";
    
    // Check if notification already exists for this document
    $check_stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM notifications 
        WHERE document_id = ? AND type = 'expired'
    ");
    $check_stmt->execute([$doc['id']]);
    $exists = $check_stmt->fetch()['count'];
    
    if ($exists == 0) {
        $notif_stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, document_id, message, type) 
            VALUES (?, ?, ?, 'expired')
        ");
        $notif_stmt->execute([$doc['user_id'], $doc['id'], $message]);
        $notifications_created++;
        echo "⚠️ Created expired notification for: {$doc['title']}\n";
    }
    
    // Mark document as expired
    $update_stmt = $pdo->prepare("UPDATE documents SET is_expired = TRUE WHERE id = ?");
    $update_stmt->execute([$doc['id']]);
}

// Update last run time
$pdo->query("UPDATE expiry_settings SET last_run = NOW()");

echo "\n✅ Expiry check completed. Created {$notifications_created} notifications.\n";

// Show results
echo "\n📊 Summary:\n";
echo "   - Expiring documents: " . count($expiring_docs) . "\n";
echo "   - Expired documents: " . count($expired_docs) . "\n";
echo "   - New notifications: " . $notifications_created . "\n";
?>