<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');
ob_start();

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = isAdminLoggedIn() ? $_SESSION['admin_id'] : $_SESSION['emp_id'];
$user_type = isAdminLoggedIn() ? 'Admin' : 'Employee';

try {
    // Fetch latest 10 notifications
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND user_type = ? ORDER BY created_at DESC LIMIT 10");
    $stmt->execute([$user_id, $user_type]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get unread count
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = ? AND is_read = 0");
    $stmtCount->execute([$user_id, $user_type]);
    $unread_count = $stmtCount->fetchColumn();

    $resp = [
        'success' => true,
        'notifications' => $notifications,
        'unread_count' => (int)$unread_count
    ];
    ob_clean();
    echo json_encode($resp);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
