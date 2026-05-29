<?php
// admin/offboarding.php - Resignation Management (Premium Overhaul)
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

// Fetch resignation requests submitted by employees
$requests = $pdo->query("
    SELECT r.*, e.first_name, e.last_name, e.emp_id 
    FROM resignations r 
    JOIN employees e ON r.emp_id_fk = e.id 
    WHERE r.logged_by = 'employee'
    ORDER BY r.created_at DESC
")->fetchAll();

// Fetch exits recorded by admin or approved resignation requests
$exits = $pdo->query("
    SELECT r.*, e.first_name, e.last_name, e.emp_id, d.name as dept_name
    FROM resignations r 
    JOIN employees e ON r.emp_id_fk = e.id 
    LEFT JOIN departments d ON e.dept_id = d.id
    WHERE r.logged_by = 'admin' OR r.status = 'Approved'
    ORDER BY r.last_working_day DESC
")->fetchAll();

// Fetch all employees for policy settings
$all_employees = $pdo->query("SELECT id, first_name, last_name, emp_id, join_date, resignation_period_days FROM employees WHERE status = 'Active' ORDER BY first_name ASC")->fetchAll();

include_once '../includes/header.php';
?>

<style>
    .admin-res-container {
        max-width: 1200px;
        margin: 20px auto;
        padding: 0 20px;
    }

    /* Tabs Styling */
    .offboarding-tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 30px;
        background: #f1f5f9;
        padding: 6px;
        border-radius: 16px;
        width: fit-content;
    }

    .off-tab {
        padding: 10px 24px;
        border-radius: 12px;
        font-weight: 700;
        font-size: 0.9rem;
        cursor: pointer;
        transition: all 0.3s;
        color: #64748b;
        border: none;
        background: transparent;
    }

    .off-tab.active {
        background: white;
        color: #1e293b;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }

    .tab-content { display: none; }
    .tab-content.active { display: block; animation: fadeIn 0.4s ease; }

    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

    .res-card {
        background: white;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        border: 1px solid #f1f5f9;
        overflow: hidden;
    }

    .res-table {
        width: 100%;
        border-collapse: collapse;
    }

    .res-table th {
        background: #f8fafc;
        padding: 18px 20px;
        text-align: left;
        font-weight: 700;
        color: #64748b;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #f1f5f9;
    }

    .res-table td {
        padding: 20px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .emp-info {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .emp-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: #eef2ff;
        color: #4f46e5;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.9rem;
    }

    .status-pill {
        padding: 6px 12px;
        border-radius: 50px;
        font-size: 0.75rem;
        font-weight: 700;
        display: inline-block;
    }

    .status-pending { background: #fff7ed; color: #c2410c; }
    .status-approved { background: #f0fdf4; color: #15803d; }
    .status-rejected { background: #fef2f2; color: #b91c1c; }

    .action-btn {
        width: 35px;
        height: 35px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: white;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s;
        color: #64748b;
    }

    .action-btn:hover {
        background: #f8fafc;
        color: #1e293b;
        border-color: #cbd5e1;
    }

    .reason-badge {
        background: #f1f5f9;
        color: #475569;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .policy-input {
        width: 80px;
        padding: 8px 12px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        font-weight: 700;
        text-align: center;
        color: #1e293b;
    }
</style>

<div class="admin-res-container">
    <div class="page-header" style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
        <div>
            <h1 style="font-weight: 800; color: #1e293b; margin: 0;">Offboarding Management</h1>
            <p style="color: #64748b; margin: 5px 0 0;">Manage resignation requests and service eligibility policies</p>
        </div>
        <button class="btn btn-primary" onclick="openModal('recordOffboardingModal')" style="background: #ef4444; border: none; padding: 12px 25px; border-radius: 50px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 10px 20px rgba(239,68,68,0.15); cursor: pointer; color: white;">
            <i class="fas fa-user-slash"></i> Record Exit / Offboard
        </button>
    </div>

    <div class="offboarding-tabs">
        <button class="off-tab active" onclick="switchTab(this, 'requests')">Resignation Requests</button>
        <button class="off-tab" onclick="switchTab(this, 'exits')">Recorded Exits</button>
        <button class="off-tab" onclick="switchTab(this, 'policies')">Eligibility Policies</button>
    </div>

    <!-- Requests Tab -->
    <div id="requestsTab" class="tab-content active">
        <div class="res-card">
            <table class="res-table no-auto-dt">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Reason</th>
                        <th>Last Working Day</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr><td colspan="6" style="text-align:center; padding:50px; color:#94a3b8;">No requests found in the system.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($requests as $r): ?>
                    <tr>
                        <td>
                            <div class="emp-info">
                                <div class="emp-avatar"><?= strtoupper(substr($r['first_name'], 0, 1)) ?></div>
                                <div>
                                    <div style="font-weight:700; color:#1e293b;"><?= sanitize($r['first_name'] . ' ' . $r['last_name']) ?></div>
                                    <div style="font-size:0.75rem; color:#94a3b8;"><?= sanitize($r['emp_id']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><span class="reason-badge"><?= sanitize($r['reason']) ?></span></td>
                        <td>
                            <div style="font-weight:600; color:#1e293b;"><?= date('d M Y', strtotime($r['last_working_day'])) ?></div>
                            <div style="font-size:0.75rem; color:#94a3b8;"><?= round((strtotime($r['last_working_day']) - time()) / 86400) ?> days left</div>
                        </td>
                        <td>
                            <span class="status-pill status-<?= strtolower($r['status']) ?>">
                                <?= $r['status'] ?>
                            </span>
                        </td>
                        <td style="color:#64748b; font-size:0.85rem;"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                        <td>
                            <button class="action-btn" onclick="viewResDetails(<?= htmlspecialchars(json_encode($r)) ?>)">
                                <i class="fas fa-expand-alt"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recorded Exits Tab -->
    <div id="exitsTab" class="tab-content">
        <div class="res-card">
            <table class="res-table no-auto-dt">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Exit Type</th>
                        <th>Last Working Day</th>
                        <th>Feedback / Notes</th>
                        <th>Offboarded On</th>
                        <th>Logged By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($exits)): ?>
                        <tr><td colspan="6" style="text-align:center; padding:50px; color:#94a3b8;">No exit records found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($exits as $ex): ?>
                            <tr>
                                <td>
                                    <div class="emp-info">
                                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($ex['first_name'].' '.$ex['last_name']) ?>&background=1e8731&color=fff&size=40&bold=true" class="emp-avatar" style="width:40px; height:40px; border-radius:50%;" alt="avatar">
                                        <div>
                                            <strong style="display:block; color:#1e293b;"><?= sanitize($ex['first_name'] . ' ' . $ex['last_name']) ?></strong>
                                            <span style="font-size:0.75rem; color:#64748b;"><?= sanitize($ex['emp_id']) ?> &bull; <?= sanitize($ex['dept_name'] ?? '—') ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                    $badgeStyle = 'background:#f1f5f9; color:#475569;';
                                    if ($ex['reason'] === 'Termination') $badgeStyle = 'background:#fef2f2; color:#b91c1c;';
                                    elseif ($ex['reason'] === 'Abscond') $badgeStyle = 'background:#fffbeb; color:#d97706;';
                                    elseif ($ex['reason'] === 'Resignation') $badgeStyle = 'background:#f0fdf4; color:#16a34a;';
                                    ?>
                                    <span class="reason-badge" style="<?= $badgeStyle ?> font-weight:700; border-radius:8px;">
                                        <?= sanitize($ex['reason']) ?>
                                    </span>
                                </td>
                                <td><strong style="color:#1e293b;"><?= date('d M Y', strtotime($ex['last_working_day'])) ?></strong></td>
                                <td><span style="font-size:0.85rem; color:#475569; max-width: 250px; display: inline-block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= htmlspecialchars($ex['feedback']) ?>"><?= sanitize($ex['feedback']) ?></span></td>
                                <td><span style="font-size:0.8rem; color:#64748b;"><?= date('d M Y, h:i A', strtotime($ex['created_at'])) ?></span></td>
                                <td>
                                    <span class="badge <?= $ex['logged_by'] === 'admin' ? 'badge-present' : 'badge-absent' ?>" style="font-size:0.75rem; text-transform: capitalize; padding: 4px 10px; border-radius: 6px;">
                                        <?= $ex['logged_by'] ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Policies Tab -->
    <div id="policiesTab" class="tab-content">
        <div class="res-card">
            <table class="res-table no-auto-dt">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Joining Date</th>
                        <th>Service Days</th>
                        <th>Resignation Policy (Days)</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_employees as $emp): 
                        $days_served = $emp['join_date'] ? round((time() - strtotime($emp['join_date'])) / 86400) : 0;
                    ?>
                    <tr>
                        <td>
                            <div class="emp-info">
                                <div class="emp-avatar" style="background:#f0fdf4; color:#16a34a;"><?= strtoupper(substr($emp['first_name'], 0, 1)) ?></div>
                                <div>
                                    <div style="font-weight:700; color:#1e293b;"><?= sanitize($emp['first_name'] . ' ' . $emp['last_name']) ?></div>
                                    <div style="font-size:0.75rem; color:#94a3b8;"><?= sanitize($emp['emp_id']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td style="font-weight:600; color:#475569;"><?= $emp['join_date'] ? date('d M Y', strtotime($emp['join_date'])) : '—' ?></td>
                        <td>
                            <span style="font-weight:700; color:<?= $days_served >= $emp['resignation_period_days'] ? '#16a34a' : '#ef4444' ?>;">
                                <?= $days_served ?> Days
                            </span>
                        </td>
                        <td>
                            <input type="number" class="policy-input" id="policy_<?= $emp['id'] ?>" value="<?= (int)($emp['resignation_period_days'] ?? 180) ?>">
                        </td>
                        <td>
                            <button class="btn btn-primary" style="padding:8px 15px; font-size:0.8rem; border-radius:8px;" onclick="quickUpdatePolicy(this, <?= $emp['id'] ?>)">
                                <i class="fas fa-save"></i> Save
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Details Modal -->
<div class="modal-overlay" id="adminResModal">
    <div class="modal" style="max-width:550px; border-radius: 25px;">
        <div class="modal-header" style="border:none; padding:30px 30px 10px;">
            <h3 style="font-weight: 800; color: #1e293b;">Resignation Summary</h3>
            <button class="modal-close" onclick="closeModal('adminResModal')">&times;</button>
        </div>
        <div class="modal-body" style="padding:0 30px 30px;">
            <div id="adminResContent" style="background:#f8fafc; padding:20px; border-radius:20px; border:1px solid #f1f5f9; margin-bottom:20px;"></div>
            <div style="padding: 20px; background: #fffbeb; border-radius: 20px; border: 1px solid #fef3c7;">
                <h4 style="margin-bottom:10px; color:#92400e; font-size:0.85rem; text-transform:uppercase; letter-spacing:1px; font-weight:800;">Exit Feedback:</h4>
                <div id="adminResFeedback" style="line-height:1.6; color:#78350f; font-style:italic;"></div>
            </div>
        </div>
        <div class="modal-footer" style="border:none; padding:10px 30px 30px;">
            <button class="btn btn-outline" style="border-radius:50px; padding:12px 25px;" onclick="closeModal('adminResModal')">Dismiss</button>
        </div>
    </div>
</div>

<!-- Record Offboarding Modal -->
<div class="modal-overlay" id="recordOffboardingModal">
    <div class="modal" style="max-width:550px; border-radius: 25px; width:95%;">
        <div class="modal-header" style="border:none; padding:30px 30px 10px;">
            <h3 style="font-weight: 800; color: #1e293b;">Record Employee Exit</h3>
            <button class="modal-close" onclick="closeModal('recordOffboardingModal')">&times;</button>
        </div>
        <form id="recordOffboardingForm">
            <div class="modal-body" style="padding:0 30px 30px; display: grid; gap: 20px;">
                
                <div class="form-group" style="display: flex; flex-direction: column; gap: 8px;">
                    <label style="font-weight: 700; font-size: 0.9rem; color: #1e293b;">Select Employee <span style="color:#ef4444;">*</span></label>
                    <select name="emp_id" class="form-input" style="padding: 15px 20px; border-radius: 15px; border: 2px solid #f1f5f9; background: #f8fafc;" required>
                        <option value="">Choose employee...</option>
                        <?php foreach ($all_employees as $emp): ?>
                            <option value="<?= $emp['id'] ?>"><?= sanitize($emp['first_name'] . ' ' . $emp['last_name']) ?> (<?= sanitize($emp['emp_id']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group" style="display: flex; flex-direction: column; gap: 8px;">
                        <label style="font-weight: 700; font-size: 0.9rem; color: #1e293b;">Exit Type <span style="color:#ef4444;">*</span></label>
                        <select name="reason" class="form-input" style="padding: 15px 20px; border-radius: 15px; border: 2px solid #f1f5f9; background: #f8fafc;" required>
                            <option value="Termination">Termination</option>
                            <option value="Abscond">Abscond</option>
                            <option value="Resignation">Resignation (Manual)</option>
                        </select>
                    </div>
                    <div class="form-group" style="display: flex; flex-direction: column; gap: 8px;">
                        <label style="font-weight: 700; font-size: 0.9rem; color: #1e293b;">Last Working Day <span style="color:#ef4444;">*</span></label>
                        <input type="date" name="last_working_day" class="form-input" style="padding: 15px 20px; border-radius: 15px; border: 2px solid #f1f5f9; background: #f8fafc;" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>

                <div class="form-group" style="display: flex; flex-direction: column; gap: 8px;">
                    <label style="font-weight: 700; font-size: 0.9rem; color: #1e293b;">Exit Notes / Remarks <span style="color:#ef4444;">*</span></label>
                    <textarea name="feedback" class="form-input" style="height: 120px; resize: none; padding: 15px 20px; border-radius: 15px; border: 2px solid #f1f5f9; background: #f8fafc;" placeholder="Enter reason for termination, absconding details, or resignation notes..." required></textarea>
                </div>

            </div>
            <div class="modal-footer" style="border:none; padding:10px 30px 30px; display:flex; gap:10px;">
                <button type="button" class="btn btn-outline" style="border-radius:50px; padding:12px 25px; flex:1;" onclick="closeModal('recordOffboardingModal')">Cancel</button>
                <button type="submit" class="btn btn-primary" style="border-radius:50px; padding:12px 25px; background:#ef4444; border:none; color:white; flex:1; font-weight:700;">
                    <i class="fas fa-check-circle"></i> Save Exit
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function viewResDetails(data) {
    let content = `
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
            <div>
                <label style="font-size:0.7rem; color:#94a3b8; font-weight:700; text-transform:uppercase;">Employee</label>
                <div style="font-weight:700; color:#1e293b;">${data.first_name} ${data.last_name}</div>
            </div>
            <div>
                <label style="font-size:0.7rem; color:#94a3b8; font-weight:700; text-transform:uppercase;">Proposed End Date</label>
                <div style="font-weight:700; color:#1e293b;">${new Date(data.last_working_day).toDateString()}</div>
            </div>
            <div>
                <label style="font-size:0.7rem; color:#94a3b8; font-weight:700; text-transform:uppercase;">Primary Reason</label>
                <div style="font-weight:700; color:#1e293b;">${data.reason}</div>
            </div>
            <div>
                <label style="font-size:0.7rem; color:#94a3b8; font-weight:700; text-transform:uppercase;">Submission Date</label>
                <div style="font-weight:700; color:#1e293b;">${new Date(data.created_at).toDateString()}</div>
            </div>
        </div>
    `;
    $('#adminResContent').html(content);
    $('#adminResFeedback').text(data.feedback);
    
    // Add Approve/Reject buttons if pending
    let footer = `
        <button class="btn btn-outline" style="border-radius:50px; padding:12px 25px;" onclick="closeModal('adminResModal')">Dismiss</button>
    `;
    
    if (data.status === 'Pending') {
        footer = `
            <div style="display:flex; gap:10px; width:100%;">
                <button class="btn btn-danger" style="flex:1; border-radius:15px; padding:12px;" onclick="updateResStatus(${data.id}, 'Rejected')">
                    <i class="fas fa-times-circle"></i> Reject
                </button>
                <button class="btn btn-success" style="flex:1; border-radius:15px; padding:12px; background:#16a34a; border:none; color:white;" onclick="updateResStatus(${data.id}, 'Approved')">
                    <i class="fas fa-check-circle"></i> Approve
                </button>
            </div>
        `;
    }
    
    $('#adminResModal .modal-footer').html(footer);
    openModal('adminResModal');
}

function updateResStatus(id, status) {
    if (!confirm(`Are you sure you want to ${status.toLowerCase()} this resignation?`)) return;
    
    const btn = event.currentTarget;
    const originalHtml = $(btn).html();
    $(btn).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
    
    $.ajax({
        url: ajaxUrl('ajax/update_resignation_status'),
        type: 'POST',
        data: { id: id, status: status },
        success: function(res) {
            if (res.success) {
                showToast(`Request ${status} successfully`);
                setTimeout(() => location.reload(), 1500);
            } else {
                showToast(res.message, 'error');
                $(btn).prop('disabled', false).html(originalHtml);
            }
        },
        error: function() {
            showToast('Connection error', 'error');
            $(btn).prop('disabled', false).html(originalHtml);
        }
    });
}
function switchTab(el, tabId) {
    $('.off-tab').removeClass('active');
    $(el).addClass('active');
    $('.tab-content').removeClass('active');
    $(`#${tabId}Tab`).addClass('active');
}

function quickUpdatePolicy(el, empId) {
    const days = $(`#policy_${empId}`).val();
    const btn = $(el);
    const originalHtml = btn.html();
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

    $.ajax({
        url: ajaxUrl('ajax/update_employee_policy'),
        type: 'POST',
        data: { id: empId, days: days },
        success: function(res) {
            if (res.success) {
                showToast('Policy updated successfully');
            } else {
                showToast(res.message, 'error');
            }
            $(btn).prop('disabled', false).html(originalHtml);
        },
        error: function() {
            showToast('Connection error', 'error');
            $(btn).prop('disabled', false).html(originalHtml);
        }
    });
}

$(document).ready(function() {
    // Check if emp_id is passed in the URL to pre-select and open the modal
    const urlParams = new URLSearchParams(window.location.search);
    const empIdParam = urlParams.get('emp_id');
    if (empIdParam) {
        $('#recordOffboardingModal select[name="emp_id"]').val(empIdParam);
        openModal('recordOffboardingModal');
    }

    let _offboardSubmitting = false;

    $('#recordOffboardingForm').off('submit').on('submit', function(e) {
        e.preventDefault();

        // Guard against double submission
        if (_offboardSubmitting) return;

        if (!confirm('Are you sure you want to record this employee exit?')) {
            return;
        }

        const btn = $(this).find('button[type="submit"]');
        const originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
        _offboardSubmitting = true;

        $.ajax({
            url: ajaxUrl('ajax/admin_offboard_handler'),
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                if (res.success) {
                    showToast(res.message);
                    setTimeout(() => {
                        window.history.replaceState({}, document.title, window.location.pathname);
                        location.reload();
                    }, 1500);
                } else {
                    showToast(res.message, 'error');
                    btn.prop('disabled', false).html(originalHtml);
                    _offboardSubmitting = false;
                }
            },
            error: function() {
                showToast('Connection error', 'error');
                btn.prop('disabled', false).html(originalHtml);
                _offboardSubmitting = false;
            }
        });
    });
});
</script>

<?php include_once '../includes/footer.php'; ?>
