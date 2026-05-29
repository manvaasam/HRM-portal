<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isEmployeeLoggedIn() || !isManager()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$manager_id = $_SESSION['emp_id'];

try {
    $where = ["((t.created_by = ? AND t.created_by_type = 'employee') OR (e.reporting_manager_id = ? AND e.status = 'Active'))"];
    $params = [$manager_id, $manager_id];

    if (!empty($_GET['from_date'])) {
        $where[] = "t.due_date >= ?";
        $params[] = $_GET['from_date'];
    }
    if (!empty($_GET['to_date'])) {
        $where[] = "t.due_date <= ?";
        $params[] = $_GET['to_date'];
    }

    $whereClause = "WHERE " . implode(" AND ", $where);

    $stmt = $pdo->prepare("
        SELECT DISTINCT
            t.id, t.title, t.description, t.priority, t.due_date, t.created_at,
            (SELECT COUNT(*) FROM task_assignments ta2 WHERE ta2.task_id = t.id) as total_assigned,
            (SELECT COUNT(*) FROM task_assignments ta2 WHERE ta2.task_id = t.id AND ta2.status = 'completed') as total_completed,
            (SELECT COUNT(*) FROM task_assignments ta2 WHERE ta2.task_id = t.id AND ta2.status = 'in_progress') as total_in_progress,
            (SELECT COUNT(*) FROM task_assignments ta2 WHERE ta2.task_id = t.id AND ta2.status = 'pending') as total_pending
        FROM tasks t
        LEFT JOIN task_assignments ta ON t.id = ta.task_id
        LEFT JOIN employees e ON ta.employee_id = e.id
        $whereClause
        ORDER BY t.created_at DESC
    ");
    $stmt->execute($params);
    $tasks = $stmt->fetchAll();

    echo json_encode(['success' => true, 'tasks' => $tasks]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to fetch team tasks: ' . $e->getMessage()]);
}
?>
