<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-Session-ID');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$sessionId = $_SERVER['HTTP_X_SESSION_ID'] ?? '';
if ($sessionId !== '' && preg_match('/^[A-Za-z0-9,-]{16,128}$/', $sessionId)) {
    session_id($sessionId);
}
require_once __DIR__ . '/config/database.php';

function respond(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonInput(): array
{
    $input = json_decode(file_get_contents('php://input'), true);
    return is_array($input) ? $input : [];
}

function requireUser(): int
{
    if (!isset($_SESSION['user_id'])) {
        respond(['error' => 'Your session has expired. Please sign in again.'], 401);
    }
    return (int) $_SESSION['user_id'];
}

function requireAdmin(): int
{
    $userId = requireUser();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        respond(['error' => 'Administrator access is required.'], 403);
    }
    return $userId;
}

function userPayload(array $user): array
{
    $name = trim((string) $user['full_name']);
    $parts = preg_split('/\s+/', $name, 2) ?: [$name];
    return [
        'id' => (string) $user['id'],
        'username' => (string) $user['username'],
        'firstName' => $parts[0] ?? '',
        'lastName' => $parts[1] ?? '',
        'email' => (string) ($user['email'] ?? ''),
        'role' => (string) $user['role'],
        'department' => (string) ($user['department'] ?? ''),
        'status' => (string) $user['status'],
    ];
}

function documentPayload(array $document): array
{
    $expiryDate = $document['expiry_date'] ?? null;
    return [
        'id' => (string) $document['id'],
        'title' => (string) $document['title'],
        'description' => (string) ($document['description'] ?? ''),
        'type' => (string) ($document['document_type'] ?? ''),
        'categoryId' => $document['category_id'] === null ? null : (string) $document['category_id'],
        'category' => (string) ($document['category_name'] ?? ''),
        'expiryDate' => $expiryDate,
        'isExpired' => (bool) $document['is_expired'] || ($expiryDate !== null && $expiryDate < date('Y-m-d')),
        'fileName' => (string) $document['file_name'],
        'fileSize' => (int) ($document['file_size'] ?? 0),
        'uploadedBy' => (string) ($document['uploaded_by_name'] ?? ''),
        'createdAt' => (string) $document['created_at'],
    ];
}

function notificationPayload(array $notification): array
{
    return [
        'id' => (string) $notification['id'],
        'documentId' => $notification['document_id'] === null ? null : (string) $notification['document_id'],
        'message' => (string) $notification['message'],
        'type' => (string) $notification['type'],
        'isRead' => (bool) $notification['is_read'],
        'createdAt' => (string) $notification['created_at'],
    ];
}

function recordActivity(PDO $pdo, int $userId, string $username, string $action, ?int $documentId = null, ?string $title = null): void
{
    $statement = $pdo->prepare(
        'INSERT INTO activity_logs (user_id, username, action, document_id, document_title, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $statement->execute([
        $userId,
        $username,
        $action,
        $documentId,
        $title,
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null,
    ]);
}

$action = (string) ($_GET['action'] ?? '');
$method = $_SERVER['REQUEST_METHOD'];

if ($action === 'login' && $method === 'POST') {
    $input = jsonInput();
    $username = trim((string) ($input['username'] ?? $input['email'] ?? ''));
    $password = (string) ($input['password'] ?? '');
    if ($username === '' || $password === '') {
        respond(['error' => 'Username and password are required.'], 422);
    }

    $statement = $pdo->prepare("SELECT id, username, password, full_name, email, department, role, status FROM users WHERE (username = ? OR email = ?) AND status = 'active' LIMIT 1");
    $statement->execute([$username, $username]);
    $user = $statement->fetch();
    $storedPassword = (string) ($user['password'] ?? '');
    $passwordInfo = password_get_info($storedPassword);
    $isHashed = $passwordInfo['algo'] !== null;
    $passwordMatches = $user && ($isHashed
        ? password_verify($password, $storedPassword)
        : hash_equals($storedPassword, $password));
    if (!$passwordMatches) {
        respond(['error' => 'Invalid username or password.'], 401);
    }
    if (!$isHashed) {
        $upgrade = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        $upgrade->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = (string) $user['username'];
    $_SESSION['full_name'] = (string) $user['full_name'];
    $_SESSION['role'] = (string) $user['role'];
    $_SESSION['email'] = (string) ($user['email'] ?? '');
    $update = $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
    $update->execute([$user['id']]);
    respond(['user' => userPayload($user), 'sessionId' => session_id()]);
}

if ($action === 'logout' && $method === 'POST') {
    requireUser();
    $_SESSION = [];
    session_destroy();
    respond(['ok' => true]);
}

$userId = requireUser();

if ($action === 'run-expiry-check' && $method === 'POST') {
    requireAdmin();
    $settings = $pdo->query('SELECT notification_days FROM expiry_settings LIMIT 1')->fetch();
    $notificationDays = max(1, min(365, (int) ($settings['notification_days'] ?? 7)));
    $expiring = $pdo->prepare("SELECT id, title, uploaded_by, expiry_date FROM documents WHERE uploaded_by IS NOT NULL AND expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY) AND is_expired = 0");
    $expiring->execute([$notificationDays]);
    $expiringDocuments = $expiring->fetchAll();
    $expired = $pdo->query("SELECT id, title, uploaded_by, expiry_date FROM documents WHERE uploaded_by IS NOT NULL AND expiry_date < CURDATE() AND is_expired = 0")->fetchAll();
    $warningExists = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE document_id = ? AND type = 'expiry_warning' AND DATE(created_at) = CURDATE()");
    $expiredExists = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE document_id = ? AND type = 'expired'");
    $createNotification = $pdo->prepare('INSERT INTO notifications (user_id, document_id, message, type) VALUES (?, ?, ?, ?)');
    $markExpired = $pdo->prepare('UPDATE documents SET is_expired = 1 WHERE id = ?');
    $createdCount = 0;
    $pdo->beginTransaction();
    foreach ($expiringDocuments as $document) {
        $warningExists->execute([$document['id']]);
        if ((int) $warningExists->fetchColumn() === 0) {
            $date = new DateTime((string) $document['expiry_date']);
            $daysLeft = (int) (new DateTime('today'))->diff($date)->format('%r%a');
            $message = "Document '{$document['title']}' will expire in {$daysLeft} days (on " . $date->format('M d, Y') . ')';
            $createNotification->execute([$document['uploaded_by'], $document['id'], $message, 'expiry_warning']);
            $createdCount++;
        }
    }
    foreach ($expired as $document) {
        $expiredExists->execute([$document['id']]);
        if ((int) $expiredExists->fetchColumn() === 0) {
            $date = new DateTime((string) $document['expiry_date']);
            $message = "Document '{$document['title']}' has EXPIRED on " . $date->format('M d, Y') . '. Please review.';
            $createNotification->execute([$document['uploaded_by'], $document['id'], $message, 'expired']);
            $createdCount++;
        }
        $markExpired->execute([$document['id']]);
    }
    $pdo->exec('UPDATE expiry_settings SET last_run = NOW()');
    $pdo->commit();
    respond([
        'ok' => true,
        'expiringCount' => count($expiringDocuments),
        'expiredCount' => count($expired),
        'notificationsCreated' => $createdCount,
    ]);
}

if ($action === 'view-document' && $method === 'GET') {
    $documentId = (int) ($_GET['id'] ?? 0);
    $statement = $pdo->prepare('SELECT d.*, c.category_name, u.full_name AS uploaded_by_name FROM documents d LEFT JOIN categories c ON c.id = d.category_id LEFT JOIN users u ON u.id = d.uploaded_by WHERE d.id = ? LIMIT 1');
    $statement->execute([$documentId]);
    $document = $statement->fetch();
    if (!$document) {
        respond(['error' => 'Document not found.'], 404);
    }
    recordActivity($pdo, $userId, (string) $_SESSION['username'], 'viewed', $documentId, (string) $document['title']);
    respond(['document' => documentPayload($document)]);
}

if ($action === 'download' && $method === 'GET') {
    $documentId = (int) ($_GET['id'] ?? 0);
    $statement = $pdo->prepare('SELECT id, title, file_name, file_path FROM documents WHERE id = ? LIMIT 1');
    $statement->execute([$documentId]);
    $document = $statement->fetch();
    $uploadRoot = realpath(__DIR__ . '/uploads');
    $filePath = $document ? realpath(__DIR__ . '/' . $document['file_path']) : false;
    if (!$document || !$uploadRoot || !$filePath || strpos($filePath, $uploadRoot . DIRECTORY_SEPARATOR) !== 0 || !is_file($filePath)) {
        respond(['error' => 'The document file is unavailable.'], 404);
    }
    recordActivity($pdo, $userId, (string) $_SESSION['username'], 'downloaded', $documentId, (string) $document['title']);
    $downloadName = basename((string) $document['file_name']);
    $mimeType = function_exists('mime_content_type') ? mime_content_type($filePath) : false;
    header('Content-Type: ' . ($mimeType ?: 'application/octet-stream'), true);
    header('Content-Length: ' . filesize($filePath));
    header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($downloadName));
    header('X-Content-Type-Options: nosniff');
    readfile($filePath);
    exit;
}

if ($action === 'dashboard' && $method === 'GET') {
    $counts = $pdo->query(
        'SELECT (SELECT COUNT(*) FROM users) AS total_users,
                (SELECT COUNT(*) FROM documents) AS total_documents,
                (SELECT COUNT(*) FROM documents WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)) AS expiring_soon,
                (SELECT COUNT(*) FROM documents WHERE expiry_date < CURDATE()) AS expired_documents'
    )->fetch();
    $unread = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $unread->execute([$userId]);
    $documents = $pdo->query(
        'SELECT d.*, c.category_name, u.full_name AS uploaded_by_name FROM documents d LEFT JOIN categories c ON c.id = d.category_id LEFT JOIN users u ON u.id = d.uploaded_by ORDER BY d.created_at DESC LIMIT 5'
    )->fetchAll();
    $notifications = $pdo->prepare('SELECT id, document_id, message, type, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
    $notifications->execute([$userId]);
    respond([
        'stats' => [
            'totalUsers' => (int) $counts['total_users'],
            'totalDocuments' => (int) $counts['total_documents'],
            'expiringSoon' => (int) $counts['expiring_soon'],
            'expiredDocuments' => (int) $counts['expired_documents'],
            'unreadNotifications' => (int) $unread->fetchColumn(),
        ],
        'recentDocuments' => array_map('documentPayload', $documents),
        'recentNotifications' => array_map('notificationPayload', $notifications->fetchAll()),
    ]);
}

if ($action === 'documents' && $method === 'GET') {
    $search = trim((string) ($_GET['search'] ?? ''));
    $scope = (string) ($_GET['scope'] ?? 'all');
    $sql = 'SELECT d.*, c.category_name, u.full_name AS uploaded_by_name FROM documents d LEFT JOIN categories c ON c.id = d.category_id LEFT JOIN users u ON u.id = d.uploaded_by WHERE 1 = 1';
    $parameters = [];
    if ($scope === 'mine') {
        $sql .= ' AND d.uploaded_by = ?';
        $parameters[] = $userId;
    }
    if ($search !== '') {
        $sql .= ' AND (d.title LIKE ? OR d.description LIKE ? OR d.document_type LIKE ? OR d.file_name LIKE ?)';
        $term = '%' . $search . '%';
        array_push($parameters, $term, $term, $term, $term);
    }
    $sql .= ' ORDER BY d.created_at DESC LIMIT 200';
    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);
    respond(['documents' => array_map('documentPayload', $statement->fetchAll())]);
}

if ($action === 'categories' && $method === 'GET') {
    $categories = $pdo->query('SELECT id, category_name, description, color FROM categories ORDER BY category_name')->fetchAll();
    respond(['categories' => array_map(static fn(array $category): array => [
        'id' => (string) $category['id'],
        'name' => (string) $category['category_name'],
        'description' => (string) ($category['description'] ?? ''),
        'color' => (string) ($category['color'] ?? '#1e3c72'),
    ], $categories)]);
}

if ($action === 'categories' && $method === 'POST') {
    requireAdmin();
    $input = jsonInput();
    $operation = (string) ($input['operation'] ?? 'create');
    $categoryId = (int) ($input['id'] ?? 0);
    if ($operation === 'delete') {
        $pdo->beginTransaction();
        $unlink = $pdo->prepare('UPDATE documents SET category_id = NULL WHERE category_id = ?');
        $unlink->execute([$categoryId]);
        $delete = $pdo->prepare('DELETE FROM categories WHERE id = ?');
        $delete->execute([$categoryId]);
        $pdo->commit();
        respond(['ok' => true]);
    }
    $name = trim((string) ($input['name'] ?? ''));
    $description = trim((string) ($input['description'] ?? ''));
    $color = (string) ($input['color'] ?? '#1e3c72');
    if ($name === '' || !preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
        respond(['error' => 'Provide a category name and valid color.'], 422);
    }
    if ($operation === 'update') {
        $statement = $pdo->prepare('UPDATE categories SET category_name = ?, description = ?, color = ? WHERE id = ?');
        $statement->execute([$name, $description, $color, $categoryId]);
        respond(['ok' => true]);
    }
    $statement = $pdo->prepare('INSERT INTO categories (category_name, description, color) VALUES (?, ?, ?)');
    $statement->execute([$name, $description, $color]);
    respond(['ok' => true, 'id' => (string) $pdo->lastInsertId()], 201);
}

if ($action === 'notifications' && $method === 'GET') {
    $statement = $pdo->prepare('SELECT id, document_id, message, type, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 200');
    $statement->execute([$userId]);
    respond(['notifications' => array_map('notificationPayload', $statement->fetchAll())]);
}

if ($action === 'mark-notification-read' && $method === 'POST') {
    $input = jsonInput();
    $statement = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
    $statement->execute([(int) ($input['id'] ?? 0), $userId]);
    respond(['ok' => true]);
}

if ($action === 'mark-all-notifications-read' && $method === 'POST') {
    $statement = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
    $statement->execute([$userId]);
    respond(['ok' => true]);
}

if ($action === 'upload' && $method === 'POST') {
    if (!isset($_FILES['document_file'])) {
        if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 22 * 1024 * 1024 || ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0 && empty($_POST))) {
            respond(['error' => 'The server rejected the upload size. Set PHP upload_max_filesize to 20M and post_max_size to at least 22M in php.ini, then restart Apache.'], 413);
        }
        respond(['error' => 'Choose a document file to upload.'], 422);
    }
    $file = $_FILES['document_file'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE => 'The file exceeds PHP upload_max_filesize. Set it to 20M in php.ini and restart Apache.',
            UPLOAD_ERR_FORM_SIZE => 'The file exceeds the upload form limit.',
            UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded. Please try again.',
            UPLOAD_ERR_NO_FILE => 'Choose a document file to upload.',
            UPLOAD_ERR_NO_TMP_DIR => 'PHP temporary upload folder is not configured.',
            UPLOAD_ERR_CANT_WRITE => 'The server could not write the uploaded file.',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the upload.',
        ];
        $message = $uploadErrors[$file['error']] ?? 'The upload failed. Please try again.';
        $status = in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 413 : 422;
        respond(['error' => $message], $status);
    }
    if ((int) $file['size'] > 20 * 1024 * 1024) {
        respond(['error' => 'The file must be 20 MB or smaller.'], 413);
    }

    $inputTitle = trim((string) ($_POST['title'] ?? ''));
    if ($inputTitle === '') {
        respond(['error' => 'A document title is required.'], 422);
    }
    if (strlen($inputTitle) > 200) {
        respond(['error' => 'The document title must be 200 characters or fewer.'], 422);
    }
    $categoryId = (int) ($_POST['category_id'] ?? 0) ?: null;
    if ($categoryId !== null) {
        $categoryExists = $pdo->prepare('SELECT 1 FROM categories WHERE id = ? LIMIT 1');
        $categoryExists->execute([$categoryId]);
        if (!$categoryExists->fetchColumn()) {
            respond(['error' => 'Choose a valid document category.'], 422);
        }
    }
    $expiryDate = trim((string) ($_POST['expiry_date'] ?? '')) ?: null;
    if ($expiryDate !== null) {
        $parsedDate = DateTime::createFromFormat('!Y-m-d', $expiryDate);
        $dateErrors = DateTime::getLastErrors();
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $expiryDate || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
            respond(['error' => 'Use a valid expiry date.'], 422);
        }
    }
    $categoryType = trim((string) ($_POST['document_type'] ?? ''));
    if (strlen($categoryType) > 50) {
        respond(['error' => 'The document type must be 50 characters or fewer.'], 422);
    }
    $directory = __DIR__ . '/uploads';
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        respond(['error' => 'The upload folder could not be created.'], 500);
    }
    $originalName = basename((string) $file['name']);
    $extension = pathinfo($originalName, PATHINFO_EXTENSION);
    $extension = preg_replace('/[^a-zA-Z0-9]/', '', substr((string) $extension, 0, 16));
    $storedName = bin2hex(random_bytes(16)) . ($extension !== '' ? '.' . $extension : '');
    $relativePath = 'uploads/' . $storedName;
    if (!move_uploaded_file((string) $file['tmp_name'], $directory . '/' . $storedName)) {
        respond(['error' => 'The file could not be saved.'], 500);
    }

    try {
        $pdo->beginTransaction();
        $statement = $pdo->prepare('INSERT INTO documents (title, description, document_type, category_id, expiry_date, file_name, file_path, file_size, uploaded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $statement->execute([
            $inputTitle,
            trim((string) ($_POST['description'] ?? '')),
            $categoryType,
            $categoryId,
            $expiryDate,
            $originalName,
            $relativePath,
            (int) $file['size'],
            $userId,
        ]);
        $documentId = (int) $pdo->lastInsertId();
        recordActivity($pdo, $userId, (string) $_SESSION['username'], 'uploaded', $documentId, $inputTitle);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Document upload failed: ' . $error->getMessage());
        unlink($directory . '/' . $storedName);
        respond(['error' => 'The document could not be saved to the archive.'], 500);
    }
    respond(['ok' => true, 'id' => (string) $documentId], 201);
}

if ($action === 'users' && $method === 'GET') {
    requireAdmin();
    $users = $pdo->query('SELECT id, username, full_name, email, department, role, status FROM users ORDER BY full_name')->fetchAll();
    respond(['users' => array_map('userPayload', $users)]);
}

if ($action === 'users' && $method === 'POST') {
    $currentUserId = requireAdmin();
    $input = jsonInput();
    $operation = (string) ($input['operation'] ?? 'create');
    if ($operation === 'delete') {
        $targetId = (int) ($input['id'] ?? 0);
        if ($targetId === $currentUserId) {
            respond(['error' => 'You cannot remove your own account.'], 422);
        }
        $statement = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $statement->execute([$targetId]);
        respond(['ok' => true]);
    }
    if ($operation === 'status') {
        $status = (string) ($input['status'] ?? '');
        $targetId = (int) ($input['id'] ?? 0);
        if (!in_array($status, ['active', 'inactive'], true) || $targetId === $currentUserId) {
            respond(['error' => 'This status change is not allowed.'], 422);
        }
        $statement = $pdo->prepare('UPDATE users SET status = ? WHERE id = ?');
        $statement->execute([$status, $targetId]);
        respond(['ok' => true]);
    }

    $username = trim((string) ($input['username'] ?? ''));
    $fullName = trim((string) ($input['fullName'] ?? ''));
    $password = (string) ($input['password'] ?? '');
    $role = (string) ($input['role'] ?? 'viewer');
    if ($username === '' || $fullName === '' || strlen($password) < 8 || !in_array($role, ['admin', 'head', 'clerk', 'viewer'], true)) {
        respond(['error' => 'Enter a name, username, valid role, and password of at least 8 characters.'], 422);
    }
    $statement = $pdo->prepare('INSERT INTO users (username, password, full_name, email, department, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $statement->execute([
        $username,
        password_hash($password, PASSWORD_DEFAULT),
        $fullName,
        trim((string) ($input['email'] ?? '')),
        trim((string) ($input['department'] ?? '')),
        $role,
        'active',
    ]);
    respond(['ok' => true, 'id' => (string) $pdo->lastInsertId()], 201);
}

if ($action === 'activity-logs' && $method === 'GET') {
    requireAdmin();
    $logs = $pdo->query('SELECT al.id, al.username, al.action, al.document_title, al.created_at, u.full_name FROM activity_logs al LEFT JOIN users u ON u.id = al.user_id ORDER BY al.created_at DESC LIMIT 100')->fetchAll();
    respond(['logs' => array_map(static fn(array $log): array => [
        'id' => (string) $log['id'],
        'username' => (string) ($log['username'] ?? ''),
        'action' => (string) $log['action'],
        'documentTitle' => $log['document_title'],
        'createdAt' => (string) $log['created_at'],
        'fullName' => (string) ($log['full_name'] ?? ''),
    ], $logs)]);
}

respond(['error' => 'Unknown API action.'], 404);
