<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$sender_id = $_SESSION['emp_id'] ?? $_SESSION['admin_id']; 
$receiver_id = (int)($_POST['receiver_id'] ?? 0);
$message = trim($_POST['message'] ?? '');
$edit_id = (int)($_POST['edit_id'] ?? 0);

if (!$receiver_id && !$edit_id) {
    echo json_encode(['success' => false, 'message' => 'Receiver or edit ID missing']);
    exit;
}

if (empty($message) && !isset($_FILES['attachment']) && !$edit_id) {
    echo json_encode(['success' => false, 'message' => 'Message cannot be empty']);
    exit;
}

try {
    $pdo->beginTransaction();

    $attachment_path = null;
    $attachment_type = null;

    // Handle File Upload
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../../../uploads/chat/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $filename = time() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "_", $_FILES['attachment']['name']);
        $target = $upload_dir . $filename;
        if (move_uploaded_file($_FILES['attachment']['tmp_name'], $target)) {
            $attachment_path = 'uploads/chat/' . $filename;
            $attachment_type = $_FILES['attachment']['type'];
        }
    }

    if ($edit_id) {
        // ... (existing edit logic)
        $stmt = $pdo->prepare("SELECT message, sender_id FROM messages WHERE id = ?");
        $stmt->execute([$edit_id]);
        $orig = $stmt->fetch();
        
        if (!$orig || $orig['sender_id'] != $sender_id) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized to edit this message']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE messages SET message = ?, is_edited = 1, original_message = ? WHERE id = ?");
        $stmt->execute([$message, $orig['message'], $edit_id]);
        $message_id = $edit_id;
    } else {
        $reply_to_id = (int)($_POST['reply_to_id'] ?? 0) ?: null;
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, attachment_path, attachment_type, reply_to_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$sender_id, $receiver_id, $message, $attachment_path, $attachment_type, $reply_to_id]);
        $message_id = $pdo->lastInsertId();
    }

    // 2. Manage Conversations (only for new messages or text updates)
    if (!$edit_id) {
        $u1 = min($sender_id, $receiver_id);
        $u2 = max($sender_id, $receiver_id);
        $stmt = $pdo->prepare("SELECT id FROM conversations WHERE user1_id = ? AND user2_id = ?");
        $stmt->execute([$u1, $u2]);
        $conv = $stmt->fetch();

        $conv_msg = $attachment_path ? "📎 Attachment" : $message;

        if ($conv) {
            $stmt = $pdo->prepare("UPDATE conversations SET last_message = ?, last_sender_id = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$conv_msg, $sender_id, $conv['id']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO conversations (user1_id, user2_id, last_message, last_sender_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$u1, $u2, $conv_msg, $sender_id]);
        }
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message_id' => $message_id, 'is_edit' => (bool)$edit_id]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
