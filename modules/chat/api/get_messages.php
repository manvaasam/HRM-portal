<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user1 = $_SESSION['emp_id'] ?? $_SESSION['admin_id'];
$user2 = (int)($_GET['receiver_id'] ?? 0);
    $last_update = $_GET['last_update'] ?? '2000-01-01 00:00:00';

    if (!$user2) {
        echo json_encode(['success' => false, 'message' => 'Invalid receiver']);
        exit;
    }

    try {
        $query = "
            SELECT 
                m.*,
                rm.message as reply_text,
                CASE 
                    WHEN rm.sender_id = 1 THEN 'Karthick'
                    ELSE e_reply.first_name 
                END as reply_name,
                (SELECT GROUP_CONCAT(CONCAT(mr.emoji, '::', mr.user_id, '::', mr.user_type)) 
                 FROM message_reactions mr 
                 WHERE mr.message_id = m.id) as reactions
            FROM messages m
            LEFT JOIN messages rm ON m.reply_to_id = rm.id
            LEFT JOIN employees e_reply ON rm.sender_id = e_reply.id
            WHERE (
                (m.sender_id = :u1 AND m.receiver_id = :u2) OR 
                (m.sender_id = :u2 AND m.receiver_id = :u1)
            )
            AND m.updated_at > :last_update
            ORDER BY m.created_at ASC
        ";

        $stmt = $pdo->prepare($query);
        $params = ['u1' => $user1, 'u2' => $user2, 'last_update' => $last_update];
    
    $stmt->execute($params);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true, 
        'messages' => $messages,
        'current_user_id' => $user1
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
