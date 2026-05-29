<?php
// API: Shared — Get Key Results for an objective
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$objective_id = intval($_GET['objective_id'] ?? 0);
if ($objective_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid objective ID.']);
    exit;
}

try {
    // If employee, verify they own the objective OR are the reporting manager of the assignee
    if (isEmployeeLoggedIn() && !isAdminLoggedIn()) {
        $check = $pdo->prepare("
            SELECT 1 FROM objectives o
            WHERE o.id = ? AND o.assigned_to = ?
            UNION
            SELECT 1 FROM objectives o
            JOIN employees e ON o.assigned_to = e.id
            WHERE o.id = ? AND e.reporting_manager_id = ? AND e.status = 'Active'
        ");
        $check->execute([$objective_id, $_SESSION['emp_id'], $objective_id, $_SESSION['emp_id']]);
        if (!$check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Access denied.']);
            exit;
        }
    }

    $stmt = $pdo->prepare("SELECT id, title, description, status, deadline, work_summary, completed_at FROM key_results WHERE objective_id = ? ORDER BY id ASC");
    $stmt->execute([$objective_id]);
    $key_results = $stmt->fetchAll();

    // Also get objective info
    $obj_stmt = $pdo->prepare("
        SELECT o.title, o.description, o.deadline, CONCAT(e.first_name, ' ', e.last_name) AS employee_name
        FROM objectives o JOIN employees e ON o.assigned_to = e.id
        WHERE o.id = ?
    ");
    $obj_stmt->execute([$objective_id]);
    $objective = $obj_stmt->fetch();

    $total = count($key_results);
    $completed = count(array_filter($key_results, fn($kr) => $kr['status'] === 'completed'));
    $progress = $total > 0 ? round(($completed / $total) * 100) : 0;

    echo json_encode([
        'success' => true,
        'objective' => $objective,
        'key_results' => $key_results,
        'total' => $total,
        'completed' => $completed,
        'progress' => $progress
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed: ' . $e->getMessage()]);
}
?>
