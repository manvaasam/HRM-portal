<?php
// API: Get full training details including modules and questions for the Edit modal
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireAdmin();

header('Content-Type: application/json');

$training_id = (int)($_GET['id'] ?? 0);

if (!$training_id) {
    echo json_encode(['success' => false, 'message' => 'Training ID is required.']);
    exit();
}

try {
    // Fetch training
    $stmt = $pdo->prepare("SELECT * FROM trainings WHERE id = ?");
    $stmt->execute([$training_id]);
    $training = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$training) {
        echo json_encode(['success' => false, 'message' => 'Training not found.']);
        exit();
    }

    // Fetch modules
    $stmt = $pdo->prepare("SELECT * FROM training_modules WHERE training_id = ? ORDER BY order_no ASC");
    $stmt->execute([$training_id]);
    $modules = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch questions for each assessment module
    foreach ($modules as &$mod) {
        if ($mod['module_type'] === 'assessment') {
            $qStmt = $pdo->prepare("SELECT * FROM training_questions WHERE module_id = ?");
            $qStmt->execute([$mod['id']]);
            $mod['questions'] = $qStmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $mod['questions'] = [];
        }
    }

    echo json_encode([
        'success'  => true,
        'training' => $training,
        'modules'  => $modules
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
