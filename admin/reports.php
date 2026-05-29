<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

// Filters
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year  = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$type  = isset($_GET['type']) ? $_GET['type'] : 'attendance';

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    if ($type === 'attendance') {
        $stmt = $pdo->prepare("
            SELECT e.emp_id, e.first_name, e.last_name, d.name as department,
                   SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) as present_days,
                   SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) as absent_days,
                   SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) as late_days
            FROM employees e
            LEFT JOIN attendance a ON e.id = a.emp_id_fk AND MONTH(a.date) = ? AND YEAR(a.date) = ?
            LEFT JOIN departments d ON e.dept_id = d.id
            WHERE e.status = 'Active'
            GROUP BY e.id, d.name
        ");
        $stmt->execute([$month, $year]);
        $rows = $stmt->fetchAll();

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="attendance_summary_' . $year . '_' . $month . '.csv"');
        $f = fopen('php://output', 'w');
        fputcsv($f, ['Emp ID', 'Name', 'Department', 'Present', 'Absent', 'Late']);
        foreach ($rows as $row) {
            fputcsv($f, [$row['emp_id'], $row['first_name'].' '.$row['last_name'], $row['department'], $row['present_days'], $row['absent_days'], $row['late_days']]);
        }
        fclose($f);
        exit();
    } elseif ($type === 'detailed') {
        $stmt = $pdo->prepare("
            SELECT a.date, e.emp_id, e.first_name, e.last_name, a.clock_in, a.clock_out, a.work_summary
            FROM attendance a
            JOIN employees e ON a.emp_id_fk = e.id
            WHERE MONTH(a.date) = ? AND YEAR(a.date) = ?
            ORDER BY a.date DESC, e.first_name ASC
        ");
        $stmt->execute([$month, $year]);
        $rows = $stmt->fetchAll();

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="detailed_attendance_' . $year . '_' . $month . '.csv"');
        $f = fopen('php://output', 'w');
        fputcsv($f, ['Date', 'Emp ID', 'Name', 'Punch In', 'Punch Out', 'Work Summary']);
        foreach ($rows as $row) {
            fputcsv($f, [$row['date'], $row['emp_id'], $row['first_name'].' '.$row['last_name'], $row['clock_in'], $row['clock_out'], $row['work_summary']]);
        }
        fclose($f);
        exit();
    } elseif ($type === 'leave') {
        $stmt = $pdo->prepare("
            SELECT e.emp_id, e.first_name, e.last_name, l.leave_type, l.start_date, l.end_date, l.status
            FROM leaves l
            JOIN employees e ON l.emp_id_fk = e.id
            WHERE MONTH(l.start_date) = ? AND YEAR(l.start_date) = ?
            ORDER BY l.created_at DESC
        ");
        $stmt->execute([$month, $year]);
        $rows = $stmt->fetchAll();

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="leave_report_' . $year . '_' . $month . '.csv"');
        $f = fopen('php://output', 'w');
        fputcsv($f, ['Emp ID', 'Name', 'Leave Type', 'Start Date', 'End Date', 'Status']);
        foreach ($rows as $row) {
            fputcsv($f, [$row['emp_id'], $row['first_name'].' '.$row['last_name'], $row['leave_type'], $row['start_date'], $row['end_date'], $row['status']]);
        }
        fclose($f);
        exit();
    }
}

// Summary data for display
$att_summary = $pdo->prepare("
    SELECT e.emp_id, e.first_name, e.last_name, d.name as department,
           SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) as present_days,
           SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) as absent_days,
           SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) as late_days
    FROM employees e
    LEFT JOIN attendance a ON e.id = a.emp_id_fk AND MONTH(a.date) = ? AND YEAR(a.date) = ?
    LEFT JOIN departments d ON e.dept_id = d.id
    WHERE e.status = 'Active'
    GROUP BY e.id, d.name
    ORDER BY e.first_name
");
$att_summary->execute([$month, $year]);
$attendance_report = $att_summary->fetchAll();

$leave_summary = $pdo->prepare("
    SELECT e.emp_id, e.first_name, e.last_name, l.leave_type, l.start_date, l.end_date, l.status
    FROM leaves l
    JOIN employees e ON l.emp_id_fk = e.id
    WHERE MONTH(l.start_date) = ? AND YEAR(l.start_date) = ?
    ORDER BY l.created_at DESC
");
$leave_summary->execute([$month, $year]);
$leave_report = $leave_summary->fetchAll();

$months_list = ['January','February','March','April','May','June','July','August','September','October','November','December'];

include_once '../includes/header.php';
?>

<div class="page-header" style="display:flex; justify-content:space-between; align-items:center;">
    <div>
        <h1>Reports</h1>
        <p style="color:#888; margin-top:5px; font-size:0.9rem;">Generate and export monthly summaries</p>
    </div>
</div>

<!-- Filter Bar -->
<div class="card-table" style="margin-bottom:20px; padding:20px;">
    <form method="GET" style="display:flex; flex-wrap:wrap; gap:15px; align-items:flex-end;">
        <div>
            <label style="font-size:0.85rem; font-weight:600; color:#444; display:block; margin-bottom:6px;">Report Type</label>
            <div style="display:flex; gap:8px;">
                <a href="?type=attendance&month=<?= $month ?>&year=<?= $year ?>" class="btn <?= $type === 'attendance' ? 'btn-primary' : 'btn-outline' ?>" style="padding:8px 16px;">Summary</a>
                <a href="?type=detailed&month=<?= $month ?>&year=<?= $year ?>" class="btn <?= $type === 'detailed' ? 'btn-primary' : 'btn-outline' ?>" style="padding:8px 16px;">Detailed Log</a>
                <a href="?type=leave&month=<?= $month ?>&year=<?= $year ?>" class="btn <?= $type === 'leave' ? 'btn-primary' : 'btn-outline' ?>" style="padding:8px 16px;">Leave</a>
            </div>
        </div>
        <div>
            <label style="font-size:0.85rem; font-weight:600; color:#444; display:block; margin-bottom:6px;">Month</label>
            <select name="month" class="form-input" style="padding:9px 14px;" onchange="this.form.submit()">
                <?php foreach ($months_list as $i => $m): ?>
                <option value="<?= $i+1 ?>" <?= $month == $i+1 ? 'selected' : '' ?>><?= $m ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label style="font-size:0.85rem; font-weight:600; color:#444; display:block; margin-bottom:6px;">Year</label>
            <select name="year" class="form-input" style="padding:9px 14px;" onchange="this.form.submit()">
                <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
                <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <input type="hidden" name="type" value="<?= $type ?>">
        <a href="?type=<?= $type ?>&month=<?= $month ?>&year=<?= $year ?>&export=csv" class="btn btn-outline" style="padding:9px 16px;">
            <i class="fas fa-download"></i> Export CSV
        </a>
    </form>
</div>

<?php if ($type === 'attendance'): ?>
<!-- Attendance Report -->
<div class="card-table">
    <div class="table-header">
        <h3 style="font-size:1rem; font-weight:600; color:#422b22;">Attendance Report — <?= $months_list[$month-1] ?> <?= $year ?></h3>
    </div>
    <table>
        <thead>
            <tr>
                <th>Emp ID</th>
                <th>Employee</th>
                <th>Department</th>
                <th style="text-align:center;">Present</th>
                <th style="text-align:center;">Absent</th>
                <th style="text-align:center;">Late</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($attendance_report)): ?>
            <tr><td colspan="6" style="text-align:center; color:#999; padding:30px;">No data for selected period.</td></tr>
            <?php endif; ?>
            <?php foreach ($attendance_report as $row): ?>
            <tr>
                <td><span style="font-family:monospace; background:#f0f4f0; padding:3px 8px; border-radius:5px; font-size:0.85rem;"><?= sanitize($row['emp_id']) ?></span></td>
                <td style="font-weight:600;"><?= sanitize($row['first_name'] . ' ' . $row['last_name']) ?></td>
                <td><?= sanitize($row['department'] ?? '—') ?></td>
                <td style="text-align:center;"><span class="badge badge-present"><?= $row['present_days'] ?></span></td>
                <td style="text-align:center;"><span class="badge badge-absent"><?= $row['absent_days'] ?></span></td>
                <td style="text-align:center;"><span class="badge badge-pending"><?= $row['late_days'] ?></span></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php elseif ($type === 'detailed'): ?>
<!-- Detailed Attendance Log -->
<?php
$stmt = $pdo->prepare("
    SELECT a.date, e.emp_id, e.first_name, e.last_name, a.clock_in, a.clock_out, a.work_summary, a.status
    FROM attendance a
    JOIN employees e ON a.emp_id_fk = e.id
    WHERE MONTH(a.date) = ? AND YEAR(a.date) = ?
    ORDER BY a.date DESC, e.first_name ASC
");
$stmt->execute([$month, $year]);
$detailed_logs = $stmt->fetchAll();
?>
<div class="card-table">
    <div class="table-header">
        <h3 style="font-size:1rem; font-weight:600; color:#422b22;">Detailed Attendance Log — <?= $months_list[$month-1] ?> <?= $year ?></h3>
    </div>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Employee</th>
                <th>Punch In</th>
                <th>Punch Out</th>
                <th>Status</th>
                <th>Work Summary</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($detailed_logs)): ?>
            <tr><td colspan="6" style="text-align:center; color:#999; padding:30px;">No detailed records found for the selected period.</td></tr>
            <?php endif; ?>
            <?php foreach ($detailed_logs as $log): ?>
            <tr>
                <td><?= date('d M Y', strtotime($log['date'])) ?></td>
                <td>
                    <div style="font-weight:600;"><?= sanitize($log['first_name'].' '.$log['last_name']) ?></div>
                    <div style="font-size:0.75rem; color:#888;"><?= sanitize($log['emp_id']) ?></div>
                </td>
                <td><?= $log['clock_in'] ? date('h:i A', strtotime($log['clock_in'])) : '—' ?></td>
                <td><?= $log['clock_out'] ? date('h:i A', strtotime($log['clock_out'])) : '—' ?></td>
                <td><span class="badge <?= $log['status'] === 'Present' ? 'badge-present' : 'badge-pending' ?>"><?= $log['status'] ?></span></td>
                <td>
                    <?php if (!empty($log['work_summary'])): ?>
                        <div style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-size: 0.85rem; color: #666;">
                            <?= sanitize($log['work_summary']) ?>
                        </div>
                        <button class="btn-link" data-summary="<?= htmlspecialchars($log['work_summary']) ?>" onclick="viewSummary(this.getAttribute('data-summary'))" style="padding:3px 8px; font-size:0.75rem; color:#1e8731; border:1px solid #1e8731; border-radius:4px; background:#f0fdf4; cursor:pointer; margin-top:5px; font-weight:600; transition:all 0.2s;">View Full</button>
                    <?php else: ?>
                        <span style="color:#ccc; font-style:italic; font-size:0.8rem;">—</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php else: ?>
<!-- Leave Report -->
<div class="card-table">
    <div class="table-header">
        <h3 style="font-size:1rem; font-weight:600; color:#422b22;">Leave Report — <?= $months_list[$month-1] ?> <?= $year ?></h3>
    </div>
    <table>
        <thead>
            <tr>
                <th>Emp ID</th>
                <th>Employee</th>
                <th>Leave Type</th>
                <th>Duration</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($leave_report)): ?>
            <tr><td colspan="5" style="text-align:center; color:#999; padding:30px;">No leaves for selected period.</td></tr>
            <?php endif; ?>
            <?php foreach ($leave_report as $row): ?>
            <tr>
                <td><span style="font-family:monospace; background:#f0f4f0; padding:3px 8px; border-radius:5px; font-size:0.85rem;"><?= sanitize($row['emp_id']) ?></span></td>
                <td style="font-weight:600;"><?= sanitize($row['first_name'] . ' ' . $row['last_name']) ?></td>
                <td><?= sanitize($row['leave_type']) ?></td>
                <td style="font-size:0.85rem;"><?= date('d M', strtotime($row['start_date'])) ?> – <?= date('d M Y', strtotime($row['end_date'])) ?></td>
                <td>
                    <?php 
                    $badge = ['Approved' => 'badge-present', 'Rejected' => 'badge-absent', 'Pending' => 'badge-pending'][$row['status']] ?? 'badge-pending';
                    ?>
                    <span class="badge <?= $badge ?>"><?= $row['status'] ?></span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- View Summary Modal -->
<div class="modal-overlay" id="summaryViewModal">
    <div class="modal" style="max-width:450px;">
        <div class="modal-header">
            <h3>Work Summary</h3>
            <button class="modal-close" onclick="closeModal('summaryViewModal')">&times;</button>
        </div>
        <div class="modal-body" id="summaryViewContent" style="padding:20px; line-height:1.6; color:#444; white-space: pre-wrap; max-height: 60vh; overflow-y: auto;">
            <!-- Summary will be injected here -->
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" onclick="closeModal('summaryViewModal')">Close</button>
        </div>
    </div>
</div>

<script>
function viewSummary(text) {
    $('#summaryViewContent').text(text);
    openModal('summaryViewModal');
}
</script>

<?php include_once '../includes/footer.php'; ?>
