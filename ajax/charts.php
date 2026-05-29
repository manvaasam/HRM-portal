<?php
// ajax/charts.php - Chart data endpoints
require_once '../includes/db.php';
header('Content-Type: application/json');

$type = $_GET['type'] ?? '';

switch ($type) {
    case 'dept':
        $data = $pdo->query("
            SELECT d.name, COUNT(e.id) as count
            FROM departments d
            LEFT JOIN employees e ON e.dept_id = d.id AND e.status = 'Active'
            GROUP BY d.id, d.name
        ")->fetchAll();
        echo json_encode([
            'labels' => array_column($data, 'name'),
            'values' => array_column($data, 'count'),
        ]);
        break;

    default:
        echo json_encode([]);
}
?>
