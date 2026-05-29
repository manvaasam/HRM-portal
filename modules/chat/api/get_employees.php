<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$group_id = $_GET['group_id'] ?? null;

try {
    if ($group_id) {
        // Exclude employees already in the group
        $stmt = $pdo->prepare("
            SELECT id, first_name, last_name, role
            FROM employees
            WHERE status = 'active'
            AND id NOT IN (
                SELECT employee_id FROM group_members WHERE group_id = ?
            )
            ORDER BY first_name ASC
        ");
        $stmt->execute([$group_id]);
    } else {
        $stmt = $pdo->prepare("
            SELECT id, first_name, last_name, role
            FROM employees
            WHERE status = 'active'
            ORDER BY first_name ASC
        ");
        $stmt->execute();
    }

    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'employees' => $employees]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
