<?php
header('Content-Type: application/json');
ob_start();
require_once dirname(__DIR__, 3) . '/includes/db.php';
require_once dirname(__DIR__, 3) . '/includes/auth.php';

if (ob_get_length()) ob_clean();

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Only admins can assign.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid method.']);
    exit;
}

$request_id = (int)($_POST['request_id'] ?? 0);
$assigned_to = (int)($_POST['assigned_to'] ?? 0);

if (!$request_id || !$assigned_to) {
    echo json_encode(['success' => false, 'message' => 'Missing request or employee ID.']);
    exit;
}

try {
    $req_stmt = $pdo->prepare("SELECT * FROM support_requests WHERE id = ?");
    $req_stmt->execute([$request_id]);
    $request = $req_stmt->fetch();

    if (!$request) {
        echo json_encode(['success' => false, 'message' => 'Request not found.']);
        exit;
    }

    $emp_stmt = $pdo->prepare("SELECT first_name, last_name FROM employees WHERE id = ?");
    $emp_stmt->execute([$assigned_to]);
    $emp = $emp_stmt->fetch();
    if (!$emp) {
         echo json_encode(['success' => false, 'message' => 'Assigned employee not found.']);
         exit;
    }
    $emp_name = $emp['first_name'] . ' ' . $emp['last_name'];

    $pdo->beginTransaction();

    $update_stmt = $pdo->prepare("UPDATE support_requests SET status = 'In Progress', assigned_to = ? WHERE id = ?");
    $update_stmt->execute([$assigned_to, $request_id]);

    $system_msg = "⚠️ System Alert: Request Approved & Assigned to {$emp_name}. Chat is now enabled.";
    $system_msg_stmt = $pdo->prepare("INSERT INTO support_request_messages (request_id, sender_id, sender_type, message) VALUES (?, ?, 'admin', ?)");
    $system_msg_stmt->execute([$request_id, $_SESSION['admin_id'], $system_msg]);

    $pdo->commit();

    // Create Notification for the assigned employee
    $notification_title = "Support Ticket Assigned: {$request['request_code']}";
    $notification_message = "Admin has assigned support ticket '{$request['title']}' to you.";
    $notification_link = "modules/support_requests/shared/view_request?id={$request_id}";
    createNotification($assigned_to, 'Employee', $notification_title, $notification_message, $notification_link);

    // Also notify the employee who raised it
    $emp_title = "Ticket Approved & Assigned";
    $emp_msg = "Your ticket has been approved and assigned to {$emp_name}.";
    createNotification($request['employee_id'], 'Employee', $emp_title, $emp_msg, $notification_link);

    echo json_encode(['success' => true]);

} catch (Throwable $t) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if (ob_get_length()) ob_clean();
    echo json_encode(['success' => false, 'message' => 'System error: ' . $t->getMessage()]);
}
?>
