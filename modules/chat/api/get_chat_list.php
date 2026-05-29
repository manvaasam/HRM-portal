<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$current_user = $_SESSION['emp_id'] ?? $_SESSION['admin_id'];

try {
    // 1. Fetch Existing Conversations
    // Join with employees for Employee-Employee chats OR handle Admin-Employee chats
    $stmt = $pdo->prepare("
        SELECT 
            c.*,
            CASE 
                WHEN c.user1_id = :u THEN c.user2_id 
                ELSE c.user1_id 
            END as other_user_id,
            CASE 
                WHEN (CASE WHEN c.user1_id = :u THEN c.user2_id ELSE c.user1_id END) = 1 THEN 'Karthick'
                ELSE e.first_name 
            END as first_name,
            CASE 
                WHEN (CASE WHEN c.user1_id = :u THEN c.user2_id ELSE c.user1_id END) = 1 THEN '(admin)'
                ELSE e.last_name 
            END as last_name,
            CASE 
                WHEN (CASE WHEN c.user1_id = :u THEN c.user2_id ELSE c.user1_id END) = 1 THEN (SELECT current_status FROM admins LIMIT 1)
                ELSE e.current_status 
            END as current_status,
            e.profile_pic,
            (SELECT COUNT(*) FROM messages WHERE receiver_id = :u AND sender_id = (
                CASE WHEN c.user1_id = :u THEN c.user2_id ELSE c.user1_id END
            ) AND is_read = 0) as unread_count
        FROM conversations c
        LEFT JOIN employees e ON e.id = (CASE WHEN c.user1_id = :u THEN c.user2_id ELSE c.user1_id END)
        WHERE (c.user1_id = :u OR c.user2_id = :u)
          AND ( (CASE WHEN c.user1_id = :u THEN c.user2_id ELSE c.user1_id END) = 1 OR e.id IS NOT NULL )
        ORDER BY c.updated_at DESC
    ");
    $stmt->execute(['u' => $current_user]);
    $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Fetch All Employees + Admin (to allow starting new chats)
    $all_employees = [];
    if ($current_user != 1) {
        $admin_status = $pdo->query("SELECT current_status FROM admins LIMIT 1")->fetchColumn();
        $all_employees[] = [
            'id' => 1,
            'first_name' => 'Karthick',
            'last_name' => '(admin)',
            'current_status' => $admin_status ?: 'Active',
            'profile_pic' => null
        ];
    }
    
    $stmt = $pdo->prepare("SELECT id, COALESCE(first_name, 'Unknown') as first_name, COALESCE(last_name, 'Employee') as last_name, current_status, profile_pic FROM employees WHERE id != ? AND status = 'Active' ORDER BY first_name ASC");
    $stmt->execute([$current_user]);
    $employees_res = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $all_employees = array_merge($all_employees, $employees_res);

    echo json_encode([
        'success' => true, 
        'conversations' => $conversations,
        'all_employees' => $all_employees
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
