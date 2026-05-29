<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Debug: Log every request attempt
file_put_contents(__DIR__ . '/idle_debug.log', date('Y-m-d H:i:s') . " - Request received. Session: " . json_encode($_SESSION) . "\n", FILE_APPEND);

header('Content-Type: application/json');

if (!isEmployeeLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$emp_id = $_SESSION['emp_id'];
$mins = isset($_POST['minutes']) ? (int)$_POST['minutes'] : 1;

if ($mins <= 0) $mins = 1;

try {
    // Log the request for debugging
    $log = date('Y-m-d H:i:s') . " - Emp: $emp_id - Mins: $mins\n";
    file_put_contents(__DIR__ . '/idle_debug.log', $log, FILE_APPEND);

    // Fetch the active attendance record and member status
    $stmt = $pdo->prepare("SELECT a.clock_in, a.idle_minutes, e.current_status 
                           FROM attendance a 
                           JOIN employees e ON a.emp_id_fk = e.id 
                           WHERE a.emp_id_fk = ? AND a.date = CURDATE() AND a.clock_out IS NULL");
    $stmt->execute([$emp_id]);
    $att = $stmt->fetch();
    
    $affected = 0;
    if ($att) {
        $current_idle = (int)($att['idle_minutes'] ?? 0);
        $new_idle = $current_idle + $mins;
        
        // IF the user is manually set to Away/Offline, we ALWAYS count this as idle time
        // And we update the checkpoint (status_changed_at) so the status_handler doesn't double count
        if ($att['current_status'] !== 'Active') {
            $pdo->prepare("UPDATE employees SET status_changed_at = CURRENT_TIMESTAMP WHERE id = ?")
                ->execute([$emp_id]);
        }
        
        // Safety cap: idle minutes can never exceed the total minutes elapsed since they clocked in today
        if (!empty($att['clock_in'])) {
            $clock_in_time = strtotime(date('Y-m-d') . ' ' . $att['clock_in']);
            $now = time();
            $total_elapsed_seconds = max(0, $now - $clock_in_time);
            $total_elapsed_mins = floor($total_elapsed_seconds / 60);
            
            if ($new_idle > $total_elapsed_mins) {
                $new_idle = $total_elapsed_mins;
            }
        }
        
        $stmt = $pdo->prepare("UPDATE attendance SET idle_minutes = ? WHERE emp_id_fk = ? AND date = CURDATE() AND clock_out IS NULL");
        $stmt->execute([$new_idle, $emp_id]);
        $affected = $stmt->rowCount();
    }
    
    file_put_contents(__DIR__ . '/idle_debug.log', "Rows affected: $affected\n", FILE_APPEND);
    echo json_encode(['success' => true, 'affected' => $affected, 'new_idle' => $new_idle]);
} catch (Exception $e) {
    file_put_contents(__DIR__ . '/idle_debug.log', "Error: " . $e->getMessage() . "\n", FILE_APPEND);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
