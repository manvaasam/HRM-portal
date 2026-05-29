<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $where = [];
    $params = [];

    if (!empty($_GET['from_date'])) {
        $where[] = "t.due_date >= ?";
        $params[] = $_GET['from_date'];
    }
    if (!empty($_GET['to_date'])) {
        $where[] = "t.due_date <= ?";
        $params[] = $_GET['to_date'];
    }

    $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

    // Get all tasks with their assignments aggregated
    $stmt = $pdo->prepare("
        SELECT 
            t.id, t.title, t.description, t.priority, t.due_date, t.created_at,
            (SELECT COUNT(*) FROM task_assignments ta WHERE ta.task_id = t.id) as total_assigned,
            (SELECT COUNT(*) FROM task_assignments ta WHERE ta.task_id = t.id AND ta.status = 'completed') as total_completed,
            (SELECT COUNT(*) FROM task_assignments ta WHERE ta.task_id = t.id AND ta.status = 'in_progress') as total_in_progress,
            (SELECT COUNT(*) FROM task_assignments ta WHERE ta.task_id = t.id AND ta.status = 'pending') as total_pending
        FROM tasks t
        $whereClause
        ORDER BY t.created_at DESC
    ");
    $stmt->execute($params);
    $tasks = $stmt->fetchAll();

    echo json_encode(['success' => true, 'tasks' => $tasks]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to fetch tasks: ' . $e->getMessage()]);
}
?>
