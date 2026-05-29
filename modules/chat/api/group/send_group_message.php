<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$group_id = (int)($_POST['group_id'] ?? 0);
$sender_id = $_SESSION['emp_id'] ?? $_SESSION['admin_id'];
$message = trim($_POST['message'] ?? '');
$edit_id = (int)($_POST['edit_id'] ?? 0);

if ((!$group_id && !$edit_id) || (empty($message) && !isset($_FILES['attachment']))) {
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

try {
    // 1. Verify if sender is actually a member of the group (or is an admin)
    if ($group_id) {
        if (!isAdminLoggedIn()) {
            $stmt = $pdo->prepare("SELECT id FROM group_members WHERE group_id = ? AND employee_id = ? AND user_type = 'employee'");
            $stmt->execute([$group_id, $sender_id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'You are not a member of this group']);
                exit;
            }
        }
    }

    $attachment_path = null;
    $attachment_type = null;

    // Handle File Upload
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../../../../uploads/chat/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $filename = time() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "_", $_FILES['attachment']['name']);
        $target = $upload_dir . $filename;
        if (move_uploaded_file($_FILES['attachment']['tmp_name'], $target)) {
            $attachment_path = 'uploads/chat/' . $filename;
            $attachment_type = $_FILES['attachment']['type'];
        }
    }

    if ($edit_id) {
        // 1. Fetch original for verification
        $stmt = $pdo->prepare("SELECT message, sender_id, group_id FROM group_messages WHERE id = ?");
        $stmt->execute([$edit_id]);
        $orig = $stmt->fetch();
        
        if (!$orig || $orig['sender_id'] != $sender_id) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized to edit this message']);
            exit;
        }
        $group_id = $orig['group_id']; // Ensure we have group_id for update

        // 2. Update Message
        $stmt = $pdo->prepare("UPDATE group_messages SET message = ?, is_edited = 1, original_message = ? WHERE id = ?");
        $stmt->execute([$message, $orig['message'], $edit_id]);
        $message_id = $edit_id;
    } else {
        $reply_to_id = (int)($_POST['reply_to_id'] ?? 0) ?: null;
        $stmt = $pdo->prepare("INSERT INTO group_messages (group_id, sender_id, message, attachment_path, attachment_type, reply_to_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$group_id, $sender_id, $message, $attachment_path, $attachment_type, $reply_to_id]);
        $message_id = $pdo->lastInsertId();
    }
    
    // 3. Update Group's updated_at (to bring it to top of list)
    $stmt = $pdo->prepare("UPDATE `groups` SET updated_at = NOW() WHERE id = ?");
    $stmt->execute([$group_id]);
    
    echo json_encode(['success' => true, 'message_id' => $message_id, 'is_edit' => (bool)$edit_id]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()]);
}
?>
