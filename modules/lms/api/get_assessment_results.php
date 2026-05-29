<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireAdmin();

header('Content-Type: application/json');

$training_id = isset($_GET['training_id']) ? (int)$_GET['training_id'] : null;
$employee_id = isset($_GET['employee_id']) ? (int)$_GET['employee_id'] : null;
$dept_id = isset($_GET['dept_id']) ? (int)$_GET['dept_id'] : null;

try {
    $where = " WHERE tm.module_type = 'assessment' ";
    $params = [];
    if ($training_id) {
        $where .= " AND tm.training_id = ? ";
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
                tp.id,
                t.title as training_title,
                tm.title as module_title,
                e.first_name, e.last_name,
                tp.score,
                tp.completed_at
            FROM training_progress tp
            JOIN training_modules tm ON tp.module_id = tm.id
            JOIN trainings t ON tm.training_id = t.id
            JOIN employees e ON tp.employee_id = e.id
            LEFT JOIN departments d ON e.dept_id = d.id
            $where
            ORDER BY tp.completed_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'data' => $results]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
