<?php
// admin/asset_issues.php - List of all asset issues reported
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

// Handle issue resolution via AJAX/POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'resolve_issue') {
    $issue_id = $_POST['issue_id'];
    $notes = $_POST['resolution_notes'];
    $stmt = $pdo->prepare("UPDATE asset_issue_reports SET status = 'Resolved', resolution_notes = ?, resolved_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->execute([$notes, $issue_id]);
    echo json_encode(['success' => true]);
    exit;
}

// Filters
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Fetch all issues
$sql = "SELECT ir.*, a.name as asset_name, a.asset_code, e.first_name, e.last_name, e.emp_id, e.phone 
        FROM asset_issue_reports ir 
        LEFT JOIN assets a ON ir.asset_id = a.id 
        JOIN employees e ON ir.employee_id = e.id 
        WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (a.name LIKE ? OR a.asset_code LIKE ? OR e.first_name LIKE ? OR e.last_name LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
}

if ($status_filter) {
    $sql .= " AND ir.status = ?";
    $params[] = $status_filter;
}

if (isset($_GET['type']) && $_GET['type'] !== '') {
    $sql .= " AND ir.issue_type = ?";
    $params[] = $_GET['type'];
}

$sql .= " ORDER BY ir.report_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$issues = $stmt->fetchAll();

include_once '../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Raise Request Reports</h1>
        <p style="color: var(--text-muted); font-size: 0.9rem;">Monitor and resolve equipment problems reported by employees</p>
    </div>
</div>

<!-- Filters -->
<div class="card-table filters-section" style="margin-bottom: 25px;">
    <form id="filterForm" class="filter-flex" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; padding: 20px;">
        <div class="form-group" style="flex: 1; min-width: 250px; margin-bottom: 0;">
            <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 0.85rem; color: #666;">Search Issue</label>
            <input type="text" name="search" class="form-input" value="<?= sanitize($search) ?>" placeholder="Asset Name, Code, or Employee Name..." style="width: 100%; padding: 10px 15px; border-radius: 8px; border: 1px solid #ddd;">
        </div>
        <div class="form-group" style="flex: 0 0 180px; margin-bottom: 0;">
            <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 0.85rem; color: #666;">Status</label>
            <select name="status" class="form-input" style="width: 100%; padding: 10px 15px; border-radius: 8px; border: 1px solid #ddd;">
                <option value="">All Statuses</option>
                <option value="Pending" <?= $status_filter === 'Pending' ? 'selected' : '' ?>>Pending</option>
                <option value="Resolved" <?= $status_filter === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
            </select>
        </div>
        <div class="form-group" style="flex: 0 0 180px; margin-bottom: 0;">
            <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 0.85rem; color: #666;">Request Type</label>
            <select name="type" class="form-input" style="width: 100%; padding: 10px 15px; border-radius: 8px; border: 1px solid #ddd;">
                <option value="">All Types</option>
                <option value="Hardware Issue" <?= ($_GET['type'] ?? '') === 'Hardware Issue' ? 'selected' : '' ?>>Hardware Issue</option>
                <option value="Software Issue" <?= ($_GET['type'] ?? '') === 'Software Issue' ? 'selected' : '' ?>>Software Issue</option>
                <option value="Others" <?= ($_GET['type'] ?? '') === 'Others' ? 'selected' : '' ?>>Others</option>
            </select>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <button type="submit" class="btn btn-primary" style="padding: 10px 25px; border-radius: 8px; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-filter"></i> Filter
            </button>
        </div>
        <?php if($search || $status_filter): ?>
        <div class="form-group" style="margin-bottom: 0;">
            <a href="asset_issues.php" class="btn btn-outline" style="padding: 10px 25px; border-radius: 8px; text-decoration: none; display: inline-block;">
                <i class="fas fa-sync"></i> Clear
            </a>
        </div>
        <?php endif; ?>
    </form>
</div>

<style>
    .card-table table td, .card-table table th {
        white-space: nowrap;
        vertical-align: middle;
    }
    @media (max-width: 768px) {
        .filter-flex {
            flex-direction: column;
            align-items: stretch !important;
            padding: 15px !important;
        }
        .filter-flex .form-group {
            flex: 1 1 100% !important;
            width: 100% !important;
            min-width: 0 !important;
            margin-bottom: 15px !important;
        }
        .filter-flex button, .filter-flex a {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<div class="card-table">
    <div class="table-header">
        <h3 style="font-size:1.1rem; font-weight:600;">Reported Issues</h3>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Asset</th>
                    <th>Employee</th>
                    <th>Contact No</th>
                    <th>Request Type</th>
                    <th>Description</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($issues as $issue): ?>
                <tr>
                    <td><?= date('d M Y', strtotime($issue['report_date'])) ?></td>
                    <td>
                        <?php if($issue['asset_id']): ?>
                            <div style="font-weight: 600;"><?= sanitize($issue['asset_name']) ?></div>
                            <div style="font-size: 0.75rem; color: var(--primary-green);"><?= sanitize($issue['asset_code']) ?></div>
                        <?php else: ?>
                            <div style="font-weight: 600; color: #666;">General Support / Other</div>
                            <div style="font-size: 0.75rem; color: #999;">Not asset specific</div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="font-weight: 600; display: flex; align-items: center; gap: 8px;">
                            <?= sanitize($issue['first_name'] . ' ' . $issue['last_name']) ?>
                            <span style="font-size: 0.75rem; color: #666; font-weight: 400;">(ID: <?= sanitize($issue['emp_id']) ?>)</span>
                        </div>
                    </td>
                    <td>
                        <a href="tel:<?= sanitize($issue['phone']) ?>" style="text-decoration: none; font-weight: 500; color: #1e8731; display: flex; align-items: center; gap: 5px;">
                            <i class="fas fa-phone-alt"></i> <?= sanitize($issue['phone'] ?: 'N/A') ?>
                        </a>
                    </td>
                    <td>
                        <span class="badge" style="background: #f0f0f0; color: #333; font-size: 0.75rem; font-weight: 600;">
                            <?= sanitize($issue['issue_type'] ?: 'Others') ?>
                        </span>
                    </td>
                    <td>
                        <button type="button" onclick="showFullIssue('<?= addslashes(sanitize($issue['issue_description'])) ?>')" style="color: var(--primary-green); font-weight: 600; font-size: 0.8rem; cursor: pointer; border: none; background: #e8f5e9; padding: 6px 12px; border-radius: 6px; display: flex; align-items: center; gap: 5px;">
                            <i class="fas fa-eye"></i> View Details
                        </button>
                    </td>
                    <td>
                        <span class="badge <?= $issue['status'] === 'Pending' ? 'badge-pending' : 'badge-present' ?>">
                            <?= $issue['status'] ?>
                        </span>
                    </td>
                    <td>
                        <?php if($issue['status'] === 'Pending'): ?>
                        <button class="btn btn-primary" style="padding: 5px 12px; font-size: 0.8rem;" onclick="resolveIssue(<?= $issue['id'] ?>)">
                            Resolve
                        </button>
                        <?php else: ?>
                            <div style="font-size: 0.85rem; color: #2e7d32; font-weight: 500;">
                                <i class="fas fa-check-circle"></i> Resolved
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Resolve Issue -->
<div class="modal-overlay" id="modalResolve">
    <div class="modal">
        <div class="modal-header">
            <h3>Resolve Issue</h3>
            <button class="modal-close" onclick="closeModal('modalResolve')">&times;</button>
        </div>
        <form id="resolveForm">
            <input type="hidden" name="action" value="resolve_issue">
            <input type="hidden" name="issue_id" id="resolveIssueId">
            <div class="modal-body">
                <div class="form-group">
                    <label>Resolution Notes <span style="color:red;">*</span></label>
                    <textarea name="resolution_notes" class="form-input" rows="4" required placeholder="Describe how the issue was fixed..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalResolve')">Cancel</button>
                <button type="submit" class="btn btn-primary">Mark as Resolved</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: View Full Issue -->
<div class="modal-overlay" id="modalViewIssue">
    <div class="modal">
        <div class="modal-header" style="background: #f9f9f9; padding: 20px 25px; border-bottom: 1px solid #eee;">
            <h3 style="margin: 0; font-family: 'Outfit', sans-serif;">Full Issue Description</h3>
            <button class="modal-close" onclick="closeModal('modalViewIssue')">&times;</button>
        </div>
        <div class="modal-body" style="padding: 25px; min-height: 100px;">
            <p id="fullIssueText" style="line-height: 1.6; color: #444; white-space: pre-wrap; word-break: break-all; font-size: 0.95rem; margin: 0;"></p>
        </div>
        <div class="modal-footer" style="padding: 15px 25px; border-top: 1px solid #eee;">
            <button type="button" class="btn btn-primary" onclick="closeModal('modalViewIssue')" style="border-radius: 8px;">Close</button>
        </div>
    </div>
</div>

<script>
function showFullIssue(text) {
    document.getElementById('fullIssueText').innerText = text;
    openModal('modalViewIssue');
}

function openModal(id) {
    document.getElementById(id).classList.add('active');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

function resolveIssue(id) {
    document.getElementById('resolveIssueId').value = id;
    openModal('modalResolve');
}

document.getElementById('resolveForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    fetch('asset_issues.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        if(res.success) {
            location.reload();
        } else {
            alert('Failed to resolve issue.');
        }
    });
});
</script>

<?php include_once '../includes/footer.php'; ?>
