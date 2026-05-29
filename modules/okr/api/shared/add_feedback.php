<?php
// modules/okr/api/shared/add_feedback.php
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

$objective_id = (int)($_POST['objective_id'] ?? 0);
$feedback_type = sanitize($_POST['feedback_type'] ?? 'general');
$feedback_text = trim($_POST['feedback_text'] ?? '');

if ($objective_id <= 0 || empty($feedback_text)) {
    echo json_encode(['success' => false, 'message' => 'Objective ID and Feedback text are required.']);
    exit();
}

$valid_types = ['appreciation', 'correction', 'general'];
if (!in_array($feedback_type, $valid_types)) {
    $feedback_type = 'general';
}

$feedback_by_type = $is_admin ? 'admin' : 'employee';
$feedback_by_id = $is_admin ? $_SESSION['admin_id'] : $_SESSION['emp_id'];

// Check authorization to this objective
$stmt = $pdo->prepare("SELECT assigned_to, created_by, created_by_type FROM objectives WHERE id = ?");
$stmt->execute([$objective_id]);
$objective = $stmt->fetch();

if (!$objective) {
    echo json_encode(['success' => false, 'message' => 'Objective not found.']);
    exit();
}

$assigned_to = $objective['assigned_to'];

$authorized = false;
if ($is_admin) {
    $authorized = true;
} else if ($is_employee) {
    if ($assigned_to == $feedback_by_id) {
        $authorized = true; // Employee commenting on their own objective
    } else if (isManagerOf($feedback_by_id, $assigned_to)) {
        $authorized = true; // Manager commenting on their reportee's objective
    }
}

if (!$authorized) {
    echo json_encode(['success' => false, 'message' => 'You are not authorized to add feedback to this objective.']);
    exit();
}

// Insert feedback
$insert_stmt = $pdo->prepare("
    INSERT INTO okr_feedback (objective_id, feedback_by_type, feedback_by_id, feedback_type, feedback_text)
    VALUES (?, ?, ?, ?, ?)
");

try {
    $insert_stmt->execute([
        $objective_id,
        $feedback_by_type,
        $feedback_by_id,
        $feedback_type,
        $feedback_text
    ]);
    
    // Fetch the newly created feedback to return
    $new_id = $pdo->lastInsertId();
    echo json_encode(['success' => true, 'message' => 'Feedback added successfully.', 'feedback_id' => $new_id]);
} catch (PDOException $e) {
    error_log("Add OKR Feedback Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while adding feedback.']);
}
