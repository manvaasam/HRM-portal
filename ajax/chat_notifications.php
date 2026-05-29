<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false]);
    exit();
}

$user_id = 0;
if (isAdminLoggedIn()) {
    // The chat system always stores admin as user_id = 1 in the messages table
    $user_id = 1;
} elseif (isEmployeeLoggedIn()) {
    $user_id = $_SESSION['emp_id'];
}

// Get unread count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
$stmt->execute([$user_id]);
$unread_count = $stmt->fetchColumn();

// Get the HIGHEST private message id received
$stmt = $pdo->prepare("SELECT COALESCE(MAX(id), 0) FROM messages WHERE receiver_id = ?");
$stmt->execute([$user_id]);
$latest_private_id = (int)$stmt->fetchColumn();

// Get the HIGHEST group message id for groups the user is in
$stmt = $pdo->prepare("
    SELECT COALESCE(MAX(gm.id), 0) 
    FROM group_messages gm
    JOIN group_members mem ON gm.group_id = mem.group_id 
    WHERE mem.employee_id = ?
");
$stmt->execute([$user_id]);
$latest_group_id = (int)$stmt->fetchColumn();

// We use the sum of max IDs as a cheap "global state hash" to detect ANY new message insertions
$global_state_id = $latest_private_id + $latest_group_id;

// Get the latest UNREAD private message
try {
    $stmt = $pdo->prepare("
        SELECT m.id, m.message, m.attachment_path, m.created_at, 
               CASE 
                   WHEN m.sender_id = 1 THEN 'Karthick (Admin)' 
                   ELSE CONCAT(e.first_name, ' ', e.last_name) 
               END as sender_name,
               'private' as type
        FROM messages m
        LEFT JOIN employees e ON m.sender_id = e.id
        WHERE m.receiver_id = ? AND m.is_read = 0
        ORDER BY m.created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $latest_private = $stmt->fetch();
} catch (Exception $e) {
    $latest_private = null;
}

try {
    // Get the latest UNREAD group message
    $stmt = $pdo->prepare("
        SELECT gm.id, gm.message, gm.attachment_path, gm.created_at, 
               CONCAT(g.group_name, ' (Group)') as sender_name,
               'group' as type
        FROM group_messages gm 
        JOIN `groups` g ON gm.group_id = g.id
        JOIN group_members mem ON g.id = mem.group_id AND mem.employee_id = ?
        WHERE gm.sender_id != ? 
        AND gm.id NOT IN (SELECT message_id FROM group_message_reads WHERE user_id = ?)
        ORDER BY gm.created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$user_id, $user_id, $user_id]);
    $latest_group = $stmt->fetch();
} catch (Exception $e) {
    // Fail gracefully if group tables have issues
    $latest_group = null;
}

// Determine absolute latest unread message
$latest = null;
if ($latest_private && $latest_group) {
    $latest = (strtotime($latest_private['created_at']) > strtotime($latest_group['created_at'])) ? $latest_private : $latest_group;
} else {
    $latest = $latest_private ?: $latest_group;
}

// Format the message for the toast (handle attachments)
$toastMessage = '';
if ($latest) {
    $rawMsg = trim((string)$latest['message']);
    if (empty($rawMsg) && !empty($latest['attachment_path'])) {
        $toastMessage = '📷 Sent an attachment';
    } else {
        $toastMessage = substr($rawMsg, 0, 50) . (strlen($rawMsg) > 50 ? '...' : '');
    }
}

// Calculate total unread count (private) - can be expanded to group later
$stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
$stmt->execute([$user_id]);
$unread_count = $stmt->fetchColumn();

echo json_encode([
    'success'        => true,
    'unread_count'   => (int)$unread_count,
    'global_state_id'=> $global_state_id,
    'latest_message' => $latest ? [
        'id'      => $latest['id'],
        'type'    => $latest['type'],
        'sender'  => $latest['sender_name'],
        'message' => $toastMessage,
        'time'    => date('h:i A', strtotime($latest['created_at'])),
        'timestamp'=> strtotime($latest['created_at'])
    ] : null
]);

