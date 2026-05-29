<?php
// modules/support_requests/api/create_request.php
header('Content-Type: application/json');
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

// Verify employee is logged in
if (!isEmployeeLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$employee_id = $_SESSION['emp_id'];
$title = trim($_POST['title'] ?? '');
$category = trim($_POST['category'] ?? '');
$priority = trim($_POST['priority'] ?? 'Medium');
$description = trim($_POST['description'] ?? '');

if (empty($title) || empty($category) || empty($description)) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}

// Allowed priorities
if (!in_array($priority, ['Low', 'Medium', 'High'])) {
    $priority = 'Medium';
}

try {
    // 1. Get Employee details (Reporting Manager)
    $emp_stmt = $pdo->prepare("SELECT first_name, last_name, reporting_manager_id FROM employees WHERE id = ?");
    $emp_stmt->execute([$employee_id]);
    $employee = $emp_stmt->fetch();
    
    if (!$employee) {
        echo json_encode(['success' => false, 'message' => 'Employee details not found.']);
        exit;
    }
    
    $manager_id = $employee['reporting_manager_id'] ?: null;
    $emp_full_name = $employee['first_name'] . ' ' . $employee['last_name'];

    // 2. Generate a simple, professional Request Code (Format: REG###)
    $total_stmt = $pdo->query("SELECT COUNT(*) FROM support_requests");
    $total_count = (int)$total_stmt->fetchColumn();
    $sequence = str_pad($total_count + 1, 3, '0', STR_PAD_LEFT);
    $request_code = "REG{$sequence}";

    // 3. Begin Transaction
    $pdo->beginTransaction();

    // 4. Insert support request
    $stmt = $pdo->prepare("
        INSERT INTO support_requests (request_code, employee_id, manager_id, title, category, priority, description, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')
    ");
    $stmt->execute([$request_code, $employee_id, $manager_id, $title, $category, $priority, $description]);
    $request_id = $pdo->lastInsertId();

    // 5. Insert initial chat message (the request description)
    $msg_stmt = $pdo->prepare("
        INSERT INTO support_request_messages (request_id, sender_id, sender_type, message) 
        VALUES (?, ?, 'employee', ?)
    ");
    $msg_stmt->execute([$request_id, $employee_id, $description]);

    $pdo->commit();

    // 6. Send System Notifications
    $notification_title = "New Support Request: {$request_code}";
    $notification_message = "{$emp_full_name} raised a request: '{$title}' ({$category} - {$priority})";
    $notification_link = "modules/support_requests/shared/view_request?id={$request_id}";

    // A. Notify Manager if assigned
    if ($manager_id) {
        createNotification($manager_id, 'Employee', $notification_title, $notification_message, $notification_link);
    }

    // B. Notify All Admins
    $admins_stmt = $pdo->query("SELECT id FROM admins");
    $admins = $admins_stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($admins as $admin_id) {
        createNotification($admin_id, 'Admin', $notification_title, $notification_message, $notification_link);
    }

    echo json_encode(['success' => true, 'message' => 'Support request submitted successfully.', 'request_id' => $request_id]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'An error occurred while creating request: ' . $e->getMessage()]);
}
?>
