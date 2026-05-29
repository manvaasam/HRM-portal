<?php
// modules/support_requests/api/update_status.php
header('Content-Type: application/json');
require_once dirname(__DIR__, 3) . '/includes/db.php';
require_once dirname(__DIR__, 3) . '/includes/auth.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$request_id = (int)($_POST['request_id'] ?? 0);
$status = trim($_POST['status'] ?? '');
$closure_notes = trim($_POST['closure_notes'] ?? '');

if (!$request_id || !in_array($status, ['Resolved', 'Approved'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters. Status must be Resolved or Approved.']);
    exit;
}

try {
    // 1. Fetch support request details
    $req_stmt = $pdo->prepare("SELECT * FROM support_requests WHERE id = ?");
    $req_stmt->execute([$request_id]);
    $request = $req_stmt->fetch();

    if (!$request) {
        echo json_encode(['success' => false, 'message' => 'Request not found.']);
        exit;
    }

    // 2. Authorization check: must be Admin OR the assigned Reporting Manager
    $authorized = false;
    $closed_by_id = null;
    $closed_by_type = null;
    $operator_name = '';

    if (isAdminLoggedIn()) {
        $authorized = true;
        $closed_by_id = $_SESSION['admin_id'];
        $closed_by_type = 'admin';
        
        $admin_stmt = $pdo->prepare("SELECT full_name FROM admins WHERE id = ?");
        $admin_stmt->execute([$closed_by_id]);
        $operator_name = $admin_stmt->fetchColumn() ?: 'Admin';
    } else {
        $emp_id = $_SESSION['emp_id'];
        if ($request['manager_id'] == $emp_id) {
            $authorized = true;
            $closed_by_id = $emp_id;
            $closed_by_type = 'employee';
            
            $emp_stmt = $pdo->prepare("SELECT first_name, last_name FROM employees WHERE id = ?");
            $emp_stmt->execute([$closed_by_id]);
            $emp_data = $emp_stmt->fetch();
            $operator_name = $emp_data['first_name'] . ' ' . $emp_data['last_name'] . ' (Manager)';
        }
    }

    if (!$authorized) {
        echo json_encode(['success' => false, 'message' => 'You do not have permission to resolve/approve this request. Only Admins and the Reporting Manager can close requests.']);
        exit;
    }

    // 3. Begin Transaction
    $pdo->beginTransaction();

    // 4. Update the support request
    $update_stmt = $pdo->prepare("
        UPDATE support_requests 
        SET status = ?, 
            closed_at = CURRENT_TIMESTAMP, 
            closed_by_id = ?, 
            closed_by_type = ?, 
            closure_notes = ? 
        WHERE id = ?
    ");
    $update_stmt->execute([$status, $closed_by_id, $closed_by_type, $closure_notes, $request_id]);

    // 5. Insert an automated system chat message showing closure info
    $system_msg = "⚠️ System Notification: Request marked as {$status} by {$operator_name}.";
    if (!empty($closure_notes)) {
        $system_msg .= "\nNotes: {$closure_notes}";
    }

    $system_msg_stmt = $pdo->prepare("
        INSERT INTO support_request_messages (request_id, sender_id, sender_type, message) 
        VALUES (?, ?, ?, ?)
    ");
    $system_msg_stmt->execute([$request_id, $closed_by_id, $closed_by_type, $system_msg]);

    $pdo->commit();

    // 6. Notify Employee of Request Closure
    $notification_title = "Support Request {$request['request_code']} {$status}";
    $notification_message = "Your request '{$request['title']}' was marked as {$status} by {$operator_name}.";
    $notification_link = "modules/support_requests/shared/view_request?id={$request_id}";

    createNotification($request['employee_id'], 'Employee', $notification_title, $notification_message, $notification_link);

    // Also notify manager if closed by admin, or notify admins if closed by manager
    if ($closed_by_type === 'admin') {
        if ($request['manager_id']) {
            createNotification($request['manager_id'], 'Employee', $notification_title, $notification_message, $notification_link);
        }
    } else {
        // Closed by Manager, notify all Admins
        $admins_stmt = $pdo->query("SELECT id FROM admins");
        $admins = $admins_stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($admins as $admin_id) {
            createNotification($admin_id, 'Admin', $notification_title, $notification_message, $notification_link);
        }
    }

    echo json_encode(['success' => true, 'message' => "Request successfully marked as {$status}."]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}
?>
