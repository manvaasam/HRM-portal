<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect('admin/employees'); }

// Fetch departments for assignment modal
$departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();

// Fetch full employee profile
$stmt = $pdo->prepare("
    SELECT e.*, d.name as dept_name, des.name as desig_name, s.name as shift_name, s.start_time, s.end_time, r.reason as exit_reason
    FROM employees e
    LEFT JOIN departments d ON e.dept_id = d.id
    LEFT JOIN designations des ON e.desig_id = des.id
    LEFT JOIN employee_shifts es ON e.id = es.emp_id_fk
    LEFT JOIN shifts s ON es.shift_id_fk = s.id
    LEFT JOIN resignations r ON e.id = r.emp_id_fk AND r.status = 'Approved'
    WHERE e.id = ?
");
$stmt->execute([$id]);
$emp = $stmt->fetch();

if (!$emp) { redirect('admin/employees'); }

// Attendance (last 30 days)
$att_stmt = $pdo->prepare("
    SELECT * FROM attendance WHERE emp_id_fk = ? ORDER BY date DESC LIMIT 30
");
$att_stmt->execute([$id]);
$attendance = $att_stmt->fetchAll();

// Leave history
$leave_stmt = $pdo->prepare("
    SELECT * FROM leaves WHERE emp_id_fk = ? ORDER BY created_at DESC LIMIT 5
");
$leave_stmt->execute([$id]);
$leaves = $leave_stmt->fetchAll();

// Documents
$doc_stmt = $pdo->prepare("SELECT * FROM employee_documents WHERE emp_id_fk = ? AND is_deleted = 0 ORDER BY created_at DESC");
$doc_stmt->execute([$id]);
$documents = $doc_stmt->fetchAll();

$proof_doc = null;
foreach ($documents as $doc) {
    if ($doc['doc_name'] === 'Profile Proof Document') {
        $proof_doc = $doc;
        break;
    }
}
$emp['proof_doc_path'] = $proof_doc ? $proof_doc['file_path'] : null;
$emp['proof_doc_status'] = $proof_doc ? $proof_doc['status'] : null;

// Attendance counts (current month)
$att_counts = $pdo->prepare("
    SELECT 
        SUM(CASE WHEN status='Present' THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN status='Absent'  THEN 1 ELSE 0 END) as absent,
        SUM(CASE WHEN status='Late'    THEN 1 ELSE 0 END) as late
    FROM attendance 
    WHERE emp_id_fk = ? AND MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())
");
$att_counts->execute([$id]);
$counts = $att_counts->fetch();

// Check if currently clocked in
$today_att_stmt = $pdo->prepare("SELECT * FROM attendance WHERE emp_id_fk = ? AND date = CURDATE()");
$today_att_stmt->execute([$id]);
$today_att = $today_att_stmt->fetch();

include_once '../includes/header.php';
?>

<!-- Toast Container -->
<div id="toastContainer" style="position:fixed; top:20px; right:20px; z-index:9999;"></div>


<!-- Back Button -->
<div style="margin-bottom:20px;">
    <a href="<?= url('admin/employees') ?>" class="btn btn-outline" style="padding:8px 15px; font-size:0.85rem;">
        <i class="fas fa-arrow-left"></i> Back to Employees
    </a>
</div>

<!-- Profile Header Card -->
<div class="card-table" style="padding:0; margin-bottom:20px; overflow:hidden;">
    <div style="height:100px; background:linear-gradient(135deg, #422b22, #1e8731);"></div>
    <div class="flex-responsive" style="padding:0 30px 25px; gap:25px; align-items:center; margin-top:-50px;">
        <img src="https://ui-avatars.com/api/?name=<?= urlencode($emp['first_name'].' '.$emp['last_name']) ?>&background=1e8731&color=fff&size=100&bold=true"
             style="width:100px; height:100px; border-radius:50%; border:4px solid white; box-shadow: 0 4px 12px rgba(0,0,0,0.15);" alt="profile">
        <div style="padding-bottom:0px; flex:1; text-align: center;">
            <h2 style="font-size:1.4rem; color:#0a0909; background: #f8f9fa; display:inline-block; padding: 8px 22px; border-radius: 12px; margin-bottom: 8px; border: 1px solid #e1e4e8; box-shadow: 0 2px 4px rgba(0,0,0,0.03); font-weight: 700; letter-spacing: -0.2px;"><?= sanitize($emp['first_name'] . ' ' . $emp['last_name']) ?></h2>
            <p style="color:#888; font-size:0.9rem;"><?= sanitize($emp['desig_name'] ?? 'Employee') ?> &bull; <?= sanitize($emp['dept_name'] ?? '—') ?></p>
        </div>
        <div class="flex-responsive" style="padding-bottom:5px; gap:20px; align-items:center;">
            <?php if ($today_att && !$today_att['clock_out']): ?>
            <div style="text-align:right; padding-right:15px; border-right:1px solid #eee;">
                <small style="display:block; color:#888; font-size:0.7rem; text-transform:uppercase; font-weight:600;">Currently Working</small>
                <div id="workTimer" style="font-size:1.2rem; font-weight:700; color:#1e8731; font-family:monospace;">00:00:00</div>
            </div>
            <?php endif; ?>
            <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                <?php
                $displayStatus = $emp['status'];
                $statusDot = '#2ecc71'; // green = Active
                if ($emp['status'] === 'Inactive') {
                    $statusDot = '#95a5a6';
                    if (!empty($emp['exit_reason'])) {
                        if ($emp['exit_reason'] === 'Resignation')  { $displayStatus = 'Resigned';   $statusDot = '#f39c12'; }
                        elseif ($emp['exit_reason'] === 'Termination') { $displayStatus = 'Terminated'; $statusDot = '#e74c3c'; }
                        elseif ($emp['exit_reason'] === 'Abscond')     { $displayStatus = 'Absconded'; $statusDot = '#7f8c8d'; }
                    }
                }
                ?>
                <!-- Status Pill -->
                <span style="display:inline-flex; align-items:center; gap:7px; padding:7px 16px; background:rgba(255,255,255,0.15); backdrop-filter:blur(4px); border:1.5px solid rgba(255,255,255,0.3); border-radius:50px; color:#fff; font-size:0.82rem; font-weight:600; letter-spacing:0.3px;">
                    <span style="width:8px; height:8px; border-radius:50%; background:<?= $statusDot ?>; box-shadow:0 0 6px <?= $statusDot ?>;display:inline-block;"></span>
                    <?= $displayStatus ?>
                </span>

                <!-- Edit Profile -->
                <button onclick="editEmployee(<?= htmlspecialchars(json_encode($emp)) ?>)"
                    style="display:inline-flex; align-items:center; gap:8px; padding:8px 18px; background:#1e8731; color:#fff; border:none; border-radius:10px; font-size:0.85rem; font-weight:600; cursor:pointer; transition:all 0.2s; box-shadow:0 2px 8px rgba(30,135,49,0.3);"
                    onmouseover="this.style.background='#166325'" onmouseout="this.style.background='#1e8731'">
                    <i class="fas fa-pen"></i> Edit Profile
                </button>

                <?php if ($emp['status'] === 'Active'): ?>
                <!-- Record Exit -->
                <a href="<?= url('admin/offboarding?emp_id=' . $emp['id']) ?>"
                   style="display:inline-flex; align-items:center; gap:8px; padding:8px 18px; background:#fff0f0; color:#c0392b; border:1.5px solid #f5c6c6; border-radius:10px; font-size:0.85rem; font-weight:600; text-decoration:none; transition:all 0.2s;"
                   onmouseover="this.style.background='#fde8e8'; this.style.borderColor='#e74c3c';" onmouseout="this.style.background='#fff0f0'; this.style.borderColor='#f5c6c6';">
                    <i class="fas fa-sign-out-alt"></i> Record Exit
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="flex-responsive" style="align-items:start;">

    <!-- Left: Info -->
    <div style="display:flex; flex-direction:column; gap:20px;">
        <!-- Personal Details -->
        <div class="card-table" style="padding:25px;">
            <h4 style="color:#422b22; margin-bottom:20px; font-size:0.95rem; text-transform:uppercase; letter-spacing:0.5px;">Personal Info</h4>
            <div style="font-size:0.9rem; display:flex; flex-direction:column; gap:12px;">
                <div class="info-row"><i class="fas fa-id-badge" style="color:#1e8731; width:20px;"></i><div><small style="color:#aaa; display:block;">Emp ID</small><strong><?= sanitize($emp['emp_id']) ?></strong></div></div>
                <div class="info-row"><i class="fas fa-envelope" style="color:#1e8731; width:20px;"></i><div><small style="color:#aaa; display:block;">Email</small><span><?= sanitize($emp['email']) ?></span></div></div>
                <div class="info-row"><i class="fas fa-phone" style="color:#1e8731; width:20px;"></i><div><small style="color:#aaa; display:block;">Phone</small><span><?= sanitize($emp['phone'] ?? '—') ?></span></div></div>
                <div class="info-row"><i class="fas fa-cake-candles" style="color:#1e8731; width:20px;"></i><div><small style="color:#aaa; display:block;">Date of Birth</small><span><?= $emp['dob'] ? date('d M Y', strtotime($emp['dob'])) : '—' ?></span></div></div>
                <div class="info-row"><i class="fas fa-venus-mars" style="color:#1e8731; width:20px;"></i><div><small style="color:#aaa; display:block;">Gender</small><span><?= sanitize($emp['gender'] ?? '—') ?></span></div></div>
                <div class="info-row"><i class="fas fa-map-marker-alt" style="color:#1e8731; width:20px;"></i><div><small style="color:#aaa; display:block;">Address</small><span><?= sanitize($emp['address'] ?? '—') ?></span></div></div>
                <div class="info-row"><i class="fas fa-user-shield" style="color:#1e8731; width:20px;"></i><div><small style="color:#aaa; display:block;">Emergency Contact</small><strong><?= sanitize($emp['emergency_contact_name'] ?? '—') ?></strong><br><small style="color:#1e8731;"><?= sanitize($emp['emergency_contact_phone'] ?? '—') ?></small></div></div>
                <div class="info-row"><i class="fas fa-hourglass-half" style="color:#1e8731; width:20px;"></i><div><small style="color:#aaa; display:block;">Resignation Eligibility</small><strong><?= (int)($emp['resignation_period_days'] ?? 180) ?> Days</strong></div></div>
            </div>
        </div>

        <!-- Payment Details -->
        <div class="card-table" style="padding:25px;">
            <h4 style="color:#422b22; margin-bottom:20px; font-size:0.95rem; text-transform:uppercase; letter-spacing:0.5px;">Payment Details</h4>
            <div style="font-size:0.9rem; display:flex; flex-direction:column; gap:12px;">
                <div class="info-row" style="border-bottom: 1px solid #f9f9f9; padding-bottom: 8px;">
                    <i class="fas fa-money-bill-wave" style="color:#1e8731; width:20px;"></i>
                    <div style="display:flex; justify-content:space-between; width:100%; align-items:center;">
                        <div><small style="color:#aaa; display:block;">Current Salary</small><strong><span id="admSalary" style="filter:blur(4px); transition:0.3s;">₹<?= number_format($emp['salary'] ?? 0, 2) ?></span></strong></div>
                        <i class="fas fa-eye" onclick="toggleAdmSalary(this)" style="cursor:pointer; color:#ccc;"></i>
                    </div>
                </div>
                <div class="info-row"><i class="fas fa-university" style="color:#1e8731; width:20px;"></i><div><small style="color:#aaa; display:block;">Bank Name</small><span><?= sanitize($emp['bank_name'] ?? '—') ?></span></div></div>
                <div class="info-row"><i class="fas fa-user-tag" style="color:#1e8731; width:20px;"></i><div><small style="color:#aaa; display:block;">Holder Name</small><span><?= sanitize($emp['holder_name'] ?? '—') ?></span></div></div>
                <div class="info-row"><i class="fas fa-credit-card" style="color:#1e8731; width:20px;"></i><div><small style="color:#aaa; display:block;">Account Number</small><span><?= sanitize($emp['account_number'] ?? '—') ?></span></div></div>
                <div class="info-row"><i class="fas fa-barcode" style="color:#1e8731; width:20px;"></i><div><small style="color:#aaa; display:block;">IFSC Code</small><span><?= sanitize($emp['ifsc_code'] ?? '—') ?></span></div></div>
                <div class="info-row"><i class="fas fa-mobile-screen" style="color:#1e8731; width:20px;"></i><div><small style="color:#aaa; display:block;">UPI ID</small><span style="color:#1e8731; font-weight:600;"><?= sanitize($emp['upi_id'] ?? '—') ?></span></div></div>
            </div>
        </div>
        <script>
            function toggleAdmSalary(btn) {
                const s = document.getElementById('admSalary');
                if (s.style.filter === 'blur(4px)' || s.style.filter === '') {
                    s.style.filter = 'none';
                    btn.classList.replace('fa-eye', 'fa-eye-slash');
                } else {
                    s.style.filter = 'blur(4px)';
                    btn.classList.replace('fa-eye-slash', 'fa-eye');
                }
            }
        </script>
    </div>

    <!-- Right: Attendance + Leaves + Docs -->
    <div style="display:flex; flex-direction:column; gap:20px; flex: 2;">
        <!-- Month Stats -->
        <div class="grid-3">
            <div class="stat-card">
                <div class="stat-info"><h3>Present</h3><p><?= $counts['present'] ?? 0 ?></p></div>
                <div class="stat-icon" style="background:#e8f5e9; color:#1e8731;"><i class="fas fa-check"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info"><h3>Absent</h3><p><?= $counts['absent'] ?? 0 ?></p></div>
                <div class="stat-icon" style="background:#fce4ec; color:#c62828;"><i class="fas fa-times"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info"><h3>Late</h3><p><?= $counts['late'] ?? 0 ?></p></div>
                <div class="stat-icon" style="background:#fff8e1; color:#f57f17;"><i class="fas fa-clock"></i></div>
            </div>
        </div>

        <!-- Attendance Log -->
        <div class="card-table">
            <div class="table-header">
                <h3 style="font-size:0.95rem; font-weight:600; color:#422b22;">Recent Attendance (30 Days)</h3>
            </div>
            <table class="no-auto-dt">
                <thead>
                    <tr><th>Date</th><th>Status</th><th>Punch In</th><th>Punch Out</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($attendance)): ?>
                    <tr><td colspan="4" style="text-align:center; color:#999; padding:15px;">No records found.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($attendance as $att): ?>
                    <tr>
                        <td style="font-size:0.85rem;"><?= date('d M Y', strtotime($att['date'])) ?></td>
                        <td>
                            <?php
                            $bc = match($att['status']) {
                                'Present','WFH' => 'badge-present',
                                'Absent' => 'badge-absent',
                                default  => 'badge-pending',
                            };
                            ?>
                            <span class="badge <?= $bc ?>"><?= $att['status'] ?></span>
                        </td>
                        <td style="font-size:0.85rem;"><?= $att['clock_in'] ? date('h:i A', strtotime($att['clock_in'])) : '—' ?></td>
                        <td style="font-size:0.85rem;"><?= $att['clock_out'] ? date('h:i A', strtotime($att['clock_out'])) : '—' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Leave History -->
        <div class="card-table">
            <div class="table-header">
                <h3 style="font-size:0.95rem; font-weight:600; color:#422b22;">Leave History</h3>
            </div>
            <table class="no-auto-dt">
                <thead>
                    <tr><th>Type</th><th>Duration</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($leaves)): ?>
                    <tr><td colspan="3" style="text-align:center; color:#999; padding:15px;">No leaves found.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($leaves as $lv): ?>
                    <tr>
                        <td style="font-size:0.9rem;"><?= sanitize($lv['leave_type']) ?></td>
                        <td style="font-size:0.85rem;"><?= date('d M', strtotime($lv['start_date'])) ?> – <?= date('d M Y', strtotime($lv['end_date'])) ?></td>
                        <td>
                            <?php $bc = ['Approved'=>'badge-present','Rejected'=>'badge-absent','Pending'=>'badge-pending'][$lv['status']] ?? 'badge-pending'; ?>
                            <span class="badge <?= $bc ?>"><?= $lv['status'] ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Documents -->
        <?php if (!empty($documents)): ?>
        <div class="card-table" style="padding:20px;">
            <h4 style="color:#422b22; margin-bottom:15px;">Documents</h4>
            <div style="display:flex; flex-wrap:wrap; gap:10px;">
                <?php foreach ($documents as $doc): 
                    $full_path = '../' . $doc['file_path'];
                    if (!file_exists($full_path)) continue;
                ?>
                <a href="<?= url($doc['file_path']) ?>" target="_blank" style="display:flex; align-items:center; gap:8px; background:#f5f5f5; border-radius:10px; padding:8px 12px; text-decoration:none; color:#333; font-size:0.85rem; hover:background:#eee;">
                    <i class="far fa-file-pdf" style="color:#d93025;"></i>
                    <?= sanitize($doc['doc_name']) ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add/Edit Employee Modal -->
<div class="modal-overlay" id="addEmployeeModal">
    <div class="modal" style="max-width:700px; width:95%;">
        <div class="modal-header">
            <h3 id="modalTitle">Edit Employee</h3>
            <button class="modal-close" onclick="closeModal('addEmployeeModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="employeeForm">
                <input type="hidden" name="action" id="formAction" value="edit">
                <input type="hidden" name="emp_db_id" id="empDbId" value="">

                <div class="grid-2">
                    <div class="form-group">
                        <label>First Name *</label>
                        <input type="text" name="first_name" id="f_first_name" class="form-input" 
                               oninput="this.value = this.value.replace(/[^A-Za-z\s]/g, '')"
                               pattern="[A-Za-z\s]+" title="Only letters and spaces are allowed" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name *</label>
                        <input type="text" name="last_name" id="f_last_name" class="form-input" 
                               oninput="this.value = this.value.replace(/[^A-Za-z\s]/g, '')"
                               pattern="[A-Za-z\s]+" title="Only letters and spaces are allowed" required>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" id="f_email" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" id="f_phone" class="form-input" 
                               oninput="this.value = this.value.replace(/[^0-9]/g, '')" maxlength="15">
                    </div>
                    <div class="form-group">
                        <label>Date of Birth</label>
                        <input type="date" name="dob" id="f_dob" class="form-input">
                    </div>
                    <div class="form-group">
                        <label>Gender</label>
                        <select name="gender" id="f_gender" class="form-input">
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Department *</label>
                        <select name="dept_id" id="f_dept_id" class="form-input" onchange="loadDesignations(this.value)" required>
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['id'] ?>"><?= sanitize($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Designation</label>
                        <select name="desig_id" id="f_desig_id" class="form-input">
                            <option value="">Select Designation</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Join Date</label>
                        <input type="date" name="join_date" id="f_join_date" class="form-input">
                    </div>
                    <div class="form-group">
                        <label>Salary</label>
                        <input type="number" name="salary" id="f_salary" step="0.01" class="form-input" placeholder="0.00">
                    </div>
                    <div class="form-group" id="passwordGroup" style="display:none;">
                        <label>Password *</label>
                        <input type="password" name="password" id="f_password" class="form-input">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" id="f_status" class="form-input">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Emergency Contact Name *</label>
                        <input type="text" name="emergency_contact_name" id="f_emergency_contact_name" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label>Emergency Contact Phone *</label>
                        <input type="text" name="emergency_contact_phone" id="f_emergency_contact_phone" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label>Resignation Eligibility (Days)</label>
                        <input type="number" name="resignation_period_days" id="f_resignation_period_days" class="form-input" value="180">
                    </div>
                </div>
                <div class="form-group">
                    <label>Address *</label>
                    <textarea name="address" id="f_address" class="form-input" rows="2" style="resize:vertical;" required></textarea>
                </div>
                <div class="form-group" style="margin-top:10px;">
                    <label style="display:block; font-weight:600; margin-bottom:5px;">Proof of Document (ID/Address Proof)</label>
                    <div id="proofDocDisplay" style="padding:10px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; display:flex; align-items:center; gap:10px;">
                        <!-- Will be populated dynamically by JS -->
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('addEmployeeModal')">Cancel</button>
            <button class="btn btn-primary" onclick="submitEmployeeForm()">
                <i class="fas fa-save"></i> <span id="submitBtnText">Update Employee</span>
            </button>
        </div>
    </div>
</div>

<style>
.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 2000; display: none; align-items: center; justify-content: center; padding: 20px; }
.modal-overlay.active { display: flex; animation: fadeIn 0.2s ease; }
.modal { background: white; border-radius: 16px; box-shadow: 0 25px 50px rgba(0,0,0,0.2); overflow: hidden; max-height: 90vh; overflow-y: auto; }
.modal-header { padding: 20px 25px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f0f0f0; }
.modal-header h3 { font-size: 1.1rem; color: #0a0909; }
.modal-close { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #999; }
.modal-body { padding: 25px; }
.modal-footer { padding: 15px 25px; display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #f0f0f0; }
.form-group { margin-bottom: 15px; }
.form-group label { display: block; font-size: 0.85rem; font-weight: 600; color: #444; margin-bottom: 6px; }
.form-input { width: 100%; padding: 10px 14px; border: 1.5px solid #eee; border-radius: 10px; font-size: 0.9rem; outline: none; color: #333; transition: border-color 0.3s; }
.form-input:focus { border-color: #1e8731; }
.toast { padding: 14px 20px; border-radius: 12px; margin-bottom: 10px; font-size: 0.9rem; font-weight: 500; box-shadow: 0 4px 15px rgba(0,0,0,0.15); display: flex; align-items: center; gap: 10px; animation: slideIn 0.3s ease; min-width: 280px; }
.toast-success { background: #1e8731; color: white; }
.toast-error { background: #d93025; color: white; }
@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
@keyframes slideIn { from { transform: translateX(50px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
.info-row { display: flex; align-items: flex-start; gap: 12px; padding: 5px 0; }
</style>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function showToast(msg, type = 'success') {
    const tc = document.getElementById('toastContainer');
    const t = document.createElement('div');
    t.className = `toast toast-${type}`;
    t.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${msg}`;
    tc.appendChild(t);
    setTimeout(() => t.remove(), 3500);
}
function loadDesignations(deptId, selectedId = null) {
    if (!deptId) return;
    fetch(ajaxUrl('ajax/get_designations?dept_id=' + deptId))
        .then(r => r.json())
        .then(data => {
            const sel = document.getElementById('f_desig_id');
            sel.innerHTML = '<option value="">Select Designation</option>';
            data.forEach(d => { sel.innerHTML += `<option value="${d.id}" ${selectedId == d.id ? 'selected' : ''}>${d.name}</option>`; });
        });
}
function editEmployee(emp) {
    document.getElementById('empDbId').value = emp.id;
    document.getElementById('f_first_name').value = emp.first_name;
    document.getElementById('f_last_name').value = emp.last_name;
    document.getElementById('f_email').value = emp.email;
    document.getElementById('f_phone').value = emp.phone || '';
    document.getElementById('f_dob').value = emp.dob || '';
    document.getElementById('f_gender').value = emp.gender || '';
    document.getElementById('f_dept_id').value = emp.dept_id || '';
    document.getElementById('f_join_date').value = emp.join_date || '';
    document.getElementById('f_salary').value = emp.salary || '';
    document.getElementById('f_status').value = emp.status;
    document.getElementById('f_address').value = emp.address || '';
    document.getElementById('f_emergency_contact_name').value = emp.emergency_contact_name || '';
    document.getElementById('f_emergency_contact_phone').value = emp.emergency_contact_phone || '';
    document.getElementById('f_resignation_period_days').value = emp.resignation_period_days || 180;

    // Handle Proof Document display
    const proofDocDiv = document.getElementById('proofDocDisplay');
    if (emp.proof_doc_path) {
        let statusBadge = '';
        if (emp.proof_doc_status === 'Approved') {
            statusBadge = '<span class="badge badge-present" style="margin-left:auto; font-size:0.75rem;">Approved</span>';
        } else {
            statusBadge = '<span class="badge badge-pending" style="margin-left:auto; font-size:0.75rem;">Pending Approval</span>';
        }
        proofDocDiv.innerHTML = `
            <i class="far fa-file-pdf" style="font-size:1.4rem; color:#d93025;"></i>
            <div>
                <a href="${url(emp.proof_doc_path)}" target="_blank" style="font-weight:600; color:#1e8731; text-decoration:none;">View Uploaded Document</a>
                <div style="font-size:0.75rem; color:#64748b; margin-top:2px;">Type: PDF/Image</div>
            </div>
            ${statusBadge}
        `;
    } else {
        proofDocDiv.innerHTML = `
            <i class="far fa-file-excel" style="font-size:1.4rem; color:#64748b;"></i>
            <span style="font-size:0.85rem; color:#64748b;">No document uploaded by employee yet.</span>
        `;
    }

    if (emp.dept_id) loadDesignations(emp.dept_id, emp.desig_id);
    openModal('addEmployeeModal');
}
function submitEmployeeForm() {
    const formData = new FormData(document.getElementById('employeeForm'));
    fetch(ajaxUrl('ajax/employee_handler'), { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast(data.message);
                closeModal('addEmployeeModal');
                setTimeout(() => location.reload(), 800);
            } else {
                showToast(data.message, 'error');
            }
        });
}
</script>

<?php if ($today_att && !$today_att['clock_out']): ?>
<script>
(function() {
    <?php
    $combined = date('Y-m-d') . ' ' . $today_att['clock_in'];
    $ts = strtotime($combined) * 1000;
    ?>
    const clockInTime = <?= $ts ?>;
    function updateTimer() {
        const now = new Date().getTime();
        const diff = now - clockInTime;
        if (diff < 0) return;
        const h = Math.floor(diff / 3600000);
        const m = Math.floor((diff % 3600000) / 60000);
        const s = Math.floor((diff % 60000) / 1000);
        const display = [h,m,s].map(v => v.toString().padStart(2, '0')).join(':');
        const el = document.getElementById('workTimer');
        if (el) el.innerText = display;
    }
    updateTimer();
    setInterval(updateTimer, 1000);
})();
</script>
<?php endif; ?>

<?php include_once '../includes/footer.php'; ?>
