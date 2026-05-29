<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    if (isAdminLoggedIn()) {
        $admin_id = $_SESSION['admin_id'];
        $stmt = $pdo->prepare("
            SELECT * FROM `groups`
            WHERE created_by = ?
            ORDER BY created_at DESC
        ");
        $stmt->execute([$admin_id]);
    } else {
        $emp_id = $_SESSION['emp_id'];
        $stmt = $pdo->prepare("
            SELECT g.*
            FROM `groups` g
            JOIN group_members gm ON g.id = gm.group_id
            WHERE gm.employee_id = ?
            ORDER BY g.created_at DESC
        ");
        $stmt->execute([$emp_id]);
    }

    $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'groups' => $groups]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
