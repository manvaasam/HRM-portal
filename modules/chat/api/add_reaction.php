<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['emp_id'] ?? $_SESSION['admin_id'];
$user_type = isAdminLoggedIn() ? 'admin' : 'employee';

$message_id = (int)($_POST['message_id'] ?? 0);
$group_message_id = (int)($_POST['group_message_id'] ?? 0);
$emoji = trim($_POST['emoji'] ?? '');

if ((!$message_id && !$group_message_id) || empty($emoji)) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit;
}

try {
    // 1. Check if the user has ANY reaction on this message already
    if ($message_id) {
        $stmt = $pdo->prepare("SELECT id, emoji FROM message_reactions WHERE user_id = ? AND user_type = ? AND message_id = ?");
        $stmt->execute([$user_id, $user_type, $message_id]);
    } else {
        $stmt = $pdo->prepare("SELECT id, emoji FROM message_reactions WHERE user_id = ? AND user_type = ? AND group_message_id = ?");
        $stmt->execute([$user_id, $user_type, $group_message_id]);
    }
    $existing = $stmt->fetch();

    if ($existing) {
        // 2. If it's the SAME emoji, remove it (toggle off)
        if ($existing['emoji'] === $emoji) {
            $stmt = $pdo->prepare("DELETE FROM message_reactions WHERE id = ?");
            $stmt->execute([$existing['id']]);
            $action = 'removed';
        } else {
            // 3. If it's a DIFFERENT emoji, replace it
            $stmt = $pdo->prepare("UPDATE message_reactions SET emoji = ? WHERE id = ?");
            $stmt->execute([$emoji, $existing['id']]);
            $action = 'replaced';
        }
    } else {
        // 4. No existing reaction, add new one
        $stmt = $pdo->prepare("INSERT INTO message_reactions (message_id, group_message_id, user_id, user_type, emoji) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$message_id ?: null, $group_message_id ?: null, $user_id, $user_type, $emoji]);
        $action = 'added';
    }

    // TRIGGER UPDATE on main message to sync UI for everyone
    if ($message_id) {
        $pdo->prepare("UPDATE messages SET updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$message_id]);
    } else {
        $pdo->prepare("UPDATE group_messages SET updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$group_message_id]);
    }

    echo json_encode(['success' => true, 'action' => $action]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
