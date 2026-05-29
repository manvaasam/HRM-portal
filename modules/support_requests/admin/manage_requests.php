<?php
// modules/support_requests/admin/manage_requests.php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireAdmin();

// Count all statuses
$pending = $pdo->query("SELECT COUNT(*) FROM support_requests WHERE status = 'Pending'")->fetchColumn();
$inprogress = $pdo->query("SELECT COUNT(*) FROM support_requests WHERE status = 'In Progress'")->fetchColumn();
$resolved = $pdo->query("SELECT COUNT(*) FROM support_requests WHERE status = 'Resolved'")->fetchColumn();
$approved = $pdo->query("SELECT COUNT(*) FROM support_requests WHERE status = 'Approved'")->fetchColumn();

// Fetch all support requests in the system
$stmt = $pdo->query("
    SELECT sr.*, 
           CONCAT(e.first_name, ' ', e.last_name) as employee_name,
           e.emp_id as employee_code,
           CONCAT(m.first_name, ' ', m.last_name) as manager_name
    FROM support_requests sr
    JOIN employees e ON sr.employee_id = e.id
    LEFT JOIN employees m ON sr.manager_id = m.id
    ORDER BY sr.created_at DESC
");
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

include_once '../../../includes/header.php';
?>

<link rel="stylesheet" href="<?= url('modules/support_requests/assets/css/styles.css?v=1') ?>">

<!-- Dynamic Header Banner -->
<div class="requests-header-banner" style="background: linear-gradient(135deg, var(--dark-brown) 0%, var(--primary-green) 100%);">
    <div class="requests-header-info">
        <h1>Raise Request Management</h1>
        <p>Administrative control center to inspect, chat, resolve, or approve support requests, tickets, and policy queries filed by employees.</p>
    </div>
    
    <div style="display: flex; gap: 15px;">
        <div style="background: rgba(255,255,255,0.15); padding: 12px 18px; border-radius: 12px; backdrop-filter: blur(5px); border: 1px solid rgba(255,255,255,0.1); text-align: center; min-width: 90px;">
            <div style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.85;">Pending</div>
            <div style="font-size: 1.5rem; font-weight: 800;"><?= $pending ?></div>
        </div>
        <div style="background: rgba(255,255,255,0.15); padding: 12px 18px; border-radius: 12px; backdrop-filter: blur(5px); border: 1px solid rgba(255,255,255,0.1); text-align: center; min-width: 90px;">
            <div style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.85;">In Progress</div>
            <div style="font-size: 1.5rem; font-weight: 800;"><?= $inprogress ?></div>
        </div>
        <div style="background: rgba(255,255,255,0.15); padding: 12px 18px; border-radius: 12px; backdrop-filter: blur(5px); border: 1px solid rgba(255,255,255,0.1); text-align: center; min-width: 90px;">
            <div style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.85;">Resolved</div>
            <div style="font-size: 1.5rem; font-weight: 800;"><?= $resolved ?></div>
        </div>
        <div style="background: rgba(255,255,255,0.15); padding: 12px 18px; border-radius: 12px; backdrop-filter: blur(5px); border: 1px solid rgba(255,255,255,0.1); text-align: center; min-width: 90px;">
            <div style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.85;">Approved</div>
            <div style="font-size: 1.5rem; font-weight: 800;"><?= $approved ?></div>
        </div>
    </div>
</div>

<!-- Admin Requests Table -->
<div class="card-table" style="border-radius: var(--radius-lg); overflow: hidden; background: white; border: 1px solid rgba(0,0,0,0.05); box-shadow: var(--shadow-sm);">
    <div class="table-header" style="background: #fafafa; padding: 22px 25px; border-bottom: 1px solid #f0f0f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
        <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--dark-brown);">All Organizational Requests</h3>
        
        <!-- Category Filter -->
        <div style="display: flex; gap: 10px;">
            <select id="categoryFilter" class="form-input" style="padding: 6px 12px; font-size: 0.85rem; border-radius: 8px; border: 1px solid #ddd; outline: none; background: white; width: auto;">
                <option value="">All Categories</option>
                <option value="Hardware Issue">Hardware Issue</option>
                <option value="Software Issue">Software Issue</option>
                <option value="Portal Changes">Portal Changes</option>
                <option value="Others">Others</option>
            </select>
        </div>
    </div>
    
    <div class="table-responsive" style="padding: 10px 20px 20px;">
        <table class="table no-auto-dt" id="adminRequestsTable" style="width: 100%; border: none;">
            <thead>
                <tr style="background: #fff; border-bottom: 1.5px solid #f0f0f0;">
                    <th style="padding: 15px 10px; font-weight: 700;">Request Code</th>
                    <th style="padding: 15px 10px; font-weight: 700;">Employee</th>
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
                    <td colspan="9" style="text-align: center; color: var(--text-muted); padding: 40px;">
                        <i class="fas fa-ticket-alt" style="font-size: 2.2rem; color: #ccc; margin-bottom: 12px; display: block;"></i>
                        No requests raised in the organization yet.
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
                    <td style="padding: 18px 10px; font-weight: 500;" class="req-category-cell"><?= sanitize($req['category']) ?></td>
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
                            <i class="fas fa-comments"></i> Discussion Thread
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
    let table = null;
    if ($.fn.DataTable && $('#adminRequestsTable tbody tr:not(.empty-row)').length > 0) {
        if ($.fn.DataTable.isDataTable('#adminRequestsTable')) {
            $('#adminRequestsTable').DataTable().destroy();
        }
        
        table = $('#adminRequestsTable').DataTable({
            destroy: true,
            order: [[6, 'desc']], // sort by date
            pageLength: 10,
            dom: '<"top"f>rt<"bottom"lip><"clear">',
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search requests..."
            }
        });
    }

    // Category filtering
    $('#categoryFilter').on('change', function() {
        let val = $(this).val();
        if (table) {
            table.column(3).search(val).draw();
        } else {
            // Manual filter if DataTable not loaded
            $('#adminRequestsTable tbody tr').each(function() {
                let cellText = $(this).find('.req-category-cell').text().trim();
                if (val === "" || cellText === val) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        }
    });
});
</script>

<?php include_once '../../../includes/footer.php'; ?>
