<?php
/**
 * cron/daily_attendance_report.php
 * This script should be run via a Cron Job or Task Scheduler daily (e.g., at 8:00 PM).
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/mailer.php';

// 1. Get Today's Date
$today = date('Y-m-d');
$today_formatted = date('d M Y');

echo "Starting Daily Attendance Report for $today...\n";

// 2. Fetch all Active Employees
$emp_stmt = $pdo->query("SELECT id, emp_id, first_name, last_name, email FROM employees WHERE status = 'Active'");
$employees = $emp_stmt->fetchAll();

// 3. Fetch Attendance for Today
$att_stmt = $pdo->prepare("SELECT * FROM attendance WHERE date = ?");
$att_stmt->execute([$today]);
$attendance_records = [];
foreach ($att_stmt->fetchAll() as $row) {
    $attendance_records[$row['emp_id_fk']] = $row;
}

// 4. Fetch Admins
$admin_stmt = $pdo->query("SELECT full_name, email FROM admins WHERE email IS NOT NULL");
$admins = $admin_stmt->fetchAll();

if (empty($admins)) {
    echo "Warning: No admins found with an email address. Summary report will not be sent to Admin.\n";
}

// 5. Prepare Admin Report Table
$admin_table_rows = "";
$summary = ['Present' => 0, 'Absent' => 0, 'Late' => 0, 'Total' => count($employees)];

// 6. Process each Employee
foreach ($employees as $emp) {
    $emp_id = $emp['id'];
    $name = $emp['first_name'] . ' ' . $emp['last_name'];
    $to_email = $emp['email'];
    
    $status = 'Absent';
    $clock_in = '—';
    $clock_out = '—';
    $work_summary = '—';
    
    if (isset($attendance_records[$emp_id])) {
        $record = $attendance_records[$emp_id];
        $status = $record['status'];
        $clock_in = $record['clock_in'] ? date('h:i A', strtotime($record['clock_in'])) : '—';
        $clock_out = $record['clock_out'] ? date('h:i A', strtotime($record['clock_out'])) : '—';
        $work_summary = $record['work_summary'] ?? '—';
    }
    
    // Update summary counts
    if (isset($summary[$status])) {
        $summary[$status]++;
    } else {
        $summary['Absent']++; // Default if not found
    }
    
    // Add to Admin Table
    $status_color = ($status === 'Present') ? '#1e8731' : (($status === 'Late') ? '#f29900' : '#d93025');
    $admin_table_rows .= "
        <tr style='border-bottom: 1px solid #eee;'>
            <td style='padding: 10px;'><b>$name</b><br><small style='color:#888;'>{$emp['emp_id']}</small></td>
            <td style='padding: 10px;'><span style='color: $status_color; font-weight: bold;'>$status</span></td>
            <td style='padding: 10px;'>$clock_in / $clock_out</td>
            <td style='padding: 10px; font-size: 12px; color: #666;'>$work_summary</td>
        </tr>";
        
    // 7. Send Employee Email
    $emp_subject = "Daily Attendance Confirmation - $today_formatted";
    $emp_body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; border: 1px solid #eee; border-radius: 10px; overflow: hidden;'>
            <div style='background: #1e8731; padding: 20px; text-align: center; color: white;'>
                <h2 style='margin: 0;'>Attendance Confirmed</h2>
            </div>
            <div style='padding: 25px; color: #444;'>
                <p>Hi <b>$name</b>,</p>
                <p>Your attendance for today (<b>$today_formatted</b>) has been recorded:</p>
                <div style='background: #f9f9f9; padding: 15px; border-radius: 8px;'>
                    <p><b>Status:</b> <span style='color: $status_color; font-weight: bold;'>$status</span></p>
                    <p><b>Time:</b> $clock_in - $clock_out</p>
                </div>
                <p style='font-size: 0.9rem; color: #777; margin-top: 20px;'>If you see any error, please contact HR.</p>
            </div>
        </div>";
        
    // Send email
    $result = sendEmail($to_email, $emp_subject, $emp_body);
    echo $result ? "Email sent to $name\n" : "Failed to send email to $name\n";
}

// 8. Send Admin Report
foreach ($admins as $admin) {
    $admin_name = $admin['full_name'];
    $admin_to = $admin['email'];
    
    $admin_subject = "Daily Attendance Summary - $today_formatted";
    $admin_body = "
        <div style='font-family: Arial, sans-serif; max-width: 800px; border: 1px solid #eee; border-radius: 10px; overflow: hidden;'>
            <div style='background: #2c3e50; padding: 20px; text-align: center; color: white;'>
                <h2 style='margin: 0;'>Daily Attendance Summary</h2>
                <p style='margin: 5px 0 0 0; opacity: 0.8;'>$today_formatted</p>
            </div>
            <div style='padding: 25px;'>
                <div style='display: flex; gap: 10px; margin-bottom: 20px;'>
                    <div style='flex: 1; background: #e6f4ea; padding: 10px; text-align: center; border-radius: 5px;'>
                        <b style='color: #1e8731; font-size: 1.2rem;'>{$summary['Present']}</b><br><small>Present</small>
                    </div>
                    <div style='flex: 1; background: #fef7e0; padding: 10px; text-align: center; border-radius: 5px;'>
                        <b style='color: #f29900; font-size: 1.2rem;'>{$summary['Late']}</b><br><small>Late</small>
                    </div>
                    <div style='flex: 1; background: #fce8e8; padding: 10px; text-align: center; border-radius: 5px;'>
                        <b style='color: #d93025; font-size: 1.2rem;'>{$summary['Absent']}</b><br><small>Absent</small>
                    </div>
                </div>
                
                <table width='100%' cellpadding='0' cellspacing='0' style='border-collapse: collapse;'>
                    <thead>
                        <tr style='background: #f4f4f4; text-align: left;'>
                            <th style='padding: 10px;'>Employee</th>
                            <th style='padding: 10px;'>Status</th>
                            <th style='padding: 10px;'>Time</th>
                            <th style='padding: 10px;'>Summary</th>
                        </tr>
                    </thead>
                    <tbody>
                        $admin_table_rows
                    </tbody>
                </table>
            </div>
        </div>";
        
    // Send email
    $result = sendEmail($admin_to, $admin_subject, $admin_body);
    echo $result ? "Summary report sent to Admin: $admin_name\n" : "Failed to send summary report to Admin\n";
}

echo "Daily report process complete.\n";
?>
