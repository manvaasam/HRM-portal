<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireAdmin();

header('Content-Type: application/json');

$training_id = isset($_GET['training_id']) ? (int)$_GET['training_id'] : 0;

if (!$training_id) {
    echo json_encode(['success' => false, 'message' => 'Missing training ID.']);
    exit();
}

try {
    // 1. Get total module count for this training
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM training_modules WHERE training_id = ?");
    $stmt->execute([$training_id]);
    $total_modules = (int)$stmt->fetchColumn();

    // 2. Fetch progress details for all assigned employees
    // We get the overall progress row (module_id IS NULL OR module_id = 0)
    $sql = "SELECT 
                tp.employee_id,
                tp.status,
                tp.completed_at,
                e.first_name, e.last_name, e.emp_id,
                d.name as department_name,
                (SELECT COUNT(*) FROM training_progress tp2 
                 WHERE tp2.training_id = tp.training_id 
                   AND tp2.employee_id = tp.employee_id 
                   AND tp2.module_id > 0 
                   AND tp2.status = 'completed') as completed_modules
            FROM training_progress tp
            JOIN employees e ON tp.employee_id = e.id
            LEFT JOIN departments d ON e.dept_id = d.id
            WHERE tp.training_id = ? AND (tp.module_id IS NULL OR tp.module_id = 0)
            ORDER BY tp.status ASC, e.first_name ASC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$training_id]);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'total_modules' => $total_modules,
        'data' => $records
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
