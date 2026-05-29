<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireAdmin();

header('Content-Type: application/json');

try {
    $sql = "SELECT t.*, 
            (SELECT COUNT(*) FROM training_progress tp WHERE tp.training_id = t.id AND (tp.module_id IS NULL OR tp.module_id = 0)) as assigned_count,
            (SELECT COUNT(*) FROM training_progress tp WHERE tp.training_id = t.id AND tp.status = 'completed' AND (tp.module_id IS NULL OR tp.module_id = 0)) as completed_count,
            (SELECT COUNT(*) FROM training_modules tm WHERE tm.training_id = t.id) as module_count
            FROM trainings t
            ORDER BY t.created_at DESC";
    
    $stmt = $pdo->query($sql);
    $trainings = $stmt->fetchAll();

    echo json_encode(['success' => true, 'data' => $trainings]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
