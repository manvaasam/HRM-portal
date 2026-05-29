<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Only admins can remove members']);
    exit;
}

$group_id  = $_POST['group_id']  ?? 0;
$member_id = $_POST['member_id'] ?? 0;
$user_type = $_POST['user_type'] ?? 'employee';

if (!$group_id || !$member_id) {
    echo json_encode(['success' => false, 'message' => 'Group ID and Member ID are required']);
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM group_members WHERE group_id = ? AND employee_id = ? AND user_type = ?");
    $stmt->execute([(int)$group_id, (int)$member_id, $user_type]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Member not found in group']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
