<?php
// admin/asset_details.php - Detailed Asset View & History
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../models/Asset.php';
require_once '../models/AssetAssignment.php';
requireAdmin();

$id = $_GET['id'] ?? null;
if (!$id) {
    redirect('admin/assets.php');
}

$assetModel = new Asset($pdo);
$assignmentModel = new AssetAssignment($pdo);

$asset = $assetModel->getById($id);
if (!$asset) {
    redirect('admin/assets.php');
}

$history = $assignmentModel->getAssetHistory($id);

// Check current assignment
$current_assignment = null;
foreach ($history as $h) {
    if ($h['status'] === 'Active') {
        $current_assignment = $h;
        break;
    }
}

// Fetch issue reports for this asset
$stmt = $pdo->prepare("SELECT ir.*, e.first_name, e.last_name 
                      FROM asset_issue_reports ir 
                      JOIN employees e ON ir.employee_id = e.id 
                      WHERE ir.asset_id = ? 
                      ORDER BY ir.report_date DESC");
$stmt->execute([$id]);
$issues = $stmt->fetchAll();

include_once '../includes/header.php';
?>

<div class="page-header">
    <div>
        <a href="assets.php" style="text-decoration: none; color: var(--primary-green); font-weight: 600; display: flex; align-items: center; gap: 5px; margin-bottom: 10px;">
            <i class="fas fa-arrow-left"></i> Back to Assets
        </a>
        <h1>Asset Details: <?= sanitize($asset['asset_code']) ?></h1>
    </div>
    <div class="flex-responsive">
        <button class="btn btn-outline" onclick="location.href='assets.php?edit=<?= $id ?>'">
            <i class="fas fa-edit"></i> Edit Asset
        </button>
    </div>
</div>

<div class="grid-3" style="grid-template-columns: 1fr 2fr; gap: 25px;">
    <!-- Left Column: Asset Info -->
    <div>
        <div class="card-table" style="padding: 25px; margin-bottom: 25px;">
            <div style="text-align: center; margin-bottom: 20px;">
                <div style="width: 80px; height: 80px; background: #f0f4f8; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; font-size: 2rem; color: var(--primary-green);">
                    <i class="fas fa-laptop-code"></i>
                </div>
                <h3 style="margin-bottom: 5px;"><?= sanitize($asset['name']) ?></h3>
                <span class="badge <?= $asset['status'] === 'Available' ? 'badge-present' : ($asset['status'] === 'Assigned' ? 'badge-pending' : 'badge-absent') ?>">
                    <?= $asset['status'] ?>
                </span>
            </div>

            <div style="display: flex; flex-direction: column; gap: 15px; border-top: 1px solid #f0f0f0; padding-top: 20px;">
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-muted); font-size: 0.9rem;">Category</span>
                    <span style="font-weight: 500;"><?= sanitize($asset['category_name']) ?></span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-muted); font-size: 0.9rem;">Brand</span>
                    <span style="font-weight: 500;"><?= sanitize($asset['brand'] ?: 'N/A') ?></span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-muted); font-size: 0.9rem;">Serial Number</span>
                    <span style="font-weight: 500;"><?= sanitize($asset['serial_number'] ?: 'N/A') ?></span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-muted); font-size: 0.9rem;">Purchase Date</span>
                    <span style="font-weight: 500;"><?= $asset['purchase_date'] ? date('d M Y', strtotime($asset['purchase_date'])) : 'N/A' ?></span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-muted); font-size: 0.9rem;">Warranty End</span>
                    <span style="font-weight: 500;"><?= $asset['warranty_end_date'] ? date('d M Y', strtotime($asset['warranty_end_date'])) : 'N/A' ?></span>
                </div>
            </div>

            <div style="margin-top: 25px; padding: 15px; background: #fdfdfd; border-radius: 10px; border: 1px dashed #ddd;">
                <h4 style="font-size: 0.85rem; color: var(--text-muted); text-transform: uppercase; margin-bottom: 10px;">Description</h4>
                <p style="font-size: 0.9rem; color: #555;"><?= nl2br(sanitize($asset['description'] ?: 'No description provided.')) ?></p>
            </div>
        </div>

        <?php if($current_assignment): ?>
        <div class="card-table" style="padding: 20px; border-left: 5px solid var(--primary-green);">
            <h4 style="margin-bottom: 15px; font-size: 1rem; color: var(--dark-brown);">Current Assignee</h4>
            <div style="display: flex; align-items: center; gap: 15px;">
                <div style="width: 45px; height: 45px; border-radius: 50%; background: #e8f5e9; color: var(--primary-green); display: flex; align-items: center; justify-content: center; font-weight: bold;">
                    <?= substr($current_assignment['first_name'], 0, 1) ?>
                </div>
                <div>
                    <div style="font-weight: 600;"><?= sanitize($current_assignment['first_name'] . ' ' . $current_assignment['last_name']) ?></div>
                    <div style="font-size: 0.8rem; color: var(--text-muted);">Assigned on <?= date('d M Y', strtotime($current_assignment['assigned_date'])) ?></div>
                </div>
            </div>
            <div style="margin-top: 15px;">
                <button class="btn btn-primary" style="width: 100%; justify-content: center; background: #2e7d32;" onclick="returnAsset()">
                    <i class="fas fa-undo"></i> Mark as Returned
                </button>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Right Column: History & Issues -->
    <div>
        <!-- Assignment History -->
        <div class="card-table" style="margin-bottom: 25px;">
            <div class="table-header">
                <h3 style="font-size:1.1rem; font-weight:600;">Assignment History</h3>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Assigned Date</th>
                            <th>Return Date</th>
                            <th>Status</th>
                            <th>Handled By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($history as $h): ?>
                        <tr>
                            <td>
                                <div style="font-weight: 500;"><?= sanitize($h['first_name'] . ' ' . $h['last_name']) ?></div>
                                <div style="font-size: 0.75rem; color: #999;"><?= sanitize($h['emp_id']) ?></div>
                            </td>
                            <td><?= date('d M Y', strtotime($h['assigned_date'])) ?></td>
                            <td><?= $h['return_date'] ? date('d M Y', strtotime($h['return_date'])) : '<span style="color:#ccc;">-</span>' ?></td>
                            <td>
                                <span class="badge <?= $h['status'] === 'Active' ? 'badge-pending' : 'badge-present' ?>">
                                    <?= $h['status'] ?>
                                </span>
                            </td>
                            <td><span style="font-size: 0.85rem;"><?= sanitize($h['admin_name']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Issue Reports -->
        <div class="card-table">
            <div class="table-header">
                <h3 style="font-size:1.1rem; font-weight:600;">Issue Reports</h3>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Report Date</th>
                            <th>Employee</th>
                            <th>Issue Description</th>
                            <th>Status</th>
                            <th>Resolution</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($issues as $issue): ?>
                        <tr>
                            <td><?= date('d M Y', strtotime($issue['report_date'])) ?></td>
                            <td><?= sanitize($issue['first_name']) ?></td>
                            <td><div style="max-width: 200px; font-size: 0.85rem;"><?= sanitize($issue['issue_description']) ?></div></td>
                            <td>
                                <span class="badge <?= $issue['status'] === 'Pending' ? 'badge-pending' : ($issue['status'] === 'Resolved' ? 'badge-present' : 'badge-pending') ?>">
                                    <?= $issue['status'] ?>
                                </span>
                            </td>
                            <td>
                                <?php if($issue['status'] === 'Pending'): ?>
                                <button class="btn btn-outline" style="padding: 4px 8px; font-size: 0.75rem;">Resolve</button>
                                <?php else: ?>
                                <span style="font-size: 0.85rem; color: #666;"><?= sanitize($issue['resolution_notes']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function returnAsset() {
    // Redirect or open modal from assets.php logic. 
    // For simplicity, let's just go back to assets.php and trigger the modal or have a return handler here.
    // I'll implement a simple confirm here for demonstration.
    if(confirm('Mark this asset as returned?')) {
        const formData = new FormData();
        formData.append('action', 'return_asset');
        formData.append('assignment_id', '<?= $current_assignment['id'] ?? 0 ?>');
        formData.append('return_date', '<?= date('Y-m-d') ?>');
        
        fetch('../ajax/asset_handler', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(res => {
            if(res.success) {
                location.reload();
            } else {
                alert(res.message);
            }
        });
    }
}
</script>

<?php include_once '../includes/footer.php'; ?>
