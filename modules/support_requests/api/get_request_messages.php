<?php
// modules/support_requests/api/get_request_messages.php
header('Content-Type: application/json');
ob_start(); // Buffer any early warnings
require_once dirname(__DIR__, 3) . '/includes/db.php';
require_once dirname(__DIR__, 3) . '/includes/auth.php';

// Clear any accidental output from includes
if (ob_get_length()) ob_clean();

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$request_id = (int)($_GET['request_id'] ?? 0);

if (!$request_id) {
    echo json_encode(['success' => false, 'message' => 'Request ID is missing.']);
    exit;
}

try {
    // 1. Fetch support request details for authorization check
    $req_stmt = $pdo->prepare("SELECT * FROM support_requests WHERE id = ?");
    $req_stmt->execute([$request_id]);
    $request = $req_stmt->fetch();

    if (!$request) {
        echo json_encode(['success' => false, 'message' => 'Request not found.']);
        exit;
    }

    // 2. Authorization validation
    $has_access = false;
    if (isAdminLoggedIn()) {
        $has_access = true;
    } else {
        $emp_id = $_SESSION['emp_id'];
        if ($request['employee_id'] == $emp_id || $request['manager_id'] == $emp_id || $request['assigned_to'] == $emp_id) {
            $has_access = true;
        }

    }

    if (!$has_access) {
        echo json_encode(['success' => false, 'message' => 'You do not have permission to view this request discussion.']);
        exit;
    }

    // 3. Fetch discussion messages
    $msg_stmt = $pdo->prepare("
        SELECT srm.*, 
               CASE 
                   WHEN srm.sender_type = 'admin' THEN a.full_name
                   ELSE CONCAT(e.first_name, ' ', e.last_name)
               END as sender_name,
               CASE 
                   WHEN srm.sender_type = 'admin' THEN 'Admin'
                   WHEN srm.sender_id = ? AND srm.sender_type = 'employee' THEN 'Employee'
                   WHEN srm.sender_id = ? AND srm.sender_type = 'employee' THEN 'Manager'
                   ELSE 'Participant'
               END as sender_role_label,
               CASE
                   WHEN srm.sender_type = 'admin' THEN NULL
                   ELSE e.profile_pic
               END as sender_profile_pic
        FROM support_request_messages srm
        LEFT JOIN admins a ON srm.sender_id = a.id AND srm.sender_type = 'admin'
        LEFT JOIN employees e ON srm.sender_id = e.id AND srm.sender_type = 'employee'
        WHERE srm.request_id = ?
        ORDER BY srm.created_at ASC
    ");
    $msg_stmt->execute([$request['employee_id'], $request['manager_id'], $request_id]);
    $messages = $msg_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get basic details to return for UI rendering
    $current_user_id = isAdminLoggedIn() ? $_SESSION['admin_id'] : $_SESSION['emp_id'];
    $current_user_type = isAdminLoggedIn() ? 'admin' : 'employee';

    echo json_encode([
        'success' => true,
        'messages' => $messages,
        'current_user_id' => $current_user_id,
        'current_user_type' => $current_user_type,
        'request_status' => $request['status']
    ]);

} catch (Throwable $t) {
    if (ob_get_length()) ob_clean();
    echo json_encode(['success' => false, 'message' => 'System error: ' . $t->getMessage()]);
}
?>
