<?php
// admin/employees.php - Employee Management Module
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

// Fetch departments for filter/form
$departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();

// Fetch all active managers for dropdown
$managers = $pdo->query("SELECT id, first_name, last_name, emp_id FROM employees WHERE (is_manager = 1 OR is_top_level = 1) AND status = 'Active' ORDER BY first_name ASC")->fetchAll();

// Filters
$dept_filter   = isset($_GET['dept']) ? (int)$_GET['dept'] : 0;
$search        = sanitize($_GET['search'] ?? '');
$status_filter = sanitize($_GET['status'] ?? 'All');

$sql = "SELECT e.*, d.name as dept_name, des.name as desig_name, r.reason as exit_reason,
               m.first_name as manager_first_name, m.last_name as manager_last_name
        FROM employees e
        LEFT JOIN departments d ON e.dept_id = d.id
        LEFT JOIN designations des ON e.desig_id = des.id
        LEFT JOIN resignations r ON e.id = r.emp_id_fk AND r.status = 'Approved'
        LEFT JOIN employees m ON e.reporting_manager_id = m.id
        WHERE 1=1";
$params = [];

if ($dept_filter > 0) {
    $sql .= " AND e.dept_id = ?";
    $params[] = $dept_filter;
}
if (!empty($search)) {
    $sql .= " AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.emp_id LIKE ? OR e.email LIKE ?)";
    $s = "%$search%";
    $params = array_merge($params, [$s, $s, $s, $s]);
}

if ($status_filter !== 'All') {
    if ($status_filter === 'Active') {
        $sql .= " AND e.status = 'Active'";
    } elseif ($status_filter === 'Inactive') {
        $sql .= " AND e.status = 'Inactive' AND r.reason IS NULL";
    } elseif ($status_filter === 'Resigned') {
        $sql .= " AND e.status = 'Inactive' AND r.reason = 'Resignation'";
    } elseif ($status_filter === 'Terminated') {
        $sql .= " AND e.status = 'Inactive' AND r.reason = 'Termination'";
    } elseif ($status_filter === 'Absconded') {
        $sql .= " AND e.status = 'Inactive' AND r.reason = 'Abscond'";
    }
}

$sql .= " ORDER BY e.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$employees = $stmt->fetchAll();

foreach ($employees as &$emp) {
    $doc_stmt = $pdo->prepare("SELECT id, file_path, status, rejection_reason FROM employee_documents WHERE emp_id_fk = ? AND doc_name = 'Profile Proof Document' ORDER BY created_at DESC LIMIT 1");
    $doc_stmt->execute([$emp['id']]);
    $doc = $doc_stmt->fetch();
    $emp['proof_doc_id'] = $doc ? $doc['id'] : null;
    $emp['proof_doc_path'] = $doc ? $doc['file_path'] : null;
    $emp['proof_doc_status'] = $doc ? $doc['status'] : null;
    $emp['proof_doc_rejection_reason'] = $doc ? $doc['rejection_reason'] : null;
}
unset($emp);

include_once '../includes/header.php';
?>

<!-- Toast Container -->
<div id="toastContainer" style="position:fixed; top:20px; right:20px; z-index:9999;"></div>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1>Employee Management</h1>
        <p style="color:#888; margin-top:5px; font-size:0.9rem;"><?= count($employees) ?> employees total</p>
    </div>
    <button class="btn btn-primary" onclick="resetForm(); openModal('addEmployeeModal')">
        <i class="fas fa-plus"></i> Add Employee
    </button>
</div>

<!-- Filters -->
<div class="card-table" style="margin-bottom:20px; padding:15px 20px;">
    <form method="GET" class="flex-responsive" style="align-items:center;">
        <div class="input-wrapper" style="flex:1; min-width:200px; position: relative;">
            <i class="fas fa-search" style="position:absolute; left:15px; top:50%; transform:translateY(-50%); color:#999;"></i>
            <input type="text" name="search" placeholder="Search name, ID, email..." value="<?= $search ?>"
                   style="width:100%; padding:10px 15px 10px 40px; border:1.5px solid #eee; border-radius:10px; outline:none;">
        </div>
        <select name="dept" onchange="this.form.submit()" style="padding:10px 15px; border:1.5px solid #eee; border-radius:10px; outline:none; min-width:180px; color:#555;">
            <option value="0">All Departments</option>
            <?php foreach ($departments as $d): ?>
            <option value="<?= $d['id'] ?>" <?= $dept_filter == $d['id'] ? 'selected' : '' ?>><?= sanitize($d['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" onchange="this.form.submit()" style="padding:10px 15px; border:1.5px solid #eee; border-radius:10px; outline:none; min-width:160px; color:#555;">
            <option value="All" <?= $status_filter === 'All' ? 'selected' : '' ?>>All Statuses</option>
            <option value="Active" <?= $status_filter === 'Active' ? 'selected' : '' ?>>Active Only</option>
            <option value="Inactive" <?= $status_filter === 'Inactive' ? 'selected' : '' ?>>Inactive Only</option>
            <option value="Resigned" <?= $status_filter === 'Resigned' ? 'selected' : '' ?>>Resigned Only</option>
            <option value="Terminated" <?= $status_filter === 'Terminated' ? 'selected' : '' ?>>Terminated Only</option>
            <option value="Absconded" <?= $status_filter === 'Absconded' ? 'selected' : '' ?>>Absconded Only</option>
        </select>
        <?php if ($search || $dept_filter || $status_filter !== 'All'): ?>
        <a href="<?= url('admin/employees') ?>" class="btn btn-outline" style="padding:10px 15px;">Clear</a>
        <?php endif; ?>
    </form>
</div>

<!-- Employees Table -->
<div class="card-table">
    <div class="table-responsive">
        <table class="no-auto-dt">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Emp ID</th>
                    <th>Department</th>
                    <th>Designation</th>
                    <th>Reporting Manager</th>
                    <th>Join Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="employeeTableBody">
                <?php if (empty($employees)): ?>
                <tr><td colspan="8" style="text-align:center; color:#888; padding:40px;">
                    <i class="fas fa-users" style="font-size:2rem; display:block; margin-bottom:10px;"></i>
                    No employees found. Add your first employee!
                </td></tr>
                <?php else: ?>
                <?php foreach ($employees as $emp): ?>
                <tr>
                    <td>
                        <div style="display:flex; align-items:center; gap:12px;">
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($emp['first_name'].' '.$emp['last_name']) ?>&background=1e8731&color=fff&size=36"
                                 style="width:36px; height:36px; border-radius:50%;" alt="avatar">
                                <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                    <span class="status-indicator bg-<?= str_replace(' ', '-', $emp['current_status'] ?? 'Offline') ?>" style="width:7px; height:7px;"></span>
                                    <div style="font-weight:600;"><?= sanitize($emp['first_name'] . ' ' . $emp['last_name']) ?></div>
                                    <?php if ($emp['is_top_level'] == 1): ?>
                                        <span class="badge" style="background:#fef3c7; color:#d97706; border:1px solid #fde68a; font-size:0.65rem; padding: 1px 5px; border-radius: 4px; display:inline-flex; align-items:center; gap:3px;"><i class="fas fa-crown"></i> Boss</span>
                                    <?php elseif ($emp['is_manager'] == 1): ?>
                                        <span class="badge" style="background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; font-size:0.65rem; padding: 1px 5px; border-radius: 4px; display:inline-flex; align-items:center; gap:3px;"><i class="fas fa-user-shield"></i> Manager</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                    </td>
                    <td><span style="font-family: monospace; background:#f0f4f0; padding:3px 8px; border-radius:5px; font-size:0.85rem;"><?= sanitize($emp['emp_id']) ?></span></td>
                    <td><?= sanitize($emp['dept_name'] ?? '—') ?></td>
                    <td><?= sanitize($emp['desig_name'] ?? '—') ?></td>
                    <td>
                        <?php if ($emp['is_top_level'] == 1): ?>
                            <strong style="color: #d97706;"><i class="fas fa-crown"></i> Top Level Boss</strong>
                        <?php elseif (!empty($emp['manager_first_name'])): ?>
                            <?= sanitize($emp['manager_first_name'] . ' ' . $emp['manager_last_name']) ?>
                        <?php else: ?>
                            <em style="color:#aaa;">None</em>
                        <?php endif; ?>
                    </td>
                    <td><?= $emp['join_date'] ? date('d M Y', strtotime($emp['join_date'])) : '—' ?></td>
                    <td>
                        <?php 
                        $displayStatus = $emp['status'];
                        $badgeClass = 'badge-absent'; // Gray default for Inactive
                        if ($emp['status'] === 'Active') {
                            $badgeClass = 'badge-present';
                        } elseif ($emp['status'] === 'Inactive') {
                            if (!empty($emp['exit_reason'])) {
                                if ($emp['exit_reason'] === 'Resignation') {
                                    $displayStatus = 'Resigned';
                                    $badgeClass = 'badge-resigned';
                                } elseif ($emp['exit_reason'] === 'Termination') {
                                    $displayStatus = 'Terminated';
                                    $badgeClass = 'badge-terminated';
                                } elseif ($emp['exit_reason'] === 'Abscond') {
                                    $displayStatus = 'Absconded';
                                    $badgeClass = 'badge-absconded';
                                }
                            }
                        }
                        ?>
                        <span class="badge <?= $badgeClass ?>">
                            <?= $displayStatus ?>
                        </span>
                    </td>
                    <td>
                        <div style="display:flex; gap:8px;">
                            <button class="btn btn-outline" style="padding:6px 10px;" title="Edit Status"
                                    onclick="editEmployee('<?= base64_encode(json_encode($emp)) ?>')">
                                <i class="fas fa-user-edit"></i>
                            </button>
                            <a href="<?= url('admin/view-employee?id=' . $emp['id']) ?>" class="btn btn-view-outline" style="padding:6px 10px;" title="View Details">
                                <i class="fas fa-eye"></i>
                            </a>
                            <?php if ($emp['status'] === 'Active'): ?>
                            <a href="<?= url('admin/offboarding?emp_id=' . $emp['id']) ?>" class="btn btn-delete-outline" style="padding:6px 10px; color:#ef4444; border-color:#fee2e2;" title="Offboard / Record Exit">
                                <i class="fas fa-user-slash"></i>
                            </a>
                            <?php endif; ?>
                            <button class="btn btn-delete-outline" style="padding:6px 10px;" title="Delete Employee"
                                    onclick="deleteEmployee(<?= $emp['id'] ?>)">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add/Edit Employee Modal -->
<div class="modal-overlay" id="addEmployeeModal">
    <div class="modal" style="max-width:700px; width:95%;">
        <div class="modal-header">
            <h3 id="modalTitle">Add New Employee</h3>
            <button class="modal-close" onclick="closeModal('addEmployeeModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="employeeForm">
                <input type="hidden" name="action" id="formAction" value="add">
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
                               oninput="this.value = this.value.replace(/[^0-9]/g, '')" 
                               maxlength="15" title="Only numbers are allowed">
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
                        <label>Reporting Manager</label>
                        <select name="reporting_manager_id" id="f_reporting_manager_id" class="form-input">
                            <option value="">No Manager (Top Level)</option>
                            <?php foreach ($managers as $e): ?>
                            <option value="<?= $e['id'] ?>"><?= sanitize($e['first_name'] . ' ' . $e['last_name']) ?> (<?= $e['emp_id'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Join Date</label>
                        <input type="date" name="join_date" id="f_join_date" class="form-input">
                    </div>
                    <div class="form-group">
                        <label>Salary</label>
                        <div style="position:relative;">
                            <input type="number" name="salary" id="f_salary" step="0.01" class="form-input" placeholder="0.00" 
                                   style="filter: blur(5px); transition: filter 0.3s; padding-right: 40px;">
                            <i class="fas fa-eye" id="salaryToggleIcon" onclick="toggleModalSalary()" 
                               style="position:absolute; right:15px; top:12px; cursor:pointer; color:#999; z-index:10;"></i>
                        </div>
                    </div>
                    <script>
                        function toggleModalSalary() {
                            const input = document.getElementById('f_salary');
                            const icon = document.getElementById('salaryToggleIcon');
                            if (input.style.filter === 'blur(5px)' || input.style.filter === '') {
                                input.style.filter = 'none';
                                icon.classList.replace('fa-eye', 'fa-eye-slash');
                            } else {
                                input.style.filter = 'blur(5px)';
                                icon.classList.replace('fa-eye-slash', 'fa-eye');
                            }
                        }
                    </script>
                    <div class="form-group" id="passwordGroup">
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
                    <div class="form-group" style="display:flex; flex-direction:column; gap:10px; margin-top:5px; grid-column:span 2;">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <input type="checkbox" name="is_top_level" id="f_is_top_level" value="1" style="width:18px; height:18px; cursor:pointer;">
                            <label for="f_is_top_level" style="margin-bottom:0; cursor:pointer; color:#1e8731; font-weight:700;">Is Top Level Boss</label>
                        </div>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <input type="checkbox" name="is_manager" id="f_is_manager" value="1" style="width:18px; height:18px; cursor:pointer;">
                            <label for="f_is_manager" style="margin-bottom:0; cursor:pointer; color:#0369a1; font-weight:700;">Is Manager (Can assign tasks, OKRs, and leaves to reportees)</label>
                        </div>
                    </div>
                </div>

                <!-- Bank Details Section in Modal -->
                <h4 style="margin:15px 0 10px; font-size:0.9rem; color:#1e8731; border-bottom:1px solid #eee; padding-bottom:5px;">Bank & Payment Details</h4>
                <div class="grid-2">
                    <div class="form-group">
                        <label>Bank Name</label>
                        <input type="text" name="bank_name" id="f_bank_name" class="form-input"
                               oninput="this.value = this.value.replace(/[^A-Za-z\s]/g, '')"
                               placeholder="e.g. State Bank of India">
                    </div>
                    <div class="form-group">
                        <label>Account Holder</label>
                        <input type="text" name="holder_name" id="f_holder_name" class="form-input"
                               oninput="this.value = this.value.replace(/[^A-Za-z\s]/g, '')"
                               placeholder="Name as per bank records">
                    </div>
                    <div class="form-group">
                        <label>Account Number</label>
                        <input type="text" name="account_number" id="f_account_number" class="form-input" 
                               oninput="this.value = this.value.replace(/[^0-9]/g, '')" title="Only numbers are allowed">
                    </div>
                    <div class="form-group">
                        <label>IFSC Code</label>
                        <input type="text" name="ifsc_code" id="f_ifsc_code" class="form-input"
                               oninput="this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '')"
                               maxlength="11" placeholder="SBIN0001234">
                    </div>
                    <div class="form-group">
                        <label>UPI ID</label>
                        <input type="text" name="upi_id" id="f_upi_id" class="form-input"
                               oninput="this.value = this.value.toLowerCase().replace(/[^a-z0-9@.]/g, '')"
                               placeholder="username@bank">
                    </div>
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" id="f_address" class="form-input" rows="2" style="resize:vertical;"></textarea>
                </div>

                <!-- Personal & Emergency Contact (Read Only) -->
                <h4 style="margin:20px 0 10px; font-size:0.95rem; color:#1e8731; border-bottom:1px solid #eee; padding-bottom:5px; font-weight:600;">
                    <i class="fas fa-id-card"></i> Personal & Emergency Contact
                </h4>
                <div class="grid-2">
                    <div class="form-group">
                        <label>Emergency Contact Name</label>
                        <input type="text" name="emergency_contact_name" id="f_emergency_contact_name" class="form-input">
                    </div>
                    <div class="form-group">
                        <label>Emergency Contact Phone</label>
                        <input type="text" name="emergency_contact_phone" id="f_emergency_contact_phone" class="form-input">
                    </div>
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
                <i class="fas fa-save"></i> <span id="submitBtnText">Save Employee</span>
            </button>
        </div>
    </div>
</div>

<!-- Modal + Employee CRUD Styles -->
<style>
.badge-resigned { background: #fff7ed; color: #c2410c; border: 1px solid #ffedd5; }
.badge-terminated { background: #fef2f2; color: #991b1b; border: 1px solid #fee2e2; }
.badge-absconded { background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; }

.modal-overlay {
    position: fixed; inset: 0;
    background: rgba(0,0,0,0.5);
    z-index: 2000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.modal-overlay.active { display: flex; animation: fadeIn 0.2s ease; }
.modal {
    background: white;
    border-radius: 16px;
    box-shadow: 0 25px 50px rgba(0,0,0,0.2);
    overflow: hidden;
    max-height: 90vh;
    overflow-y: auto;
}
.modal-header {
    padding: 20px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #f0f0f0;
}
.modal-header h3 { font-size: 1.1rem; color: #422b22; }
.modal-close { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #999; }
.modal-body { padding: 25px; }
.modal-footer { padding: 15px 25px; display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #f0f0f0; }
.form-group { margin-bottom: 15px; }
.form-group label { display: block; font-size: 0.85rem; font-weight: 600; color: #444; margin-bottom: 6px; }
.form-input {
    width: 100%; padding: 10px 14px;
    border: 1.5px solid #eee; border-radius: 10px;
    font-size: 0.9rem; outline: none; color: #333;
    transition: border-color 0.3s;
}
.form-input:focus { border-color: #1e8731; }
.toast {
    padding: 14px 20px;
    border-radius: 12px;
    margin-bottom: 10px;
    font-size: 0.9rem;
    font-weight: 500;
    box-shadow: 0 4px 15px rgba(0,0,0,0.15);
    display: flex;
    align-items: center;
    gap: 10px;
    animation: slideIn 0.3s ease;
    min-width: 280px;
}
.toast-success { background: #1e8731; color: white; }
.toast-error { background: #d93025; color: white; }
@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
@keyframes slideIn { from { transform: translateX(50px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
.btn-outline:hover { background: #1e8731; color: #fff !important; }
.btn-view-outline {
    background: transparent;
    border: 1.5px solid #422b22;
    color: #422b22;
}
.btn-view-outline:hover {
    background: #422b22;
    color: #fff !important;
}
.btn-delete-outline {
    background: transparent;
    border: 1.5px solid #d93025;
    color: #d93025;
}
.btn-delete-outline:hover {
    background: #d93025;
    color: #fff !important;
}
.table-responsive td {
    white-space: nowrap;
}
</style>

<script>
// Modal handlers
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); resetForm(); }

// Toast messages
function showToast(msg, type = 'success') {
    const tc = document.getElementById('toastContainer');
    const t = document.createElement('div');
    t.className = `toast toast-${type}`;
    t.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${msg}`;
    tc.appendChild(t);
    setTimeout(() => t.remove(), 3500);
}

// Load designations based on dept
function loadDesignations(deptId, selectedId = null) {
    if (!deptId) return;
    fetch(ajaxUrl('ajax/get_designations?dept_id=' + deptId))
        .then(r => r.json())
        .then(data => {
            const sel = document.getElementById('f_desig_id');
            sel.innerHTML = '<option value="">Select Designation</option>';
            data.forEach(d => {
                sel.innerHTML += `<option value="${d.id}" ${selectedId == d.id ? 'selected' : ''}>${d.name}</option>`;
            });
        });
}

// Edit Employee
function editEmployee(base64Emp) {
    const emp = JSON.parse(decodeURIComponent(escape(atob(base64Emp))));
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-user-edit"></i> Update Employee Status & Details';
    document.getElementById('formAction').value = 'edit';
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
    document.getElementById('f_reporting_manager_id').value = emp.reporting_manager_id || '';
    document.getElementById('f_address').value = emp.address || '';
    document.getElementById('submitBtnText').textContent = 'Update Employee';
    document.getElementById('f_bank_name').value = emp.bank_name || '';
    document.getElementById('f_holder_name').value = emp.holder_name || '';
    document.getElementById('f_account_number').value = emp.account_number || '';
    document.getElementById('f_ifsc_code').value = emp.ifsc_code || '';
    document.getElementById('f_upi_id').value = emp.upi_id || '';
    document.getElementById('f_is_manager').checked = (emp.is_manager == 1);
    document.getElementById('f_is_top_level').checked = (emp.is_top_level == 1);
    document.getElementById('f_is_top_level').dispatchEvent(new Event('change'));
    document.getElementById('passwordGroup').style.display = 'none';
    
    // Set emergency contact fields
    document.getElementById('f_emergency_contact_name').value = emp.emergency_contact_name || '';
    document.getElementById('f_emergency_contact_phone').value = emp.emergency_contact_phone || '';

    // Handle Proof Document display
    const proofDocDiv = document.getElementById('proofDocDisplay');
    if (emp.proof_doc_path) {
        let statusBadge = '';
        if (emp.proof_doc_status === 'Approved') {
            statusBadge = '<span class="badge badge-present" style="margin-left:auto; font-size:0.75rem;">Approved</span>';
        } else if (emp.proof_doc_status === 'Rejected') {
            statusBadge = `
                <div style="display:flex; flex-direction:column; align-items:flex-end; gap:3px; margin-left:auto;">
                    <span class="badge badge-absent" style="font-size:0.75rem;">Rejected</span>
                    <div style="font-size:0.7rem; color:#d93025; margin-top:2px; max-width:200px; text-align:right; word-break:break-all;">Reason: ${emp.proof_doc_rejection_reason || 'No reason given'}</div>
                </div>
            `;
        } else {
            statusBadge = `
                <div style="display:flex; flex-direction:column; align-items:flex-end; gap:5px; margin-left:auto;">
                    <span class="badge badge-pending" style="font-size:0.75rem;">Pending Approval</span>
                    <div style="display:flex; gap:5px; margin-top:3px;">
                        <button type="button" class="btn btn-primary" style="padding:4px 8px; font-size:0.75rem; border-radius:5px;" onclick="approveDocument(${emp.proof_doc_id}, this)">Approve</button>
                        <button type="button" class="btn" style="padding:4px 8px; font-size:0.75rem; border-radius:5px; background:#d93025; color:white;" onclick="rejectDocument(${emp.proof_doc_id}, this)">Reject</button>
                    </div>
                </div>
            `;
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

    // Prevent self-selection for manager
    const managerSelect = document.getElementById('f_reporting_manager_id');
    Array.from(managerSelect.options).forEach(opt => {
        opt.style.display = (opt.value == emp.id) ? 'none' : 'block';
    });
    
    if (emp.dept_id) loadDesignations(emp.dept_id, emp.desig_id);
    openModal('addEmployeeModal');
}

// Reset form
function resetForm() {
    document.getElementById('employeeForm').reset();
    document.getElementById('formAction').value = 'add';
    document.getElementById('empDbId').value = '';
    document.getElementById('modalTitle').textContent = 'Add New Employee';
    document.getElementById('submitBtnText').textContent = 'Save Employee';
    document.getElementById('passwordGroup').style.display = 'block';
    document.getElementById('f_desig_id').innerHTML = '<option value="">Select Designation</option>';
    document.getElementById('f_reporting_manager_id').value = '';
    document.getElementById('f_is_manager').checked = false;
    document.getElementById('f_is_manager').disabled = false;
    document.getElementById('f_is_top_level').checked = false;
    document.getElementById('f_is_top_level').dispatchEvent(new Event('change'));
    // Reset manager dropdown visibility
    Array.from(document.getElementById('f_reporting_manager_id').options).forEach(opt => opt.style.display = 'block');
    
    // Unlock personal and bank fields
    const personalFields = [
        'f_first_name', 'f_last_name', 'f_email', 'f_phone', 'f_dob', 
        'f_gender', 'f_address', 'f_bank_name', 'f_holder_name', 
        'f_account_number', 'f_ifsc_code', 'f_upi_id',
        'f_emergency_contact_name', 'f_emergency_contact_phone'
    ];
    personalFields.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.readOnly = false;
            el.style.pointerEvents = 'auto';
            el.style.background = '';
            el.style.color = '';
        }
    });

    // Reset Proof Document display
    const proofDocDiv = document.getElementById('proofDocDisplay');
    if (proofDocDiv) {
        proofDocDiv.innerHTML = '<i class="far fa-file-alt" style="font-size:1.4rem; color:#64748b;"></i> <span style="font-size:0.85rem; color:#64748b;">No document uploaded.</span>';
    }

    // Reset Salary Blur
    const salaryInput = document.getElementById('f_salary');
    if (salaryInput) salaryInput.style.filter = 'blur(5px)';
    const salaryIcon = document.getElementById('salaryToggleIcon');
    if (salaryIcon) salaryIcon.classList.replace('fa-eye-slash', 'fa-eye');
}

// Submit Employee (Add/Edit) via AJAX
function submitEmployeeForm() {
    const isManagerChk = document.getElementById('f_is_manager');
    const wasDisabled = isManagerChk.disabled;
    isManagerChk.disabled = false;
    
    const formData = new FormData(document.getElementById('employeeForm'));
    
    if (wasDisabled) {
        isManagerChk.disabled = true;
    }
    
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

// Delete Employee
function deleteEmployee(id) {
    if (confirm('Are you sure you want to delete this employee? This action cannot be undone.')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        fetch(ajaxUrl('ajax/employee_handler'), { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message);
                    setTimeout(() => location.reload(), 800);
                } else {
                    showToast(data.message, 'error');
                }
            });
    }
}

// Toggle Reporting Manager dropdown based on Top Level Boss checkbox
document.getElementById('f_is_top_level').addEventListener('change', function() {
    const managerSelect = document.getElementById('f_reporting_manager_id');
    const isManagerChk = document.getElementById('f_is_manager');
    if (this.checked) {
        managerSelect.value = '';
        managerSelect.disabled = true;
        managerSelect.style.background = '#f1f5f9';
        isManagerChk.checked = true;
        isManagerChk.disabled = true;
    } else {
        managerSelect.disabled = false;
        managerSelect.style.background = '';
        isManagerChk.disabled = false;
    }
});

function approveDocument(docId, btn) {
    if (confirm('Are you sure you want to approve this proof document?')) {
        const formData = new FormData();
        formData.append('action', 'approve');
        formData.append('doc_id', docId);
        
        btn.disabled = true;
        btn.textContent = 'Approving...';
        
        fetch(ajaxUrl('ajax/document_handler'), { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message);
                    const parent = btn.parentElement;
                    if (parent) {
                        parent.innerHTML = '<span class="badge badge-present" style="font-size:0.75rem;">Approved</span>';
                    }
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast(data.message, 'error');
                    btn.disabled = false;
                    btn.textContent = 'Approve';
                }
            })
            .catch(err => {
                showToast('An error occurred.', 'error');
                btn.disabled = false;
                btn.textContent = 'Approve';
            });
    }
}

function rejectDocument(docId, btn) {
    if (!document.getElementById('reject-modal-styles')) {
        const styleSheet = document.createElement('style');
        styleSheet.id = 'reject-modal-styles';
        styleSheet.textContent = `
            .reject-modal-overlay {
                position: fixed;
                inset: 0;
                background: rgba(15, 11, 9, 0.4);
                backdrop-filter: blur(8px) saturate(120%);
                -webkit-backdrop-filter: blur(8px) saturate(120%);
                z-index: 99999;
                display: flex;
                align-items: center;
                justify-content: center;
                opacity: 0;
                transition: opacity 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            }
            .reject-modal-overlay.active {
                opacity: 1;
            }
            .reject-modal-card {
                background: #ffffff;
                width: 90%;
                max-width: 460px;
                border-radius: 16px;
                box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04), 0 0 0 1px rgba(0,0,0,0.05);
                transform: translateY(20px) scale(0.95);
                transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
                overflow: hidden;
                display: flex;
                flex-direction: column;
            }
            .reject-modal-overlay.active .reject-modal-card {
                transform: translateY(0) scale(1);
            }
            .reject-modal-header {
                padding: 24px 24px 16px;
                display: flex;
                align-items: center;
                gap: 12px;
            }
            .reject-modal-icon-wrapper {
                width: 40px;
                height: 40px;
                border-radius: 50%;
                background: #fef2f2;
                color: #dc2626;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 1.1rem;
                flex-shrink: 0;
            }
            .reject-modal-title {
                font-size: 1.15rem;
                font-weight: 600;
                color: #1f2937;
                margin: 0;
                font-family: 'Outfit', sans-serif;
            }
            .reject-modal-body {
                padding: 0 24px 20px;
                display: flex;
                flex-direction: column;
                gap: 12px;
            }
            .reject-modal-desc {
                font-size: 0.9rem;
                color: #4b5563;
                line-height: 1.5;
                margin: 0;
            }
            .reject-textarea-container {
                position: relative;
            }
            .reject-textarea {
                width: 100%;
                min-height: 100px;
                max-height: 180px;
                resize: vertical;
                padding: 12px;
                border-radius: 8px;
                border: 1px solid #d1d5db;
                font-family: 'Inter', sans-serif;
                font-size: 0.92rem;
                color: #1f2937;
                background-color: #f9fafb;
                transition: all 0.2s ease;
                outline: none;
                box-sizing: border-box;
            }
            .reject-textarea:focus {
                border-color: #dc2626;
                background-color: #fff;
                box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15);
            }
            .reject-textarea.error {
                border-color: #ef4444;
                background-color: #fef2f2;
            }
            .reject-error-msg {
                color: #dc2626;
                font-size: 0.78rem;
                margin-top: 4px;
                display: none;
                align-items: center;
                gap: 4px;
            }
            .reject-modal-footer {
                padding: 16px 24px 24px;
                background: #f9fafb;
                display: flex;
                justify-content: flex-end;
                gap: 12px;
                border-top: 1px solid #f3f4f6;
            }
            .reject-btn {
                padding: 10px 18px;
                border-radius: 8px;
                font-size: 0.9rem;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.2s ease;
                display: inline-flex;
                align-items: center;
                gap: 8px;
                border: none;
                outline: none;
            }
            .reject-btn-cancel {
                background: #ffffff;
                color: #374151;
                border: 1px solid #d1d5db;
            }
            .reject-btn-cancel:hover:not(:disabled) {
                background: #f3f4f6;
                color: #111827;
                border-color: #c5c9d0;
            }
            .reject-btn-confirm {
                background: #dc2626;
                color: #ffffff;
            }
            .reject-btn-confirm:hover:not(:disabled) {
                background: #b91c1c;
            }
            .reject-btn:disabled {
                opacity: 0.6;
                cursor: not-allowed;
            }
        `;
        document.head.appendChild(styleSheet);
    }

    const modalDiv = document.createElement('div');
    modalDiv.className = 'reject-modal-overlay';
    modalDiv.innerHTML = `
        <div class="reject-modal-card">
            <div class="reject-modal-header">
                <div class="reject-modal-icon-wrapper">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h3 class="reject-modal-title">Reject Document</h3>
            </div>
            <div class="reject-modal-body">
                <p class="reject-modal-desc">Please specify the reason for rejecting this proof document. The employee will see this feedback in their profile panel so they can correct the details.</p>
                <div class="reject-textarea-container">
                    <textarea class="reject-textarea" placeholder="e.g., The uploaded document is blurry, or the name does not match..." autofocus></textarea>
                    <div class="reject-error-msg"><i class="fas fa-exclamation-circle"></i> Rejection reason cannot be empty.</div>
                </div>
            </div>
            <div class="reject-modal-footer">
                <button type="button" class="reject-btn reject-btn-cancel">Cancel</button>
                <button type="button" class="reject-btn reject-btn-confirm">
                    <i class="fas fa-ban"></i> Confirm Rejection
                </button>
            </div>
        </div>
    `;

    document.body.appendChild(modalDiv);

    const textarea = modalDiv.querySelector('.reject-textarea');
    const cancelBtn = modalDiv.querySelector('.reject-btn-cancel');
    const confirmBtn = modalDiv.querySelector('.reject-btn-confirm');
    const errorMsg = modalDiv.querySelector('.reject-error-msg');

    setTimeout(() => textarea.focus(), 150);

    const closeModal = () => {
        modalDiv.classList.remove('active');
        setTimeout(() => {
            modalDiv.remove();
        }, 300);
    };

    requestAnimationFrame(() => {
        modalDiv.classList.add('active');
    });

    cancelBtn.addEventListener('click', closeModal);
    modalDiv.addEventListener('click', (e) => {
        if (e.target === modalDiv) closeModal();
    });

    confirmBtn.addEventListener('click', () => {
        const trimmedReason = textarea.value.trim();
        if (trimmedReason === '') {
            textarea.classList.add('error');
            errorMsg.style.display = 'flex';
            textarea.focus();
            return;
        }

        textarea.classList.remove('error');
        errorMsg.style.display = 'none';

        cancelBtn.disabled = true;
        confirmBtn.disabled = true;
        confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Rejecting...';

        const formData = new FormData();
        formData.append('action', 'reject');
        formData.append('doc_id', docId);
        formData.append('reason', trimmedReason);

        fetch(ajaxUrl('ajax/document_handler'), { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message);
                    if (btn) {
                        const parent = btn.parentElement;
                        if (parent) {
                            parent.innerHTML = `<span class="badge badge-absent" style="font-size:0.75rem;">Rejected</span><div style="font-size:0.7rem; color:#d93025; margin-top:3px;">Reason: ${trimmedReason}</div>`;
                        }
                    }
                    closeModal();
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast(data.message, 'error');
                    cancelBtn.disabled = false;
                    confirmBtn.disabled = false;
                    confirmBtn.innerHTML = '<i class="fas fa-ban"></i> Confirm Rejection';
                }
            })
            .catch(err => {
                showToast('An error occurred.', 'error');
                cancelBtn.disabled = false;
                confirmBtn.disabled = false;
                confirmBtn.innerHTML = '<i class="fas fa-ban"></i> Confirm Rejection';
            });
    });

    textarea.addEventListener('input', () => {
        if (textarea.value.trim() !== '') {
            textarea.classList.remove('error');
            errorMsg.style.display = 'none';
        }
    });
}
</script>

<?php include_once '../includes/footer.php'; ?>
