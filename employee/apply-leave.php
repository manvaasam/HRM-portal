<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireEmployee();

$emp_id = $_SESSION['emp_id'];

// Fetch employee's leave history
$stmt = $pdo->prepare("
    SELECT * FROM leaves 
    WHERE emp_id_fk = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$emp_id]);
$leaves = $stmt->fetchAll();

// Fetch Upcoming Holidays for reference
$hol_stmt = $pdo->query("SELECT * FROM holidays WHERE date >= CURDATE() ORDER BY date ASC LIMIT 5");
$upcoming_holidays = $hol_stmt->fetchAll();

// Fetch Leave Types (seed defaults if missing)
ensureDefaultLeaveTypes();
$type_stmt = $pdo->query("SELECT name FROM leave_types WHERE status = 'Active' ORDER BY name ASC");
$leave_types = $type_stmt->fetchAll();
if (empty($leave_types)) {
    $leave_types = [
        ['name' => 'Casual Leave'],
        ['name' => 'Sick Leave'],
        ['name' => 'Exam Leave'],
    ];
}

// Fetch Current Month Balance (for LOP display)
$bal_stmt = $pdo->prepare("SELECT SUM(lop_days) as lop FROM leaves WHERE emp_id_fk = ? AND status = 'Approved' AND MONTH(start_date) = MONTH(CURDATE()) AND YEAR(start_date) = YEAR(CURDATE())");
$bal_stmt->execute([$emp_id]);
$balance = $bal_stmt->fetch();
$lop_used = $balance['lop'] ?: 0;

// Use Carry-Forward logic for available leaves
$paid_left = getAvailableLeaves($emp_id);

include_once '../includes/header.php';
?>

<div class="page-header">
    <h1>Apply for Leave</h1>
    <p style="color:#888; margin-top:5px; font-size:0.9rem;">Submit a new leave request or track your application status</p>
</div>

<style>
/* Responsive layout for Apply Leave page */
.leave-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 25px;
    align-items: start;
}
.date-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}
.balance-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
}
.card-table {
    overflow-x: auto;
}
@media (max-width: 768px) {
    .leave-grid {
        grid-template-columns: 1fr;
    }
    .date-grid {
        grid-template-columns: 1fr;
    }
    .balance-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<!-- Balance Cards -->
<div class="balance-grid" style="margin-bottom: 25px;">
    <div class="card" style="padding: 15px; background: #e8f5e9; border: 1px solid #c8e6c9;">
        <div style="font-size: 0.75rem; color: #1e8731; font-weight: 700; text-transform: uppercase;">Available leave</div>
        <div style="font-size: 1.5rem; font-weight: 800; color: #1e8731;"><?= $paid_left ?> Day</div>
    </div>
    <div class="card" style="padding: 15px; background: #ffebee; border: 1px solid #ffcdd2;">
        <div style="font-size: 0.75rem; color: #d32f2f; font-weight: 700; text-transform: uppercase;">LOP Days (Month)</div>
        <div style="font-size: 1.5rem; font-weight: 800; color: #d32f2f;"><?= $lop_used ?> Days</div>
    </div>
</div>

<div style="display:flex; flex-direction:column; gap:30px;">
    <div class="leave-grid">
        <!-- Leave Application Form -->
        <div class="card" style="padding:25px; width: 100%; margin:0;">
            <h3 style="font-size:1.1rem; font-weight:600; margin-bottom:20px; color:#422b22;">New Application</h3>
            <form id="dedicatedLeaveForm">
                <input type="hidden" name="action" value="apply">
                <div class="form-group">
                    <label>Leave Type *</label>
                    <select name="leave_type" class="form-input" required>
                        <option value="">-- Select Type --</option>
                        <?php foreach($leave_types as $lt): ?>
                            <option value="<?= sanitize($lt['name']) ?>"><?= sanitize($lt['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="date-grid">
                    <div class="form-group">
                        <label>Start Date *</label>
                        <input type="date" name="start_date" class="form-input" required min="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label>End Date *</label>
                        <input type="date" name="end_date" class="form-input" required min="<?= date('Y-m-d') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Reason *</label>
                    <textarea name="reason" class="form-input" rows="4" placeholder="Describe why you need leave..." required></textarea>
                </div>
                <div style="margin-top:20px;">
                    <button type="button" class="btn btn-primary" id="submitLeaveBtn" onclick="submitLeaveRequest()" style="width:100%; justify-content:center; padding:12px;">
                        <i class="fas fa-paper-plane"></i> Submit Application
                    </button>
                </div>
            </form>
        </div>

        <!-- Holiday Reference Panel -->
        <div class="card" style="padding:20px;">
            <h3 style="font-size:0.95rem; font-weight:700; color:#422b22; margin-bottom:15px; display:flex; align-items:center; gap:8px;">
                <i class="fas fa-calendar-alt" style="color:#1e8731;"></i> Upcoming Holidays
            </h3>
            <div style="display:flex; flex-direction:column; gap:12px;">
                <?php if(empty($upcoming_holidays)): ?>
                    <p style="color:#999; font-size:0.85rem; text-align:center;">No upcoming holidays.</p>
                <?php endif; ?>
                <?php foreach($upcoming_holidays as $h): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; padding-bottom:8px; border-bottom:1px solid #f8f8f8;">
                    <div>
                        <div style="font-weight:600; font-size:0.85rem; color:#333;"><?= sanitize($h['name']) ?></div>
                        <div style="font-size:0.7rem; color:#888;"><?= date('D, d M', strtotime($h['date'])) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <a href="<?= url('employee/holidays') ?>" style="display:block; margin-top:15px; font-size:0.8rem; color:#1e8731; text-align:center; text-decoration:none; font-weight:600;">View Full List</a>
        </div>
    </div>

    <!-- Leave History Table -->
    <div class="card-table">
        <div class="table-header">
            <h3 style="font-size:1rem; font-weight:600; color:#422b22;">My Leave History</h3>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Date Range</th>
                    <th>Reason</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>

                <?php foreach ($leaves as $leave): ?>
                <tr>
                    <td><div style="font-weight:600;"><?= sanitize($leave['leave_type']) ?></div></td>
                    <td>
                        <div style="font-size:0.9rem; color:#444;">
                            <?= date('d M Y', strtotime($leave['start_date'])) ?> - <?= date('d M Y', strtotime($leave['end_date'])) ?>
                        </div>
                        <small style="color:#888;"><?= round((strtotime($leave['end_date']) - strtotime($leave['start_date'])) / (60 * 60 * 24)) + 1 ?> Days</small>
                    </td>
                    <td>
                        <div class="description-cell" onclick="viewReason('<?= addslashes(sanitize($leave['reason'])) ?>')" title="Click to view full reason">
                            <?= sanitize($leave['reason']) ?>
                        </div>
                    </td>
                    <td>
                        <?php 
                        $status_class = '';
                        switch($leave['status']) {
                            case 'Approved': $status_class = 'badge-present'; break;
                            case 'Rejected': $status_class = 'badge-absent'; break;
                            case 'Pending': $status_class = 'badge-pending'; break;
                        }
                        ?>
                        <span class="badge <?= $status_class ?>"><?= $leave['status'] ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function submitLeaveRequest() {
    const form = document.getElementById('dedicatedLeaveForm');
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    const btn = $('#submitLeaveBtn');
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Submitting...');

    $.ajax({
        url: ajaxUrl('ajax/leave_handler'),
        type: 'POST',
        data: $(form).serialize(),
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showToast(response.message);
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(response.message, 'error');
                btn.prop('disabled', false).html('<i class="fas fa-paper-plane"></i> Submit Application');
            }
        },
        error: function() {
            showToast('Server error occurred.', 'error');
            btn.prop('disabled', false).html('<i class="fas fa-paper-plane"></i> Submit Application');
        }
    });
}

function viewReason(text) {
    $('#reasonText').text(text);
    $('#viewReasonModal').css('display', 'flex');
}

function closeReasonModal() {
    $('#viewReasonModal').hide();
}
</script>

<!-- View Reason Modal -->
<div id="viewReasonModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center;">
    <div class="modal-content" style="background:#fff; padding:25px; border-radius:12px; width:100%; max-width:500px; box-shadow:0 10px 40px rgba(0,0,0,0.2);">
        <h3 style="margin-top:0;">Leave Reason Details</h3>
        <div id="reasonText" style="font-size:0.95rem; color:#444; line-height:1.6; max-height:300px; overflow-y:auto; padding:10px; background:#f9f9f9; border-radius:8px; margin-top:15px;"></div>
        <div style="margin-top:20px; text-align:right;">
            <button class="btn btn-primary" onclick="closeReasonModal()">Close</button>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>
