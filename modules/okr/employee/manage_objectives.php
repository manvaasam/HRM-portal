<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireEmployee();

if (!isManager()) {
    redirect('employee/dashboard');
}

$manager_id = $_SESSION['emp_id'];

// Fetch manager's direct reports for assignment dropdown
$emp_stmt = $pdo->prepare("SELECT id, first_name, last_name, emp_id FROM employees WHERE reporting_manager_id = ? AND status = 'Active' ORDER BY first_name ASC");
$emp_stmt->execute([$manager_id]);
$employees = $emp_stmt->fetchAll();
?>
<?php include_once '../../../includes/header.php'; ?>
<link rel="stylesheet" href="<?= url('modules/okr/assets/css/okr.css?v=1') ?>">

<!-- Page Header -->
<div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
    <h1 style="margin: 0;"><i class="fas fa-bullseye" style="color: var(--primary-green); margin-right: 8px;"></i>Team OKR Management</h1>
    <button class="btn btn-primary" onclick="openModal('createModal')">
        <i class="fas fa-plus"></i> Create Objective
    </button>
</div>

<!-- Stats -->
<div class="okr-stats">
    <div class="okr-stat-card">
        <div class="okr-stat-icon" style="background: #e3f2fd; color: #1565c0;"><i class="fas fa-bullseye"></i></div>
        <div class="okr-stat-info">
            <h4>Total Objectives</h4>
            <p id="stat-total">0</p>
        </div>
    </div>
    <div class="okr-stat-card">
        <div class="okr-stat-icon" style="background: #e8f5e9; color: #1e8731;"><i class="fas fa-check-double"></i></div>
        <div class="okr-stat-info">
            <h4>Completed (100%)</h4>
            <p id="stat-complete">0</p>
        </div>
    </div>
    <div class="okr-stat-card">
        <div class="okr-stat-icon" style="background: #fff3e0; color: #f57c00;"><i class="fas fa-chart-line"></i></div>
        <div class="okr-stat-info">
            <h4>In Progress</h4>
            <p id="stat-progress">0</p>
        </div>
    </div>
    <div class="okr-stat-card">
        <div class="okr-stat-icon" style="background: #fce4ec; color: #c62828;"><i class="fas fa-hourglass-start"></i></div>
        <div class="okr-stat-info">
            <h4>Not Started</h4>
            <p id="stat-notstarted">0</p>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="okr-filters">
    <div class="filter-group">
        <label>Search</label>
        <div class="filter-search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" id="filter-search" placeholder="Search objectives..." oninput="debounceFilter()">
        </div>
    </div>
    <div class="filter-group">
        <label>Status</label>
        <select id="filter-status" onchange="loadObjectives()">
            <option value="all">All Status</option>
            <option value="not_started">Not Started (0%)</option>
            <option value="in_progress">In Progress</option>
            <option value="completed">Completed (100%)</option>
        </select>
    </div>
    <div class="filter-group">
        <label>Team Member</label>
        <select id="filter-employee" onchange="loadObjectives()">
            <option value="0">All Team Members</option>
            <?php foreach ($employees as $emp): ?>
                <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-group" style="margin-left:auto; align-items:flex-end;">
        <button class="btn btn-outline" style="padding: 8px 15px; border-radius: 8px;" onclick="resetFilters()">
            <i class="fas fa-undo"></i> Reset
        </button>
    </div>
</div>

<!-- Objectives List -->
<div id="objectivesList">
    <div class="okr-empty">
        <i class="fas fa-spinner fa-spin"></i>
        Loading team objectives...
    </div>
</div>

<!-- Create Objective Modal -->
<div class="modal-overlay" id="createModal">
    <div class="modal" style="max-width: 540px;">
        <div class="modal-header" style="padding: 14px 20px;">
            <h3 style="font-size: 1.1rem;"><i class="fas fa-bullseye" style="color: var(--primary-green); margin-right: 6px;"></i>Create Team Objective</h3>
            <button type="button" class="modal-close" onclick="closeModal('createModal')">&times;</button>
        </div>
        <div class="modal-body" style="padding: 16px 20px;">
            <form id="createForm">
                <div class="form-group" style="margin-bottom: 12px;">
                    <label style="font-size: 0.85rem; margin-bottom: 4px;">Objective Title *</label>
                    <input type="text" name="title" class="form-input" required style="padding: 8px 12px;" placeholder="e.g. Improve Q3 target response time">
                </div>
                <div class="form-group" style="margin-bottom: 12px;">
                    <label style="font-size: 0.85rem; margin-bottom: 4px;">Description</label>
                    <textarea name="description" class="form-input" rows="2" style="padding: 8px 12px; resize: vertical;" placeholder="Brief description of this objective"></textarea>
                </div>
                <div class="form-group" style="margin-bottom: 12px;">
                    <label style="font-size: 0.85rem; margin-bottom: 4px;">Deadline (Optional)</label>
                    <input type="date" name="deadline" class="form-input" style="padding: 8px 12px;">
                </div>
                <div class="form-group" style="margin-bottom: 12px;">
                    <label style="font-size: 0.85rem; margin-bottom: 4px;">Assign to Team Member *</label>
                    <select name="assigned_to" class="form-input" required style="padding: 8px 12px;">
                        <option value="">Select team member</option>
                        <?php foreach ($employees as $emp): ?>
                            <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?> (<?= $emp['emp_id'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 10px;">
                    <label style="font-size: 0.85rem; margin-bottom: 6px;">Key Results</label>
                    <div id="krInputs">
                        <div class="kr-input-row" style="display: flex; gap: 8px; margin-bottom: 8px;">
                            <input type="text" name="key_results[]" placeholder="Key result title..." class="form-input" style="flex:1;">
                            <input type="date" name="kr_deadlines[]" class="form-input" style="width: 140px; padding: 4px 8px; font-size: 0.8rem;" title="KR Deadline">
                            <button type="button" class="kr-remove-btn" onclick="removeKR(this)" title="Remove"><i class="fas fa-times"></i></button>
                        </div>
                    </div>
                    <button type="button" class="add-kr-btn" onclick="addKRInput()">
                        <i class="fas fa-plus"></i> Add Key Result
                    </button>
                </div>
                <div style="margin-top: 14px; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('createModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create OKR</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        loadObjectives();

        $('#createForm').on('submit', function(e) {
            e.preventDefault();
            $.ajax({
                url: BASE_URL + '/modules/okr/api/employee/create_objective',
                type: 'POST',
                data: $(this).serialize(),
                success: function(res) {
                    if (res.success) {
                        alert(res.message);
                        closeModal('createModal');
                        loadObjectives();
                        $('#createForm')[0].reset();
                        $('#krInputs').html(`
                            <div class="kr-input-row" style="display: flex; gap: 8px; margin-bottom: 8px;">
                                <input type="text" name="key_results[]" placeholder="Key result title..." class="form-input" style="flex:1;">
                                <input type="date" name="kr_deadlines[]" class="form-input" style="width: 140px; padding: 4px 8px; font-size: 0.8rem;" title="KR Deadline">
                                <button type="button" class="kr-remove-btn" onclick="removeKR(this)" title="Remove"><i class="fas fa-times"></i></button>
                            </div>
                        `);
                    } else {
                        alert(res.message);
                    }
                },
                error: function() { alert('Error creating objective.'); }
            });
        });
    });

    let filterTimeout;
    function debounceFilter() {
        clearTimeout(filterTimeout);
        filterTimeout = setTimeout(loadObjectives, 300);
    }

    function resetFilters() {
        $('#filter-search').val('');
        $('#filter-status').val('all');
        $('#filter-employee').val('0');
        loadObjectives();
    }

    function loadObjectives() {
        let statusFilter = $('#filter-status').val();
        let empFilter = $('#filter-employee').val();
        let searchFilter = $('#filter-search').val().toLowerCase();

        $.get(BASE_URL + '/modules/okr/api/employee/get_team_objectives', function(res) {
            if (res.success) {
                let allObjectives = res.objectives;
                
                // Stats based on all team objectives
                let totalCount = allObjectives.length;
                let completeCount = 0;
                let inProgressCount = 0;
                let notStartedCount = 0;

                allObjectives.forEach(o => {
                    let pct = parseInt(o.progress);
                    if (pct === 100) completeCount++;
                    else if (pct > 0) inProgressCount++;
                    else notStartedCount++;
                });

                $('#stat-total').text(totalCount);
                $('#stat-complete').text(completeCount);
                $('#stat-progress').text(inProgressCount);
                $('#stat-notstarted').text(notStartedCount);

                // Apply Filters
                let filtered = allObjectives.filter(o => {
                    let pct = parseInt(o.progress);
                    
                    if (statusFilter === 'completed' && pct !== 100) return false;
                    if (statusFilter === 'in_progress' && (pct === 0 || pct === 100)) return false;
                    if (statusFilter === 'not_started' && pct !== 0) return false;
                    
                    if (empFilter !== '0' && o.assigned_to != empFilter) return false;
                    
                    if (searchFilter) {
                        let matchTitle = o.title.toLowerCase().includes(searchFilter);
                        let matchDesc = (o.description || '').toLowerCase().includes(searchFilter);
                        if (!matchTitle && !matchDesc) return false;
                    }
                    
                    return true;
                });

                let html = '';
                if (filtered.length === 0) {
                    html = `<div class="okr-empty">
                        <i class="fas fa-search"></i>
                        <p>No objectives match your criteria.</p>
                    </div>`;
                } else {
                    filtered.forEach(function(o) {
                        let pct = parseInt(o.progress);
                        let fillClass = pct >= 70 ? '' : pct >= 30 ? 'medium' : 'low';
                        let pctColor = pct >= 70 ? '#1e8731' : pct >= 30 ? '#f57c00' : '#999';

                        html += `
                        <div class="okr-card">
                            <div class="okr-card-header">
                                <div style="flex:1; min-width:0;">
                                    <h3 class="okr-card-title">${sanitize(o.title)}</h3>
                                    <p class="okr-card-desc">${o.description ? sanitize(o.description) : '<em style="color:#ccc;">No description</em>'}</p>
                                </div>
                                <div class="okr-card-meta">
                                    <div class="okr-assignee">
                                        <i class="fas fa-user"></i> ${sanitize(o.employee_name)}
                                    </div>
                                </div>
                            </div>
                            <div class="okr-progress-wrap">
                                <div class="okr-progress-header">
                                    <span>${o.completed_kr}/${o.total_kr} Key Results</span>
                                    <span class="pct" style="color:${pctColor}">${pct}%</span>
                                </div>
                                <div class="okr-progress-bar">
                                    <div class="okr-progress-fill ${fillClass}" style="width:${pct}%"></div>
                                </div>
                            </div>
                            <div class="okr-card-footer">
                                <span><i class="far fa-calendar"></i> ${formatDate(o.created_at)}</span>
                                <div style="display:flex; gap:8px;">
                                    <a href="view_team_objective.php?id=${o.id}" class="btn btn-outline" style="padding:4px 14px; font-size:0.8rem;">
                                        <i class="fas fa-eye"></i> View OKR
                                    </a>
                                    <button onclick="deleteObjective(${o.id})" class="btn btn-outline" style="padding:4px 14px; font-size:0.8rem; color:#ef4444; border-color:#fecaca;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>`;
                    });
                }
                $('#objectivesList').html(html);
            }
        });
    }

    function deleteObjective(id) {
        if (!confirm('Are you sure you want to delete this objective and all its key results?')) return;
        $.post(BASE_URL + '/modules/okr/api/employee/delete_objective', { id: id }, function(res) {
            if (res.success) {
                alert(res.message);
                loadObjectives();
            } else {
                alert(res.message);
            }
        });
    }

    function addKRInput() {
        $('#krInputs').append(`
            <div class="kr-input-row" style="display: flex; gap: 8px; margin-bottom: 8px;">
                <input type="text" name="key_results[]" placeholder="Key result title..." class="form-input" style="flex:1;">
                <input type="date" name="kr_deadlines[]" class="form-input" style="width: 140px; padding: 4px 8px; font-size: 0.8rem;" title="KR Deadline">
                <button type="button" class="kr-remove-btn" onclick="removeKR(this)" title="Remove"><i class="fas fa-times"></i></button>
            </div>
        `);
    }

    function removeKR(btn) {
        let rows = $('#krInputs .kr-input-row');
        if (rows.length > 1) $(btn).closest('.kr-input-row').remove();
    }

    function sanitize(str) {
        if (!str) return '';
        let d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }

    function formatDate(dt) {
        if (!dt) return '-';
        let d = new Date(dt);
        return d.toLocaleDateString('en-IN', { day:'2-digit', month:'short', year:'numeric' });
    }
</script>

<?php include_once '../../../includes/footer.php'; ?>
