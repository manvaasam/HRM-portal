<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isEmployeeLoggedIn() || !isManager()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$manager_id = $_SESSION['emp_id'];
$id = intval($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid objective ID.']);
    exit;
}

try {
    // Security check: Verify assignee reports to this manager
    $check = $pdo->prepare("
        SELECT 1 FROM objectives o
        JOIN employees e ON o.assigned_to = e.id
        WHERE o.id = ? AND e.reporting_manager_id = ? AND e.status = 'Active'
    ");
    $check->execute([$id, $manager_id]);
    if (!$check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized. You can only delete OKRs for your direct reports.']);
        exit;
    }

    $pdo->beginTransaction();

    // Delete key results first to avoid foreign key issues
    $stmt1 = $pdo->prepare("DELETE FROM key_results WHERE objective_id = ?");
    $stmt1->execute([$id]);

    // Delete objective
    $stmt2 = $pdo->prepare("DELETE FROM objectives WHERE id = ?");
    $stmt2->execute([$id]);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Objective and key results deleted successfully.']);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Failed: ' . $e->getMessage()]);
}
?>
