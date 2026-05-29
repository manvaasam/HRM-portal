<?php
// API: Admin — Get All Objectives with dynamic progress
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $employee_id = isset($_GET['employee_id']) ? intval($_GET['employee_id']) : 0;

    $where_clauses = [];
    $params = [];

    // Note: We'll return all for the stat cards to work correctly, 
    // or we can still filter by employee if it's a hard filter.
    // For now, let's return all and let the frontend handle everything for better UX.

    $query = "
        SELECT 
            o.*,
            e.first_name, e.last_name,
            CONCAT(e.first_name, ' ', e.last_name) as employee_name,
            (SELECT COUNT(*) FROM key_results kr WHERE kr.objective_id = o.id) as total_kr,
            (SELECT COUNT(*) FROM key_results kr WHERE kr.objective_id = o.id AND kr.status = 'completed') as completed_kr
        FROM objectives o
        JOIN employees e ON o.assigned_to = e.id
        ORDER BY o.created_at DESC
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute();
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
