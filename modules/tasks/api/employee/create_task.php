<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isEmployeeLoggedIn() || !isManager()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$manager_id = $_SESSION['emp_id'];
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$priority = $_POST['priority'] ?? 'medium';
$due_date = $_POST['due_date'] ?? null;
$employee_ids = $_POST['employee_ids'] ?? [];

if (empty($title) || empty($employee_ids)) {
    echo json_encode(['success' => false, 'message' => 'Title and at least one employee are required.']);
    exit;
}

// Security Check: Verify all target employees report to this manager
foreach ($employee_ids as $emp_id) {
    if (!isManagerOf($manager_id, $emp_id)) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized assignment. You can only assign tasks to your direct reports.']);
        exit;
    }
}

try {
    $pdo->beginTransaction();

    // Insert task
    $stmt = $pdo->prepare("INSERT INTO tasks (title, description, priority, due_date, created_by, created_by_type) VALUES (?, ?, ?, ?, ?, 'employee')");
    $stmt->execute([$title, $description, $priority, $due_date ?: null, $manager_id]);
    $task_id = $pdo->lastInsertId();

    // Assign to employees
    $stmt_assign = $pdo->prepare("INSERT INTO task_assignments (task_id, employee_id, status) VALUES (?, ?, 'pending')");
    foreach ($employee_ids as $emp_id) {
        $stmt_assign->execute([$task_id, $emp_id]);
        
        // Notify employee
        createNotification(
            $emp_id,
            'Employee',
            'New Task Assigned',
            "Your manager has assigned you a new task: " . $title,
            'modules/tasks/employee/my_tasks'
        );
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Task created and assigned successfully.']);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Failed to create task: ' . $e->getMessage()]);
}
?>
