<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$message_id = (int)($_GET['message_id'] ?? 0);
$type = $_GET['type'] ?? 'private'; // 'private' or 'group'

if (!$message_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    exit;
}

try {
    if ($type === 'private') {
        $stmt = $pdo->prepare("SELECT created_at, read_at, is_read FROM messages WHERE id = ?");
        $stmt->execute([$message_id]);
        $msg = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'sent_at' => $msg['created_at'],
            'read_at' => $msg['is_read'] ? $msg['read_at'] : null,
            'is_read' => (bool)$msg['is_read']
        ]);
    } else {
        // Group Info
        $stmt = $pdo->prepare("SELECT created_at FROM group_messages WHERE id = ?");
        $stmt->execute([$message_id]);
        $sent_at = $stmt->fetchColumn();

        $stmt = $pdo->prepare("
            SELECT r.read_at, e.first_name, e.last_name, e.profile_pic
            FROM group_message_reads r
            JOIN employees e ON r.user_id = e.id
            WHERE r.message_id = ?
            ORDER BY r.read_at DESC
        ");
        $stmt->execute([$message_id]);
        $readers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'sent_at' => $sent_at,
            'readers' => $readers
        ]);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
