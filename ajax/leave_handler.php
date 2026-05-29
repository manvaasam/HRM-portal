<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/mailer.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

if ($action === 'update_status') {
    $leave_id = (int)$_POST['leave_id'];
    $status = $_POST['status'];

    if (!$leave_id || !in_array($status, ['Approved', 'Rejected'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid data.']);
        exit();
    }

    // Fetch the employee whose leave is being updated
    $leave_stmt = $pdo->prepare("SELECT emp_id_fk FROM leaves WHERE id = ?");
    $leave_stmt->execute([$leave_id]);
    $leave_emp_id = $leave_stmt->fetchColumn();

    if (!$leave_emp_id) {
        echo json_encode(['success' => false, 'message' => 'Leave request not found.']);
        exit();
    }

    $is_authorized = false;
    $updater_name = 'the administrator';
    if (isAdminLoggedIn()) {
        $is_authorized = true;
    } elseif (isEmployeeLoggedIn() && isManager() && isManagerOf($_SESSION['emp_id'], $leave_emp_id)) {
        $is_authorized = true;
        // Fetch manager's name for notification
        $mgr_stmt = $pdo->prepare("SELECT CONCAT(first_name, ' ', last_name) FROM employees WHERE id = ?");
        $mgr_stmt->execute([$_SESSION['emp_id']]);
        $updater_name = $mgr_stmt->fetchColumn() . ' (Manager)';
    }

    if (!$is_authorized) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
        exit();
    }

    $stmt = $pdo->prepare("UPDATE leaves SET status = ? WHERE id = ?");
    if ($stmt->execute([$status, $leave_id])) {
        // If approved, sync with attendance table
        if ($status === 'Approved') {
            $leave_stmt = $pdo->prepare("SELECT * FROM leaves WHERE id = ?");
            $leave_stmt->execute([$leave_id]);
            $leave_data = $leave_stmt->fetch();

            $current_date = new DateTime($leave_data['start_date']);
            $end_dt = new DateTime($leave_data['end_date']);
            $end_dt->modify('+1 day'); // Include end date in loop

            $attendance_status = ($leave_data['leave_type'] === 'Work From Home') ? 'WFH' : 'On Leave';

            while ($current_date < $end_dt) {
                $date_str = $current_date->format('Y-m-d');
                
                // Check if already exists
                $check = $pdo->prepare("SELECT id FROM attendance WHERE emp_id_fk = ? AND date = ?");
                $check->execute([$leave_data['emp_id_fk'], $date_str]);
                
                if ($check->fetch()) {
                    $pdo->prepare("UPDATE attendance SET status = ? WHERE emp_id_fk = ? AND date = ?")
                        ->execute([$attendance_status, $leave_data['emp_id_fk'], $date_str]);
                } else {
                    $pdo->prepare("INSERT INTO attendance (emp_id_fk, date, status) VALUES (?, ?, ?)")
                        ->execute([$leave_data['emp_id_fk'], $date_str, $attendance_status]);
                }
                $current_date->modify('+1 day');
            }
        }

        // Notify Employee
        $notif_stmt = $pdo->prepare("SELECT emp_id_fk, leave_type FROM leaves WHERE id = ?");
        $notif_stmt->execute([$leave_id]);
        $leave_meta = $notif_stmt->fetch();
        if ($leave_meta) {
            createNotification(
                $leave_meta['emp_id_fk'], 
                'Employee', 
                "Leave $status", 
                "Your $leave_meta[leave_type] request has been $status by $updater_name.",
                'employee/apply-leave'
            );
        }

        // --- EMAIL AUTOMATION: Notify Employee ---
        $emp_data_stmt = $pdo->prepare("SELECT e.email, e.first_name, e.last_name, l.leave_type, l.start_date, l.end_date 
                                       FROM leaves l 
                                       JOIN employees e ON l.emp_id_fk = e.id 
                                       WHERE l.id = ?");
        $emp_data_stmt->execute([$leave_id]);
        $emp_data = $emp_data_stmt->fetch();

        if ($emp_data && !empty($emp_data['email'])) {
            $subject = "Leave Request " . $status;
            $body = "
                <div style='font-family: Arial, sans-serif; color: #333;'>
                    <h2>Leave Request Update</h2>
                    <p>Hi <b>{$emp_data['first_name']}</b>,</p>
                    <p>Your request for <b>{$emp_data['leave_type']}</b> from <b>{$emp_data['start_date']}</b> to <b>{$emp_data['end_date']}</b> has been <b>$status</b>.</p>
                    <p>Please check your dashboard for more details.</p>
                    <br>
                    <p>Regards,<br>HR Team</p>
                </div>";
            sendEmail($emp_data['email'], $subject, $body);
        }

        echo json_encode(['success' => true, 'message' => "Request $status and synced with attendance!"]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update request status.']);
    }
} elseif ($action === 'apply') {
    requireEmployee();
    $emp_id_fk = $_SESSION['emp_id'];
    $leave_type = sanitize($_POST['leave_type']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $reason = sanitize($_POST['reason']);

    if (!$leave_type || !$start_date || !$end_date || !$reason) {
        echo json_encode(['success' => false, 'message' => 'Please fill all fields.']);
        exit();
    }

    $stmt = $pdo->prepare("SELECT * FROM leave_types WHERE name = ? AND status = 'Active'");
    $stmt->execute([$leave_type]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Invalid leave type selected.']);
        exit();
    }

    // Calculate Days
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $total_days = $start->diff($end)->days + 1;

    // Use Carry-Forward logic for available leaves
    $available_paid = getAvailableLeaves($emp_id_fk);
    
    $paid_to_assign = min($total_days, $available_paid);
    $lop_to_assign = $total_days - $paid_to_assign;
    $is_paid_status = ($paid_to_assign > 0) ? 1 : 0;

    $stmt = $pdo->prepare("INSERT INTO leaves (emp_id_fk, leave_type, start_date, end_date, reason, status, is_paid, paid_days, lop_days) VALUES (?, ?, ?, ?, ?, 'Pending', ?, ?, ?)");
    if ($stmt->execute([$emp_id_fk, $leave_type, $start_date, $end_date, $reason, $is_paid_status, $paid_to_assign, $lop_to_assign])) {
        // Notify Admins
        $admins = $pdo->query("SELECT id FROM admins")->fetchAll();
        foreach ($admins as $admin) {
            createNotification(
                $admin['id'], 
                'Admin', 
                'New Leave Application', 
                "A new $leave_type request ($total_days days) has been submitted.",
                'admin/leaves'
            );
        }

        // --- EMAIL AUTOMATION: Notify Admins ---
        $emp_name_stmt = $pdo->prepare("SELECT first_name, last_name FROM employees WHERE id = ?");
        $emp_name_stmt->execute([$emp_id_fk]);
        $emp_name = $emp_name_stmt->fetch();
        $full_name = $emp_name['first_name'] . ' ' . $emp_name['last_name'];

        $admin_emails = $pdo->query("SELECT email FROM admins WHERE email IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($admin_emails as $admin_email) {
            $subject = "New Leave Application - $full_name";
            $body = "
                <div style='font-family: Arial, sans-serif; color: #333;'>
                    <h2>New Leave Request Received</h2>
                    <p>Hi Admin,</p>
                    <p><b>$full_name</b> has applied for <b>$leave_type</b>.</p>
                    <p><b>Duration:</b> $start_date to $end_date ($total_days days)</p>
                    <p><b>Reason:</b> $reason</p>
                    <p>Please log in to the HR portal to review this request.</p>
                </div>";
            sendEmail($admin_email, $subject, $body);
        }

        echo json_encode(['success' => true, 'message' => 'Leave application submitted! ' . ($lop_to_assign > 0 ? "Note: $lop_to_assign day(s) will be Loss of Pay." : "")]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to submit leave application.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
?>
