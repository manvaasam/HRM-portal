<?php
// API: Delete a training and ALL related data (cascade)
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

$training_id = (int)($_POST['training_id'] ?? 0);

if (!$training_id) {
    echo json_encode(['success' => false, 'message' => 'Training ID is required.']);
    exit();
}

try {
    $pdo->beginTransaction();

    // 1. Delete assessment questions first (deepest dependency)
    $pdo->prepare("DELETE tq FROM training_questions tq 
                   JOIN training_modules tm ON tq.module_id = tm.id 
                   WHERE tm.training_id = ?")->execute([$training_id]);

    // 2. Delete progress records
    $pdo->prepare("DELETE FROM training_progress WHERE training_id = ?")->execute([$training_id]);

    // 3. Delete assignment records (if any)
    $pdo->prepare("DELETE FROM training_assignments WHERE training_id = ?")->execute([$training_id]);

    // 4. Finally delete modules
    $pdo->prepare("DELETE FROM training_modules WHERE training_id = ?")->execute([$training_id]);

    // 5. Delete the training itself
    $pdo->prepare("DELETE FROM trainings WHERE id = ?")->execute([$training_id]);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Training deleted successfully.']);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
