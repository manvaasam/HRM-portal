<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$employee_id = $_SESSION['emp_id'] ?? $_SESSION['admin_id'];

try {
    $stmt = $pdo->prepare("SELECT * FROM reimbursements WHERE employee_id = ? ORDER BY created_at DESC");
    $stmt->execute([$employee_id]);
    $claims = $stmt->fetchAll();

    echo json_encode(['success' => true, 'claims' => $claims]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
