<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$assignment_id = $_POST['assignment_id'] ?? 0;

if (!$assignment_id) {
    echo json_encode(['success' => false, 'message' => 'Assignment ID required']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE task_assignments SET status = 'completed', updated_at = NOW() WHERE id = ?");
    $stmt->execute([$assignment_id]);

    echo json_encode(['success' => true, 'message' => 'Assignment marked as completed']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
