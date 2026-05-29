<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isEmployeeLoggedIn() || !isManager()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$manager_id = $_SESSION['emp_id'];
$assignment_id = intval($_POST['assignment_id'] ?? 0);

if (!$assignment_id) {
    echo json_encode(['success' => false, 'message' => 'Assignment ID required']);
    exit;
}

try {
    // Security check: Verify that the employee assigned to the task reports to this manager
    $check = $pdo->prepare("
        SELECT ta.id 
        FROM task_assignments ta
        JOIN employees e ON ta.employee_id = e.id
        WHERE ta.id = ? AND e.reporting_manager_id = ? AND e.status = 'Active'
    ");
    $check->execute([$assignment_id, $manager_id]);
    if (!$check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized assignment change.']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE task_assignments SET status = 'completed', updated_at = NOW() WHERE id = ?");
    $stmt->execute([$assignment_id]);

    echo json_encode(['success' => true, 'message' => 'Assignment marked as completed.']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
