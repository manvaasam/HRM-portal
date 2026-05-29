<?php
// ajax/admin_offboard_handler.php
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emp_id = (int)($_POST['emp_id'] ?? 0);
    $reason = $_POST['reason'] ?? '';
    $last_working_day = $_POST['last_working_day'] ?? '';
    $feedback = trim($_POST['feedback'] ?? '');

    // Validation
    if (!$emp_id || empty($reason) || empty($last_working_day) || empty($feedback)) {
        echo json_encode(['success' => false, 'message' => 'All fields are mandatory.']);
        exit;
    }

    if (!in_array($reason, ['Termination', 'Abscond', 'Resignation'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid exit type.']);
        exit;
    }

    try {
        // --- Duplicate Guard: block if same employee was offboarded within last 10 seconds ---
        $dupCheck = $pdo->prepare("SELECT id FROM resignations WHERE emp_id_fk = ? AND logged_by = 'admin' AND created_at > NOW() - INTERVAL 10 SECOND");
        $dupCheck->execute([$emp_id]);
        if ($dupCheck->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Duplicate submission detected. Please wait a moment.']);
            exit;
        }

        // --- Check employee is still Active ---
        $empCheck = $pdo->prepare("SELECT status FROM employees WHERE id = ?");
        $empCheck->execute([$emp_id]);
        $empRow = $empCheck->fetch();
        if (!$empRow || $empRow['status'] !== 'Active') {
            echo json_encode(['success' => false, 'message' => 'This employee is already inactive or does not exist.']);
            exit;
        }

        $pdo->beginTransaction();

        // 1. Insert into resignations table
        $insert = $pdo->prepare("INSERT INTO resignations (emp_id_fk, reason, last_working_day, feedback, status, logged_by) VALUES (?, ?, ?, ?, 'Approved', 'admin')");
        $insert->execute([$emp_id, $reason, $last_working_day, $feedback]);

        // 2. Update employee status to Inactive
        $update = $pdo->prepare("UPDATE employees SET status = 'Inactive', current_status = 'Offline' WHERE id = ?");
        $update->execute([$emp_id]);

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Employee exit recorded successfully.']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
