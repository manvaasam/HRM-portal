<?php
// modules/support_requests/employee/team_requests.php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireEmployee();

// Authorize: only managers can view team requests
if (!isManager()) {
    redirect('employee/dashboard');
}

$manager_id = $_SESSION['emp_id'];

// Get counts
$pending_stmt = $pdo->prepare("SELECT COUNT(*) FROM support_requests WHERE manager_id = ? AND status = 'Pending'");
$pending_stmt->execute([$manager_id]);
$pending = $pending_stmt->fetchColumn();

$inprogress_stmt = $pdo->prepare("SELECT COUNT(*) FROM support_requests WHERE manager_id = ? AND status = 'In Progress'");
$inprogress_stmt->execute([$manager_id]);
$inprogress = $inprogress_stmt->fetchColumn();

$resolved_stmt = $pdo->prepare("SELECT COUNT(*) FROM support_requests WHERE manager_id = ? AND status IN ('Resolved', 'Approved')");
$resolved_stmt->execute([$manager_id]);
$resolved = $resolved_stmt->fetchColumn();

// Fetch requests
$stmt = $pdo->prepare("
    SELECT sr.*, 
           CONCAT(e.first_name, ' ', e.last_name) as employee_name,
           e.emp_id as employee_code
    FROM support_requests sr
    JOIN employees e ON sr.employee_id = e.id
    WHERE sr.manager_id = ?
    ORDER BY sr.created_at DESC
");
$stmt->execute([$manager_id]);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

include_once '../../../includes/header.php';
?>

<link rel="stylesheet" href="<?= url('modules/support_requests/assets/css/styles.css?v=1') ?>">

<!-- Dynamic Header Banner -->
<div class="requests-header-banner" style="background: linear-gradient(135deg, #2e7d32 0%, var(--dark-brown) 100%);">
    <div class="requests-header-info">
        <h1>Team Support Requests</h1>
        <p>Monitor and resolve support tickets, administrative questions, and IT inquiries submitted by your direct reporting team.</p>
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
            <div style="font-size: 1.8rem; font-weight: 800;"><?= $resolved ?></div>
        </div>
    </div>
</div>

<!-- Team Requests Table -->
<div class="card-table" style="border-radius: var(--radius-lg); overflow: hidden; background: white; border: 1px solid rgba(0,0,0,0.05); box-shadow: var(--shadow-sm);">
    <div class="table-header" style="background: #fafafa; padding: 22px 25px; border-bottom: 1px solid #f0f0f0;">
        <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--dark-brown);">Direct Report Requests</h3>
    </div>
    
    <div class="table-responsive" style="padding: 10px 20px 20px;">
        <table class="table no-auto-dt" id="teamRequestsTable" style="width: 100%; border: none;">
            <thead>
                <tr style="background: #fff; border-bottom: 1.5px solid #f0f0f0;">
                    <th style="padding: 15px 10px; font-weight: 700;">Request Code</th>
                    <th style="padding: 15px 10px; font-weight: 700;">Employee</th>
                    <th style="padding: 15px 10px; font-weight: 700;">Request Title</th>
                    <th style="padding: 15px 10px; font-weight: 700;">Category</th>
                    <th style="padding: 15px 10px; font-weight: 700;">Priority</th>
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
                        No requests raised by your team members yet.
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
                    <td style="padding: 18px 10px; white-space: nowrap;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($req['employee_name']) ?>&background=1e8731&color=fff" style="width:30px;height:30px;border-radius:50%">
                            <div>
                                <div style="font-weight: 700; font-size: 0.9rem; color: var(--dark-brown);"><?= sanitize($req['employee_name']) ?></div>
                                <div style="font-size: 0.72rem; color: var(--text-muted);"><?= sanitize($req['employee_code']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td style="padding: 18px 10px; font-weight: 600; color: var(--dark-brown);"><?= sanitize($req['title']) ?></td>
                    <td style="padding: 18px 10px; font-weight: 500;"><?= sanitize($req['category']) ?></td>
                    <td style="padding: 18px 10px;">
                        <span class="badge-priority <?= $prio_class ?>"><?= $req['priority'] ?></span>
                    </td>
                    <td style="padding: 18px 10px; font-weight: 500; color: #666;"><?= date('d M, Y', strtotime($req['created_at'])) ?></td>
                    <td style="padding: 18px 10px;">
                        <span class="badge-status <?= $status_class ?>"><?= $req['status'] ?></span>
                    </td>
                    <td style="padding: 18px 10px; text-align: right;">
                        <a href="<?= url('modules/support_requests/shared/view_request?id=' . $req['id']) ?>" class="btn btn-outline" style="padding: 8px 16px; border-radius: 8px; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; margin: 0;">
                            <i class="fas fa-comments"></i> Chat & Resolve
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize Datatable
    if ($.fn.DataTable && $('#teamRequestsTable tbody tr:not(.empty-row)').length > 0) {
        if ($.fn.DataTable.isDataTable('#teamRequestsTable')) {
            $('#teamRequestsTable').DataTable().destroy();
        }

        $('#teamRequestsTable').DataTable({
            destroy: true,
            order: [[5, 'desc']], // sort by date
            pageLength: 10,
            dom: '<"top"f>rt<"bottom"lip><"clear">',
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search team requests..."
            }
        });
    }
});
</script>

<?php include_once '../../../includes/footer.php'; ?>
