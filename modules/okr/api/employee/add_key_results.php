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
$objective_id = intval($_POST['objective_id'] ?? 0);
$key_results = $_POST['key_results'] ?? [];
$deadlines = $_POST['deadlines'] ?? [];

if ($objective_id <= 0 || empty($key_results)) {
    echo json_encode(['success' => false, 'message' => 'Objective ID and key results are required.']);
    exit;
}

try {
    // Security check: Verify objective assignee reports to this manager
    $check = $pdo->prepare("
        SELECT 1 FROM objectives o
        JOIN employees e ON o.assigned_to = e.id
        WHERE o.id = ? AND e.reporting_manager_id = ? AND e.status = 'Active'
    ");
    $check->execute([$objective_id, $manager_id]);
    if (!$check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized. Objective not found or assigned to unauthorized employee.']);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO key_results (objective_id, title, deadline) VALUES (?, ?, ?)");
    $count = 0;
    foreach ($key_results as $index => $kr) {
        $kr_title = trim($kr);
        $kr_deadline = !empty($deadlines[$index]) ? $deadlines[$index] : null;
        if (!empty($kr_title)) {
            $stmt->execute([$objective_id, $kr_title, $kr_deadline]);
            $count++;
        }
    }

    echo json_encode(['success' => true, 'message' => "$count key result(s) added successfully."]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed: ' . $e->getMessage()]);
}
?>
