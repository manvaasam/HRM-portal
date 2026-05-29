<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireEmployee();

header('Content-Type: application/json');

$employee_id = $_SESSION['emp_id'] ?? 0;

try {
    // Priority: Mandatory trainings first, then by status
    $sql = "SELECT tp.*, t.title, t.description, t.is_mandatory, t.content_type, t.is_modular,
            (SELECT COUNT(*) FROM training_modules tm WHERE tm.training_id = t.id) as module_count,
            (SELECT COUNT(*) FROM training_progress tp2 WHERE tp2.training_id = t.id AND tp2.employee_id = tp.employee_id AND tp2.module_id > 0 AND tp2.status = 'completed') as completed_module_count
            FROM training_progress tp
            JOIN trainings t ON tp.training_id = t.id
            WHERE tp.employee_id = ? AND (tp.module_id IS NULL OR tp.module_id = 0)
            ORDER BY t.is_mandatory DESC, tp.status ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$employee_id]);
    $trainings = $stmt->fetchAll();

    echo json_encode(['success' => true, 'data' => $trainings]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
