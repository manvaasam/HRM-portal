<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireEmployee();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $training_id = (int)$_POST['training_id'];
    $module_id = isset($_POST['module_id']) ? (int)$_POST['module_id'] : 0;
    $employee_id = $_SESSION['emp_id'] ?? 0;
    $action = $_POST['action'] ?? ''; // 'start' or 'complete'

    if (!$training_id || !$action) {
        echo json_encode(['success' => false, 'message' => 'Training ID and action are required.']);
        exit();
    }

    try {
        if ($module_id > 0) {
            // Handle Module Progress
            if ($action === 'complete') {
                // Check if progress record exists for this module
                $stmt = $pdo->prepare("SELECT id FROM training_progress WHERE training_id = ? AND employee_id = ? AND module_id = ?");
                $stmt->execute([$training_id, $employee_id, $module_id]);
                $exists = $stmt->fetch();

                if ($exists) {
                    $stmt = $pdo->prepare("UPDATE training_progress SET status = 'completed', completed_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $stmt->execute([$exists['id']]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO training_progress (training_id, employee_id, module_id, status, completed_at) VALUES (?, ?, ?, 'completed', CURRENT_TIMESTAMP)");
                    $stmt->execute([$training_id, $employee_id, $module_id]);
                }

                // Check if all modules are now completed
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM training_modules WHERE training_id = ?");
                $stmt->execute([$training_id]);
                $total_modules = $stmt->fetchColumn();

                $stmt = $pdo->prepare("SELECT COUNT(*) FROM training_progress WHERE training_id = ? AND employee_id = ? AND module_id > 0 AND status = 'completed'");
                $stmt->execute([$training_id, $employee_id]);
                $completed_modules = $stmt->fetchColumn();

                if ($total_modules > 0 && $total_modules == $completed_modules) {
                    // Mark overall training as completed
                    $stmt = $pdo->prepare("UPDATE training_progress SET status = 'completed', completed_at = CURRENT_TIMESTAMP WHERE training_id = ? AND employee_id = ? AND (module_id IS NULL OR module_id = 0)");
                    $stmt->execute([$training_id, $employee_id]);
                }

                echo json_encode(['success' => true, 'message' => 'Module completed!']);
            }
        } else {
            // Old behavior or Manual overall completion
            if ($action === 'start') {
                $stmt = $pdo->prepare("UPDATE training_progress SET status = 'in_progress' WHERE training_id = ? AND employee_id = ? AND status = 'not_started' AND (module_id IS NULL OR module_id = 0)");
                $stmt->execute([$training_id, $employee_id]);
                echo json_encode(['success' => true, 'message' => 'Training started.']);
            } elseif ($action === 'complete') {
                $stmt = $pdo->prepare("UPDATE training_progress SET status = 'completed', completed_at = CURRENT_TIMESTAMP WHERE training_id = ? AND employee_id = ? AND (module_id IS NULL OR module_id = 0)");
                $stmt->execute([$training_id, $employee_id]);
                echo json_encode(['success' => true, 'message' => 'Training marked as completed!']);
            }
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>
