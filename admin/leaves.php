<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

// Fetch leave requests
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'Pending';

$sql = "SELECT l.*, e.first_name, e.last_name, e.emp_id, d.name as dept_name
        FROM leaves l
        JOIN employees e ON l.emp_id_fk = e.id
        LEFT JOIN departments d ON e.dept_id = d.id
        WHERE 1=1";

$params = [];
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


<style>
    .tabs-container { display: flex; gap: 20px; background: #fff; padding: 15px 25px; border-radius: 12px; border: 1px solid #f0f0f0; margin-bottom: 25px; width: fit-content; box-shadow: 0 2px 10px rgba(0,0,0,0.02); }
    .tab-item { padding: 8px 16px; border-radius: 8px; font-weight: 600; font-size: 0.9rem; text-decoration: none; transition: background-color 0.4s ease, color 0.4s ease; color: var(--primary-green); position: relative; }
    .tab-item.active { background: #2e7d32 !important; color: #fff !important; }
    .tab-item:not(.active):hover { background: #f0f7f0; text-decoration: none; }
    
    .emp-avatar { width: 36px; height: 36px; border-radius: 50%; background: #e8f5e9; color: var(--primary-green); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.85rem; flex-shrink: 0; border: 1px solid #c8e6c9; }
    
    /* Smooth Table Fade */
    .table-container { transition: opacity 0.3s ease; }
    .table-loading { opacity: 0.4; pointer-events: none; }
    
    @keyframes fadeInRow {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .table-premium tr { animation: fadeInRow 0.4s ease forwards; }
</style>

<div class="page-header" style="margin-bottom: 20px;">
    <div>
        <h1 style="font-weight: 800; letter-spacing: -0.5px;">Leave Management</h1>
        <p style="color:#888; margin-top:5px; font-size:0.9rem;">Review and manage employee leave requests</p>
    </div>
</div>

<!-- Refined Tabs - AJAX Powered -->
<div class="tabs-container" id="leavesTabs">
    <a href="?status=Pending" class="tab-item <?= $status_filter == 'Pending' ? 'active' : '' ?>" data-status="Pending">Pending</a>
    <a href="?status=Approved" class="tab-item <?= $status_filter == 'Approved' ? 'active' : '' ?>" data-status="Approved">Approved</a>
    <a href="?status=Rejected" class="tab-item <?= $status_filter == 'Rejected' ? 'active' : '' ?>" data-status="Rejected">Rejected</a>
    <a href="?status=All" class="tab-item <?= $status_filter == 'All' ? 'active' : '' ?>" data-status="All">All</a>
</div>

<div class="card-premium table-container" id="leavesTableContainer">
    <div class="table-responsive">
        <table class="table-premium" style="width:100%; border-collapse: collapse;">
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
                <tr>
                    <td colspan="7" style="text-align: center; padding: 50px; color: #999;">
                        <i class="fas fa-calendar-times" style="font-size: 3rem; opacity: 0.1; display: block; margin-bottom: 15px;"></i>
                        No <?= strtolower($status_filter) ?> leave requests found.
                    </td>
                </tr>
                <?php endif; ?>

                <?php foreach ($leaves as $leave): 
                    $name_initials = strtoupper(substr($leave['first_name'], 0, 1) . substr($leave['last_name'], 0, 1));
                    $leave_days = round((strtotime($leave['end_date']) - strtotime($leave['start_date'])) / (60 * 60 * 24)) + 1;
                ?>
                <tr>
                    <td>
                        <div style="display:flex; align-items:center; gap:12px;">
                            <div class="emp-avatar"><?= $name_initials ?></div>
                            <div>
                                <div style="font-weight:700; color:#333; font-size: 0.95rem;"><?= sanitize($leave['first_name'] . ' ' . $leave['last_name']) ?></div>
                                <div style="font-size:0.75rem; color:#888;"><?= sanitize($leave['emp_id']) ?> • <?= sanitize($leave['dept_name'] ?? 'General') ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span style="font-weight: 500; color: #444;"><?= sanitize($leave['leave_type']) ?></span>
                    </td>
                    <td>
                        <div style="display: flex; flex-direction: column; gap: 4px;">
                            <span class="badge <?= $leave['is_paid'] ? 'badge-paid' : 'badge-lop' ?>" style="font-size:0.65rem; padding: 2px 8px; width: fit-content;">
                                <?= $leave['is_paid'] ? 'PAID LEAVE' : 'LOSS OF PAY' ?>
                            </span>
                            <div style="font-size: 0.7rem; color: #999; font-weight: 600;">
                                <span style="color:#1e8731">P:<?= $leave['paid_days'] ?></span> | <span style="color:#e65100">L:<?= $leave['lop_days'] ?></span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div style="font-weight:700; color:#2c3e50; font-size: 0.9rem;">
                            <?= date('d M', strtotime($leave['start_date'])) ?> - <?= date('d M Y', strtotime($leave['end_date'])) ?>
                        </div>
                        <div style="font-size:0.75rem; color:#1e8731; font-weight:700; margin-top: 2px;">
                            <i class="far fa-clock"></i> <?= $leave_days ?> <?= $leave_days > 1 ? 'Days' : 'Day' ?>
                        </div>
                    </td>
                    <td>
                        <div style="max-width: 180px; font-size: 0.85rem; color: #666; cursor: pointer; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;" 
                             onclick="showPremiumReason('<?= addslashes(sanitize($leave['first_name'] . ' ' . $leave['last_name'])) ?>', '<?= addslashes(sanitize($leave['reason'])) ?>')">
                            <?= sanitize($leave['reason']) ?>
                        </div>
                    </td>
                    <td>
                        <?php 
                        $status_styles = [
                            'Approved' => ['bg' => '#e8f5e9', 'text' => '#2e7d32', 'icon' => 'fa-check-circle'],
                            'Rejected' => ['bg' => '#ffebee', 'text' => '#c62828', 'icon' => 'fa-times-circle'],
                            'Pending' => ['bg' => '#fff8e1', 'text' => '#f57f17', 'icon' => 'fa-spinner']
                        ];
                        $style = $status_styles[$leave['status']] ?? $status_styles['Pending'];
                        ?>
                        <span style="background:<?= $style['bg'] ?>; color:<?= $style['text'] ?>; padding: 6px 12px; border-radius: 30px; font-size: 0.75rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                            <i class="fas <?= $style['icon'] ?> <?= $leave['status'] == 'Pending' ? 'fa-spin' : '' ?>"></i> <?= strtoupper($leave['status']) ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($leave['status'] == 'Pending'): ?>
                        <div style="display:flex; gap:10px;">
                            <button class="action-btn btn-approve" title="Approve Request" onclick="confirmResolution(<?= $leave['id'] ?>, 'Approved', '<?= addslashes(sanitize($leave['first_name'] . ' ' . $leave['last_name'])) ?>')">
                                <i class="fas fa-check"></i>
                            </button>
                            <button class="action-btn btn-reject" title="Reject Request" onclick="confirmResolution(<?= $leave['id'] ?>, 'Rejected', '<?= addslashes(sanitize($leave['first_name'] . ' ' . $leave['last_name'])) ?>')">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <?php else: ?>
                        <div style="width: 30px; height: 30px; border-radius: 50%; background: #f5f5f5; display: flex; align-items: center; justify-content: center; color: #ccc;">
                            <i class="fas fa-lock" style="font-size: 0.8rem;"></i>
                        </div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
$(document).on('click', '.tab-item', function(e) {
    e.preventDefault();
    const url = $(this).attr('href');
    const status = $(this).data('status');
    
    // Update Active Tab
    $('.tab-item').removeClass('active');
    $(this).addClass('active');
    
    // Smooth Table Swap
    $('#leavesTableContainer').addClass('table-loading');
    
    $.ajax({
        url: url,
        success: function(response) {
            const newTable = $(response).find('#leavesTableContainer').html();
            $('#leavesTableContainer').html(newTable).removeClass('table-loading');
            
            // Update URL without page reload
            window.history.pushState({status: status}, '', url);
        },
        error: function() {
            window.location.href = url; // Fallback
        }
    });
});

window.onpopstate = function(e) {
    if (e.state && e.state.status) {
        location.reload(); // Simple reload on back/forward to sync
    }
};
</script>

<!-- Resolution Confirmation Modal -->
<div class="modal-overlay" id="resolutionModal">
    <div class="modal" style="max-width: 400px; text-align: center; padding: 40px 30px;">
        <div id="modalIconContainer" style="width: 80px; height: 80px; border-radius: 50%; margin: 0 auto 20px; display: flex; align-items: center; justify-content: center; font-size: 2.5rem;">
            <i id="resolutionIcon"></i>
        </div>
        <h2 id="resolutionTitle" style="margin: 0 0 10px; font-weight: 800; letter-spacing: -0.5px;"></h2>
        <p id="resolutionBody" style="color: #666; font-size: 0.95rem; line-height: 1.5; margin-bottom: 30px;"></p>
        
        <div style="display: flex; gap: 15px;">
            <button class="btn btn-outline" style="flex: 1; height: 48px; font-weight: 600;" onclick="closeModal('resolutionModal')">Cancel</button>
            <button id="modalConfirmBtn" class="btn" style="flex: 1; height: 48px; font-weight: 800; color: #fff; border:none;"></button>
        </div>
    </div>
</div>

<!-- Detail View Modal -->
<div class="modal-overlay" id="reasonModal">
    <div class="modal" style="max-width: 500px;">
        <div class="modal-header">
            <h3 id="reasonEmpName">Leave Reason</h3>
            <button class="modal-close" onclick="closeModal('reasonModal')">&times;</button>
        </div>
        <div class="modal-body">
            <div id="reasonContent" style="padding: 20px; background: #f9f9f9; border-radius: 12px; line-height: 1.6; color: #444; font-size: 1rem; border: 1px solid #eee;"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" onclick="closeModal('reasonModal')">Perfect, Got it</button>
        </div>
    </div>
</div>

<script>
let pendingLeaveId = null;
let pendingStatus = null;

function confirmResolution(id, status, name) {
    pendingLeaveId = id;
    pendingStatus = status;
    
    const icon = $('#resolutionIcon');
    const container = $('#modalIconContainer');
    const title = $('#resolutionTitle');
    const body = $('#resolutionBody');
    const btn = $('#modalConfirmBtn');
    
    if (status === 'Approved') {
        container.css({background: '#e8f5e9', color: '#2e7d32'});
        icon.attr('class', 'fas fa-check-circle');
        title.text('Approve Leave?');
        body.html(`Are you sure you want to approve the leave request from <strong>${name}</strong>?`);
        btn.css('background', '#2e7d32').text('Confirm Approval');
    } else {
        container.css({background: '#ffebee', color: '#c62828'});
        icon.attr('class', 'fas fa-exclamation-circle');
        title.text('Reject Leave?');
        body.html(`Are you sure you want to reject the leave request from <strong>${name}</strong>? This action will be logged.`);
        btn.css('background', '#c62828').text('Confirm Rejection');
    }
    
    btn.off('click').on('click', function() {
        processUpdate();
    });
    
    openModal('resolutionModal');
}

function processUpdate() {
   const btn = $('#modalConfirmBtn');
   btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processing...');
   
   $.ajax({
        url: ajaxUrl('ajax/leave_handler'),
        type: 'POST',
        data: { action: 'update_status', leave_id: pendingLeaveId, status: pendingStatus },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showToast(response.message);
                closeModal('resolutionModal');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(response.message, 'error');
                btn.prop('disabled', false).text('Try Again');
            }
        },
        error: function() {
            showToast('Server connection error', 'error');
            btn.prop('disabled', false).text('Try Again');
        }
    });
}

function showPremiumReason(name, reason) {
    $('#reasonEmpName').text(`Leave Reason: ${name}`);
    $('#reasonContent').text(reason);
    openModal('reasonModal');
}
</script>

<?php include_once '../includes/footer.php'; ?>
