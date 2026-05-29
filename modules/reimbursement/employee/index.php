<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireLoggedIn();

include_once '../../../includes/header.php';
?>

<link rel="stylesheet" href="<?= url('modules/reimbursement/assets/css/reimbursement.css') ?>">

<div class="reimbursement-container">
    <div class="page-header">
        <h2>Reimbursement Claims</h2>
    </div>

    <!-- Claim Submission Form -->
    <div class="claim-form-card">
        <h4 style="margin-top:0; margin-bottom:20px; font-size:1.1rem; color:#333;">Submit New Claim</h4>
        <form id="claimForm" enctype="multipart/form-data">
            <div class="grid-2">
                <div class="form-group">
                    <label>Amount (₹)</label>
                    <input type="number" step="0.01" name="amount" class="form-control" placeholder="0.00" required>
                </div>
                <div class="form-group">
                    <label>Expense Type</label>
                    <select name="expense_type" class="form-control" required>
                        <option value="">Select Type</option>
                        <option value="Travel">Travel</option>
                        <option value="Food">Food</option>
                        <option value="Stay">Stay</option>
                        <option value="Office Supplies">Office Supplies</option>
                        <option value="Others">Others</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Expense Date</label>
                    <input type="date" name="expense_date" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Bill Copy (JPG/PNG/PDF)</label>
                    <input type="file" name="bill_file" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                </div>
            </div>
            <div class="form-group" style="margin-top:20px;">
                <label>Description / Reason</label>
                <textarea name="description" class="form-control" rows="2" placeholder="Briefly explain the expense..."></textarea>
            </div>
            <div style="margin-top:20px; text-align:right;">
                <button type="submit" class="btn btn-primary">Submit Claim</button>
            </div>
        </form>
    </div>

    <!-- Claims List -->
    <div class="claims-table-card">
        <div style="padding:20px; border-bottom:1px solid #eee;">
            <h4 style="margin:0; font-size:1rem; color:#333;">My Recent Claims</h4>
        </div>
        <div class="table-responsive">
            <table class="table no-auto-dt" id="reimbursementTable">
                <thead>
                    <tr>
                        <th>Amount</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Description</th>
                        <th>Bill</th>
                        <th>Admin Remark</th>
                    </tr>
                </thead>
                <tbody id="myClaimsList">
                </tbody>
            </table>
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
