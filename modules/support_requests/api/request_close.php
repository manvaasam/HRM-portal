<?php
header('Content-Type: application/json');
require_once dirname(__DIR__, 3) . '/includes/db.php';
require_once dirname(__DIR__, 3) . '/includes/auth.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid method.']);
    exit;
}

$request_id = (int)($_POST['request_id'] ?? 0);

if (!$request_id) {
    echo json_encode(['success' => false, 'message' => 'Missing request ID.']);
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

    $emp_id = $_SESSION['emp_id'];
    if ($request['assigned_to'] != $emp_id && !isAdminLoggedIn()) {
         echo json_encode(['success' => false, 'message' => 'Only the assigned agent or admin can request closure.']);
         exit;
    }

    $pdo->beginTransaction();

    $update_stmt = $pdo->prepare("UPDATE support_requests SET status = 'Close Requested' WHERE id = ?");
    $update_stmt->execute([$request_id]);

    $emp_stmt = $pdo->prepare("SELECT first_name, last_name FROM employees WHERE id = ?");
    $emp_stmt->execute([$emp_id]);
    $emp = $emp_stmt->fetch();
    $emp_name = $emp['first_name'] . ' ' . $emp['last_name'];

    $system_msg = "⚠️ System Alert: Assigned agent ({$emp_name}) has requested to close this ticket.";
    $system_msg_stmt = $pdo->prepare("INSERT INTO support_request_messages (request_id, sender_id, sender_type, message) VALUES (?, ?, 'employee', ?)");
    $system_msg_stmt->execute([$request_id, $emp_id, $system_msg]);

    $pdo->commit();

    // Create Notification for Admin
    $admins_stmt = $pdo->query("SELECT id FROM admins");
    $admins = $admins_stmt->fetchAll(PDO::FETCH_COLUMN);
    $notification_title = "Closure Requested: {$request['request_code']}";
    $notification_message = "Agent {$emp_name} requested to close '{$request['title']}'.";
    $notification_link = "modules/support_requests/shared/view_request?id={$request_id}";
    foreach ($admins as $admin_id) {
        createNotification($admin_id, 'Admin', $notification_title, $notification_message, $notification_link);
    }

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
