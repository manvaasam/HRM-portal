<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');
ob_start();

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $currentTime = date('Y-m-d H:i:s');
    
    if (isAdminLoggedIn()) {
        $stmt = $pdo->prepare("UPDATE admins SET last_active = ? WHERE id = ?");
        $stmt->execute([$currentTime, $_SESSION['admin_id']]);
    } 
    
    if (isset($_SESSION['emp_id'])) {
        $stmt = $pdo->prepare("UPDATE employees SET last_active = ? WHERE id = ?");
        $stmt->execute([$currentTime, $_SESSION['emp_id']]);
    }

    ob_clean();
    echo json_encode(['success' => true, 'time' => $currentTime]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
