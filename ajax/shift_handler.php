<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'add':
    case 'edit':
        $name = sanitize($_POST['name'] ?? '');
        $start = $_POST['start_time'] ?? '';
        $end   = $_POST['end_time'] ?? '';
        $id = (int)($_POST['shift_id'] ?? 0);

        if (!$name || !$start || !$end) { 
            echo json_encode(['success' => false, 'message' => 'All fields required.']); exit(); 
        }

        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO shifts (name, start_time, end_time) VALUES (?, ?, ?)");
            $stmt->execute([$name, $start, $end]);
            echo json_encode(['success' => true, 'message' => "Shift '$name' created!"]);
        } else {
            $stmt = $pdo->prepare("UPDATE shifts SET name = ?, start_time = ?, end_time = ? WHERE id = ?");
            $stmt->execute([$name, $start, $end, $id]);
            echo json_encode(['success' => true, 'message' => "Shift '$name' updated!"]);
        }
        break;

    case 'delete':
        $id = (int)$_POST['shift_id'];
        $pdo->prepare("DELETE FROM employee_shifts WHERE shift_id_fk = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM shifts WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Shift deleted.']);
        break;

    case 'assign':
        $emp_id   = (int)$_POST['emp_id'];
        $shift_id = (int)$_POST['shift_id'];
        if (!$emp_id || !$shift_id) { echo json_encode(['success' => false, 'message' => 'Invalid data.']); exit(); }
        // Upsert
        $stmt = $pdo->prepare("REPLACE INTO employee_shifts (emp_id_fk, shift_id_fk) VALUES (?, ?)");
        $stmt->execute([$emp_id, $shift_id]);
        echo json_encode(['success' => true, 'message' => 'Shift assigned successfully!']);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
?>
