<?php
// ajax/update_employee_policy.php
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $days = (int)($_POST['days'] ?? 180);

    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'Invalid employee ID']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE employees SET resignation_period_days = ? WHERE id = ?");
        $stmt->execute([$days, $id]);
        echo json_encode(['success' => true, 'message' => 'Policy updated successfully']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
