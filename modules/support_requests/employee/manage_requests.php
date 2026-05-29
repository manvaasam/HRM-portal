<?php
// modules/support_requests/employee/manage_requests.php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireEmployee();

// Fetch summary counts for this employee
$emp_id = $_SESSION['emp_id'];
$pending_count = $pdo->prepare("SELECT COUNT(*) FROM support_requests WHERE employee_id = ? AND status = 'Pending'");
$pending_count->execute([$emp_id]);
$pending = $pending_count->fetchColumn();

$inprogress_count = $pdo->prepare("SELECT COUNT(*) FROM support_requests WHERE employee_id = ? AND status = 'In Progress'");
$inprogress_count->execute([$emp_id]);
$inprogress = $inprogress_count->fetchColumn();

$closed_count = $pdo->prepare("SELECT COUNT(*) FROM support_requests WHERE employee_id = ? AND status IN ('Resolved', 'Approved')");
$closed_count->execute([$emp_id]);
$closed = $closed_count->fetchColumn();

// Fetch requests
$stmt = $pdo->prepare("
    SELECT sr.*, 
           CONCAT(m.first_name, ' ', m.last_name) as manager_name
    FROM support_requests sr
    LEFT JOIN employees m ON sr.manager_id = m.id
    WHERE sr.employee_id = ?
    ORDER BY sr.created_at DESC
");
$stmt->execute([$emp_id]);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

include_once '../../../includes/header.php';
?>

<link rel="stylesheet" href="<?= url('modules/support_requests/assets/css/styles.css?v=1') ?>">

<!-- Dynamic Header Banner -->
<div class="requests-header-banner">
    <div class="requests-header-info">
        <h1>Support Workspace</h1>
        <p>Submit general support inquiries, HR requests, or IT tickets and collaborate directly with your manager and admins.</p>
        <button class="btn btn-primary" onclick="openRequestModal()" style="margin-top: 15px; background: white; color: var(--primary-green); border: none; font-weight: 700; padding: 12px 24px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.15); display: inline-flex; align-items: center; gap: 8px;">
            <i class="fas fa-plus-circle"></i> Raise New Request
        </button>
    </div>
    
    <div style="display: flex; gap: 15px;">
        <div style="background: rgba(255,255,255,0.15); padding: 15px 22px; border-radius: 15px; backdrop-filter: blur(5px); border: 1px solid rgba(255,255,255,0.1); text-align: center; min-width: 100px;">
            <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; opacity: 0.85;">Pending</div>
            <div style="font-size: 1.8rem; font-weight: 800;"><?= $pending ?></div>
        </div>
        <div style="background: rgba(255,255,255,0.15); padding: 15px 22px; border-radius: 15px; backdrop-filter: blur(5px); border: 1px solid rgba(255,255,255,0.1); text-align: center; min-width: 100px;">
            <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; opacity: 0.85;">In Progress</div>
            <div style="font-size: 1.8rem; font-weight: 800;"><?= $inprogress ?></div>
        </div>
        <div style="background: rgba(255,255,255,0.15); padding: 15px 22px; border-radius: 15px; backdrop-filter: blur(5px); border: 1px solid rgba(255,255,255,0.1); text-align: center; min-width: 100px;">
            <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; opacity: 0.85;">Closed</div>
            <div style="font-size: 1.8rem; font-weight: 800;"><?= $closed ?></div>
        </div>
    </div>
</div>

<!-- Support Requests Table -->
<div class="card-table" style="border-radius: var(--radius-lg); overflow: hidden; background: white; border: 1px solid rgba(0,0,0,0.05); box-shadow: var(--shadow-sm);">
    <div class="table-header" style="background: #fafafa; padding: 22px 25px; border-bottom: 1px solid #f0f0f0;">
        <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--dark-brown);">My Raise Requests</h3>
    </div>
    
    <div class="table-responsive" style="padding: 10px 20px 20px;">
        <table class="table no-auto-dt" id="requestsTable" style="width: 100%; border: none;">
            <thead>
                <tr style="background: #fff; border-bottom: 1.5px solid #f0f0f0;">
                    <th style="padding: 15px 10px; font-weight: 700;">Request Code</th>
                    <th style="padding: 15px 10px; font-weight: 700;">Request Title</th>
                    <th style="padding: 15px 10px; font-weight: 700;">Category</th>
                    <th style="padding: 15px 10px; font-weight: 700;">Priority</th>
                    <th style="padding: 15px 10px; font-weight: 700;">Reporting Manager</th>
                    <th style="padding: 15px 10px; font-weight: 700;">Date Raised</th>
                    <th style="padding: 15px 10px; font-weight: 700;">Status</th>
                    <th style="padding: 15px 10px; font-weight: 700; text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($requests)): ?>
                <tr class="empty-row">
                    <td colspan="8" style="text-align: center; color: var(--text-muted); padding: 40px;">
                        <i class="fas fa-ticket-alt" style="font-size: 2.2rem; color: #ccc; margin-bottom: 12px; display: block;"></i>
                        No support requests found. Click the button above to raise your first request!
                    </td>
                </tr>
                <?php endif; ?>
                
                <?php foreach ($requests as $req): 
                    $status_class = '';
                    if ($req['status'] === 'Pending') $status_class = 'badge-pending';
                    elseif ($req['status'] === 'In Progress') $status_class = 'badge-inprogress';
                    elseif ($req['status'] === 'Resolved') $status_class = 'badge-resolved';
                    elseif ($req['status'] === 'Approved') $status_class = 'badge-approved';

                    $prio_class = '';
                    if ($req['priority'] === 'High') $prio_class = 'prio-high';
                    elseif ($req['priority'] === 'Medium') $prio_class = 'prio-medium';
                    elseif ($req['priority'] === 'Low') $prio_class = 'prio-low';
                ?>
                <tr style="border-bottom: 1px solid #f6f6f6; transition: background 0.2s;">
                    <td style="padding: 18px 10px; font-weight: 700; color: var(--primary-green);"><?= sanitize($req['request_code']) ?></td>
                    <td style="padding: 18px 10px; font-weight: 600; color: var(--dark-brown);"><?= sanitize($req['title']) ?></td>
                    <td style="padding: 18px 10px; font-weight: 500;"><?= sanitize($req['category']) ?></td>
                    <td style="padding: 18px 10px;">
                        <span class="badge-priority <?= $prio_class ?>"><?= $req['priority'] ?></span>
                    </td>
                    <td style="padding: 18px 10px; font-weight: 500; color: #666;">
                        <?= sanitize($req['manager_name'] ?: 'No Manager Assigned') ?>
                    </td>
                    <td style="padding: 18px 10px; font-weight: 500; color: #666;"><?= date('d M, Y', strtotime($req['created_at'])) ?></td>
                    <td style="padding: 18px 10px;">
                        <span class="badge-status <?= $status_class ?>"><?= $req['status'] ?></span>
                    </td>
                    <td style="padding: 18px 10px; text-align: right;">
                        <a href="<?= url('modules/support_requests/shared/view_request?id=' . $req['id']) ?>" class="btn btn-outline" style="padding: 8px 16px; border-radius: 8px; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; margin: 0;">
                            <i class="fas fa-comments"></i> Chat Workspace
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Raise Support Request -->
<div class="custom-modal-overlay" id="requestModalOverlay">
    <div class="glass-modal">
        <div class="glass-modal-header">
            <h3>Raise Support Request</h3>
            <button class="glass-modal-close" onclick="closeRequestModal()">&times;</button>
        </div>
        <form id="raiseRequestForm">
            <div class="glass-modal-body">
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--dark-brown); margin-bottom: 8px;">Request Title / Subject <span style="color:#e74c3c;">*</span></label>
                    <input type="text" name="title" required class="form-input" placeholder="E.g., Salary discrepancy May 2026, Laptop charger repair..." style="width:100%; padding:12px; border-radius:10px; border:1px solid #ddd; outline:none;">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                    <div class="form-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--dark-brown); margin-bottom: 8px;">Category <span style="color:#e74c3c;">*</span></label>
                        <select name="category" required class="form-input" style="width:100%; padding:12px; border-radius:10px; border:1px solid #ddd; outline:none; background: white;">
                            <option value="Hardware Issue">Hardware Issue</option>
                            <option value="Software Issue">Software Issue</option>
                            <option value="Portal Changes">Portal Changes</option>
                            <option value="Others">Others</option>
                        </select>
                        <ul style="margin-top:8px; font-size:0.85rem; color:var(--text-muted); list-style-type:disc; padding-left:20px;">
                            <li>Hardware Issue</li>
                            <li>Software Issue</li>
                            <li>Portal Changes</li>
                            <li>Others</li>
                        </ul>
                    </div>
                    <div class="form-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--dark-brown); margin-bottom: 8px;">Priority</label>
                        <select name="priority" class="form-input" style="width:100%; padding:12px; border-radius:10px; border:1px solid #ddd; outline:none; background: white;">
                            <option value="Low">Low</option>
                            <option value="Medium" selected>Medium</option>
                            <option value="High">High</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group" style="margin-bottom: 10px;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--dark-brown); margin-bottom: 8px;">Detailed Description <span style="color:#e74c3c;">*</span></label>
                    <textarea name="description" required rows="5" class="form-input" placeholder="Explain your request in detail. Provide any necessary specs or details to resolve this quickly..." style="width:100%; padding:12px; border-radius:10px; border:1px solid #ddd; outline:none; resize:none;"></textarea>
                </div>
                <p style="font-size: 0.8rem; color: var(--text-muted);"><i class="fas fa-shield-halved" style="color:var(--primary-green);"></i> This request will alert both your assigned reporting manager and administrators.</p>
            </div>
            
            <div class="glass-modal-footer">
                <button type="button" class="btn btn-outline" style="border:none; color:#777; margin:0;" onclick="closeRequestModal()">Discard</button>
                <button type="submit" id="btnSubmitRequest" class="btn btn-primary" style="background: var(--primary-green); border:none; padding:12px 30px; border-radius:10px; display:inline-flex; align-items:center; gap:8px;">
                    Submit Request
                </button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize premium datatable
    if ($.fn.DataTable && $('#requestsTable tbody tr:not(.empty-row)').length > 0) {
        if ($.fn.DataTable.isDataTable('#requestsTable')) {
            $('#requestsTable').DataTable().destroy();
        }

        $('#requestsTable').DataTable({
            destroy: true,
            order: [[5, 'desc']], // sort by created date
            pageLength: 10,
            dom: '<"top"f>rt<"bottom"lip><"clear">',
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search requests..."
            }
        });
    }

    // Process new request submission
    $('#raiseRequestForm').on('submit', function(e) {
        e.preventDefault();
        const btn = $('#btnSubmitRequest');
        const originalHtml = btn.html();
        
        // Loading state
        btn.html('<i class="fas fa-spinner fa-spin"></i> Submitting...').prop('disabled', true);

        $.ajax({
            url: BASE_URL + '/modules/support_requests/api/create_request',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    closeRequestModal();
                    // Premium custom toast/alert
                    alert('Your support request (' + res.request_id + ') has been raised successfully.');
                    window.location.reload();
                } else {
                    alert(res.message);
                    btn.html(originalHtml).prop('disabled', false);
                }
            },
            error: function() {
                alert('An error occurred. Please try again.');
                btn.html(originalHtml).prop('disabled', false);
            }
        });
    });
});

function openRequestModal() {
    $('#requestModalOverlay').addClass('active');
}

function closeRequestModal() {
    $('#requestModalOverlay').removeClass('active');
    $('#raiseRequestForm')[0].reset();
}
</script>

<?php include_once '../../../includes/footer.php'; ?>
