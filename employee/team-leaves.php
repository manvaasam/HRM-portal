<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireEmployee();

if (!isManager()) {
    redirect('employee/dashboard');
}

$manager_id = $_SESSION['emp_id'];

// Fetch leave requests for direct reports
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'Pending';

$sql = "SELECT l.*, e.first_name, e.last_name, e.emp_id, d.name as dept_name
        FROM leaves l
        JOIN employees e ON l.emp_id_fk = e.id
        LEFT JOIN departments d ON e.dept_id = d.id
        WHERE e.reporting_manager_id = ? AND e.status = 'Active'";

$params = [$manager_id];
if ($status_filter != 'All') {
    $sql .= " AND l.status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY l.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$leaves = $stmt->fetchAll();

include_once '../includes/header.php';
?>

<div class="page-header flex-responsive" style="justify-content:space-between; align-items:center;">
    <div>
        <h1>Team Leave Requests</h1>
        <p style="color:#888; margin-top:5px; font-size:0.9rem;">Review and manage leave requests for your direct reports</p>
    </div>
</div>

<!-- Filters -->
<div class="card-table" style="margin-bottom:20px; padding:15px 20px; overflow-x: auto;">
    <form method="GET" style="display:flex; gap:15px; align-items:center;">
        <div style="display:flex; gap:10px; background:#f5f5f5; padding:5px; border-radius:10px; min-width: max-content;">
            <a href="?status=Pending" class="btn <?= $status_filter == 'Pending' ? 'btn-primary' : 'btn-outline' ?>" style="padding:8px 15px; border:none; font-size:0.85rem;">Pending</a>
            <a href="?status=Approved" class="btn <?= $status_filter == 'Approved' ? 'btn-primary' : 'btn-outline' ?>" style="padding:8px 15px; border:none; font-size:0.85rem;">Approved</a>
            <a href="?status=Rejected" class="btn <?= $status_filter == 'Rejected' ? 'btn-primary' : 'btn-outline' ?>" style="padding:8px 15px; border:none; font-size:0.85rem;">Rejected</a>
            <a href="?status=All" class="btn <?= $status_filter == 'All' ? 'btn-primary' : 'btn-outline' ?>" style="padding:8px 15px; border:none; font-size:0.85rem;">All</a>
        </div>
    </form>
</div>

<style>
    #teamLeavesTable td, #teamLeavesTable th { white-space: nowrap; vertical-align: middle; }
    .description-cell { max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; cursor: pointer; color: #1e8731; font-weight: 500; }
    .description-cell:hover { text-decoration: underline; }
</style>

<!-- Leaves Table -->
<div class="card-table">
    <div class="table-responsive">
        <table id="teamLeavesTable" class="no-auto-dt">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Leave Type</th>
                    <th>Payment</th>
                    <th>Duration</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($leaves)): ?>
                <tr class="empty-row">
                    <td colspan="7" style="text-align:center; color:#999; padding: 30px;">
                        No leave requests found matching this status.
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($leaves as $leave): ?>
                <tr>
                    <td>
                        <span style="font-weight:600;"><?= sanitize($leave['first_name'] . ' ' . $leave['last_name']) ?></span>
                        <small style="color:#888; margin-left:8px;">(<?= sanitize($leave['emp_id']) ?>)</small>
                    </td>
                    <td><?= sanitize($leave['leave_type']) ?></td>
                    <td>
                        <?php if ($leave['is_paid']): ?>
                            <span class="badge" style="background:#e8f5e9; color:#1e8731; border:1px solid #c8e6c9; font-size:0.7rem; display:inline-block;">PAID</span>
                        <?php else: ?>
                            <span class="badge" style="background:#fff3e0; color:#e65100; border:1px solid #ffe0b2; font-size:0.7rem; display:inline-block;">LOP</span>
                        <?php endif; ?>
                        <span style="font-size:0.7rem; color:#888; margin-left:5px; font-weight:700;">(P:<?= $leave['paid_days'] ?> L:<?= $leave['lop_days'] ?>)</span>
                    </td>
                    <td>
                        <span style="font-size:0.9rem; font-weight:600;"><?= date('d M', strtotime($leave['start_date'])) ?> - <?= date('d M Y', strtotime($leave['end_date'])) ?></span>
                        <span style="font-size:0.75rem; color:#1e8731; font-weight:700; margin-left:10px;">
                            [<?php 
                            $diff = strtotime($leave['end_date']) - strtotime($leave['start_date']);
                            echo round($diff / (60 * 60 * 24)) + 1;
                            ?> Days]
                        </span>
                    </td>
                    <td>
                        <div class="description-cell" onclick="viewReason('<?= addslashes(sanitize($leave['reason'])) ?>')" title="Click to view full reason">
                            <?= sanitize($leave['reason']) ?>
                        </div>
                    </td>
                    <td>
                        <?php 
                        $badge_class = '';
                        switch($leave['status']) {
                            case 'Approved': $badge_class = 'badge-present'; break;
                            case 'Rejected': $badge_class = 'badge-absent'; break;
                            case 'Pending': $badge_class = 'badge-pending'; break;
                        }
                        ?>
                        <span class="badge <?= $badge_class ?>"><?= $leave['status'] ?></span>
                    </td>
                    <td>
                        <?php if ($leave['status'] == 'Pending'): ?>
                        <div style="display:flex; gap:8px;">
                            <button class="btn btn-primary" style="padding:6px 12px; font-size:0.75rem;" onclick="updateLeaveStatus(<?= $leave['id'] ?>, 'Approved')" title="Approve Request">
                                <i class="fas fa-check"></i> Approve
                            </button>
                            <button class="btn" style="padding:6px 12px; font-size:0.75rem; background:#fce8e6; color:#c62828; border:none;" onclick="updateLeaveStatus(<?= $leave['id'] ?>, 'Rejected')" title="Reject Request">
                                <i class="fas fa-times"></i> Reject
                            </button>
                        </div>
                        <?php else: ?>
                        <span style="font-size:0.75rem; color:#999; font-style:italic;">Resolved</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function updateLeaveStatus(leaveId, status) {
    if (!confirm(`Are you sure you want to ${status.toLowerCase()} this leave request?`)) return;
    
    $.ajax({
        url: ajaxUrl('ajax/leave_handler'),
        type: 'POST',
        data: { action: 'update_status', leave_id: leaveId, status: status },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showToast(response.message);
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(response.message, 'error');
            }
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
