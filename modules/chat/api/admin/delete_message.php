<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$message_id = (int)($_POST['message_id'] ?? 0);

if (!$message_id) {
    echo json_encode(['success' => false, 'message' => 'Message ID missing']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE messages SET is_deleted = 1 WHERE id = ?");
    $stmt->execute([$message_id]);

    echo json_encode(['success' => true, 'message' => 'Message soft-deleted']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
