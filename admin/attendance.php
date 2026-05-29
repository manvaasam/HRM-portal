<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$dept_id = isset($_GET['dept']) ? (int)$_GET['dept'] : 0;

// Fetch departments
$departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();

// Fetch employees and their attendance for the selected date
$sql = "SELECT e.id, e.emp_id, e.first_name, e.last_name, d.name as dept_name, e.current_status,
               a.status as att_status, a.clock_in, a.clock_out, a.idle_minutes, a.id as att_id, a.work_summary
        FROM employees e
        LEFT JOIN departments d ON e.dept_id = d.id
        LEFT JOIN attendance a ON e.id = a.emp_id_fk AND a.date = ?
        WHERE e.status = 'Active'";

$params = [$date];

if ($dept_id > 0) {
    $sql .= " AND e.dept_id = ?";
    $params[] = $dept_id;
}

$sql .= " ORDER BY e.first_name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$attendance_data = $stmt->fetchAll();

include_once '../includes/header.php';
?>

<style>
table td,
table th {
    white-space: nowrap;
}

</style>

<div class="page-header">
    <div>
        <h1>Attendance Management</h1>
        <p style="color:#888; margin-top:5px; font-size:0.9rem;">Mark and view daily attendance</p>
    </div>
</div>

<!-- Filters -->
<div class="card-table" style="margin-bottom:20px; padding:20px;">
    <form method="GET" class="flex-responsive">
        <div class="form-group" style="margin-bottom:0;">
            <label style="margin-bottom:5px;">Select Date</label>
            <input type="date" name="date" value="<?= $date ?>" class="form-input" onchange="this.form.submit()">
        </div>
        <div class="form-group" style="margin-bottom:0;">
            <label style="margin-bottom:5px;">Department</label>
            <select name="dept" class="form-input" onchange="this.form.submit()" style="min-width:180px;">
                <option value="0">All Departments</option>
                <?php foreach ($departments as $dept): ?>
                <option value="<?= $dept['id'] ?>" <?= $dept_id == $dept['id'] ? 'selected' : '' ?>><?= sanitize($dept['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
</div>

<!-- Attendance Table -->
<div class="card-table">
    <div class="table-header">
        <h3 style="font-size:1rem; font-weight:600; color:#422b22;">Daily Log: <?= date('d M Y', strtotime($date)) ?></h3>
        <div style="display:flex; gap:10px;">
             <span class="badge badge-present">Present: <?= count(array_filter($attendance_data, fn($x) => $x['att_status'] == 'Present')) ?></span>
             <span class="badge badge-absent">Absent: <?= count(array_filter($attendance_data, fn($x) => $x['att_status'] == 'Absent')) ?></span>
        </div>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Dept</th>
                    <th>Status</th>
                    <th>Punch In</th>
                    <th>Idle Time</th>
                    <th>Effective Work</th>
                    <th>Punch Out</th>
                    <th>Work Summary</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($attendance_data as $row): ?>
                <tr>
                    <td>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <span class="status-indicator bg-<?= str_replace(' ', '-', $row['current_status'] ?? 'Offline') ?>" style="width:10px; height:10px; border-radius:50%; border:2px solid #fff; box-shadow:0 0 5px rgba(0,0,0,0.1); display:inline-block;"></span>
                            <div style="font-weight:600;"><?= sanitize($row['first_name'] . ' ' . $row['last_name']) ?></div>
                        </div>
                        <div style="font-size:0.8rem; color:#888; padding-left:18px;"><?= sanitize($row['emp_id']) ?></div>
                    </td>
                    <td><?= sanitize($row['dept_name'] ?? '—') ?></td>
                    <td>
                        <?php if ($row['att_status']): ?>
                            <?php 
                            $badge_class = '';
                            switch($row['att_status']) {
                                case 'Present': $badge_class = 'badge-present'; break;
                                case 'Absent': $badge_class = 'badge-absent'; break;
                                case 'Late': $badge_class = 'badge-pending'; break;
                                case 'On Leave': $badge_class = 'badge-pending'; break;
                                case 'WFH': $badge_class = 'badge-present'; break;
                            }
                            ?>
                            <span class="badge <?= $badge_class ?>"><?= $row['att_status'] ?></span>
                        <?php else: ?>
                            <span style="color:#ccc; font-style:italic; font-size:0.85rem;">Not Marked</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $row['clock_in'] ? date('h:i A', strtotime($row['clock_in'])) : '—' ?></td>
                    <td style="color:#e67e22; font-weight:500;">
                        <?php
                        $display_idle = $row['idle_minutes'] ?? 0;
                        if ($row['clock_in'] && $row['clock_out']) {
                            $start = new DateTime($row['clock_in']);
                            $end = new DateTime($row['clock_out']);
                            $total_diff = $start->diff($end);
                            $total_minutes = ($total_diff->h * 60) + $total_diff->i;
                            $display_idle = min((int)$display_idle, $total_minutes);
                        }
                        if ($display_idle > 0) {
                            $h = floor($display_idle / 60);
                            $m = $display_idle % 60;
                            echo $h > 0 ? "{$h}h {$m}m" : "{$m}m";
                        } else {
                            echo '—';
                        }
                        ?>
                    </td>
                    <td style="font-weight:700; color:#1e8731;">
                        <?php
                        if ($row['clock_in'] && $row['clock_out']) {
                            $start = new DateTime($row['clock_in']);
                            $end = new DateTime($row['clock_out']);
                            $total_diff = $start->diff($end);
                            $total_minutes = ($total_diff->h * 60) + $total_diff->i;
                            $effective_minutes = max(0, $total_minutes - (int)($row['idle_minutes'] ?? 0));
                            
                            $h = floor($effective_minutes / 60);
                            $m = $effective_minutes % 60;
                            echo "{$h}h {$m}m";
                        } elseif ($row['clock_in']) {
                            echo '<span style="color:#f57f17; font-size:0.8rem;"><i class="fas fa-spinner fa-spin"></i> Working</span>';
                        } else {
                            echo '—';
                        }
                        ?>
                    </td>
                    <td><?= $row['clock_out'] ? date('h:i A', strtotime($row['clock_out'])) : '—' ?></td>
                    <td>
                        <?php if ($row['work_summary']): ?>
                            <div style="max-width: 150px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-size: 0.85rem; color: #666;">
                                <?= sanitize($row['work_summary']) ?>
                            </div>
                            <button class="btn-link" data-summary="<?= htmlspecialchars($row['work_summary']) ?>" onclick="viewSummary(this.getAttribute('data-summary'))" style="padding:3px 8px; font-size:0.75rem; color:#1e8731; border:1px solid #1e8731; border-radius:4px; background:#f0fdf4; cursor:pointer; margin-top:5px; font-weight:600; transition:all 0.2s;">View Full</button>
                        <?php else: ?>
                            <span style="color:#ccc; font-style:italic; font-size:0.8rem;">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <button class="btn btn-outline" style="padding:5px 10px; font-size:0.8rem;" 
                                onclick="markAttendance(<?= $row['id'] ?>, '<?= $date ?>', '<?= $row['att_status'] ?>')">
                            <i class="fas fa-edit"></i> Update
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Attendance Modal -->
<div class="modal-overlay" id="attendanceModal">
    <div class="modal" style="max-width:400px;">
        <div class="modal-header">
            <h3>Update Attendance</h3>
            <button class="modal-close" onclick="closeModal('attendanceModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="attendanceForm">
                <input type="hidden" name="emp_id" id="att_emp_id">
                <input type="hidden" name="date" id="att_date">
                
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="att_status_select" class="form-input">
                        <option value="Present">Present</option>
                        <option value="Absent">Absent</option>
                        <option value="Late">Late</option>
                        <option value="On Leave">On Leave</option>
                        <option value="WFH">Work From Home</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Punch In (Optional)</label>
                    <input type="time" name="clock_in" id="att_clock_in" class="form-input">
                </div>
                <div class="form-group">
                    <label>Punch Out (Optional)</label>
                    <input type="time" name="clock_out" id="att_clock_out" class="form-input">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('attendanceModal')">Cancel</button>
            <button class="btn btn-primary" onclick="submitAttendance()">Save Changes</button>
        </div>
    </div>
</div>

<script>
function markAttendance(empId, date, currentStatus) {
    $('#att_emp_id').val(empId);
    $('#att_date').val(date);
    if (currentStatus) {
        $('#att_status_select').val(currentStatus);
    }
    openModal('attendanceModal');
}

function viewSummary(text) {
    $('#summaryViewContent').text(text);
    openModal('summaryViewModal');
}

function submitAttendance() {
    const formData = $('#attendanceForm').serialize();
    $.ajax({
        url: ajaxUrl('ajax/attendance_handler'),
        type: 'POST',
        data: formData,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showToast(response.message);
                closeModal('attendanceModal');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(response.message, 'error');
            }
        }
    });
}
</script>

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

<?php include_once '../includes/footer.php'; ?>
