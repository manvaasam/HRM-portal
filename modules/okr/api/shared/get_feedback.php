<?php
// modules/okr/api/shared/get_feedback.php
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

$objective_id = isset($_GET['objective_id']) ? (int)$_GET['objective_id'] : 0;

if ($objective_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Valid objective_id is required.']);
    exit();
}

// Fetch the objective to check authorization
$stmt = $pdo->prepare("SELECT assigned_to FROM objectives WHERE id = ?");
$stmt->execute([$objective_id]);
$objective = $stmt->fetch();

if (!$objective) {
    echo json_encode(['success' => false, 'message' => 'Objective not found.']);
    exit();
}

$assigned_to = $objective['assigned_to'];
$current_emp_id = $is_employee ? $_SESSION['emp_id'] : 0;

$authorized = false;
if ($is_admin) {
    $authorized = true;
} else if ($is_employee) {
    if ($assigned_to == $current_emp_id) {
        $authorized = true; // Employee viewing their own objective feedback
    } else if (isManagerOf($current_emp_id, $assigned_to)) {
        $authorized = true; // Manager viewing their reportee's objective feedback
    }
}

if (!$authorized) {
    echo json_encode(['success' => false, 'message' => 'You are not authorized to view this feedback.']);
    exit();
}

// Fetch feedback joined with user details
$sql = "
    SELECT 
        f.id, f.feedback_by_type, f.feedback_by_id, f.feedback_type, f.feedback_text, f.created_at,
        CASE 
            WHEN f.feedback_by_type = 'admin' THEN 'Admin'
            ELSE CONCAT(e.first_name, ' ', e.last_name)
        END as provider_name,
        CASE
            WHEN f.feedback_by_type = 'admin' THEN 'https://ui-avatars.com/api/?name=Admin&background=0D8ABC&color=fff&size=40'
            ELSE CONCAT('https://ui-avatars.com/api/?name=', REPLACE(CONCAT(e.first_name, ' ', e.last_name), ' ', '+'), '&background=1e8731&color=fff&size=40')
        END as provider_avatar,
        CASE
            WHEN f.feedback_by_type = 'employee' AND e.is_manager = 1 THEN 'Manager'
            WHEN f.feedback_by_type = 'employee' AND e.is_top_level = 1 THEN 'Boss'
            WHEN f.feedback_by_type = 'employee' THEN 'Employee'
            ELSE 'Administrator'
        END as provider_role
    FROM okr_feedback f
    LEFT JOIN employees e ON f.feedback_by_type = 'employee' AND f.feedback_by_id = e.id
    WHERE f.objective_id = ?
    ORDER BY f.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$objective_id]);
$feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);

$current_user_type = $is_admin ? 'admin' : 'employee';
$current_user_id = $is_admin ? $_SESSION['admin_id'] : $_SESSION['emp_id'];

foreach ($feedbacks as &$f) {
    if ($is_admin) {
        $f['can_delete'] = true; // Admin can delete any feedback
    } else {
        // Employees can only delete their own feedback
        $f['can_delete'] = ($f['feedback_by_type'] === 'employee' && (int)$f['feedback_by_id'] === (int)$current_user_id);
    }
}

echo json_encode(['success' => true, 'feedbacks' => $feedbacks]);
