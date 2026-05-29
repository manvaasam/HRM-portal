<?php
// modules/support_requests/api/get_requests.php
header('Content-Type: application/json');
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$status = trim($_GET['status'] ?? '');
$category = trim($_GET['category'] ?? '');
$priority = trim($_GET['priority'] ?? '');
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT sr.*, 
           CONCAT(e.first_name, ' ', e.last_name) as employee_name,
           e.emp_id as employee_code,
           CONCAT(m.first_name, ' ', m.last_name) as manager_name
    FROM support_requests sr
    JOIN employees e ON sr.employee_id = e.id
    LEFT JOIN employees m ON sr.manager_id = m.id
    WHERE 1=1
";
$params = [];

// Scoping access based on role
if (isAdminLoggedIn()) {
    // Admin has full access to all requests
} else {
    // Employee
    $emp_id = $_SESSION['emp_id'];
    if (isManager()) {
        // Manager can see requests raised by themselves OR by their direct reports
        $sql .= " AND (sr.employee_id = ? OR sr.manager_id = ?)";
        $params[] = $emp_id;
        $params[] = $emp_id;
    } else {
        // Normal employee can only see requests raised by themselves
        $sql .= " AND sr.employee_id = ?";
        $params[] = $emp_id;
    }
}

// Applying filters
if (!empty($status)) {
    $sql .= " AND sr.status = ?";
    $params[] = $status;
}
if (!empty($category)) {
    $sql .= " AND sr.category = ?";
    $params[] = $category;
}
if (!empty($priority)) {
    $sql .= " AND sr.priority = ?";
    $params[] = $priority;
}
if (!empty($search)) {
    $sql .= " AND (sr.request_code LIKE ? OR sr.title LIKE ? OR CONCAT(e.first_name, ' ', e.last_name) LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$sql .= " ORDER BY sr.created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'requests' => $requests]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to fetch requests: ' . $e->getMessage()]);
}
?>
