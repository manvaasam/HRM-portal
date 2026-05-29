<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
if (!isAdminLoggedIn() && !isEmployeeLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // emp_id resolution: Priority to session if employee is logged in
    $emp_id = 0;
    if (isEmployeeLoggedIn()) {
        $emp_id = (int)$_SESSION['emp_id'];
    }
    
    // Admin can override emp_id
    if (isAdminLoggedIn() && !empty($_POST['emp_id'])) {
        $emp_id = (int)$_POST['emp_id'];
    }

    $date = !empty($_POST['date']) ? $_POST['date'] : date('Y-m-d');
    $status = $_POST['status'] ?? 'Present';
    $clock_in = !empty($_POST['clock_in']) ? $_POST['clock_in'] : null;
    $clock_out = !empty($_POST['clock_out']) ? $_POST['clock_out'] : null;

    // If clocking in/out, use current server time if not provided
    if ($_POST['action'] === 'ClockIn' && !$clock_in) {
        $clock_in = date('H:i:s');
        
        // Auto-Late Logic
        $shift_stmt = $pdo->prepare("
            SELECT s.start_time 
            FROM employee_shifts es
            JOIN shifts s ON es.shift_id_fk = s.id
            WHERE es.emp_id_fk = ?
        ");
        $shift_stmt->execute([$emp_id]);
        $shift = $shift_stmt->fetch();

        if ($shift) {
            // 15 minutes grace period
            $grace_time = date('H:i:s', strtotime($shift['start_time'] . ' +15 minutes'));
            if ($clock_in > $grace_time) {
                $status = 'Late';
            }
        }
    }
    if ($_POST['action'] === 'ClockOut' && !$clock_out) $clock_out = date('H:i:s');


    if (!$emp_id || !$date || !$status) {
        echo json_encode(['success' => false, 'message' => 'Required fields missing.']);
        exit();
    }

    // Check if attendance already exists for this employee on this date
    $stmt = $pdo->prepare("SELECT id FROM attendance WHERE emp_id_fk = ? AND date = ?");
    $stmt->execute([$emp_id, $date]);
    $existing = $stmt->fetch();

    if ($existing) {
        // Update
        if ($_POST['action'] === 'ClockIn') {
            $updateStmt = $pdo->prepare("UPDATE attendance SET status = ?, clock_in = ? WHERE id = ?");
            $success = $updateStmt->execute([$status, $clock_in, $existing['id']]);

            // Set status to Active on punch in
            $pdo->prepare("UPDATE employees SET current_status = 'Active', status_changed_at = CURRENT_TIMESTAMP WHERE id = ?")
                ->execute([$emp_id]);
        } elseif ($_POST['action'] === 'ClockOut') {
            $work_summary = $_POST['work_summary'] ?? '';
            
            if (empty(trim($work_summary))) {
                echo json_encode(['success' => false, 'message' => 'Work summary is required for punch-out.']);
                exit();
            }

            if (strlen(trim($work_summary)) < 10) {
                echo json_encode(['success' => false, 'message' => 'Please enter meaningful work details (min 10 characters).']);
                exit();
            }

            // Calculate total hours
            $total_hours = 0;
            $checkStmt = $pdo->prepare("SELECT clock_in FROM attendance WHERE id = ?");
            $checkStmt->execute([$existing['id']]);
            $att = $checkStmt->fetch();
            
            if ($att && $att['clock_in']) {
                $start = strtotime($date . ' ' . $att['clock_in']);
                $end = strtotime($date . ' ' . $clock_out);
                if ($end < $start) {
                    // Handle overnight shift if end time is numerically less than start time
                    $end = strtotime($date . ' ' . $clock_out . ' +1 day');
                }
                $diff = $end - $start;
                $total_hours = round($diff / 3600, 2); // Convert to hours with 2 decimal places

                // IDLE RECONCILIATION: If user was 'Away' or 'Offline' at punch out time, count the remainder
                $eStmt = $pdo->prepare("SELECT current_status, status_changed_at FROM employees WHERE id = ?");
                $eStmt->execute([$emp_id]);
                $eRow = $eStmt->fetch();
                if ($eRow && in_array($eRow['current_status'], ['Away', 'Offline'])) {
                    $sStart = strtotime($eRow['status_changed_at']);
                    $sEnd = time();
                    $sDiffMins = floor(($sEnd - $sStart) / 60);
                    if ($sDiffMins > 0) {
                        $pdo->prepare("UPDATE attendance SET idle_minutes = idle_minutes + ? WHERE id = ?")
                            ->execute([$sDiffMins, $existing['id']]);
                    }
                }
            }

            $updateStmt = $pdo->prepare("UPDATE attendance SET status = ?, clock_out = ?, work_summary = ?, total_hours = ? WHERE id = ?");
            $success = $updateStmt->execute([$status, $clock_out, $work_summary, $total_hours, $existing['id']]);
            
            // Set status to Offline on punch out
            $pdo->prepare("UPDATE employees SET current_status = 'Offline', status_changed_at = CURRENT_TIMESTAMP WHERE id = ?")
                ->execute([$emp_id]);
        } else {
            // General update (Admin) - only update if provided
            $updateStmt = $pdo->prepare("UPDATE attendance SET status = ?, clock_in = COALESCE(?, clock_in), clock_out = COALESCE(?, clock_out) WHERE id = ?");
            $success = $updateStmt->execute([$status, $clock_in, $clock_out, $existing['id']]);
        }
    } else {
        // Insert
        $insertStmt = $pdo->prepare("INSERT INTO attendance (emp_id_fk, date, status, clock_in, clock_out) VALUES (?, ?, ?, ?, ?)");
        $success = $insertStmt->execute([$emp_id, $date, $status, $clock_in, $clock_out]);
    }

    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Attendance updated successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error updating attendance.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>
