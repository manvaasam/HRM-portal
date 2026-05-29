<?php
// ajax/update_resignation_status.php
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if (!$id || !in_array($status, ['Approved', 'Rejected'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid data']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        // 1. Update resignation status
        $stmt = $pdo->prepare("UPDATE resignations SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);

        // 2. If approved, we could also mark the employee as 'Resigned' or set an exit date
        // 2. If approved, we could also mark the employee as 'Inactive' or set an exit date
        // But for now, let's just update the request status.
        // We'll fetch the emp_id first in case we want to do more.
        $stmt = $pdo->prepare("SELECT emp_id_fk FROM resignations WHERE id = ?");
        $stmt->execute([$id]);
        $emp_id_fk = $stmt->fetchColumn();

        if ($status === 'Approved' && $emp_id_fk) {
             // Deactivate employee account and mark as inactive
             $stmt = $pdo->prepare("UPDATE employees SET status = 'Inactive' WHERE id = ?");
             $stmt->execute([$emp_id_fk]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
