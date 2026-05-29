<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireAdmin();

header('Content-Type: application/json');

$training_id = isset($_GET['training_id']) ? (int)$_GET['training_id'] : null;
$employee_id = isset($_GET['employee_id']) ? (int)$_GET['employee_id'] : null;
$dept_id = isset($_GET['dept_id']) ? (int)$_GET['dept_id'] : null;

try {
    // Only count overall progress rows (not per-module rows)
    $where = " WHERE (tp.module_id IS NULL OR tp.module_id = 0) ";
    $params = [];

    if ($training_id) {
        $where .= " AND tp.training_id = ? ";
        $params[] = $training_id;
    }
    if ($employee_id) {
        $where .= " AND tp.employee_id = ? ";
        $params[] = $employee_id;
    }
    if ($dept_id) {
        $where .= " AND e.dept_id = ? ";
        $params[] = $dept_id;
    }

    $sql = "SELECT 
                COUNT(*) as total_assigned,
                COALESCE(SUM(CASE WHEN tp.status = 'completed' THEN 1 ELSE 0 END), 0) as completed,
                COALESCE(SUM(CASE WHEN tp.status != 'completed' THEN 1 ELSE 0 END), 0) as pending
            FROM training_progress tp
            JOIN employees e ON tp.employee_id = e.id
            $where";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $stats = $stmt->fetch();

    // Also get detailed records for the report table (only overall rows, not per-module)
    $detailSql = "SELECT 
                    tp.*, 
                    t.title as training_title,
                    t.is_mandatory,
                    e.first_name, e.last_name, 
                    d.name as department_name
                  FROM training_progress tp
                  JOIN trainings t ON tp.training_id = t.id
                  JOIN employees e ON tp.employee_id = e.id
                  LEFT JOIN departments d ON e.dept_id = d.id
                  $where
                  ORDER BY tp.status ASC, tp.completed_at DESC";
    
    $detailStmt = $pdo->prepare($detailSql);
    $detailStmt->execute($params);
    $records = $detailStmt->fetchAll();

    echo json_encode([
        'success' => true, 
        'stats' => $stats,
        'records' => $records
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
