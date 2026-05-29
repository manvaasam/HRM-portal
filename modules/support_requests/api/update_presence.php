<?php
header('Content-Type: application/json');
ob_start();
require_once dirname(__DIR__, 3) . '/includes/db.php';
require_once dirname(__DIR__, 3) . '/includes/auth.php';

if (ob_get_length()) ob_clean();

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$request_id = (int)($_POST['request_id'] ?? 0);
if (!$request_id) {
    echo json_encode(['success' => false, 'message' => 'Missing ID']);
    exit;
}

try {
    $user_id = isAdminLoggedIn() ? $_SESSION['admin_id'] : $_SESSION['emp_id'];
    $user_type = isAdminLoggedIn() ? 'admin' : 'employee';

    $stmt = $pdo->prepare("
        INSERT INTO support_request_views (request_id, user_id, user_type, last_seen) 
        VALUES (?, ?, ?, CURRENT_TIMESTAMP)
        ON DUPLICATE KEY UPDATE last_seen = CURRENT_TIMESTAMP
    ");
    $stmt->execute([$request_id, $user_id, $user_type]);

    // Fetch others currently viewing (within last 30 seconds)
    $viewers_stmt = $pdo->prepare("
        SELECT v.user_id, v.user_type, 
               CASE 
                   WHEN v.user_type = 'admin' THEN a.full_name
                   ELSE CONCAT(e.first_name, ' ', e.last_name)
               END as name,
               CASE
                   WHEN v.user_type = 'admin' THEN NULL
                   ELSE e.profile_pic
               END as profile_pic
        FROM support_request_views v
        LEFT JOIN admins a ON v.user_id = a.id AND v.user_type = 'admin'
        LEFT JOIN employees e ON v.user_id = e.id AND v.user_type = 'employee'
        WHERE v.request_id = ? AND v.last_seen > DATE_SUB(NOW(), INTERVAL 30 SECOND)
        AND (v.user_id != ? OR v.user_type != ?)
    ");
    $viewers_stmt->execute([$request_id, $user_id, $user_type]);
    $viewers = $viewers_stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'viewers' => $viewers
    ]);

} catch (Throwable $t) {
    if (ob_get_length()) ob_clean();
    echo json_encode(['success' => false, 'message' => $t->getMessage()]);
}
?>
