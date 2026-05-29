<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $training_id = (int)$_POST['training_id'];
    $assigned_type = $_POST['assigned_type']; // 'all', 'department', 'employee'
    $assigned_id = isset($_POST['assigned_id']) ? (int)$_POST['assigned_id'] : null;

    if (!$training_id || !$assigned_type) {
        echo json_encode(['success' => false, 'message' => 'Training ID and assignment type are required.']);
        exit();
    }

    try {
        $pdo->beginTransaction();

        // 1. Insert into training_assignments
        $stmt = $pdo->prepare("INSERT INTO training_assignments (training_id, assigned_type, assigned_id) VALUES (?, ?, ?)");
        $stmt->execute([$training_id, $assigned_type, $assigned_id]);

        // 2. Identify employees to assign to
        $employee_ids = [];
        if ($assigned_type === 'all') {
            $stmt = $pdo->query("SELECT id FROM employees WHERE status = 'Active'");
            $employee_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } elseif ($assigned_type === 'department') {
            $stmt = $pdo->prepare("SELECT id FROM employees WHERE dept_id = ? AND status = 'Active'");
            $stmt->execute([$assigned_id]);
            $employee_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } elseif ($assigned_type === 'employee') {
            $employee_ids = [$assigned_id];
        }

        // 3. Insert into training_progress (Prevent duplicates using INSERT IGNORE)
        $progressStmt = $pdo->prepare("INSERT IGNORE INTO training_progress (training_id, employee_id, status) VALUES (?, ?, 'not_started')");
        foreach ($employee_ids as $emp_id) {
            $progressStmt->execute([$training_id, $emp_id]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Training assigned successfully to ' . count($employee_ids) . ' employees!']);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>
