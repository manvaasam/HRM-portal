<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$notification_id = $_POST['id'] ?? 0;
$user_id = isAdminLoggedIn() ? $_SESSION['admin_id'] : $_SESSION['emp_id'];
$user_type = isAdminLoggedIn() ? 'Admin' : 'Employee';

try {
    if ($notification_id === 'all') {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND user_type = ?");
        $stmt->execute([$user_id, $user_type]);
    } else {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ? AND user_type = ?");
        $stmt->execute([(int)$notification_id, $user_id, $user_type]);
    }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
