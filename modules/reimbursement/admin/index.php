<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireAdmin();

include_once '../../../includes/header.php';
?>

<link rel="stylesheet" href="<?= url('modules/reimbursement/assets/css/reimbursement.css') ?>">

<div class="reimbursement-container">
    <div class="page-header">
        <h2>Manage Reimbursements (Admin)</h2>
    </div>

    <!-- Filter Tabs -->
    <div class="filter-tabs">
        <button class="filter-tab active" onclick="loadAllClaims('')">All Claims</button>
        <button class="filter-tab" onclick="loadAllClaims('pending')">Pending</button>
        <button class="filter-tab" onclick="loadAllClaims('approved')">Approved</button>
        <button class="filter-tab" onclick="loadAllClaims('rejected')">Rejected</button>
    </div>

    <!-- Claims List -->
    <div class="claims-table-card">
        <div class="table-responsive">
            <table class="table no-auto-dt" id="reimbursementTable">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Amount</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Description</th>
                        <th>Bill</th>
                        <th>Actions / Remark</th>
                    </tr>
                </thead>
                <tbody id="allClaimsList">
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Remark Modal -->
<div id="remarkModal">
    <div class="modal-content">
        <h3 style="margin-top:0;"><span id="modalActionTitle">Review</span> Claim</h3>
        <p style="font-size:0.9rem; color:#666; margin-bottom:15px;">Add an optional remark for the employee.</p>
        <textarea id="adminRemarkInput" class="form-control" rows="4" placeholder="Enter reason or remark..."></textarea>
        <div style="margin-top:20px; text-align:right;">
            <button class="btn btn-outline" onclick="closeReviewModal()" style="margin-right:10px;">Cancel</button>
            <button id="submitReviewBtn" class="btn btn-primary" onclick="submitReview()">Confirm</button>
        </div>
    </div>
</div>

<!-- View Description Modal -->
<div id="viewDescModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
    <div class="modal-content" style="max-width:500px;">
        <h3 style="margin-top:0;">Description Details</h3>
        <div id="descText" style="font-size:0.95rem; color:#444; line-height:1.6; max-height:300px; overflow-y:auto; padding:10px; background:#f9f9f9; border-radius:8px;"></div>
        <div style="margin-top:20px; text-align:right;">
            <button class="btn btn-primary" onclick="closeDescModal()">Close</button>
        </div>
    </div>
</div>

<script src="<?= url('modules/reimbursement/assets/js/reimbursement.js') ?>?v=<?= ASSET_VERSION ?>"></script>

<?php include_once '../../../includes/footer.php'; ?>
