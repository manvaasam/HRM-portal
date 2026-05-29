<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = isAdminLoggedIn() ? $_SESSION['admin_id'] : $_SESSION['emp_id'];
$user_type = isAdminLoggedIn() ? 'Admin' : 'Employee';

try {
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = ? AND user_type = ?");
    $stmt->execute([$user_id, $user_type]);

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
