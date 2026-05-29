<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'add':
        $name = sanitize($_POST['name'] ?? '');
        if (empty($name)) { echo json_encode(['success' => false, 'message' => 'Name is required.']); exit(); }
        $check = $pdo->prepare("SELECT id FROM departments WHERE name = ?");
        $check->execute([$name]);
        if ($check->fetch()) { echo json_encode(['success' => false, 'message' => 'Department already exists.']); exit(); }
        $stmt = $pdo->prepare("INSERT INTO departments (name) VALUES (?)");
        $stmt->execute([$name]);
        echo json_encode(['success' => true, 'message' => "Department '$name' added!"]);
        break;

    case 'edit':
        $id = (int)$_POST['dept_id'];
        $name = sanitize($_POST['name'] ?? '');
        if (!$id || empty($name)) { echo json_encode(['success' => false, 'message' => 'Invalid data.']); exit(); }
        $stmt = $pdo->prepare("UPDATE departments SET name = ? WHERE id = ?");
        $stmt->execute([$name, $id]);
        echo json_encode(['success' => true, 'message' => 'Department updated!']);
        break;

    case 'delete_dept':
        $id = (int)$_POST['dept_id'];
        if (!$id) { echo json_encode(['success' => false, 'message' => 'Invalid ID.']); exit(); }
        $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Department deleted.']);
        break;

    case 'add_desig':
        $name = sanitize($_POST['name'] ?? '');
        $dept_id = (int)$_POST['dept_id'];
        if (empty($name) || !$dept_id) { echo json_encode(['success' => false, 'message' => 'Required fields missing.']); exit(); }
        $stmt = $pdo->prepare("INSERT INTO designations (dept_id, name) VALUES (?, ?)");
        $stmt->execute([$dept_id, $name]);
        echo json_encode(['success' => true, 'message' => "Designation '$name' added!"]);
        break;

    case 'delete_desig':
        $id = (int)$_POST['desig_id'];
        if (!$id) { echo json_encode(['success' => false, 'message' => 'Invalid ID.']); exit(); }
        $stmt = $pdo->prepare("DELETE FROM designations WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Designation deleted.']);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
?>
