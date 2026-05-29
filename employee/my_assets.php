<?php
// employee/my_assets.php - Employee's Assigned Assets (RE-DESIGNED)
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../models/AssetAssignment.php';
requireEmployee();

$assignmentModel = new AssetAssignment($pdo);
$myAssets = $assignmentModel->getEmployeeAssets($_SESSION['emp_id']);

include_once '../includes/header.php';
?>

<style>
    .asset-page-header {
        background: linear-gradient(135deg, #1e8731 0%, #0a0909 100%);
        padding: 40px;
        border-radius: 20px;
        color: white;
        margin-bottom: 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: var(--shadow-lg);
        position: relative;
        overflow: hidden;
    }
    .asset-page-header::before {
        content: '';
        position: absolute;
        top: -50px;
        right: -50px;
        width: 150px;
        height: 150px;
        background: rgba(255,255,255,0.1);
        border-radius: 50%;
    }
    .asset-header-info h1 { font-size: 2rem; margin-bottom: 5px; font-family: 'Outfit', sans-serif; }
    .asset-header-info p { opacity: 0.8; font-size: 0.95rem; }
    
    .asset-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 25px;
        margin-bottom: 40px;
    }
    
    .premium-asset-card {
        background: white;
        border-radius: 20px;
        padding: 0;
        box-shadow: var(--shadow-sm);
        transition: all 0.3s ease;
        border: 1px solid rgba(0,0,0,0.05);
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    .premium-asset-card:hover {
        transform: translateY(-10px);
        box-shadow: var(--shadow-lg);
    }
    .card-top {
        padding: 25px;
        background: #fdfdfd;
        border-bottom: 1px solid #f0f0f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .asset-icon-box {
        width: 55px;
        height: 55px;
        background: #e8f5e9;
        color: #1e8731;
        border-radius: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }
    .card-body { padding: 25px; }
    .asset-meta {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 25px;
    }
    .meta-item label {
        display: block;
        font-size: 0.75rem;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }
    .meta-item span {
        font-weight: 600;
        color: var(--dark-brown);
        font-size: 0.95rem;
    }
    .card-actions {
        padding: 20px 25px;
        background: #fafafa;
        border-top: 1px solid #f0f0f0;
        display: flex;
        gap: 12px;
    }
    .btn-report {
        background: #fff;
        border: 1.5px solid #d63031;
        color: #d63031;
        flex: 1;
        padding: 12px;
        border-radius: 12px;
        font-weight: 600;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.3s;
    }
    .btn-report:hover { background: #d63031; color: #fff; }
    
    @media (max-width: 768px) {
        .asset-page-header { padding: 25px; flex-direction: column; text-align: center; gap: 20px; }
        .asset-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="asset-page-header">
    <div class="asset-header-info">
        <h1>Asset & Support Workspace</h1>
        <p>Everything you need to manage your assigned office equipment and get support</p>
        <button class="btn btn-primary" onclick="reportIssue(null, 'General Support / Not Asset Specific')" style="margin-top: 15px; background: white; color: #1e8731; border: none; font-weight: 700; padding: 10px 20px; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
            <i class="fas fa-plus-circle"></i> Raise New Support Request
        </button>
    </div>
    <div style="background: rgba(255,255,255,0.2); padding: 15px 30px; border-radius: 15px; backdrop-filter: blur(5px);">
        <div style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px;">Assigned Items</div>
        <div style="font-size: 2.2rem; font-weight: 800;"><?= count($myAssets) ?></div>
    </div>
</div>

<?php if(empty($myAssets)): ?>
<div class="card-table" style="padding: 80px 20px; text-align: center; background: white; border-radius: 20px;">
    <div style="width: 120px; height: 120px; background: #f5f5f5; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 25px;">
        <i class="fas fa-box-open" style="font-size: 3rem; color: #ccc;"></i>
    </div>
    <h3 style="font-size: 1.5rem; color: #333;">No assets found</h3>
    <p style="color: #999; max-width: 400px; margin: 10px auto;">You don't have any company equipment assigned to your account right now.</p>
</div>
<?php else: ?>
<div class="asset-grid">
    <?php foreach($myAssets as $asset): ?>
    <div class="premium-asset-card">
        <div class="card-top">
            <div style="display: flex; align-items: center; gap: 15px;">
                <div class="asset-icon-box">
                    <i class="fas fa-laptop"></i>
                </div>
                <div>
                    <h3 style="font-size: 1.1rem; margin: 0;"><?= sanitize($asset['asset_name']) ?></h3>
                    <span style="font-size: 0.75rem; color: #1e8731; font-weight: 700;"><?= sanitize($asset['asset_code']) ?></span>
                </div>
            </div>
            <span class="badge badge-present" style="background: #e8f5e9; color: #1e8731; border: 1px solid #c8e6c9;">ACTIVE</span>
        </div>
        <div class="card-body">
            <div class="asset-meta">
                <div class="meta-item">
                    <label>Brand / Model</label>
                    <span><?= sanitize($asset['brand'] ?: 'Generic') ?></span>
                </div>
                <div class="meta-item">
                    <label>Category</label>
                    <span><?= sanitize($asset['category_name']) ?></span>
                </div>
                <div class="meta-item">
                    <label>Serial Number</label>
                    <span style="font-family: monospace;"><?= sanitize($asset['serial_number'] ?: 'N/A') ?></span>
                </div>
                <div class="meta-item">
                    <label>Assigned Date</label>
                    <span><?= date('d M, Y', strtotime($asset['assigned_date'])) ?></span>
                </div>
            </div>
            <div style="background: #fdfaf6; padding: 12px; border-radius: 10px; border: 1px solid #faeddc; font-size: 0.85rem; color: #856404;">
                <i class="fas fa-info-circle"></i> Please raise a request for any hardware issues immediately.
            </div>
        </div>
        <div class="card-actions">
            <button class="btn-report" onclick="reportIssue(<?= $asset['asset_id'] ?>, '<?= sanitize($asset['asset_name']) ?>')">
                <i class="fas fa-triangle-exclamation"></i> Raise Request
            </button>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Reported Issues Table -->
<div class="card-table" style="border-radius: 20px; overflow: hidden;">
    <div class="table-header" style="background: #fafafa; padding: 25px;">
        <h3 style="font-size:1.2rem; font-weight:700; color: var(--dark-brown);">Issue Tracking History</h3>
    </div>
    <div class="table-responsive">
        <?php
        $stmt = $pdo->prepare("SELECT ir.*, a.name as asset_name 
                              FROM asset_issue_reports ir 
                              LEFT JOIN assets a ON ir.asset_id = a.id 
                              WHERE ir.employee_id = ? 
                              ORDER BY ir.report_date DESC LIMIT 5");
        $stmt->execute([$_SESSION['emp_id']]);
        $myIssues = $stmt->fetchAll();
        ?>
        <table class="no-auto-dt" style="border: none;">
            <thead>
                <tr style="background: #fff;">
                    <th style="padding: 20px;">Reported Date</th>
                    <th>Asset Details</th>
                    <th>Issue Description</th>
                    <th>Current Status</th>
                    <th>Admin Resolution</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($myIssues)): ?>
                <tr><td colspan="5" style="text-align: center; color: #999; padding: 40px;">No recent issue reports found.</td></tr>
                <?php endif; ?>
                <?php foreach($myIssues as $iss): ?>
                <tr>
                    <td style="padding: 20px; font-weight: 500;"><?= date('d M Y', strtotime($iss['report_date'])) ?></td>
                    <td>
                        <div style="font-weight: 600;"><?= sanitize($iss['asset_name'] ?: 'General Support / Other') ?></div>
                    </td>
                    <td>
                        <button type="button" onclick="showFullIssue('Issue Description', '<?= addslashes(sanitize($iss['issue_description'])) ?>')" style="color: #1e8731; font-weight: 600; font-size: 0.85rem; cursor: pointer; border: none; background: #e8f5e9; padding: 8px 15px; border-radius: 8px; display: flex; align-items: center; gap: 8px; transition: all 0.3s;">
                            <i class="fas fa-eye"></i> View Details
                        </button>
                    </td>
                    <td>
                        <span class="badge <?= $iss['status'] === 'Pending' ? 'badge-pending' : 'badge-present' ?>" style="padding: 6px 15px;">
                            <?= $iss['status'] ?>
                        </span>
                    </td>
                    <td>
                        <?php if($iss['status'] === 'Resolved'): ?>
                        <button type="button" onclick="showFullIssue('Resolution Notes', '<?= addslashes(sanitize($iss['resolution_notes'])) ?>')" style="color: #1e8731; font-weight: 600; font-size: 0.85rem; cursor: pointer; border: none; background: #e8f5e9; padding: 8px 15px; border-radius: 8px; display: flex; align-items: center; gap: 8px; transition: all 0.3s; width: fit-content;">
                            <i class="fas fa-check-circle"></i> View Resolution
                        </button>
                        <?php else: ?>
                        <span style="color: #999; font-style: italic;"><i class="fas fa-hourglass-half"></i> Processing...</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: View Full Issue/Resolution -->
<div class="modal-overlay" id="modalViewIssue">
    <div class="modal" style="border-radius: 20px;">
        <div class="modal-header" style="background: #f9f9f9; padding: 20px 25px; border-bottom: 1px solid #eee;">
            <h3 id="modalIssueTitle" style="margin: 0; font-family: 'Outfit', sans-serif;">Details</h3>
            <button class="modal-close" onclick="closeModal('modalViewIssue')">&times;</button>
        </div>
        <div class="modal-body" style="padding: 25px;">
            <p id="fullIssueText" style="line-height: 1.6; color: #444; white-space: pre-wrap; word-break: break-all; font-size: 0.95rem; margin: 0;"></p>
        </div>
        <div class="modal-footer" style="padding: 15px 25px; border-top: 1px solid #eee;">
            <button type="button" class="btn btn-primary" onclick="closeModal('modalViewIssue')" style="border-radius: 12px; background: var(--primary-green);">Close</button>
        </div>
    </div>
</div>

<!-- Modal: Report Issue (Styled) -->
<div class="modal-overlay" id="modalIssue">
    <div class="modal" style="border-radius: 25px;">
        <div class="modal-header" style="background: #fff; padding: 25px 30px;">
            <h3 style="font-family: 'Outfit', sans-serif;">Raise Request</h3>
            <button class="modal-close" onclick="closeModal('modalIssue')">&times;</button>
        </div>
        <form id="issueForm">
            <input type="hidden" name="action" value="report_issue">
            <input type="hidden" name="asset_id" id="issueAssetId">
            <div class="modal-body" style="padding: 30px;">
                <div class="form-group">
                    <label>Selected Equipment</label>
                    <input type="text" id="issueAssetName" class="form-input" readonly style="background: #f9f9f9; border-color: #eee; font-weight: 600;">
                </div>
                <div class="form-group">
                    <label>Request Type <span style="color:#d63031;">*</span></label>
                    <select name="issue_type" class="form-input" required style="width: 100%; padding: 12px; border-radius: 12px; border: 1px solid #ddd;">
                        <option value="Hardware Issue">Hardware Issue</option>
                        <option value="Software Issue">Software Issue</option>
                        <option value="Others">Others</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Describe what's wrong <span style="color:#d63031;">*</span></label>
                    <textarea name="issue_description" class="form-input" rows="5" required placeholder="Example: Screen is flickering, Battery not charging, Software installation error..."></textarea>
                </div>
                <p style="font-size: 0.8rem; color: #999;"><i class="fas fa-shield-halved"></i> This report will be sent directly to the IT/HR department for immediate review.</p>
            </div>
            <div class="modal-footer" style="padding: 20px 30px;">
                <button type="button" class="btn btn-outline" style="border:none; color: #666;" onclick="closeModal('modalIssue')">Discard</button>
                <button type="submit" class="btn btn-primary" style="background: #d63031; padding: 12px 30px; border-radius: 12px;">Submit Report</button>
            </div>
        </form>
    </div>
</div>

<script>
function showFullIssue(title, text) {
    document.getElementById('modalIssueTitle').innerText = title;
    document.getElementById('fullIssueText').innerText = text;
    openModal('modalViewIssue');
}

function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }

function reportIssue(id, name) {
    document.getElementById('issueAssetId').value = id ? id : '';
    document.getElementById('issueAssetName').value = name;
    openModal('modalIssue');
}

document.getElementById('issueForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    fetch('../ajax/asset_handler', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(res => {
        if(res.success) {
            alert('Your issue has been reported successfully.');
            location.reload();
        } else {
            alert(res.message);
        }
    });
});

function requestReturn(id) {
    if(confirm('Are you sure you want to request a return for this asset?')) {
        const formData = new FormData();
        formData.append('action', 'request_return');
        formData.append('asset_id', id);
        
        fetch('../ajax/asset_handler', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(res => {
            if(res.success) {
                alert('Your return request has been submitted to HR.');
                location.reload();
            } else {
                alert(res.message);
            }
        });
    }
}
</script>

<?php include_once '../includes/footer.php'; ?>
