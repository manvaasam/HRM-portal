<?php
// admin/assets.php - Asset Management
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../models/Asset.php';
requireAdmin();

$assetModel = new Asset($pdo);
$categories = $assetModel->getCategories();
$stats = $assetModel->getStats();

// Employees for assignment dropdown
$employees = $pdo->query("SELECT id, first_name, last_name, emp_id FROM employees WHERE status = 'Active' ORDER BY first_name")->fetchAll();

include_once '../includes/header.php';
?>

<style>
.badge-warning {
    background: #fff3e0;
    color: #ef6c00;
    border: 1px solid #ffe0b2;
}

.pulse-red {
    animation: pulse-red-animation 1.5s infinite;
    box-shadow: 0 0 0 0 rgba(214, 48, 49, 0.7);
    border-radius: 50%;
    display: inline-block;
}

@keyframes pulse-red-animation {
    0% { transform: scale(0.9); box-shadow: 0 0 0 0 rgba(214, 48, 49, 0.7); }
    70% { transform: scale(1.1); box-shadow: 0 0 0 10px rgba(214, 48, 49, 0); }
    100% { transform: scale(0.9); box-shadow: 0 0 0 0 rgba(214, 48, 49, 0); }
}

.pulse-orange {
    animation: pulse-orange-animation 1.5s infinite;
}

@keyframes pulse-orange-animation {
    0% { box-shadow: 0 0 0 0 rgba(239, 108, 0, 0.4); }
    70% { box-shadow: 0 0 0 10px rgba(239, 108, 0, 0); }
    100% { box-shadow: 0 0 0 0 rgba(239, 108, 0, 0); }
}
</style>

<div class="page-header">
    <div>
        <h1>Asset Management</h1>
        <p style="color: var(--text-muted); font-size: 0.9rem;">Manage company hardware and equipment</p>
    </div>
    <div class="flex-responsive">
        <button class="btn btn-outline" onclick="openModal('modalCategory')">
            <i class="fas fa-tags"></i> Categories
        </button>
        <button class="btn btn-primary" onclick="openModal('modalAddAsset')">
            <i class="fas fa-plus"></i> Add New Asset
        </button>
    </div>
</div>

<!-- Stats Overview -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-info">
            <h3>Total Assets</h3>
            <p><?= $stats['total'] ?></p>
        </div>
        <div class="stat-icon" style="background:#e3f2fd; color:#1565c0;">
            <i class="fas fa-boxes-stacked"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Available</h3>
            <p><?= $stats['available'] ?></p>
        </div>
        <div class="stat-icon" style="background:#e8f5e9; color:#2e7d32;">
            <i class="fas fa-check-circle"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Assigned</h3>
            <p><?= $stats['assigned'] ?></p>
        </div>
        <div class="stat-icon" style="background:#fff3e0; color:#ef6c00;">
            <i class="fas fa-user-tag"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Damaged/Maintenance</h3>
            <p><?= ($stats['damaged'] ?? 0) + ($stats['maintenance'] ?? 0) ?></p>
        </div>
        <div class="stat-icon" style="background:#ffebee; color:#c62828;">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card-table filters-section">
    <form id="filterForm" class="filter-flex">
        <div class="form-group flex-1">
            <label>Search</label>
            <input type="text" name="search" class="form-input" placeholder="Asset Name, Code or Serial...">
        </div>
        <div class="form-group flex-1">
            <label>Category</label>
            <select name="category_id" class="form-input">
                <option value="">All Categories</option>
                <?php foreach($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>"><?= sanitize($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group flex-1">
            <label>Status</label>
            <select name="status" class="form-input">
                <option value="">All Statuses</option>
                <option value="Available">Available</option>
                <option value="Assigned">Assigned</option>
                <option value="Maintenance">Maintenance</option>
                <option value="Damaged">Damaged</option>
                <option value="Retired">Retired</option>
                <option value="Return Requested">Return Requested</option>
            </select>
        </div>
        <div class="form-group filter-btn-group">
            <button type="submit" class="btn btn-primary filter-btn">
                <i class="fas fa-filter"></i> Filter
            </button>
        </div>
    </form>
</div>

<!-- Assets Table -->
<div class="card-table">
    <div class="table-header">
        <h3 style="font-size:1.1rem; font-weight:600;">Assets Inventory</h3>
    </div>
    <div class="table-responsive">
        <table id="assetsTable">
            <thead>
                <tr>
                    <th>Asset Code</th>
                    <th>Asset Name</th>
                    <th>Category</th>
                    <th>Brand/Serial</th>
                    <th>Status</th>
                    <th>Assigned To</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="assetsList">
                <!-- Loaded via AJAX or PHP initially -->
                <?php 
                $filters = [
                    'search' => $_GET['search'] ?? '',
                    'category_id' => $_GET['category_id'] ?? '',
                    'status' => $_GET['status'] ?? ''
                ];
                $assets = $assetModel->getAll($filters);
                foreach($assets as $asset): 
                    $assignee = null;
                    if ($asset['status'] === 'Assigned') {
                        $stmt = $pdo->prepare("SELECT e.first_name, e.last_name FROM asset_assignments aa JOIN employees e ON aa.employee_id = e.id WHERE aa.asset_id = ? AND aa.status = 'Active'");
                        $stmt->execute([$asset['id']]);
                        $assignee = $stmt->fetch();
                    }
                ?>
                <tr id="asset_row_<?= $asset['id'] ?>">
                    <td>
                        <div style="font-weight: 700; color: #1e8731;"><?= sanitize($asset['asset_code']) ?></div>
                    </td>
                    <td><?= sanitize($asset['name']) ?></td>
                    <td><span class="badge" style="background: #f0f0f0; color: #555;"><?= sanitize($asset['category_name']) ?></span></td>
                    <td>
                        <div style="font-size: 0.85rem;"><?= sanitize($asset['brand']) ?></div>
                        <div style="font-size: 0.75rem; color: #999;"><?= sanitize($asset['serial_number']) ?></div>
                    </td>
                    <td>
                        <?php 
                        $statusClass = '';
                        switch($asset['status']) {
                            case 'Available': $statusClass = 'badge-present'; break;
                            case 'Assigned': $statusClass = 'badge-pending'; break;
                            case 'Maintenance': $statusClass = 'badge-pending'; break;
                            case 'Damaged': $statusClass = 'badge-absent'; break;
                            case 'Retired': $statusClass = 'badge-absent'; break;
                            case 'Return Requested': $statusClass = 'badge-warning'; break;
                        }
                        ?>
                        <span class="badge <?= $statusClass ?>"><?= $asset['status'] ?></span>
                    </td>
                    <td>
                        <?php if($assignee): ?>
                            <span style="font-size: 0.9rem; font-weight: 500;"><?= sanitize($assignee['first_name'] . ' ' . $assignee['last_name']) ?></span>
                        <?php else: ?>
                            <span style="color: #ccc;">-</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="display: flex; gap: 8px;">
                            <button class="btn btn-outline" style="padding: 5px 10px;" onclick="viewAsset(<?= $asset['id'] ?>)" title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            <?php if($asset['status'] === 'Available'): ?>
                            <button class="btn btn-primary" style="padding: 5px 10px; background: #ef6c00; border-color: #ef6c00;" onclick="assignAsset(<?= $asset['id'] ?>, '<?= sanitize($asset['name']) ?>')" title="Assign">
                                <i class="fas fa-user-plus"></i>
                            </button>
                            <?php elseif($asset['status'] === 'Assigned'): ?>
                            <button class="btn btn-primary" style="padding: 5px 10px; background: #2e7d32; border-color: #2e7d32;" onclick="returnAsset(<?= $asset['id'] ?>, '<?= sanitize($asset['name']) ?>')" title="Return">
                                <i class="fas fa-undo"></i>
                            </button>
                            <?php endif; ?>
                            <button class="btn btn-outline" style="padding: 5px 10px; border-color: #ddd; color: #666;" onclick="editAsset(<?= $asset['id'] ?>)" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Add/Edit Asset -->
<div class="modal-overlay" id="modalAddAsset">
    <div class="modal" style="max-width: 700px;">
        <div class="modal-header">
            <h3 id="assetModalTitle">Add New Asset</h3>
            <button class="modal-close" onclick="closeModal('modalAddAsset')">&times;</button>
        </div>
        <form id="assetForm">
            <input type="hidden" name="action" value="add_asset" id="assetAction">
            <input type="hidden" name="id" id="assetId">
            <div class="modal-body">
                <div class="grid-2">
                    <div class="form-group">
                        <label>Asset Name <span style="color:red;">*</span></label>
                        <input type="text" name="name" class="form-input" required placeholder="e.g. MacBook Pro 14">
                    </div>
                    <div class="form-group">
                        <label>Asset Code (Auto-generated if empty)</label>
                        <input type="text" name="asset_code" class="form-input" placeholder="e.g. LAP-001">
                    </div>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label>Category <span style="color:red;">*</span></label>
                        <select name="category_id" class="form-input" required>
                            <option value="">Select Category</option>
                            <?php foreach($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= sanitize($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Brand</label>
                        <input type="text" name="brand" class="form-input" placeholder="e.g. Apple">
                    </div>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label>Serial Number</label>
                        <input type="text" name="serial_number" class="form-input" placeholder="e.g. C02Z1234ABCD">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" id="assetStatus" class="form-input">
                            <option value="Available">Available</option>
                            <option value="Assigned" disabled>Assigned (Via Assignment)</option>
                            <option value="Maintenance">Maintenance</option>
                            <option value="Damaged">Damaged</option>
                            <option value="Retired">Retired</option>
                            <option value="Return Requested">Return Requested</option>
                        </select>
                    </div>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label>Purchase Date</label>
                        <input type="date" name="purchase_date" class="form-input">
                    </div>
                    <div class="form-group">
                        <label>Warranty End Date</label>
                        <input type="date" name="warranty_end_date" class="form-input">
                    </div>
                </div>
                <div class="form-group">
                    <label>Description / Specification</label>
                    <textarea name="description" class="form-input" rows="3" placeholder="Enter specifications or extra details..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalAddAsset')">Cancel</button>
                <button type="submit" class="btn btn-primary" id="btnSaveAsset">Save Asset</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Assign Asset -->
<div class="modal-overlay" id="modalAssign">
    <div class="modal">
        <div class="modal-header">
            <h3>Assign Asset</h3>
            <button class="modal-close" onclick="closeModal('modalAssign')">&times;</button>
        </div>
        <form id="assignForm">
            <input type="hidden" name="action" value="assign_asset">
            <input type="hidden" name="asset_id" id="assignAssetId">
            <div class="modal-body">
                <div class="form-group">
                    <label>Asset</label>
                    <input type="text" id="assignAssetName" class="form-input" readonly style="background: #f5f5f5;">
                </div>
                <div class="form-group">
                    <label>Select Employee <span style="color:red;">*</span></label>
                    <select name="employee_id" class="form-input" required>
                        <option value="">-- Search Employee --</option>
                        <?php foreach($employees as $emp): ?>
                        <option value="<?= $emp['id'] ?>"><?= sanitize($emp['first_name'] . ' ' . $emp['last_name'] . ' (' . $emp['emp_id'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label>Assigned Date <span style="color:red;">*</span></label>
                        <input type="date" name="assigned_date" class="form-input" required value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label>Expected Return Date</label>
                        <input type="date" name="expected_return_date" class="form-input">
                    </div>
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" class="form-input" rows="2" placeholder="Any specific instructions..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalAssign')">Cancel</button>
                <button type="submit" class="btn btn-primary">Confirm Assignment</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Return Asset -->
<div class="modal-overlay" id="modalReturn">
    <div class="modal">
        <div class="modal-header">
            <h3>Return Asset</h3>
            <button class="modal-close" onclick="closeModal('modalReturn')">&times;</button>
        </div>
        <form id="returnForm">
            <input type="hidden" name="action" value="return_asset">
            <input type="hidden" name="asset_id" id="returnAssetId">
            <input type="hidden" name="assignment_id" id="returnAssignmentId">
            <div class="modal-body">
                <p id="returnMessage" style="margin-bottom: 20px; font-weight: 500;"></p>
                <div class="form-group">
                    <label>Return Date <span style="color:red;">*</span></label>
                    <input type="date" name="return_date" class="form-input" required value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label>Return Condition / Notes</label>
                    <textarea name="notes" class="form-input" rows="3" placeholder="Condition of the asset upon return..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalReturn')">Cancel</button>
                <button type="submit" class="btn btn-primary" style="background: #2e7d32; border-color: #2e7d32;">Confirm Return</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Categories Management -->
<div class="modal-overlay" id="modalCategory">
    <div class="modal">
        <div class="modal-header">
            <h3>Asset Categories</h3>
            <button class="modal-close" onclick="closeModal('modalCategory')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="categoryForm" style="margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid #eee;">
                <input type="hidden" name="action" value="add_category">
                <div class="form-group">
                    <label>New Category Name</label>
                    <div style="display: flex; gap: 10px;">
                        <input type="text" name="name" class="form-input" required placeholder="e.g. Tablets">
                        <button type="submit" class="btn btn-primary">Add</button>
                    </div>
                </div>
            </form>
            <div id="categoryListContainer">
                <h4 style="font-size: 0.9rem; margin-bottom: 10px; color: var(--text-muted);">Existing Categories</h4>
                <ul id="categoryList" style="list-style: none;">
                    <?php foreach($categories as $cat): ?>
                    <li style="display: flex; justify-content: space-between; align-items: center; padding: 10px; background: #f9fafb; border-radius: 6px; margin-bottom: 5px;">
                        <span><?= sanitize($cat['name']) ?></span>
                        <button type="button" class="btn" style="padding: 5px; color: #d63031; background: transparent; box-shadow: none;" onclick="deleteCategory(<?= $cat['id'] ?>)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
function deleteCategory(id) {
    if(confirm('Are you sure? Assets in this category will be unlinked.')) {
        const formData = new FormData();
        formData.append('action', 'delete_category');
        formData.append('id', id);
        fetch('../ajax/asset_handler', { method: 'POST', body: formData })
        .then(r => r.json()).then(res => res.success ? location.reload() : alert(res.message));
    }
}

// Category Form
document.getElementById('categoryForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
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
});

function openModal(id) {
    document.getElementById(id).classList.add('active');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

// Asset CRUD
document.getElementById('assetForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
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
});

function editAsset(id) {
    fetch(`../ajax/asset_handler?action=get_asset&id=${id}`)
    .then(r => r.json())
    .then(res => {
        if(res.success) {
            const a = res.data;
            const form = document.getElementById('assetForm');
            form.querySelector('#assetAction').value = 'update_asset';
            form.querySelector('#assetId').value = a.id;
            form.querySelector('input[name="name"]').value = a.name;
            form.querySelector('input[name="asset_code"]').value = a.asset_code;
            form.querySelector('select[name="category_id"]').value = a.category_id;
            form.querySelector('input[name="brand"]').value = a.brand;
            form.querySelector('input[name="serial_number"]').value = a.serial_number;
            form.querySelector('select[name="status"]').value = a.status;
            form.querySelector('input[name="purchase_date"]').value = a.purchase_date;
            form.querySelector('input[name="warranty_end_date"]').value = a.warranty_end_date;
            form.querySelector('textarea[name="description"]').value = a.description;
            
            document.getElementById('assetModalTitle').innerText = 'Edit Asset';
            openModal('modalAddAsset');
        }
    });
}

function assignAsset(id, name) {
    document.getElementById('assignAssetId').value = id;
    document.getElementById('assignAssetName').value = name;
    openModal('modalAssign');
}

document.getElementById('assignForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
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
});

function returnAsset(id, name) {
    // We need to find the active assignment_id
    // For simplicity, we can fetch it or pass it. Let's fetch the asset details briefly.
    fetch(`../ajax/asset_handler?action=get_asset&id=${id}`)
    .then(r => r.json())
    .then(res => {
        if(res.success) {
            // Need a way to get active assignment. Let's add it to get_asset or separate call.
            // For now, I'll just find it via another ajax if needed, but let's assume get_asset includes it if we update the model.
            // Actually, I'll just query it in return_asset handler by asset_id.
            document.getElementById('returnAssetId').value = id;
            // To be precise, returnAsset in handler should work with asset_id too if we want.
            // Let's modify the handler to accept asset_id for return.
            // Or fetch assignment_id now.
            
            fetch(`../ajax/asset_handler?action=get_history&asset_id=${id}`)
            .then(hr => hr.json())
            .then(hres => {
                const active = hres.data.find(h => h.status === 'Active');
                if(active) {
                    document.getElementById('returnAssignmentId').value = active.id;
                    document.getElementById('returnMessage').innerHTML = `Are you sure you want to mark <strong>${name}</strong> as returned from <strong>${active.first_name} ${active.last_name}</strong>?`;
                    openModal('modalReturn');
                }
            });
        }
    });
}

document.getElementById('returnForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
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
});

function viewAsset(id) {
    window.location.href = `asset_details.php?id=${id}`;
}
</script>

<?php include_once '../includes/footer.php'; ?>
