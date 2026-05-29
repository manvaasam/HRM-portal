<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireAdmin();

header('Content-Type: application/json');

$training_id = (int)($_GET['training_id'] ?? 0);

if (!$training_id) {
    echo json_encode(['success' => false, 'message' => 'Training ID is required.']);
    exit();
}

try {
    // Fetch employees who do NOT have an 'overall' progress record for this training
    // (Overall record is where module_id is NULL or 0)
    $sql = "SELECT e.id, e.first_name, e.last_name, e.emp_id 
            FROM employees e 
            WHERE e.status = 'Active' 
            AND e.id NOT IN (
                SELECT tp.employee_id 
                FROM training_progress tp 
                WHERE tp.training_id = ? AND (tp.module_id IS NULL OR tp.module_id = 0)
            )
            ORDER BY e.first_name ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$training_id]);
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'data' => $employees]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
