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
    $query = "
        SELECT 
            o.*,
            e.first_name, e.last_name,
            CONCAT(e.first_name, ' ', e.last_name) as employee_name,
            (SELECT COUNT(*) FROM key_results kr WHERE kr.objective_id = o.id) as total_kr,
            (SELECT COUNT(*) FROM key_results kr WHERE kr.objective_id = o.id AND kr.status = 'completed') as completed_kr
        FROM objectives o
        JOIN employees e ON o.assigned_to = e.id
        WHERE e.reporting_manager_id = ? AND e.status = 'Active'
        ORDER BY o.created_at DESC
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute([$manager_id]);
    $objectives = $stmt->fetchAll();

    foreach ($objectives as &$obj) {
        $total = intval($obj['total_kr']);
        $done = intval($obj['completed_kr']);
        $obj['progress'] = $total > 0 ? round(($done / $total) * 100) : 0;
    }

    echo json_encode(['success' => true, 'objectives' => $objectives]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed: ' . $e->getMessage()]);
}
?>
