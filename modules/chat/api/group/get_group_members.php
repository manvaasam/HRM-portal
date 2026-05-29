<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$group_id = $_GET['group_id'] ?? 0;

if (!$group_id) {
    echo json_encode(['success' => false, 'message' => 'Group ID is required']);
    exit;
}

try {
    // Fetch members from employees table (covers employees + admin stored as employee)
    $stmt = $pdo->prepare("
        SELECT e.id, e.first_name, e.last_name, e.role, gm.user_type, e.last_active
        FROM group_members gm
        JOIN employees e ON gm.employee_id = e.id
        WHERE gm.group_id = ? AND gm.user_type = 'employee'
        UNION
        SELECT a.id, a.full_name AS first_name, '' AS last_name, 'Admin' AS role, gm.user_type, a.last_active
        FROM group_members gm
        JOIN admins a ON gm.employee_id = a.id
        WHERE gm.group_id = ? AND gm.user_type = 'admin'
    ");
    $stmt->execute([$group_id, $group_id]);
    $membersRaw = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $members = [];
    $currentTime = time();
    foreach ($membersRaw as $member) {
        $member['is_online'] = false;
        if (!empty($member['last_active'])) {
            $lastActiveTime = strtotime($member['last_active']);
            // If active within the last 2 minutes (120 seconds)
            if (($currentTime - $lastActiveTime) <= 120) {
                $member['is_online'] = true;
            }
        }
        $members[] = $member;
    }

    echo json_encode(['success' => true, 'members' => $members]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
