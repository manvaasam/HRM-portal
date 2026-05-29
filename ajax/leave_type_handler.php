<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');
requireAdmin();

$action = $_POST['action'] ?? '';

if ($action === 'add') {
    $name = sanitize($_POST['name'] ?? '');
    if (!$name) {
        echo json_encode(['success' => false, 'message' => 'Please enter a name.']);
        exit();
    }
    $stmt = $pdo->prepare("INSERT INTO leave_types (name, status) VALUES (?, 'Active')");
    if ($stmt->execute([$name])) {
        echo json_encode(['success' => true, 'message' => 'Leave type added successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add leave type.']);
    }
} elseif ($action === 'delete') {
    $id = (int)$_POST['id'];
    $stmt = $pdo->prepare("DELETE FROM leave_types WHERE id = ?");
    if ($stmt->execute([$id])) {
        echo json_encode(['success' => true, 'message' => 'Leave type deleted.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
?>
