<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

ensureDefaultLeaveTypes();
$leave_types = $pdo->query("SELECT * FROM leave_types ORDER BY name ASC")->fetchAll();

include_once '../includes/header.php';
?>

<div class="page-header" style="display:flex; justify-content:space-between; align-items:center;">
    <div>
        <h1>Leave Type Management</h1>
        <p style="color:#888; margin-top:5px; font-size:0.9rem;">Manage dynamic leave types for the organization</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('addTypeModal')">
        <i class="fas fa-plus"></i> Add Leave Type
    </button>
</div>

<div class="card-table">
    <div class="table-header">
        <h3 style="font-size:1rem; font-weight:600; color:#422b22;">Configured Leave Types</h3>
    </div>
    <table>
        <thead>
            <tr>
                <th>Type Name</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($leave_types as $type): ?>
            <tr>
                <td>
                    <div style="display:flex; align-items:center; gap:10px;">
                        <span style="width:32px; height:32px; background:#e8f5e9; color:#1e8731; border-radius:8px; display:flex; align-items:center; justify-content:center;">📝</span>
                        <span style="font-weight:600;"><?= sanitize($type['name']) ?></span>
                    </div>
                </td>
                <td>
                    <span class="badge <?= $type['status'] === 'Active' ? 'badge-present' : 'badge-absent' ?>">
                        <?= $type['status'] ?>
                    </span>
                </td>
                <td>
                    <button class="btn" style="padding:5px 10px; font-size:0.8rem; background:#fce8e6; color:#c62828; border:none;"
                            onclick="deleteType(<?= $type['id'] ?>, '<?= sanitize($type['name']) ?>')">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add Leave Type Modal -->
<div class="modal-overlay" id="addTypeModal">
    <div class="modal" style="max-width:400px;">
        <div class="modal-header">
            <h3>Add Leave Type</h3>
            <button class="modal-close" onclick="closeModal('addTypeModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="typeForm">
                <div class="form-group">
                    <label>Type Name *</label>
                    <input type="text" name="name" class="form-input" placeholder="e.g. Marriage Leave, Bereavement..." required>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('addTypeModal')">Cancel</button>
            <button class="btn btn-primary" onclick="submitType()">Add Type</button>
        </div>
    </div>
</div>

<script>
function submitType() {
    const formData = new FormData(document.getElementById('typeForm'));
    formData.append('action', 'add');
    fetch(ajaxUrl('ajax/leave_type_handler'), { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast(data.message);
                closeModal('addTypeModal');
                setTimeout(() => location.reload(), 800);
            } else { showToast(data.message, 'error'); }
        });
}

function deleteType(id, name) {
    if (!confirm(`Delete leave type "${name}"? Employees won't be able to select it anymore.`)) return;
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', id);
    fetch(ajaxUrl('ajax/leave_type_handler'), { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) { showToast(data.message); setTimeout(() => location.reload(), 800); }
            else { showToast(data.message, 'error'); }
        });
}
</script>

<?php include_once '../includes/footer.php'; ?>
