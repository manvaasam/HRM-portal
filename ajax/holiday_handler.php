<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'add':
        $name = sanitize($_POST['name'] ?? '');
        $date = $_POST['date'] ?? '';
        if (!$name || !$date) { echo json_encode(['success' => false, 'message' => 'All fields required.']); exit(); }
        $stmt = $pdo->prepare("INSERT INTO holidays (name, date) VALUES (?, ?)");
        $stmt->execute([$name, $date]);
        echo json_encode(['success' => true, 'message' => "Holiday '$name' added!"]);
        break;

    case 'delete':
        $id = (int)$_POST['holiday_id'];
        $stmt = $pdo->prepare("DELETE FROM holidays WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Holiday removed.']);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
?>
