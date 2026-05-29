<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$task_id = $_POST['task_id'] ?? 0;

if (!$task_id) {
    echo json_encode(['success' => false, 'message' => 'Task ID required']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Delete comments
    $stmt = $pdo->prepare("DELETE FROM task_comments WHERE task_id = ?");
    $stmt->execute([$task_id]);

    // Delete assignments
    $stmt = $pdo->prepare("DELETE FROM task_assignments WHERE task_id = ?");
    $stmt->execute([$task_id]);

    // Delete task
    $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
    $stmt->execute([$task_id]);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Task deleted successfully']);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
