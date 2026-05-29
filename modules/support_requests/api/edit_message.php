<?php
// modules/support_requests/api/edit_message.php
header('Content-Type: application/json');
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$message_id = (int)($_POST['message_id'] ?? 0);
$new_message = trim($_POST['message'] ?? '');

if (!$message_id || empty($new_message)) {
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

    $can_edit = false;
    if (isAdminLoggedIn() && $msg['sender_type'] === 'admin' && $msg['sender_id'] == $_SESSION['admin_id']) {
        $can_edit = true;
    } elseif (isEmployeeLoggedIn() && $msg['sender_type'] === 'employee' && $msg['sender_id'] == $_SESSION['emp_id']) {
        $can_edit = true;
    }

    if (!$can_edit) {
        echo json_encode(['success' => false, 'message' => 'You can only edit your own messages.']);
        exit;
    }

    $update = $pdo->prepare("UPDATE support_request_messages SET message = ?, is_edited = 1 WHERE id = ?");
    $update->execute([$new_message, $message_id]);

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
