<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$status = $_GET['status'] ?? null;

try {
    $query = "SELECT r.*, e.first_name, e.last_name 
              FROM reimbursements r 
              JOIN employees e ON r.employee_id = e.id";
    
    $params = [];
    if ($status && in_array($status, ['pending', 'approved', 'rejected'])) {
        $query .= " WHERE r.status = ?";
        $params[] = $status;
    }
    
    $query .= " ORDER BY r.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $claims = $stmt->fetchAll();

    echo json_encode(['success' => true, 'claims' => $claims]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
