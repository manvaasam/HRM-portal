<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireEmployee();

$emp_id = $_SESSION['emp_id'];

// Fetch current employee data
$stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
$stmt->execute([$emp_id]);
$user = $stmt->fetch();

// Fetch latest Profile Proof Document details
$doc_stmt = $pdo->prepare("SELECT id, file_path, status, rejection_reason FROM employee_documents WHERE emp_id_fk = ? AND doc_name = 'Profile Proof Document' AND is_deleted = 0 ORDER BY created_at DESC LIMIT 1");
$doc_stmt->execute([$emp_id]);
$proof_doc = $doc_stmt->fetch();

include_once '../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>My Profile</h1>
        <p style="color:#888; margin-top:5px; font-size:0.9rem;">Manage your personal, bank, and emergency contact details</p>
    </div>
</div>

<div id="profileToastContainer" style="position:fixed; top:20px; right:20px; z-index:9999;"></div>

<div style="max-width: 1000px; margin: 0 auto;">
    <!-- Avatar Card -->
    <div class="card" style="padding:25px; text-align:center; margin-bottom:25px;">
        <img src="https://ui-avatars.com/api/?name=<?= urlencode($user['first_name'].' '.$user['last_name']) ?>&background=1e8731&color=fff&size=100"
             style="width:100px; height:100px; border-radius:50%; border:4px solid #e8f5e9;" alt="avatar">
        <h2 style="margin-top:15px; font-size:1.3rem;" id="profileDisplayName"><?= sanitize($user['first_name'] . ' ' . $user['last_name']) ?></h2>
        <p style="color:#888; font-size:0.9rem;"><?= sanitize($user['emp_id']) ?> &nbsp;·&nbsp; <?= sanitize($user['email']) ?></p>
        <div style="display:inline-flex; align-items:center; gap:8px; margin-top:10px; padding:6px 16px; background:#f0fdf4; border-radius:50px; border:1px solid #bbf7d0;">
            <span style="font-weight:700; color:#1e8731; filter: blur(4px); transition: filter 0.3s;" id="salaryAmount">₹<?= number_format($user['salary'] ?? 0, 2) ?></span>
            <i class="fas fa-eye" id="salaryToggle" onclick="toggleSalary()" style="cursor:pointer; color:#666; font-size:0.8rem;" title="Show/Hide Salary"></i>
            <span style="font-size:0.75rem; color:#666;">/month</span>
        </div>
    </div>

    <!-- Unified Profile Form -->
    <form id="bankDetailsForm" enctype="multipart/form-data">
        <!-- Section 1: Basic Info -->
        <div class="card" style="padding:30px; margin-bottom:25px;">
            <h3 style="font-size:1rem; font-weight:700; margin-bottom:20px; display:flex; align-items:center; gap:10px; color:#1e8731;">
                <i class="fas fa-user-circle"></i> Basic Information
                <span style="font-size:0.75rem; background:#f0fdf4; color:#1e8731; border:1px solid #bbf7d0; padding:2px 8px; border-radius:20px; font-weight:500; margin-left:auto;">Editable by you</span>
            </h3>
            <div class="grid-2">
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" name="first_name" class="form-input"
                           value="<?= sanitize($user['first_name'] ?? '') ?>"
                           oninput="this.value = this.value.replace(/[^A-Za-z\s]/g, '')" required>
                </div>
                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" name="last_name" class="form-input"
                           value="<?= sanitize($user['last_name'] ?? '') ?>"
                           oninput="this.value = this.value.replace(/[^A-Za-z\s]/g, '')" required>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" class="form-input"
                           value="<?= sanitize($user['phone'] ?? '') ?>"
                           oninput="this.value = this.value.replace(/[^0-9]/g, '')" maxlength="15">
                </div>
                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="dob" class="form-input"
                           value="<?= sanitize($user['dob'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender" class="form-input">
                        <option value="">Select Gender</option>
                        <option value="Male"   <?= ($user['gender'] ?? '') === 'Male'   ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= ($user['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                        <option value="Other"  <?= ($user['gender'] ?? '') === 'Other'  ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Join Date</label>
                    <input type="text" class="form-input" value="<?= $user['join_date'] ? date('d M Y', strtotime($user['join_date'])) : '—' ?>" readonly style="background:#f8fafc; color:#64748b; cursor:not-allowed;">
                </div>
            </div>
        </div>

        <!-- Section 2: Bank Details -->
        <div class="card" style="padding:30px; margin-bottom:25px;">
            <h3 style="font-size:1rem; font-weight:700; margin-bottom:20px; display:flex; align-items:center; gap:10px; color:#1e8731;">
                <i class="fas fa-university"></i> Bank & Payment Details
                <span style="font-size:0.75rem; background:#f0fdf4; color:#1e8731; border:1px solid #bbf7d0; padding:2px 8px; border-radius:20px; font-weight:500; margin-left:auto;">Editable by you</span>
            </h3>
            <div class="grid-2">
                <div class="form-group">
                    <label>Bank Name</label>
                    <input type="text" name="bank_name" class="form-input"
                           value="<?= sanitize($user['bank_name'] ?? '') ?>"
                           oninput="this.value = this.value.replace(/[^A-Za-z\s]/g, '')"
                           placeholder="e.g. SBI, HDFC">
                </div>
                <div class="form-group">
                    <label>Account Holder Name</label>
                    <input type="text" name="holder_name" class="form-input"
                           value="<?= sanitize($user['holder_name'] ?? '') ?>"
                           oninput="this.value = this.value.replace(/[^A-Za-z\s]/g, '')"
                           placeholder="Name as per bank">
                </div>
                <div class="form-group">
                    <label>Account Number</label>
                    <input type="text" name="account_number" class="form-input"
                           value="<?= sanitize($user['account_number'] ?? '') ?>"
                           oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                           placeholder="Enter account number">
                </div>
                <div class="form-group">
                    <label>IFSC Code</label>
                    <input type="text" name="ifsc_code" class="form-input"
                           value="<?= sanitize($user['ifsc_code'] ?? '') ?>"
                           oninput="this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '')"
                           maxlength="11" placeholder="SBIN0001234">
                </div>
            </div>
            <div class="form-group" style="margin-top:10px;">
                <label>UPI ID</label>
                <div style="position:relative;">
                    <i class="fas fa-mobile-alt" style="position:absolute; left:15px; top:12px; color:#999;"></i>
                    <input type="text" name="upi_id" class="form-input" style="padding-left:40px;"
                           value="<?= sanitize($user['upi_id'] ?? '') ?>"
                           oninput="this.value = this.value.toLowerCase().replace(/[^a-z0-9@.]/g, '')"
                           placeholder="username@bank or phone@upi">
                </div>
                <p style="font-size:0.75rem; color:#888; margin-top:5px;">Required for quick reimbursements and UPI payments.</p>
            </div>
        </div>

        <!-- Section 3: Emergency Contact & Address -->
        <div class="card" style="padding:30px; margin-bottom:25px;">
            <h3 style="font-size:1rem; font-weight:700; margin-bottom:20px; display:flex; align-items:center; gap:10px; color:#1e8731;">
                <i class="fas fa-id-card"></i> Personal & Emergency Contact
                <span style="font-size:0.75rem; background:#f0fdf4; color:#1e8731; border:1px solid #bbf7d0; padding:2px 8px; border-radius:20px; font-weight:500; margin-left:auto;">Editable by you</span>
            </h3>

            <div class="form-group">
                <label>Current Address</label>
                <textarea name="address" class="form-input" rows="3" placeholder="Enter your full residential address"><?= sanitize($user['address'] ?? '') ?></textarea>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Emergency Contact Name</label>
                    <input type="text" name="emergency_contact_name" class="form-input"
                           value="<?= sanitize($user['emergency_contact_name'] ?? '') ?>"
                           oninput="this.value = this.value.replace(/[^A-Za-z\s]/g, '')"
                           placeholder="Name of person to contact">
                </div>
                <div class="form-group">
                    <label>Emergency Contact Phone</label>
                    <div style="display:flex; align-items:center;">
                        <span style="background:#f5f5f5; border:1px solid #ddd; border-right:none; padding:10px 15px; border-radius:8px 0 0 8px; color:#555; font-weight:600;">+91</span>
                        <input type="text" name="emergency_contact_phone" class="form-input"
                               value="<?= sanitize(preg_replace('/[^0-9]/', '', str_replace(['+91 ', '+91'], '', $user['emergency_contact_phone'] ?? ''))) ?>"
                               oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                               placeholder="10-digit number" maxlength="10"
                               style="border-radius:0 8px 8px 0;">
                    </div>
                </div>
            </div>

            <!-- Proof of Document -->
            <div class="form-group" style="margin-top:10px;">
                <label>Proof of Document (ID/Address Proof)</label>
                <?php if ($proof_doc): ?>
                    <div style="margin-bottom:12px; padding:12px; background:#f8fafc; border:1.5px solid #e2e8f0; border-radius:10px; display:flex; align-items:center; gap:12px;">
                        <i class="far fa-file-pdf" style="font-size:1.6rem; color:#d93025;"></i>
                        <div style="flex:1;">
                            <?php if (file_exists('../' . $proof_doc['file_path'])): ?>
                                <a href="<?= url($proof_doc['file_path']) ?>" target="_blank" style="font-weight:600; color:#1e8731; text-decoration:none;">View Current Uploaded Document</a>
                                <div style="font-size:0.75rem; color:#64748b; margin-top:2px;">Type: PDF/Image</div>
                            <?php else: ?>
                                <span style="font-weight:600; color:#dc2626;">File Missing from Server</span>
                                <div style="font-size:0.75rem; color:#888; margin-top:2px;">Please re-upload your document below.</div>
                            <?php endif; ?>
                        </div>
                        <div style="text-align:right;">
                            <?php if ($proof_doc['status'] === 'Approved'): ?>
                                <span class="badge badge-present" style="font-size:0.75rem;">Approved</span>
                            <?php elseif ($proof_doc['status'] === 'Rejected'): ?>
                                <div style="display:inline-flex; flex-direction:column; align-items:flex-end; gap:3px;">
                                    <span class="badge badge-absent" style="font-size:0.75rem;">Rejected</span>
                                    <?php if (!empty($proof_doc['rejection_reason'])): ?>
                                        <div style="font-size:0.7rem; color:#d93025; margin-top:2px; max-width:200px; word-break:break-word; line-height:1.2;">
                                            <strong>Reason:</strong> <?= sanitize($proof_doc['rejection_reason']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <span class="badge badge-pending" style="font-size:0.75rem;">Pending Approval</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <input type="file" name="proof_doc" class="form-input" accept=".pdf,.jpg,.jpeg,.png">
                <p style="font-size:0.75rem; color:#888; margin-top:5px;">Upload a copy of Aadhaar, PAN, or Passport. Leave empty to keep existing document.</p>
            </div>
        </div>

        <!-- Identity Confirmation -->
        <div class="card" style="padding:25px; margin-bottom:25px; border:1.5px solid #ffe082; background:#fffef5;">
            <label style="color:#f57f17; font-weight:700; font-size:0.9rem; display:flex; align-items:center; gap:8px; margin-bottom:12px;">
                <i class="fas fa-shield-alt"></i> Confirm Your Identity to Save Changes
            </label>
            <div style="position:relative;">
                <input type="password" name="current_password" id="confirm_password_field" class="form-input"
                       placeholder="Enter your current login password" required>
                <i class="fas fa-eye" id="toggleConfirmPassword"
                   onclick="togglePasswordVisibility('confirm_password_field', 'toggleConfirmPassword')"
                   style="position:absolute; right:15px; top:12px; cursor:pointer; color:#999; z-index:10;"></i>
            </div>
            <p style="font-size:0.75rem; color:#888; margin-top:8px;">Your password is required to authorize any changes to your profile.</p>
        </div>

        <!-- Save Button -->
        <div style="text-align:right; margin-bottom:30px;">
            <button type="button" id="saveProfileBtn" class="btn btn-primary" onclick="saveBankDetails()" style="padding:12px 35px; font-size:1rem;">
                <i class="fas fa-save"></i> Save All Changes
            </button>
        </div>
    </form>
</div>

<style>
.form-group label { display:block; font-size:0.85rem; font-weight:600; color:#444; margin-bottom:6px; }
.form-input { width:100%; padding:10px 14px; border:1.5px solid #eee; border-radius:10px; font-size:0.9rem; outline:none; color:#333; transition:border-color 0.3s; }
.form-input:focus { border-color:#1e8731; }
.badge-resigned { background:#fff7ed; color:#c2410c; border:1px solid #ffedd5; }
.badge-absent { background:#fef2f2; color:#991b1b; border:1px solid #fee2e2; }
.badge-pending { background:#fefce8; color:#a16207; border:1px solid #fef08a; }
.toast { padding:14px 20px; border-radius:12px; margin-bottom:10px; font-size:0.9rem; font-weight:500; box-shadow:0 4px 15px rgba(0,0,0,0.15); display:flex; align-items:center; gap:10px; animation:slideIn 0.3s ease; min-width:280px; }
.toast-success { background:#1e8731; color:white; }
.toast-error { background:#d93025; color:white; }
@keyframes slideIn { from { transform:translateX(50px); opacity:0; } to { transform:translateX(0); opacity:1; } }
</style>

<script>
function toggleSalary() {
    const s = document.getElementById('salaryAmount');
    const t = document.getElementById('salaryToggle');
    if (s.style.filter === 'blur(4px)' || s.style.filter === '') {
        s.style.filter = 'none';
        t.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        s.style.filter = 'blur(4px)';
        t.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

function togglePasswordVisibility(fieldId, iconId) {
    const field = document.getElementById(fieldId);
    const icon  = document.getElementById(iconId);
    if (field.type === 'password') {
        field.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        field.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

function showToast(msg, type = 'success') {
    const tc = document.getElementById('profileToastContainer');
    const t  = document.createElement('div');
    t.className = `toast toast-${type}`;
    t.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${msg}`;
    tc.appendChild(t);
    setTimeout(() => t.remove(), 3500);
}

function saveBankDetails() {
    const btn      = document.getElementById('saveProfileBtn');
    const form     = document.getElementById('bankDetailsForm');
    const formData = new FormData(form);

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

    $.ajax({
        url: ajaxUrl('ajax/profile_handler'),
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showToast(response.message);
                // Update display name in avatar card
                const fn = form.querySelector('[name="first_name"]').value.trim();
                const ln = form.querySelector('[name="last_name"]').value.trim();
                const nameEl = document.getElementById('profileDisplayName');
                if (nameEl) nameEl.textContent = fn + ' ' + ln;
                // Clear password field
                form.querySelector('[name="current_password"]').value = '';
            } else {
                showToast(response.message, 'error');
            }
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-save"></i> Save All Changes';
        },
        error: function() {
            showToast('An error occurred. Please try again.', 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-save"></i> Save All Changes';
        }
    });
}
</script>

<?php include_once '../includes/footer.php'; ?>
