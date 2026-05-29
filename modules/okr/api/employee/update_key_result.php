<?php
// API: Employee — Update Key Result Status
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

if (!isEmployeeLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$kr_id = intval($_POST['key_result_id'] ?? 0);
$work_summary = trim($_POST['work_summary'] ?? '');

if ($kr_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid key result ID.']);
    exit;
}

if (empty($work_summary)) {
    echo json_encode(['success' => false, 'message' => 'Work summary is required.']);
    exit;
}

if (strlen($work_summary) < 5) {
    echo json_encode(['success' => false, 'message' => 'Enter meaningful work details (at least 5 characters).']);
    exit;
}

$emp_id = $_SESSION['emp_id'];

try {
    // Verify this key result belongs to an objective assigned to this employee
    $check = $pdo->prepare("
        SELECT kr.id, kr.status FROM key_results kr
        JOIN objectives o ON kr.objective_id = o.id
        WHERE kr.id = ? AND o.assigned_to = ?
    ");
    $check->execute([$kr_id, $emp_id]);
    $kr = $check->fetch();

    if (!$kr) {
        echo json_encode(['success' => false, 'message' => 'Access denied or key result not found.']);
        exit;
    }

    // Prevent duplicate completion
    if ($kr['status'] === 'completed') {
        echo json_encode(['success' => false, 'message' => 'Already completed.']);
        exit;
    }

    // Mark as completed
    $stmt = $pdo->prepare("UPDATE key_results SET status = 'completed', work_summary = ?, completed_at = NOW() WHERE id = ?");
    $stmt->execute([$work_summary, $kr_id]);

    echo json_encode(['success' => true, 'message' => 'Key result marked as completed!']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed: ' . $e->getMessage()]);
}
?>
