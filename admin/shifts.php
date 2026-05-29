<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

$shifts = $pdo->query("
    SELECT s.*, COUNT(es.emp_id_fk) as emp_count
    FROM shifts s
    LEFT JOIN employee_shifts es ON s.id = es.shift_id_fk
    GROUP BY s.id
    ORDER BY s.start_time
")->fetchAll();

$employees_no_shift = $pdo->query("
    SELECT e.id, e.emp_id, e.first_name, e.last_name, d.name as dept_name
    FROM employees e
    LEFT JOIN employee_shifts es ON e.id = es.emp_id_fk
    LEFT JOIN departments d ON e.dept_id = d.id
    WHERE e.status = 'Active' AND es.emp_id_fk IS NULL
    ORDER BY e.first_name
")->fetchAll();

include_once '../includes/header.php';
?>

<div class="page-header" style="display:flex; justify-content:space-between; align-items:center;">
    <div>
        <h1>Shift Management</h1>
        <p style="color:#888; margin-top:5px; font-size:0.9rem;">Create shifts and assign employees</p>
    </div>
    <button class="btn btn-primary" onclick="addShift()">
        <i class="fas fa-plus"></i> Create Shift
    </button>
</div>

<!-- Shift Cards -->
<div class="stats-grid" style="margin-bottom:20px;">
    <?php foreach ($shifts as $shift): ?>
    <div class="stat-card">
        <div class="stat-info">
            <h3><?= sanitize($shift['name']) ?></h3>
            <p style="font-size:1rem;"><?= date('h:i A', strtotime($shift['start_time'])) ?> – <?= date('h:i A', strtotime($shift['end_time'])) ?></p>
            <p style="font-size:0.8rem; color:#888; margin-top:5px;"><?= $shift['emp_count'] ?> Employee(s)</p>
        </div>
        <div style="display:flex; flex-direction:column; gap:8px;">
            <div class="stat-icon" style="background:#e8f5e9; color:#1e8731; cursor:pointer;" title="Edit Shift" 
                 onclick="editShift(<?= htmlspecialchars(json_encode($shift)) ?>)">
                <i class="fas fa-pen" style="font-size:0.9rem;"></i>
            </div>
            <button class="btn" style="padding:5px 10px; font-size:0.75rem; background:#fce8e6; color:#c62828; border:none;"
                    onclick="deleteShift(<?= $shift['id'] ?>, '<?= sanitize($shift['name']) ?>')">
                <i class="fas fa-trash"></i>
            </button>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($shifts)): ?>
    <div class="stat-card" style="grid-column: 1/-1;">
        <p style="color:#999; width:100%; text-align:center;">No shifts created yet. Click "Create Shift" to get started.</p>
    </div>
    <?php endif; ?>
</div>

<!-- Assign Shifts to Employees -->
<div class="card-table">
    <div class="table-header">
        <h3 style="font-size:1rem; font-weight:600; color:#422b22;">Assign Shift to Employee</h3>
    </div>
    <table>
        <thead>
            <tr>
                <th>Employee</th>
                <th>Department</th>
                <th>Current Shift</th>
                <th>Assign</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Get all active employees with their shift
            $all_emps = $pdo->query("
                SELECT e.id, e.emp_id, e.first_name, e.last_name, d.name as dept_name, s.name as shift_name
                FROM employees e
                LEFT JOIN departments d ON e.dept_id = d.id
                LEFT JOIN employee_shifts es ON e.id = es.emp_id_fk
                LEFT JOIN shifts s ON es.shift_id_fk = s.id
                WHERE e.status = 'Active'
                ORDER BY e.first_name
            ")->fetchAll();

            if (empty($all_emps)):
            ?>
            <tr><td colspan="4" style="text-align:center; padding:20px; color:#999;">No active employees found.</td></tr>
            <?php else: ?>
            <?php foreach ($all_emps as $emp): ?>
            <tr>
                <td>
                    <div style="font-weight:600;"><?= sanitize($emp['first_name'] . ' ' . $emp['last_name']) ?></div>
                    <div style="font-size:0.8rem; color:#888;"><?= sanitize($emp['emp_id']) ?></div>
                </td>
                <td><?= sanitize($emp['dept_name'] ?? '—') ?></td>
                <td>
                    <?php if ($emp['shift_name']): ?>
                        <span class="badge badge-present"><?= sanitize($emp['shift_name']) ?></span>
                    <?php else: ?>
                        <span style="color:#ccc; font-style:italic; font-size:0.85rem;">No Shift</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div style="display:flex; gap:8px; align-items:center;">
                        <select class="form-input" id="shift_select_<?= $emp['id'] ?>" style="padding:6px 12px; font-size:0.85rem; min-width:160px;">
                            <option value="">-- Select --</option>
                            <?php foreach ($shifts as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= sanitize($s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-primary" style="padding:6px 12px; font-size:0.8rem;"
                                onclick="assignShift(<?= $emp['id'] ?>)">Assign</button>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Add Shift Modal -->
<div class="modal-overlay" id="addShiftModal">
    <div class="modal" style="max-width:400px;">
        <div class="modal-header">
            <h3 id="modalTitle">Create Shift</h3>
            <button class="modal-close" onclick="closeModal('addShiftModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="shiftForm">
                <input type="hidden" name="action" id="shiftAction" value="add">
                <input type="hidden" name="shift_id" id="shiftId" value="">
                <div class="form-group">
                    <label>Shift Name *</label>
                    <input type="text" name="name" class="form-input" placeholder="e.g. Morning Shift, Night Shift..." required>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                    <div class="form-group">
                        <label>Start Time *</label>
                        <input type="time" name="start_time" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label>End Time *</label>
                        <input type="time" name="end_time" class="form-input" required>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('addShiftModal')">Cancel</button>
            <button class="btn btn-primary" id="submitBtn" onclick="submitShift()">Create Shift</button>
        </div>
    </div>
</div>

<script>
function addShift() {
    document.getElementById('shiftForm').reset();
    document.getElementById('modalTitle').innerText = 'Create Shift';
    document.getElementById('shiftAction').value = 'add';
    document.getElementById('shiftId').value = '';
    document.getElementById('submitBtn').innerText = 'Create Shift';
    openModal('addShiftModal');
}

function editShift(shift) {
    document.getElementById('modalTitle').innerText = 'Edit Shift';
    document.getElementById('shiftAction').value = 'edit';
    document.getElementById('shiftId').value = shift.id;
    document.getElementsByName('name')[0].value = shift.name;
    document.getElementsByName('start_time')[0].value = shift.start_time;
    document.getElementsByName('end_time')[0].value = shift.end_time;
    document.getElementById('submitBtn').innerText = 'Update Shift';
    openModal('addShiftModal');
}

function submitShift() {
    const formData = new FormData(document.getElementById('shiftForm'));
    fetch(ajaxUrl('ajax/shift_handler'), { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) { showToast(data.message); closeModal('addShiftModal'); setTimeout(() => location.reload(), 800); }
            else { showToast(data.message, 'error'); }
        });
}

function deleteShift(id, name) {
    if (!confirm(`Delete shift "${name}"?`)) return;
    fetch(ajaxUrl('ajax/shift_handler'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=delete&shift_id=${id}`
    }).then(r => r.json()).then(data => {
        if (data.success) { showToast(data.message); setTimeout(() => location.reload(), 800); }
        else { showToast(data.message, 'error'); }
    });
}

function assignShift(empId) {
    const shiftId = document.getElementById(`shift_select_${empId}`).value;
    if (!shiftId) { showToast('Please select a shift.', 'error'); return; }
    fetch(ajaxUrl('ajax/shift_handler'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=assign&emp_id=${empId}&shift_id=${shiftId}`
    }).then(r => r.json()).then(data => {
        if (data.success) { showToast(data.message); setTimeout(() => location.reload(), 800); }
        else { showToast(data.message, 'error'); }
    });
}
</script>

<?php include_once '../includes/footer.php'; ?>
