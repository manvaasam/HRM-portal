<?php
// modules/chat/api/get_user_status.php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_GET['user_id'] ?? 0;

if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    exit;
}

try {
    $status = 'Offline';
    $activity = '';
    
    if ($user_id == 1) {
        $stmt = $pdo->query("SELECT current_status FROM admins LIMIT 1");
        $status = $stmt->fetchColumn();
    } else {
        // Get status and today's work summary
        $stmt = $pdo->prepare("
            SELECT e.current_status, a.work_summary 
            FROM employees e 
            LEFT JOIN attendance a ON e.id = a.emp_id_fk AND a.date = CURDATE()
            WHERE e.id = ?
        ");
        $stmt->execute([$user_id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($data) {
            $status = $data['current_status'];
            $activity = $data['work_summary'] ?: '';
        }
    }
    
    echo json_encode([
        'success' => true,
        'status' => $status ?: 'Offline',
        'activity' => $activity
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
