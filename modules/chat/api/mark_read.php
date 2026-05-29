<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$current_user = $_SESSION['emp_id'] ?? $_SESSION['admin_id'];
$sender_id = (int)($_POST['sender_id'] ?? 0);
$group_id = (int)($_POST['group_id'] ?? 0);

if (!$sender_id && !$group_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    exit;
}

try {
    if ($group_id) {
        // Mark group messages as read by inserting into group_message_reads
        // We insert for all messages in the group that this user hasn't read yet
        $stmt = $pdo->prepare("
            INSERT IGNORE INTO group_message_reads (group_id, message_id, user_id)
            SELECT group_id, id, ? FROM group_messages 
            WHERE group_id = ?
        ");
        $stmt->execute([$current_user, $group_id]);
    } else {
        // Mark all messages from sender_id to current_user as read
        // Also update the timestamp so the sender's UI polls the new read status!
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 1, read_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
        $stmt->execute([$sender_id, $current_user]);
    }

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
