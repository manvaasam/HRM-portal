<?php
// modules/okr/api/shared/delete_feedback.php
require_once '../../../../includes/db.php';
require_once '../../../../includes/auth.php';

header('Content-Type: application/json');

// Check authentication
$is_admin = isAdminLoggedIn();
$is_employee = isEmployeeLoggedIn();

if (!$is_admin && !$is_employee) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$feedback_id = (int)($_POST['feedback_id'] ?? 0);

if ($feedback_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Valid feedback ID is required.']);
    exit();
}

// Fetch the feedback to check authorization
$stmt = $pdo->prepare("SELECT * FROM okr_feedback WHERE id = ?");
$stmt->execute([$feedback_id]);
$feedback = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$feedback) {
    echo json_encode(['success' => false, 'message' => 'Feedback not found.']);
    exit();
}

$authorized = false;
$current_user_type = $is_admin ? 'admin' : 'employee';
$current_user_id = $is_admin ? $_SESSION['admin_id'] : $_SESSION['emp_id'];

if ($is_admin) {
    $authorized = true; // Admin can delete any feedback
} else if ($is_employee) {
    // Employee can only delete their own feedback
    if ($feedback['feedback_by_type'] === 'employee' && (int)$feedback['feedback_by_id'] === (int)$current_user_id) {
        $authorized = true;
    }
}

if (!$authorized) {
    echo json_encode(['success' => false, 'message' => 'You are not authorized to delete this feedback.']);
    exit();
}

// Delete feedback
$del_stmt = $pdo->prepare("DELETE FROM okr_feedback WHERE id = ?");

try {
    $del_stmt->execute([$feedback_id]);
    echo json_encode(['success' => true, 'message' => 'Feedback deleted successfully.']);
} catch (PDOException $e) {
    error_log("Delete OKR Feedback Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while deleting feedback.']);
}
