<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$employee_id = (int)($_POST['employee_id'] ?? 0);
$status = (int)($_POST['status'] ?? 0); // 1 for enabled, 0 for disabled

if (!$employee_id) {
    echo json_encode(['success' => false, 'message' => 'Employee ID missing']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE employees SET is_chat_enabled = ? WHERE id = ?");
    $stmt->execute([$status, $employee_id]);

    echo json_encode(['success' => true, 'message' => 'Chat access updated']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
