<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

// Fetch departments with employee count and designations
$departments = $pdo->query("
    SELECT d.*, COUNT(e.id) as emp_count
    FROM departments d
    LEFT JOIN employees e ON e.dept_id = d.id AND e.status = 'Active'
    GROUP BY d.id
    ORDER BY d.name
")->fetchAll();

$designations = $pdo->query("
    SELECT des.*, d.name as dept_name
    FROM designations des
    JOIN departments d ON des.dept_id = d.id
    ORDER BY d.name, des.name
")->fetchAll();

// Add OrgChart Library
include_once '../includes/header.php';
?>
<script src="https://cdn.balkan.app/orgchart.js"></script>

<div class="page-header" style="background: white; padding: 25px; border-radius: var(--radius-md); box-shadow: var(--shadow-sm);">
    <div>
        <h1 style="font-family: 'Outfit', sans-serif; color: var(--dark-brown); font-size: 1.6rem; font-weight: 700;">Organizational Structure</h1>
        <p style="color: var(--text-muted); margin-top: 4px; font-size: 0.85rem;">Define departments and job roles for your workforce</p>
    </div>
    <div class="flex-responsive" style="gap:10px;">
        <div style="display:flex; align-items:center; gap:8px;">
            <button class="btn btn-outline" style="background:#f0f7ff; border-color:#1e8731; color:#1e8731;" onclick="toggleOrgChart()">
                <i class="fas fa-sitemap"></i> View Org Tree
            </button>
            <select id="treeFilter" class="form-input" style="width:180px; padding:8px; display:none;" onchange="filterTree()">
                <option value="all">Show All Employees</option>
                <option value="assigned">Assigned Only</option>
                <option value="unassigned">Unassigned Only</option>
            </select>
        </div>
        <button class="btn btn-outline" onclick="openModal('addDesignationModal')">
            <i class="fas fa-id-badge"></i> New Designation
        </button>
        <button class="btn btn-primary" onclick="openModal('addDepartmentModal')">
            <i class="fas fa-building"></i> New Department
        </button>
    </div>
</div>

<!-- Org Chart Container (Hidden by default) -->
<div id="orgChartSection" style="display:none; margin-bottom: 30px; animation: slideDown 0.4s ease; width: 100%;">
    <div class="card-table" style="padding: 20px; position: relative; min-height: 700px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
            <h3 style="font-size:1rem; font-weight:600; color:#1e8731;"><i class="fas fa-network-wired"></i> Company Hierarchy</h3>
            <button class="btn btn-outline" style="padding:5px 12px; font-size:0.75rem;" onclick="toggleOrgChart()">Close Tree</button>
        </div>
        <div id="tree" style="width:100%; height:650px;"></div>
    </div>
</div>

<style>
@keyframes slideDown {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}
/* Org Chart Customization */
.node { cursor: pointer; }
#tree > svg { background-color: #fff; border-radius: 12px; }
</style>

<div class="grid-2" style="margin-top: 25px; width: 100%;">

    <!-- Departments Card -->
    <div class="card-table">
        <div class="table-header">
            <h3 style="font-size:1rem; font-weight:600; color:#422b22;">Departments (<?= count($departments) ?>)</h3>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Department</th>
                        <th>Employees</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($departments)): ?>
                    <tr><td colspan="3" style="text-align:center; color:#999; padding:20px;">No departments yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($departments as $dept): ?>
                    <tr>
                        <td>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <span style="width:32px; height:32px; background:linear-gradient(135deg, #1e8731, #422b22); border-radius:8px; display:flex; align-items:center; justify-content:center; color:white; font-size:0.75rem; font-weight:700;">
                                    <?= strtoupper(substr($dept['name'], 0, 2)) ?>
                                </span>
                                <span style="font-weight:600;"><?= sanitize($dept['name']) ?></span>
                            </div>
                        </td>
                        <td><span class="badge badge-present"><?= $dept['emp_count'] ?> Active</span></td>
                        <td>
                            <div style="display:flex; gap:8px;">
                                <button class="btn btn-outline" style="padding:5px 10px; font-size:0.8rem;" 
                                        onclick="editDept(<?= $dept['id'] ?>, '<?= sanitize($dept['name']) ?>')">
                                    <i class="fas fa-pen"></i>
                                </button>
                                <button class="btn" style="padding:5px 10px; font-size:0.8rem; background:#fce8e6; color:#c62828; border:none;"
                                        onclick="deleteDept(<?= $dept['id'] ?>, '<?= sanitize($dept['name']) ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Designations Card -->
    <div class="card-table">
        <div class="table-header">
            <h3 style="font-size:1rem; font-weight:600; color:var(--dark-brown);">Designations (<?= count($designations) ?>)</h3>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Department</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($designations)): ?>
                    <tr><td colspan="3" style="text-align:center; color:#999; padding:20px;">No designations yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($designations as $desig): ?>
                    <tr>
                        <td style="font-weight:600; color: var(--text-main);">
                            <div style="display:flex; align-items:center; gap:8px;">
                                <i class="fas fa-user-tag" style="color: var(--primary-green); font-size: 0.85rem;"></i>
                                <?= sanitize($desig['name']) ?>
                            </div>
                        </td>
                        <td><span class="badge" style="background:#f0f4f8; color:#475569; font-size:0.7rem;"><?= sanitize($desig['dept_name']) ?></span></td>
                        <td style="text-align:right;">
                            <button class="btn" style="padding:6px 10px; font-size:0.8rem; background:#fff1f2; color:#e11d48; border:1px solid #fecdd3;"
                                    onclick="deleteDesig(<?= $desig['id'] ?>, '<?= sanitize($desig['name']) ?>')">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Department Modal -->
<div class="modal-overlay" id="addDepartmentModal">
    <div class="modal" style="max-width:400px;">
        <div class="modal-header">
            <h3 id="deptModalTitle">Add Department</h3>
            <button class="modal-close" onclick="closeModal('addDepartmentModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="departmentForm">
                <input type="hidden" name="action" id="deptAction" value="add">
                <input type="hidden" name="dept_id" id="deptId" value="">
                <div class="form-group">
                    <label>Department Name *</label>
                    <input type="text" name="name" id="deptName" class="form-input" placeholder="e.g. IT, Finance, HR..." required>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('addDepartmentModal')">Cancel</button>
            <button class="btn btn-primary" onclick="submitDept()">Save</button>
        </div>
    </div>
</div>

<!-- Add Designation Modal -->
<div class="modal-overlay" id="addDesignationModal">
    <div class="modal" style="max-width:400px;">
        <div class="modal-header">
            <h3>Add Designation</h3>
            <button class="modal-close" onclick="closeModal('addDesignationModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="designationForm">
                <div class="form-group">
                    <label>Department *</label>
                    <select name="dept_id" class="form-input" required>
                        <option value="">Select Department</option>
                        <?php foreach ($departments as $dept): ?>
                        <option value="<?= $dept['id'] ?>"><?= sanitize($dept['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Designation Title *</label>
                    <input type="text" name="name" class="form-input" placeholder="e.g. Senior Developer..." required>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('addDesignationModal')">Cancel</button>
            <button class="btn btn-primary" onclick="submitDesig()">Save</button>
        </div>
    </div>
</div>

<script>
function editDept(id, name) {
    document.getElementById('deptModalTitle').textContent = 'Edit Department';
    document.getElementById('deptAction').value = 'edit';
    document.getElementById('deptId').value = id;
    document.getElementById('deptName').value = name;
    openModal('addDepartmentModal');
}

function submitDept() {
    const formData = new FormData(document.getElementById('departmentForm'));
    fetch(ajaxUrl('ajax/dept_handler'), { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast(data.message);
                closeModal('addDepartmentModal');
                setTimeout(() => location.reload(), 800);
            } else { showToast(data.message, 'error'); }
        });
}

function deleteDept(id, name) {
    if (!confirm(`Delete department "${name}"? This may affect assigned employees.`)) return;
    fetch(ajaxUrl('ajax/dept_handler'), {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=delete_dept&dept_id=${id}`
    }).then(r => r.json()).then(data => {
        if (data.success) { showToast(data.message); setTimeout(() => location.reload(), 800); }
        else { showToast(data.message, 'error'); }
    });
}

function submitDesig() {
    const formData = new FormData(document.getElementById('designationForm'));
    formData.append('action', 'add_desig');
    fetch(ajaxUrl('ajax/dept_handler'), { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast(data.message);
                closeModal('addDesignationModal');
                setTimeout(() => location.reload(), 800);
            } else { showToast(data.message, 'error'); }
        });
}

function deleteDesig(id, name) {
    if (!confirm(`Delete designation "${name}"?`)) return;
    fetch(ajaxUrl('ajax/dept_handler'), {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=delete_desig&desig_id=${id}`
    }).then(r => r.json()).then(data => {
        if (data.success) { showToast(data.message); setTimeout(() => location.reload(), 800); }
        else { showToast(data.message, 'error'); }
    });
}

// --- Org Chart Logic ---
let chart = null;
function toggleOrgChart() {
    const section = document.getElementById('orgChartSection');
    const filter = document.getElementById('treeFilter');
    if (section.style.display === 'none') {
        section.style.display = 'block';
        filter.style.display = 'block';
        if (!chart) initOrgChart();
    } else {
        section.style.display = 'none';
        filter.style.display = 'none';
    }
}

let fullTreeData = [];
function filterTree() {
    if (!chart || !fullTreeData.length) return;
    const val = document.getElementById('treeFilter').value;
    let filtered = [];
    
    if (val === 'all') {
        filtered = fullTreeData;
    } else if (val === 'assigned') {
        // Keep only top level boss and those with a real parent (not 'unassigned')
        filtered = fullTreeData.filter(n => (n.pid && n.pid !== 'unassigned') || n.is_top == 1);
    } else if (val === 'unassigned') {
        // Keep the 'unassigned' group node and its children
        filtered = fullTreeData.filter(n => n.pid === 'unassigned' || n.id === 'unassigned');
    }
    
    chart.load(filtered);
}

function initOrgChart() {
    const treeEl = document.getElementById("tree");
    treeEl.innerHTML = '<div style="display:flex; justify-content:center; align-items:center; height:100%; color:#888;"><i class="fas fa-spinner fa-spin"></i> &nbsp; Building your organization tree...</div>';
    
    fetch(ajaxUrl('ajax/get_org_chart_data.php'))
        .then(r => {
            if (!r.ok) throw new Error('Network response was not ok');
            return r.json();
        })
        .then(data => {
            fullTreeData = data;
            if (!data || data.length === 0) {
                treeEl.innerHTML = '<div style="display:flex; justify-content:center; align-items:center; height:100%; color:#d93025;"><i class="fas fa-exclamation-triangle"></i> &nbsp; No active employees found to build the tree.</div>';
                return;
            }
            
            try {
                chart = new OrgChart(treeEl, {
                    template: "olivia", 
                    enableSearch: true,
                    mouseWheel: OrgChart.action.zoom,
                    interactive: false, // Make it stable/read-only
                    nodeMenu: null,
                    nodeBinding: {
                        field_0: "name",
                        field_1: "title",
                        img_0: "img"
                    },
                    nodes: data
                });
            } catch (err) {
                console.error("OrgChart Init Error:", err);
                treeEl.innerHTML = '<div style="display:flex; justify-content:center; align-items:center; height:100%; color:#d93025;"><i class="fas fa-bug"></i> &nbsp; Error rendering the tree. Check console for details.</div>';
            }
        })
        .catch(err => {
            console.error("Fetch Error:", err);
            treeEl.innerHTML = '<div style="display:flex; justify-content:center; align-items:center; height:100%; color:#d93025;"><i class="fas fa-wifi"></i> &nbsp; Failed to load hierarchy data.</div>';
        });
}
</script>

<?php include_once '../includes/footer.php'; ?>
