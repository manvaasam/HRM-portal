<?php
// API: Employee — Get My Objectives with dynamic progress
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isEmployeeLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$emp_id = $_SESSION['emp_id'];

try {
    $stmt = $pdo->prepare("
        SELECT 
            o.id, o.title, o.description, o.created_at,
            (SELECT COUNT(*) FROM key_results kr WHERE kr.objective_id = o.id) AS total_kr,
            (SELECT COUNT(*) FROM key_results kr WHERE kr.objective_id = o.id AND kr.status = 'completed') AS completed_kr
        FROM objectives o
        WHERE o.assigned_to = ?
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$emp_id]);
    $objectives = $stmt->fetchAll();

    foreach ($objectives as &$obj) {
        $total = intval($obj['total_kr']);
        $completed = intval($obj['completed_kr']);
        $obj['progress'] = $total > 0 ? round(($completed / $total) * 100) : 0;
    }

    echo json_encode(['success' => true, 'objectives' => $objectives]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed: ' . $e->getMessage()]);
}
?>
