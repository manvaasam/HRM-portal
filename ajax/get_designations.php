<?php
// ajax/get_designations.php - Fetch designations by department (for dynamic dropdown)
require_once '../includes/db.php';
header('Content-Type: application/json');

$dept_id = (int)($_GET['dept_id'] ?? 0);
if (!$dept_id) {
    echo json_encode([]);
    exit();
}

$stmt = $pdo->prepare("SELECT id, name FROM designations WHERE dept_id = ? ORDER BY name");
$stmt->execute([$dept_id]);
echo json_encode($stmt->fetchAll());
?>
