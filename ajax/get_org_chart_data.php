<?php
// ajax/get_org_chart_data.php - Fetch employee hierarchy for Org Chart
ob_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

// Get all active employees with their basic info
$stmt = $pdo->query("
    SELECT 
        e.id, 
        e.first_name, 
        e.last_name, 
        e.emp_id, 
        e.reporting_manager_id as pid,
        e.is_top_level,
        d.name as dept,
        des.name as desig
    FROM employees e
    LEFT JOIN departments d ON e.dept_id = d.id
    LEFT JOIN designations des ON e.desig_id = des.id
    WHERE e.status = 'Active'
");
$employees = $stmt->fetchAll();

// Map data
$data = [];
foreach ($employees as $emp) {
    $fullName = sanitize($emp['first_name'] . ' ' . $emp['last_name']);
    $node = [
        'id'    => (int)$emp['id'],
        'name'  => $fullName,
        'title' => sanitize($emp['desig'] ?? 'Employee'),
        'dept'  => sanitize($emp['dept'] ?? '—'),
        'img'   => "https://ui-avatars.com/api/?name=" . urlencode($fullName) . "&background=1e8731&color=fff",
        'is_top' => (int)$emp['is_top_level']
    ];
    
    // If they have a manager, set PID. 
    // If no manager but NOT top level, they are 'Unassigned'
    if ($emp['pid']) {
        $node['pid'] = (int)$emp['pid'];
    } elseif ($emp['is_top_level'] == 0) {
        $node['pid'] = 'unassigned'; // Special virtual parent
    }
    
    $data[] = $node;
}

// Add the virtual 'Unassigned' node if there are unassigned employees
$hasUnassigned = false;
foreach ($data as $n) if (isset($n['pid']) && $n['pid'] === 'unassigned') { $hasUnassigned = true; break; }

if ($hasUnassigned) {
    $data[] = [
        'id'    => 'unassigned',
        'name'  => 'Unassigned / Floating Staff',
        'title' => 'Awaiting Manager Assignment',
        'dept'  => 'System',
        'img'   => "https://ui-avatars.com/api/?name=U&background=eee&color=888"
    ];
}

ob_clean();
echo json_encode($data);
exit();
?>
