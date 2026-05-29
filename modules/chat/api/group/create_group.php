<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Only admins can create groups']);
    exit;
}

$group_name = trim($_POST['group_name'] ?? '');
$member_ids = $_POST['member_ids'] ?? []; // Array of employee IDs
$admin_id = $_SESSION['admin_id'];

if (empty($group_name)) {
    echo json_encode(['success' => false, 'message' => 'Group name is required']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Create Group
    $stmt = $pdo->prepare("INSERT INTO `groups` (group_name, created_by) VALUES (?, ?)");
    $stmt->execute([$group_name, $admin_id]);
    $group_id = $pdo->lastInsertId();

    // 2. Add Members
    // Always add the creator (admin) to the group members
    $stmt = $pdo->prepare("INSERT INTO group_members (group_id, employee_id, user_type) VALUES (?, ?, 'admin')");
    $stmt->execute([$group_id, $admin_id]);

    if (!empty($member_ids) && is_array($member_ids)) {
        $stmt = $pdo->prepare("INSERT INTO group_members (group_id, employee_id, user_type) VALUES (?, ?, 'employee')");
        foreach ($member_ids as $emp_id) {
            // Avoid adding admin twice if they were selected
            if ($emp_id != $admin_id) {
                $stmt->execute([$group_id, (int)$emp_id]);
            }
        }
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'group_id' => $group_id]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
