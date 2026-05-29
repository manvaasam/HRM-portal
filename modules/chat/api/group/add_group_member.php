<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Only admins can add members']);
    exit;
}

$group_id = $_POST['group_id'] ?? 0;
$member_ids = $_POST['member_ids'] ?? []; // Array of employee IDs

if (!$group_id || empty($member_ids)) {
    echo json_encode(['success' => false, 'message' => 'Group ID and members are required']);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("INSERT IGNORE INTO group_members (group_id, employee_id, user_type) VALUES (?, ?, 'employee')");
    
    foreach ($member_ids as $emp_id) {
        $stmt->execute([(int)$group_id, (int)$emp_id]);
    }

    $pdo->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
