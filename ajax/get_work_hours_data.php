<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$emp_id = $_GET['emp_id'] ?? null;
$period = $_GET['period'] ?? 'week'; // day, week, month

// Security: If employee is logged in, they can ONLY see their own data
if (isEmployeeLoggedIn() && !isAdminLoggedIn()) {
    $emp_id = $_SESSION['emp_id'];
}

if (!$emp_id) {
    echo json_encode(['success' => false, 'message' => 'Employee ID is required']);
    exit;
}

try {
    $data = [];
    $labels = [];
    $sql = "";
    $params = ['emp_id' => $emp_id];

    if ($period == 'day') {
        $sql = "SELECT HOUR(clock_in) as hr, 
                       GREATEST(0, SUM(CASE 
                           WHEN clock_out IS NULL THEN TIMESTAMPDIFF(SECOND, clock_in, CURRENT_TIME)
                           WHEN clock_out < clock_in THEN TIMESTAMPDIFF(SECOND, clock_in, clock_out) + 86400
                           ELSE TIMESTAMPDIFF(SECOND, clock_in, clock_out)
                       END) - SUM(COALESCE(idle_minutes, 0) * 60)) as total_seconds 
                FROM attendance 
                WHERE emp_id_fk = :emp_id AND date = CURDATE()
                GROUP BY hr ORDER BY hr ASC";
    } elseif ($period == 'week') {
        $sql = "SELECT DATE_FORMAT(date, '%a') as label_name, date as label, 
                       GREATEST(0, SUM(CASE 
                           WHEN clock_out IS NULL AND date = CURDATE() THEN TIMESTAMPDIFF(SECOND, clock_in, CURRENT_TIME)
                           WHEN clock_out IS NULL THEN 0
                           WHEN clock_out < clock_in THEN TIMESTAMPDIFF(SECOND, clock_in, clock_out) + 86400
                           ELSE TIMESTAMPDIFF(SECOND, clock_in, clock_out)
                       END) - SUM(COALESCE(idle_minutes, 0) * 60)) as total_seconds 
                FROM attendance 
                WHERE emp_id_fk = :emp_id AND date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                GROUP BY date ORDER BY date ASC";
    } elseif ($period == 'month') {
        $sql = "SELECT DATE_FORMAT(date, '%d %b') as label_name, date as label, 
                       GREATEST(0, SUM(CASE 
                           WHEN clock_out IS NULL AND date = CURDATE() THEN TIMESTAMPDIFF(SECOND, clock_in, CURRENT_TIME)
                           WHEN clock_out IS NULL THEN 0
                           WHEN clock_out < clock_in THEN TIMESTAMPDIFF(SECOND, clock_in, clock_out) + 86400
                           ELSE TIMESTAMPDIFF(SECOND, clock_in, clock_out)
                       END) - SUM(COALESCE(idle_minutes, 0) * 60)) as total_seconds 
                FROM attendance 
                WHERE emp_id_fk = :emp_id AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                GROUP BY date ORDER BY date ASC";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (isset($_GET['mode']) && $_GET['mode'] === 'calendar') {
        $events = [];
        foreach ($results as $row) {
            $events[] = [
                'date' => $row['label'],
                'hours' => round($row['total_seconds'] / 3600, 1)
            ];
        }
        echo json_encode(['success' => true, 'events' => $events]);
        exit;
    }

    foreach ($results as $row) {
        if ($period == 'day') {
            $h = $row['hr'];
            $ampm = ($h >= 12) ? 'PM' : 'AM';
            $h = ($h % 12 == 0) ? 12 : $h % 12;
            $labels[] = $h . ' ' . $ampm;
        } else {
            $labels[] = $row['label_name'];
        }
        $data[] = round($row['total_seconds'] / 3600, 2); 
    }

    echo json_encode([
        'success' => true,
        'labels' => $labels,
        'data' => $data
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
