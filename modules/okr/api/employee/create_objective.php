<?php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isEmployeeLoggedIn() || !isManager()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$manager_id = $_SESSION['emp_id'];
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$deadline = $_POST['deadline'] ?? null;
$assigned_to = intval($_POST['assigned_to'] ?? 0);
$key_results = $_POST['key_results'] ?? [];
$kr_deadlines = $_POST['kr_deadlines'] ?? [];

if (empty($title) || $assigned_to <= 0) {
    echo json_encode(['success' => false, 'message' => 'Title and employee are required.']);
    exit;
}

// Security Check: Verify assignee reports to this manager
if (!isManagerOf($manager_id, $assigned_to)) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized assignment. You can only assign OKRs to your direct reports.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Insert objective
    $stmt = $pdo->prepare("INSERT INTO objectives (title, description, deadline, assigned_to, created_by, created_by_type) VALUES (?, ?, ?, ?, ?, 'employee')");
    $stmt->execute([$title, $description, $deadline ?: null, $assigned_to, $manager_id]);
    $objective_id = $pdo->lastInsertId();

    // Insert key results if provided
    if (!empty($key_results)) {
        $kr_stmt = $pdo->prepare("INSERT INTO key_results (objective_id, title, deadline) VALUES (?, ?, ?)");
        foreach ($key_results as $index => $kr) {
            $kr_title = trim($kr);
            $kr_deadline = !empty($kr_deadlines[$index]) ? $kr_deadlines[$index] : null;
            if (!empty($kr_title)) {
                $kr_stmt->execute([$objective_id, $kr_title, $kr_deadline]);
            }
        }
    }

    // Send notification
    createNotification(
        $assigned_to,
        'Employee',
        'New OKR Assigned',
        "Your manager has assigned you a new OKR: " . $title,
        'modules/okr/employee/my_objectives'
    );

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Objective created successfully!', 'id' => $objective_id]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Failed: ' . $e->getMessage()]);
}
?>
