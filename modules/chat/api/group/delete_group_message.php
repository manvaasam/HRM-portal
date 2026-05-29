<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$message_id = (int)($_POST['message_id'] ?? 0);
$current_user = $_SESSION['emp_id'] ?? $_SESSION['admin_id'];

if (!$message_id) {
    echo json_encode(['success' => false, 'message' => 'Message ID missing']);
    exit;
}

try {
    // 1. Fetch message to verify ownership
    $stmt = $pdo->prepare("SELECT sender_id FROM group_messages WHERE id = ?");
    $stmt->execute([$message_id]);
    $message = $stmt->fetch();

    if (!$message) {
        echo json_encode(['success' => false, 'message' => 'Message not found']);
        exit;
    }

    // 2. Only sender can delete
    if ($message['sender_id'] != $current_user) {
        echo json_encode(['success' => false, 'message' => 'You do not have permission to delete this message']);
        exit;
    }

    // 3. Delete the message
    $stmt = $pdo->prepare("DELETE FROM group_messages WHERE id = ?");
    $stmt->execute([$message_id]);

    echo json_encode(['success' => true, 'message' => 'Message deleted successfully']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
