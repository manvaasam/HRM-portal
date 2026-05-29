<?php
// modules/support_requests/api/delete_message.php
header('Content-Type: application/json');
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$message_id = (int)($_POST['message_id'] ?? 0);

if (!$message_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
    exit;
}

try {
    // Check if message exists and belongs to the user
    $stmt = $pdo->prepare("SELECT * FROM support_request_messages WHERE id = ?");
    $stmt->execute([$message_id]);
    $msg = $stmt->fetch();

    if (!$msg) {
        echo json_encode(['success' => false, 'message' => 'Message not found.']);
        exit;
    }

    $can_delete = false;
    if (isAdminLoggedIn() && ($msg['sender_type'] === 'admin' && $msg['sender_id'] == $_SESSION['admin_id'])) {
        $can_delete = true;
    } elseif (isEmployeeLoggedIn() && $msg['sender_type'] === 'employee' && $msg['sender_id'] == $_SESSION['emp_id']) {
        $can_delete = true;
    }

    if (!$can_delete) {
        echo json_encode(['success' => false, 'message' => 'You can only delete your own messages.']);
        exit;
    }

    // Delete attachment if exists
    if ($msg['attachment_path']) {
        $file_path = '../../../' . $msg['attachment_path'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }

    $delete = $pdo->prepare("DELETE FROM support_request_messages WHERE id = ?");
    $delete->execute([$message_id]);

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
