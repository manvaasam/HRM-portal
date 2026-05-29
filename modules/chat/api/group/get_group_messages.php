<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$group_id = (int)($_GET['group_id'] ?? 0);
    $last_update = $_GET['last_update'] ?? '2000-01-01 00:00:00';
    $user_id = $_SESSION['emp_id'] ?? $_SESSION['admin_id'];

    if (!$group_id) {
        echo json_encode(['success' => false, 'message' => 'Group ID missing']);
        exit;
    }

    try {
        // 1. Verify membership
        $stmt = $pdo->prepare("SELECT id FROM group_members WHERE group_id = ? AND employee_id = ?");
        $stmt->execute([$group_id, $user_id]);
        if (!$stmt->fetch() && !isAdminLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized access to group']);
            exit;
        }

        // 2. Fetch messages
        $stmt = $pdo->prepare("
            SELECT 
                gm.*, 
                CASE 
                    WHEN gm.sender_id = 1 THEN 'Karthick'
                    ELSE COALESCE(e.first_name, 'Deleted') 
                END as first_name,
                CASE 
                    WHEN gm.sender_id = 1 THEN '(admin)'
                    ELSE COALESCE(e.last_name, 'User') 
                END as last_name,
                e.profile_pic,
                rgm.message as reply_text,
                CASE 
                    WHEN rgm.sender_id = 1 THEN 'Karthick'
                    ELSE e_reply.first_name 
                END as reply_name,
                (SELECT GROUP_CONCAT(COALESCE(e2.first_name, a2.username)) 
                 FROM group_message_reads gmr 
                 LEFT JOIN employees e2 ON gmr.user_id = e2.id 
                 LEFT JOIN admins a2 ON gmr.user_id = a2.id
                 WHERE gmr.message_id = gm.id AND gmr.user_id != gm.sender_id) as seen_by,
                (SELECT GROUP_CONCAT(CONCAT(mr.emoji, '::', mr.user_id, '::', mr.user_type)) 
                 FROM message_reactions mr 
                 WHERE mr.group_message_id = gm.id) as reactions
            FROM group_messages gm
            LEFT JOIN employees e ON gm.sender_id = e.id
            LEFT JOIN group_messages rgm ON gm.reply_to_id = rgm.id
            LEFT JOIN employees e_reply ON rgm.sender_id = e_reply.id
            WHERE gm.group_id = ? AND gm.updated_at > ?
            ORDER BY gm.created_at ASC
        ");
        $stmt->execute([$group_id, $last_update]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true, 
        'messages' => $messages,
        'current_user_id' => $user_id
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
