<?php
// admin/projects.php - Projects Management Module
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        // --- ADD ACTIONS ---
        if ($_POST['action'] === 'add_client') {
            $stmt = $pdo->prepare("INSERT INTO clients (name, email, phone) VALUES (?, ?, ?)");
            $stmt->execute([trim($_POST['name']), trim($_POST['email']), trim($_POST['phone'])]);
            redirect('admin/projects.php?tab=clients');
        } elseif ($_POST['action'] === 'add_project') {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("INSERT INTO projects (client_id, name, description, deadline, status) VALUES (?, ?, ?, ?, 'Ongoing')");
                $stmt->execute([
                    $_POST['client_id'], 
                    trim($_POST['name']), 
                    trim($_POST['description']), 
                    $_POST['deadline']
                ]);
                $project_id = $pdo->lastInsertId();
                
                if (isset($_POST['contributors']) && is_array($_POST['contributors'])) {
                    $contributor_stmt = $pdo->prepare("INSERT INTO project_contributors (project_id, employee_id) VALUES (?, ?)");
                    foreach ($_POST['contributors'] as $emp_id) {
                        $contributor_stmt->execute([$project_id, $emp_id]);
                        createNotification(
                            $emp_id, 
                            'Employee', 
                            'New Project Assigned', 
                            'You have been assigned to project: ' . sanitize($_POST['name']),
                            'employee/my_projects'
                        );
                    }
                }
                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
                error_log($e->getMessage());
            }
            redirect('admin/projects.php');
            
        // --- EDIT ACTIONS ---
        } elseif ($_POST['action'] === 'edit_client') {
            $stmt = $pdo->prepare("UPDATE clients SET name = ?, email = ?, phone = ? WHERE id = ?");
            $stmt->execute([trim($_POST['name']), trim($_POST['email']), trim($_POST['phone']), $_POST['id']]);
            redirect('admin/projects.php?tab=clients');
        } elseif ($_POST['action'] === 'edit_project') {
            $pdo->beginTransaction();
            try {
                $project_id = $_POST['id'];
                $stmt = $pdo->prepare("UPDATE projects SET client_id = ?, name = ?, description = ?, deadline = ?, status = ? WHERE id = ?");
                $stmt->execute([
                    $_POST['client_id'], 
                    trim($_POST['name']), 
                    trim($_POST['description']), 
                    $_POST['deadline'],
                    $_POST['status'],
                    $project_id
                ]);
                
                // Clear old contributors
                $stmt = $pdo->prepare("DELETE FROM project_contributors WHERE project_id = ?");
                $stmt->execute([$project_id]);
                
                // Insert new contributors
                if (isset($_POST['contributors']) && is_array($_POST['contributors'])) {
                    $contributor_stmt = $pdo->prepare("INSERT INTO project_contributors (project_id, employee_id) VALUES (?, ?)");
                    foreach ($_POST['contributors'] as $emp_id) {
                        $contributor_stmt->execute([$project_id, $emp_id]);
                    }
                }
                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
                error_log($e->getMessage());
            }
            redirect('admin/projects.php');

        // --- DELETE ACTIONS ---
        } elseif ($_POST['action'] === 'delete_project') {
            $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            redirect('admin/projects.php');
        } elseif ($_POST['action'] === 'delete_client') {
            $stmt = $pdo->prepare("DELETE FROM clients WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            redirect('admin/projects.php?tab=clients');
        }
    }
}

$active_tab = isset($_GET['tab']) && $_GET['tab'] === 'clients' ? 'clients' : 'projects';

// Fetch Data
$clients = $pdo->query("SELECT * FROM clients ORDER BY name ASC")->fetchAll();
$employees = $pdo->query("SELECT id, first_name, last_name, emp_id FROM employees WHERE status = 'Active' ORDER BY first_name ASC")->fetchAll();

$sql = "
    SELECT p.*, c.name as client_name, c.email as client_email, c.phone as client_phone 
    FROM projects p
    LEFT JOIN clients c ON p.client_id = c.id
    ORDER BY p.created_at DESC
";
$projects = $pdo->query($sql)->fetchAll();

// Group contributors by project
$contributors_data = $pdo->query("
    SELECT pc.project_id, e.first_name, e.last_name, pc.employee_id 
    FROM project_contributors pc
    JOIN employees e ON pc.employee_id = e.id
")->fetchAll();
$project_contributors = [];
$project_contributor_ids = [];
foreach ($contributors_data as $row) {
    $project_contributors[$row['project_id']][] = $row['first_name'] . ' ' . $row['last_name'];
    $project_contributor_ids[$row['project_id']][] = $row['employee_id'];
}

include_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header" style="display:flex; justify-content:space-between; align-items:center;">
    <div>
        <h1>Projects & Clients</h1>
        <p style="color:#888; margin-top:5px; font-size:0.9rem;">Manage ongoing projects and client database</p>
    </div>
    <div style="display:flex; gap:10px;">
        <?php if ($active_tab === 'clients'): ?>
            <button class="btn btn-primary" onclick="openAddClientModal()">
                <i class="fas fa-plus"></i> Add Client
            </button>
        <?php else: ?>
            <button class="btn btn-primary" onclick="openAddProjectModal()">
                <i class="fas fa-plus"></i> Add Project
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- Tabs -->
<div class="custom-tabs" style="display: flex; gap: 20px; border-bottom: 2px solid #eee; margin-bottom: 20px;">
    <a href="?tab=projects" style="padding: 10px 15px; font-weight: 600; text-decoration: none; color: <?= $active_tab === 'projects' ? '#1e8731' : '#666' ?>; border-bottom: 3px solid <?= $active_tab === 'projects' ? '#1e8731' : 'transparent' ?>; margin-bottom: -2px;">
        <i class="fas fa-briefcase"></i> Projects
    </a>
    <a href="?tab=clients" style="padding: 10px 15px; font-weight: 600; text-decoration: none; color: <?= $active_tab === 'clients' ? '#1e8731' : '#666' ?>; border-bottom: 3px solid <?= $active_tab === 'clients' ? '#1e8731' : 'transparent' ?>; margin-bottom: -2px;">
        <i class="fas fa-users"></i> Clients
    </a>
</div>

<style>
    .timer-countdown { font-family: monospace; font-size: 1.1rem; font-weight: 700; color: #422b22; }
    .timer-expired { color: #d32f2f; }
    .avatar-stack { display: flex; align-items: center; }
    .avatar-stack img { width: 30px; height: 30px; border-radius: 50%; border: 2px solid #fff; margin-left: -8px; }
    .avatar-stack img:first-child { margin-left: 0; }
    .avatar-stack .more-count { width: 30px; height: 30px; border-radius: 50%; background: #eee; color: #555; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 600; border: 2px solid #fff; margin-left: -8px; z-index: 10; }
</style>

<div class="card-table">
    <div class="table-responsive">
        <?php if ($active_tab === 'projects'): ?>
            <!-- Projects Table -->
            <table class="table" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Project Name</th>
                        <th>Description</th>
                        <th>Client</th>
                        <th>Deadline</th>
                        <th>Contributors</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projects as $proj): 
                        $team = $project_contributors[$proj['id']] ?? [];
                        $team_ids = $project_contributor_ids[$proj['id']] ?? [];
                        $deadline_js = date('Y-m-d\TH:i:s', strtotime($proj['deadline']));
                        $proj_json = htmlspecialchars(json_encode([
                            'id' => $proj['id'],
                            'client_id' => $proj['client_id'],
                            'name' => $proj['name'],
                            'description' => $proj['description'],
                            'deadline' => date('Y-m-d\TH:i', strtotime($proj['deadline'])),
                            'status' => $proj['status'],
                            'contributors' => $team_ids
                        ]), ENT_QUOTES, 'UTF-8');
                    ?>
                    <tr>
                        <td>
                            <strong><?= sanitize($proj['name']) ?></strong>
                        </td>
                        <td>
                            <?php if (!empty($proj['description'])): ?>
                                <button class="btn btn-outline" style="padding: 4px 10px; font-size: 0.8rem;" onclick="viewDescription('<?= htmlspecialchars(json_encode($proj['description']), ENT_QUOTES, 'UTF-8') ?>')">
                                    <i class="fas fa-eye"></i> View
                                </button>
                            <?php else: ?>
                                <span style="color:#999; font-size:0.85rem;">None</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <i class="fas fa-user-tie" style="color:#1565c0;"></i> <?= sanitize($proj['client_name']) ?>
                        </td>
                        <td>
                            <div class="timer-countdown" data-deadline="<?= $deadline_js ?>" data-status="<?= sanitize($proj['status']) ?>">Loading...</div>
                            <small style="color:#888;"><?= date('d M Y, h:i A', strtotime($proj['deadline'])) ?></small>
                        </td>
                        <td>
                            <div class="avatar-stack">
                                <?php 
                                $limit = 3;
                                $count = count($team);
                                for ($i = 0; $i < min($limit, $count); $i++) {
                                    $name = $team[$i];
                                    echo '<img src="https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=random&color=fff" title="' . sanitize($name) . '">';
                                }
                                if ($count > $limit) {
                                    echo '<div class="more-count" title="'.($count - $limit).' more">+' . ($count - $limit) . '</div>';
                                }
                                if ($count == 0) {
                                    echo '<span style="color:#999; font-size:0.85rem;">None</span>';
                                }
                                ?>
                            </div>
                        </td>
                        <td><span class="badge" style="background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd;"><?= sanitize($proj['status']) ?></span></td>
                        <td>
                            <button class="btn btn-outline" style="padding: 5px 10px; margin-right: 5px;" title="Edit Project" onclick="openEditProjectModal('<?= $proj_json ?>')"><i class="fas fa-edit"></i></button>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this project?');">
                                <input type="hidden" name="action" value="delete_project">
                                <input type="hidden" name="id" value="<?= $proj['id'] ?>">
                                <button type="submit" class="btn btn-delete-outline" style="padding: 5px 10px;" title="Delete Project"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <!-- Clients Table -->
            <table class="table" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Client Name</th>
                        <th>Email</th>
                        <th>Phone Number</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($clients as $c): 
                        $client_json = htmlspecialchars(json_encode([
                            'id' => $c['id'],
                            'name' => $c['name'],
                            'email' => $c['email'],
                            'phone' => $c['phone']
                        ]), ENT_QUOTES, 'UTF-8');
                    ?>
                    <tr>
                        <td><strong><i class="fas fa-building" style="color:#1e8731; margin-right:5px;"></i> <?= sanitize($c['name']) ?></strong></td>
                        <td><?= sanitize($c['email']) ?: '<em style="color:#999;">N/A</em>' ?></td>
                        <td><?= sanitize($c['phone']) ?: '<em style="color:#999;">N/A</em>' ?></td>
                        <td>
                            <button class="btn btn-outline" style="padding: 5px 10px; margin-right: 5px;" title="Edit Client" onclick="openEditClientModal('<?= $client_json ?>')"><i class="fas fa-edit"></i></button>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete client? This will affect linked projects.');">
                                <input type="hidden" name="action" value="delete_client">
                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                <button type="submit" class="btn btn-delete-outline" style="padding: 5px 10px;" title="Delete Client"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- Project Modal (Add/Edit) -->
<div class="modal-overlay" id="projectModal">
    <div class="modal" style="max-width:500px; width:95%;">
        <div class="modal-header">
            <h3 id="projectModalTitle"><i class="fas fa-briefcase"></i> Add New Project</h3>
            <button class="modal-close" onclick="closeModal('projectModal')">&times;</button>
        </div>
        <form method="POST" id="projectForm">
            <input type="hidden" name="action" id="projectAction" value="add_project">
            <input type="hidden" name="id" id="projectId" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label>Project Name *</label>
                    <input type="text" name="name" id="projectName" class="form-input" required>
                </div>
                <div class="form-group">
                    <label>Client *</label>
                    <select name="client_id" id="projectClient" class="form-input" required>
                        <option value="">Select Client</option>
                        <?php foreach($clients as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="projectDesc" class="form-input" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>Deadline *</label>
                    <input type="datetime-local" name="deadline" id="projectDeadline" class="form-input" required>
                </div>
                <div class="form-group" id="projectStatusGroup" style="display:none;">
                    <label>Status *</label>
                    <select name="status" id="projectStatus" class="form-input">
                        <option value="Ongoing">Ongoing</option>
                        <option value="Completed">Completed</option>
                        <option value="On Hold">On Hold</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Assign Contributors</label>
                    <div style="max-height: 150px; overflow-y: auto; border: 1px solid #eee; padding: 10px; border-radius: 8px;">
                        <?php foreach($employees as $e): ?>
                        <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px; font-weight: normal; cursor: pointer;">
                            <input type="checkbox" name="contributors[]" value="<?= $e['id'] ?>" class="proj-contributor-checkbox">
                            <?= sanitize($e['first_name'] . ' ' . $e['last_name']) ?> (<?= sanitize($e['emp_id']) ?>)
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('projectModal')">Cancel</button>
                <button type="submit" class="btn btn-primary" id="projectSubmitBtn">Create Project</button>
            </div>
        </form>
    </div>
</div>

<!-- Client Modal (Add/Edit) -->
<div class="modal-overlay" id="clientModal">
    <div class="modal" style="max-width:500px; width:95%;">
        <div class="modal-header">
            <h3 id="clientModalTitle"><i class="fas fa-user-plus"></i> Add New Client</h3>
            <button class="modal-close" onclick="closeModal('clientModal')">&times;</button>
        </div>
        <form method="POST" id="clientForm">
            <input type="hidden" name="action" id="clientAction" value="add_client">
            <input type="hidden" name="id" id="clientId" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label>Client Name *</label>
                    <input type="text" name="name" id="clientName" class="form-input" required>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" id="clientEmail" class="form-input">
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" id="clientPhone" class="form-input">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('clientModal')">Cancel</button>
                <button type="submit" class="btn btn-primary" id="clientSubmitBtn">Save Client</button>
            </div>
        </form>
    </div>
</div>

<!-- View Description Modal -->
<div class="modal-overlay" id="viewDescModal">
    <div class="modal" style="max-width:500px; width:95%;">
        <div class="modal-header">
            <h3><i class="fas fa-align-left"></i> Project Description</h3>
            <button class="modal-close" onclick="closeModal('viewDescModal')">&times;</button>
        </div>
        <div class="modal-body">
            <p id="viewDescContent" style="white-space: pre-wrap; line-height: 1.6; color: #444; margin: 0;"></p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" onclick="closeModal('viewDescModal')">Close</button>
        </div>
    </div>
</div>

<script>
// Timer Logic
function updateTimers() {
    const timers = document.querySelectorAll('.timer-countdown');
    const now = new Date().getTime();

    timers.forEach(timer => {
        const status = timer.dataset.status;
        
        if (status === 'Completed') {
            timer.innerHTML = '<span style="color:#1e8731; font-size: 1rem;"><i class="fas fa-check-circle"></i> Completed</span>';
            timer.classList.remove('timer-expired');
            return;
        } else if (status === 'On Hold') {
            timer.innerHTML = '<span style="color:#f59e0b; font-size: 1rem;"><i class="fas fa-pause-circle"></i> On Hold</span>';
            timer.classList.remove('timer-expired');
            return;
        } else if (status === 'Cancelled') {
            timer.innerHTML = '<span style="color:#6b7280; font-size: 1rem;"><i class="fas fa-times-circle"></i> Cancelled</span>';
            timer.classList.remove('timer-expired');
            return;
        }

        const deadline = new Date(timer.dataset.deadline).getTime();
        const distance = deadline - now;

        if (distance < 0) {
            timer.innerHTML = "EXPIRED";
            timer.classList.add('timer-expired');
        } else {
            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);

            let timeStr = "";
            if (days > 0) timeStr += `${days}d `;
            timeStr += `${hours.toString().padStart(2, '0')}h ${minutes.toString().padStart(2, '0')}m ${seconds.toString().padStart(2, '0')}s`;
            
            timer.innerHTML = timeStr;
            timer.classList.remove('timer-expired');
            
            if (days < 2) {
                timer.style.color = '#d32f2f';
            } else {
                timer.style.color = ''; 
            }
        }
    });
}

setInterval(updateTimers, 1000);
updateTimers();

// Modal Handlers
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }

// Project Modals
function openAddProjectModal() {
    document.getElementById('projectForm').reset();
    document.getElementById('projectAction').value = 'add_project';
    document.getElementById('projectModalTitle').innerHTML = '<i class="fas fa-briefcase"></i> Add New Project';
    document.getElementById('projectSubmitBtn').textContent = 'Create Project';
    document.getElementById('projectStatusGroup').style.display = 'none';
    
    document.querySelectorAll('.proj-contributor-checkbox').forEach(cb => cb.checked = false);
    
    openModal('projectModal');
}

function openEditProjectModal(jsonData) {
    const data = JSON.parse(jsonData);
    document.getElementById('projectAction').value = 'edit_project';
    document.getElementById('projectId').value = data.id;
    
    document.getElementById('projectName').value = data.name;
    document.getElementById('projectClient').value = data.client_id;
    document.getElementById('projectDesc').value = data.description;
    document.getElementById('projectDeadline').value = data.deadline;
    
    document.getElementById('projectStatusGroup').style.display = 'block';
    document.getElementById('projectStatus').value = data.status;
    
    document.getElementById('projectModalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Project';
    document.getElementById('projectSubmitBtn').textContent = 'Update Project';
    
    // Check contributors
    document.querySelectorAll('.proj-contributor-checkbox').forEach(cb => {
        cb.checked = data.contributors.includes(parseInt(cb.value));
    });
    
    openModal('projectModal');
}

// Client Modals
function openAddClientModal() {
    document.getElementById('clientForm').reset();
    document.getElementById('clientAction').value = 'add_client';
    document.getElementById('clientModalTitle').innerHTML = '<i class="fas fa-user-plus"></i> Add New Client';
    document.getElementById('clientSubmitBtn').textContent = 'Save Client';
    
    openModal('clientModal');
}

function openEditClientModal(jsonData) {
    const data = JSON.parse(jsonData);
    document.getElementById('clientAction').value = 'edit_client';
    document.getElementById('clientId').value = data.id;
    
    document.getElementById('clientName').value = data.name;
    document.getElementById('clientEmail').value = data.email;
    document.getElementById('clientPhone').value = data.phone;
    
    document.getElementById('clientModalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Client';
    document.getElementById('clientSubmitBtn').textContent = 'Update Client';
    
    
    openModal('clientModal');
}

function viewDescription(descJson) {
    const desc = JSON.parse(descJson);
    document.getElementById('viewDescContent').textContent = desc;
    openModal('viewDescModal');
}
</script>

<style>
.btn-delete-outline { background: transparent; border: 1.5px solid #d93025; color: #d93025; border-radius: 8px; cursor: pointer; }
.btn-delete-outline:hover { background: #d93025; color: #fff !important; }
.btn-outline { background: transparent; border: 1.5px solid #1565c0; color: #1565c0; border-radius: 8px; cursor: pointer; }
.btn-outline:hover { background: #1565c0; color: #fff !important; }
</style>

<?php include_once '../includes/footer.php'; ?>
