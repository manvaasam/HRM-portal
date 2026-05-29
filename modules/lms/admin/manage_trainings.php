<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireAdmin();

include_once '../../../includes/header.php';

// Fetch departments for assignment modal
$departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();
// Fetch employees for assignment modal
$employees = $pdo->query("SELECT id, first_name, last_name, emp_id FROM employees WHERE status='Active' ORDER BY first_name")->fetchAll();
?>

<div class="page-header" style="display:flex; justify-content:space-between; align-items:center;">
    <div>
        <h1>LMS - Manage Trainings</h1>
        <p style="color:var(--text-muted); margin-top:5px; font-size:0.9rem;">Create, manage and assign mandatory trainings.</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('addTrainingModal')">
        <i class="fas fa-plus"></i> Create Training
    </button>
</div>

<!-- Trainings List -->
<div class="card-table">
    <div class="table-header">
        <h3 style="font-family:'Inter', sans-serif;">Training Content</h3>
    </div>
    <div style="overflow-x: auto; width: 100%; -webkit-overflow-scrolling: touch;">
        <table id="trainingsTable" class="no-auto-dt" style="width: 100%; min-width: 900px; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="text-align:left; padding: 12px; min-width: 150px;">Title</th>
                    <th style="text-align:left; min-width: 250px;">Description</th>
                    <th style="text-align:left;">Type</th>
                    <th style="text-align:left;">Mandatory</th>
                    <th style="text-align:center;">Assigned</th>
                    <th style="text-align:center;">Completed</th>
                    <th style="text-align:left; min-width: 120px;">Created At</th>
                    <th style="text-align:left; min-width: 220px;">Actions</th>
                </tr>
            </thead>
            <tbody id="trainingsList">
                <tr>
                    <td colspan="7" style="text-align:center; padding:50px; color:#999;">
                        <i class="fas fa-spinner fa-spin" style="font-size:1.5rem;"></i> Loading...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Training Modal -->
<div class="modal-overlay" id="addTrainingModal">
    <div class="modal" style="max-width: 800px;">
        <div class="modal-header">
            <h3>Create Modular Training</h3>
            <button class="modal-close" onclick="closeModal('addTrainingModal')">&times;</button>
        </div>
        <div class="modal-body" style="padding: 15px 25px; max-height: 80vh; overflow-y: auto;">
            <form id="addTrainingForm" enctype="multipart/form-data">
                <!-- Step 1: General Info -->
                <div class="section-title" style="font-weight: 700; color: #1e8731; border-bottom: 2px solid #e8f5e9; padding-bottom: 8px; margin-bottom: 15px;">General Information</div>
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div class="form-group" style="margin:0;">
                        <label>Training Title</label>
                        <input type="text" name="title" class="form-input" required placeholder="e.g. Canva Mastery Course">
                    </div>
                    <div class="form-group" style="margin:0; display:flex; align-items:center; gap:10px; padding-top:25px;">
                        <input type="checkbox" name="is_mandatory" id="is_mandatory" value="1" style="width:18px; height:18px;">
                        <label for="is_mandatory" style="margin:0;">Mandatory</label>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label>Description</label>
                    <textarea name="description" class="form-input" rows="2" placeholder="What will employees learn?"></textarea>
                </div>

                <!-- Step 2: Modules -->
                <div class="section-title" style="font-weight: 700; color: #1e8731; border-bottom: 2px solid #e8f5e9; padding-bottom: 8px; margin-bottom: 15px; display:flex; justify-content:space-between; align-items:center;">
                    <span>Training Modules</span>
                    <button type="button" class="btn btn-primary" style="padding: 5px 12px; font-size: 0.8rem;" onclick="addModuleRow()">
                        <i class="fas fa-plus"></i> Add Module
                    </button>
                </div>

                <div id="modulesContainer">
                    <!-- Dynamic Modules Will Appear Here -->
                </div>

                <div class="modal-footer" style="padding: 15px 0 0 0; background:none; border-top:1px solid #eee;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('addTrainingModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Training</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Assign Training Modal -->
<div class="modal-overlay" id="assignTrainingModal">
    <div class="modal">
        <div class="modal-header">
            <h3>Assign Training</h3>
            <button class="modal-close" onclick="closeModal('assignTrainingModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="assignTrainingForm">
                <input type="hidden" name="training_id" id="assign_training_id">
                <div class="form-group">
                    <label>Training</label>
                    <input type="text" id="assign_training_title" class="form-input" readonly style="background:#f8f9fa; border-color:#eee; color:#888;">
                </div>
                <div class="form-group">
                    <label>Assign To</label>
                    <select name="assigned_type" id="assigned_type" class="form-input" onchange="toggleAssignFields()">
                        <option value="all">All Employees</option>
                        <option value="department">By Department</option>
                        <option value="employee">Individual Employee</option>
                    </select>
                </div>

                <div id="dept_select_field" class="form-group" style="display:none;">
                    <label>Select Department</label>
                    <select name="assigned_id" id="dept_id_select" class="form-input">
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?= $dept['id'] ?>"><?= sanitize($dept['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="emp_select_field" class="form-group" style="display:none;">
                    <label>Select Employee</label>
                    <select name="assigned_id" id="emp_id_select" class="form-input">
                        <?php foreach ($employees as $emp): ?>
                            <option value="<?= $emp['id'] ?>"><?= sanitize($emp['first_name'] . ' ' . $emp['last_name']) ?> (<?= $emp['emp_id'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="modal-footer" style="padding: 20px 0 0 0; background:none; border:none;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('assignTrainingModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Assign Now</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Training Modal -->
<div class="modal-overlay" id="editTrainingModal">
    <div class="modal" style="max-width: 800px;">
        <div class="modal-header">
            <h3><i class="fas fa-edit" style="color:#1565c0; margin-right:8px;"></i>Edit Training</h3>
            <button class="modal-close" onclick="closeModal('editTrainingModal')">&times;</button>
        </div>
        <div class="modal-body" style="padding: 15px 25px; max-height: 80vh; overflow-y: auto;">
            <form id="editTrainingForm" enctype="multipart/form-data">
                <input type="hidden" name="training_id" id="edit_training_id">
                <input type="hidden" name="deleted_modules" id="edit_deleted_modules" value="[]">

                <!-- General Info -->
                <div class="section-title" style="font-weight:700; color:#1565c0; border-bottom:2px solid #e3f2fd; padding-bottom:8px; margin-bottom:15px;">General Information</div>
                <div style="display:grid; grid-template-columns:2fr 1fr; gap:15px; margin-bottom:15px;">
                    <div class="form-group" style="margin:0;">
                        <label>Training Title</label>
                        <input type="text" name="title" id="edit_title" class="form-input" required placeholder="Training title">
                    </div>
                    <div class="form-group" style="margin:0; display:flex; align-items:center; gap:10px; padding-top:25px;">
                        <input type="checkbox" name="is_mandatory" id="edit_is_mandatory" value="1" style="width:18px; height:18px;">
                        <label for="edit_is_mandatory" style="margin:0;">Mandatory</label>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:20px;">
                    <label>Description</label>
                    <textarea name="description" id="edit_description" class="form-input" rows="2" placeholder="What will employees learn?"></textarea>
                </div>

                <!-- Existing Modules -->
                <div class="section-title" style="font-weight:700; color:#1565c0; border-bottom:2px solid #e3f2fd; padding-bottom:8px; margin-bottom:15px;">
                    <span>Existing Modules</span>
                </div>
                <div id="editExistingModules" style="margin-bottom:20px;">
                    <!-- Populated by JS -->
                </div>

                <!-- Add New Modules -->
                <div class="section-title" style="font-weight:700; color:#1e8731; border-bottom:2px solid #e8f5e9; padding-bottom:8px; margin-bottom:15px; display:flex; justify-content:space-between; align-items:center;">
                    <span>Add New Modules</span>
                    <button type="button" class="btn btn-primary" style="padding:5px 12px; font-size:0.8rem;" onclick="addEditModuleRow()">
                        <i class="fas fa-plus"></i> Add Module
                    </button>
                </div>
                <div id="editNewModulesContainer"></div>

                <div class="modal-footer" style="padding:15px 0 0 0; background:none; border-top:1px solid #eee;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('editTrainingModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary" style="background:#1565c0; border-color:#1565c0;">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Description Modal -->
<div class="modal-overlay" id="viewDescModal">
    <div class="modal" style="max-width: 500px;">
        <div class="modal-header">
            <h3 id="descModalTitle" style="font-family:'Inter', sans-serif;">Training Description</h3>
            <button class="modal-close" onclick="closeModal('viewDescModal')">&times;</button>
        </div>
        <div class="modal-body" id="descModalBody" style="padding: 25px; line-height: 1.6; color: var(--dark-brown);">
            <!-- Description content injected here -->
        </div>
        <div class="modal-footer" style="padding: 15px 25px;">
            <button class="btn btn-primary" onclick="closeModal('viewDescModal')">Close</button>
        </div>
    </div>
</div>

<!-- View Progress Modal -->
<div class="modal-overlay" id="viewProgressModal">
    <div class="modal" style="max-width: 800px;">
        <div class="modal-header">
            <h3><i class="fas fa-users-cog" style="color:var(--primary-green); margin-right:8px;"></i>Employee Progress: <span id="progressModalTitle"></span></h3>
            <button class="modal-close" onclick="closeModal('viewProgressModal')">&times;</button>
        </div>
        <div class="modal-body" style="padding: 20px 25px; max-height: 70vh; overflow-y: auto;">
            <div style="overflow-x: auto;">
                <table style="width:100%; border-collapse:collapse; font-size:0.9rem;">
                    <thead>
                        <tr style="border-bottom:2px solid #eee; text-align:left; color:var(--dark-brown); font-weight:700;">
                            <th style="padding:10px;">Employee</th>
                            <th style="padding:10px;">Department</th>
                            <th style="padding:10px; text-align:center;">Module Progress</th>
                            <th style="padding:10px;">Status</th>
                            <th style="padding:10px;">Completed At</th>
                        </tr>
                    </thead>
                    <tbody id="progressModalBody">
                        <!-- Injected via AJAX -->
                    </tbody>
                </table>
            </div>
        </div>
        <div class="modal-footer" style="padding: 15px 25px;">
            <button class="btn btn-outline" onclick="closeModal('viewProgressModal')">Close</button>
        </div>
    </div>
</div>

<script>
function showDescription(title, desc) {
    document.getElementById('descModalTitle').innerText = title;
    document.getElementById('descModalBody').innerHTML = desc.replace(/\n/g, '<br>');
    openModal('viewDescModal');
}
let moduleCount = 0;

function addModuleRow() {
    moduleCount++;
    const html = `
        <div class="module-row card" id="module_${moduleCount}" style="padding: 15px; margin-bottom: 15px; border: 1px solid #eee; background: #fafafa;">
            <div style="display:flex; justify-content:space-between; margin-bottom: 10px;">
                <h4 style="font-size: 0.9rem; font-weight: 700; color: #444;">Module #${moduleCount}</h4>
                <button type="button" class="btn-close" onclick="removeModule(${moduleCount})" style="color: #d32f2f; background:none; border:none; cursor:pointer;">&times; Remove</button>
            </div>
            <div style="display:grid; grid-template-columns: 2fr 1fr; gap: 15px; margin-bottom: 10px;">
                <div class="form-group" style="margin:0;">
                    <label>Module Title</label>
                    <input type="text" name="modules[${moduleCount}][title]" class="form-input" required placeholder="e.g. Intro to Design">
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Module Type</label>
                    <select name="modules[${moduleCount}][type]" class="form-input" onchange="toggleModuleFields(${moduleCount}, this.value)">
                        <option value="content">Content (Video/PDF/Link)</option>
                        <option value="assessment">Assessment (Quiz)</option>
                        <option value="certificate">Certificate Generation</option>
                    </select>
                </div>
            </div>
            
            <div id="module_content_fields_${moduleCount}">
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>Content Type</label>
                        <select name="modules[${moduleCount}][content_type]" class="form-input" onchange="toggleContentInputs(${moduleCount}, this.value)">
                            <option value="pdf">PDF Document</option>
                            <option value="video">Video</option>
                            <option value="link">External Link</option>
                        </select>
                    </div>
                    <div class="form-group" id="module_file_field_${moduleCount}">
                        <label>Upload File</label>
                        <input type="file" name="module_file_${moduleCount}" class="form-input" style="padding:5px;">
                    </div>
                </div>
                <div class="form-group" id="module_url_field_${moduleCount}" style="display:none;">
                    <label>URL / Video Link</label>
                    <input type="text" name="modules[${moduleCount}][url]" class="form-input" placeholder="https://...">
                </div>
            </div>

            <div id="module_assessment_fields_${moduleCount}" style="display:none; padding: 15px; background: #fff; border: 1px dashed #ccc; border-radius: 8px;">
                <div class="form-group" style="margin-bottom:15px;">
                    <label style="font-weight:700; color:#f57c00;">Assessment Method</label>
                    <select name="modules[${moduleCount}][assessment_method]" class="form-input" onchange="toggleAssessmentMethod(${moduleCount}, this.value)">
                        <option value="manual">Manual Quiz (Questions & Options)</option>
                        <option value="external">External Form (Google Form Link)</option>
                    </select>
                </div>

                <!-- External Link Field -->
                <div id="assessment_external_field_${moduleCount}" style="display:none; margin-bottom:15px;">
                    <label>Google Form / External Link</label>
                    <input type="text" name="modules[${moduleCount}][external_url]" class="form-input" placeholder="https://docs.google.com/forms/...">
                    <p style="font-size:0.75rem; color:#888; margin-top:5px;"><i class="fas fa-info-circle"></i> Employees will see this form embedded in the portal.</p>
                </div>

                <!-- Manual Questions Section -->
                <div id="assessment_manual_section_${moduleCount}">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                        <h5 style="margin:0; font-size:0.85rem; color:#f57c00;"><i class="fas fa-question-circle"></i> Assessment Questions</h5>
                        <button type="button" class="btn btn-outline" style="padding:4px 10px; font-size:0.75rem;" onclick="addQuestion(${moduleCount})">
                            <i class="fas fa-plus"></i> Add Question
                        </button>
                    </div>
                    <div id="questions_container_${moduleCount}">
                        <!-- Questions will be added here -->
                    </div>
                </div>
            </div>
        </div>
    `;
    document.getElementById('modulesContainer').insertAdjacentHTML('beforeend', html);
}

function removeModule(id) {
    document.getElementById('module_' + id).remove();
}

function toggleModuleFields(id, val) {
    document.getElementById('module_content_fields_' + id).style.display = (val === 'content') ? 'block' : 'none';
    document.getElementById('module_assessment_fields_' + id).style.display = (val === 'assessment') ? 'block' : 'none';
}

function toggleContentInputs(id, val) {
    document.getElementById('module_file_field_' + id).style.display = (val === 'pdf' || val === 'video') ? 'block' : 'none';
    document.getElementById('module_url_field_' + id).style.display = (val === 'link' || val === 'video') ? 'block' : 'none';
}

function toggleAssessmentMethod(id, val) {
    const manualSec = document.getElementById('assessment_manual_section_' + id);
    const externalFld = document.getElementById('assessment_external_field_' + id);
    if (manualSec) manualSec.style.display = (val === 'manual') ? 'block' : 'none';
    if (externalFld) externalFld.style.display = (val === 'external') ? 'block' : 'none';
}

function toggleEditAssessmentMethod(idx, val) {
    const ext = document.getElementById('edit_new_assessment_external_' + idx);
    const man = document.getElementById('edit_new_assessment_manual_' + idx);
    if (ext) ext.style.display = (val === 'external') ? 'block' : 'none';
    if (man) man.style.display = (val === 'manual') ? 'block' : 'none';
}

function addQuestion(modId) {
    // If modId is like 'edit_new_1', use appropriate name prefix
    const isEditNew = String(modId).startsWith('edit_new_');
    const fieldPrefix = isEditNew ? 'new_modules' : 'modules';
    const cleanId = isEditNew ? modId.replace('edit_new_', '') : modId;
    
    const container = document.getElementById('questions_container_' + modId);
    const qCount = container.children.length;
    
    const html = `
        <div class="question-item" style="padding:10px; border:1px solid #eee; border-radius:8px; margin-bottom:10px; background:#fafafa;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                <label style="font-weight:600; font-size:0.8rem;">Question ${qCount + 1}</label>
                <button type="button" onclick="this.parentElement.parentElement.remove()" style="color:#d32f2f; background:none; border:none; cursor:pointer; font-size:0.8rem;">&times;</button>
            </div>
            <textarea name="${fieldPrefix}[${cleanId}][questions][${qCount}][text]" class="form-input" placeholder="Enter question text..." required style="height:60px; margin-bottom:10px;"></textarea>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                <input type="text" name="${fieldPrefix}[${cleanId}][questions][${qCount}][a]" class="form-input" placeholder="Option A" required>
                <input type="text" name="${fieldPrefix}[${cleanId}][questions][${qCount}][b]" class="form-input" placeholder="Option B" required>
                <input type="text" name="${fieldPrefix}[${cleanId}][questions][${qCount}][c]" class="form-input" placeholder="Option C" required>
                <input type="text" name="${fieldPrefix}[${cleanId}][questions][${qCount}][d]" class="form-input" placeholder="Option D" required>
            </div>
            <div class="form-group" style="margin-top:10px;">
                <label style="font-size:0.75rem;">Correct Option</label>
                <select name="${fieldPrefix}[${cleanId}][questions][${qCount}][correct]" class="form-input">
                    <option value="A">Option A</option>
                    <option value="B">Option B</option>
                    <option value="C">Option C</option>
                    <option value="D">Option D</option>
                </select>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
}

function toggleAssignFields() {
    const type = document.getElementById('assigned_type').value;
    document.getElementById('dept_select_field').style.display = (type === 'department') ? 'block' : 'none';
    document.getElementById('emp_select_field').style.display = (type === 'employee') ? 'block' : 'none';
    
    // Clear value if hidden
    if (type === 'all') {
        document.getElementById('dept_id_select').name = '';
        document.getElementById('emp_id_select').name = '';
    } else if (type === 'department') {
        document.getElementById('dept_id_select').name = 'assigned_id';
        document.getElementById('emp_id_select').name = '';
    } else {
        document.getElementById('dept_id_select').name = '';
        document.getElementById('emp_id_select').name = 'assigned_id';
    }
}

function loadTrainings() {
    const list = document.getElementById('trainingsList');
    fetch(ajaxUrl('modules/lms/api/get_training_list'))
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                if (!res.data || res.data.length === 0) {
                    list.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:50px; color:#999;"><i class="fas fa-book-open" style="font-size:2rem; display:block; margin-bottom:10px;"></i>No trainings found. Click "Create Training" to start.</td></tr>';
                    return;
                }
                list.innerHTML = res.data.map(t => `
                    <tr>
                        <td style="white-space: nowrap;">
                            <div style="font-weight:700; color:var(--dark-brown);">${t.title}</div>
                        </td>
                        <td>
                            <div style="font-size:0.85rem; color:#666; max-width:250px; display:flex; align-items:center; gap:8px;">
                                <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; flex:1;">
                                    ${t.description || 'No description'}
                                </span>
                                ${t.description ? `
                                    <button type="button" class="btn btn-outline" style="padding:2px 8px; font-size:0.7rem; height:auto; border-color:var(--primary-green); color:var(--primary-green);" 
                                        onclick="showDescription('${t.title.replace(/'/g, "\\'")}', \`${t.description.replace(/`/g, "\\`").replace(/\$/g, "\\$")}\`)">
                                        View
                                    </button>
                                ` : ''}
                            </div>
                        </td>
                        <td style="white-space: nowrap;">
                            <span class="badge" style="background:#e3f2fd; color:#1565c0; padding: 4px 10px;">
                                <i class="fas ${t.is_modular == 1 ? 'fa-layer-group' : 'fa-link'}" style="font-size:0.7rem; margin-right:4px;"></i>
                                ${t.is_modular == 1 ? (t.module_count || 0) + ' Modules' : (t.content_type || 'LINK').toUpperCase()}
                            </span>
                        </td>
                        <td style="white-space: nowrap;">
                            ${t.is_mandatory == 1 ? '<span class="badge badge-absent" style="padding: 4px 10px;">Mandatory</span>' : '<span class="badge badge-present" style="padding: 4px 10px;">Optional</span>'}
                        </td>
                        <td style="text-align:center;">
                            <button class="btn btn-outline" style="padding: 2px 8px; font-size: 0.8rem; border-color: rgba(0,0,0,0.1); color: var(--dark-brown); background: none; border-radius: 4px;" onclick="openProgressModal(${t.id}, '${t.title.replace(/'/g, "\\'")}')">
                                <strong>${t.assigned_count || 0}</strong>
                            </button>
                        </td>
                        <td style="text-align:center;">
                            <button class="btn btn-outline" style="padding: 2px 8px; font-size: 0.8rem; border-color: rgba(0,0,0,0.1); color: var(--primary-green); background: none; border-radius: 4px;" onclick="openProgressModal(${t.id}, '${t.title.replace(/'/g, "\\'")}')">
                                <strong>${t.completed_count || 0}</strong>
                            </button>
                        </td>
                        <td style="white-space: nowrap; font-size:0.85rem; color:#666;">${new Date(t.created_at).toLocaleDateString('en-GB', { day:'2-digit', month:'short', year:'numeric' })}</td>
                        <td>
                            <div style="display:flex; gap:6px; align-items:center; flex-wrap:nowrap;">
                                <button class="btn btn-outline" style="padding:5px 10px; font-size:0.75rem; white-space:nowrap;" onclick="openAssignModal(${t.id}, '${t.title.replace(/'/g, "\\'")}')">
                                    <i class="fas fa-user-plus"></i> Assign
                                </button>
                                <button class="btn btn-outline" style="padding:5px 10px; font-size:0.75rem; border-color:#1565c0; color:#1565c0; white-space:nowrap;" onclick="openEditModal(${t.id})">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button class="btn btn-outline" style="padding:5px 10px; font-size:0.75rem; border-color:#d63031; color:#d63031;" onclick="deleteTraining(${t.id}, '${t.title.replace(/'/g, "\\'")}')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `).join('');
            } else {
                list.innerHTML = `<tr><td colspan="8" style="text-align:center; padding:50px; color:#d32f2f;">Error: ${res.message}</td></tr>`;
            }
        })
        .catch(err => {
            console.error('LMS Load Error:', err);
            list.innerHTML = `<tr><td colspan="8" style="text-align:center; padding:50px; color:#d32f2f;">Network error or session expired.</td></tr>`;
        });
}

function openProgressModal(id, title) {
    document.getElementById('progressModalTitle').innerText = title;
    const tbody = document.getElementById('progressModalBody');
    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding:30px; color:#888;"><i class="fas fa-spinner fa-spin"></i> Loading details...</td></tr>';
    openModal('viewProgressModal');
    
    fetch(ajaxUrl(`modules/lms/api/get_training_progress_details?training_id=${id}`))
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                if (res.data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding:30px; color:#888;">No employees assigned to this training yet.</td></tr>';
                    return;
                }
                const totalMod = res.total_modules || 1;
                tbody.innerHTML = res.data.map(e => {
                    const pct = totalMod > 0 ? Math.round((e.completed_modules / totalMod) * 100) : 0;
                    const badgeClass = e.status === 'completed' ? 'badge-present' : (e.status === 'in_progress' ? 'badge-pending' : 'badge-outline');
                    const compDate = e.completed_at ? new Date(e.completed_at).toLocaleDateString('en-GB', { day:'2-digit', month:'short', year:'numeric' }) : '—';
                    return `
                        <tr style="border-bottom:1px solid #f5f5f5;">
                            <td style="padding:12px 10px;"><div style="font-weight:600; color:var(--dark-brown);">${e.first_name} ${e.last_name}</div><div style="font-size:0.75rem; color:#888;">${e.emp_id}</div></td>
                            <td style="padding:12px 10px; color:var(--text-muted); font-size:0.85rem;">${e.department_name || '—'}</td>
                            <td style="padding:12px 10px; text-align:center;">
                                <div style="font-size:0.8rem; font-weight:700; color:#555; margin-bottom:4px;">${e.completed_modules}/${totalMod} (${pct}%)</div>
                                <div style="height:4px; background:#eee; border-radius:2px; overflow:hidden; width:80px; margin:0 auto;">
                                    <div style="height:100%; width:${pct}%; background:${e.status === 'completed' ? 'var(--primary-green)' : '#f39c12'}; border-radius:2px;"></div>
                                </div>
                            </td>
                            <td style="padding:12px 10px;"><span class="badge ${badgeClass}" style="font-size:0.7rem;">${e.status.toUpperCase().replace('_', ' ')}</span></td>
                            <td style="padding:12px 10px; font-size:0.85rem; color:#666;">${compDate}</td>
                        </tr>
                    `;
                }).join('');
            } else {
                tbody.innerHTML = `<tr><td colspan="5" style="text-align:center; padding:30px; color:#d32f2f;">Error: ${res.message}</td></tr>`;
            }
        });
}

function openAssignModal(id, title) {
    document.getElementById('assign_training_id').value = id;
    document.getElementById('assign_training_title').value = title;
    
    const empSelect = document.getElementById('emp_id_select');
    empSelect.innerHTML = '<option value="">Loading employees...</option>';
    
    fetch(ajaxUrl(`modules/lms/api/get_unassigned_employees?training_id=${id}`))
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                if (res.data.length === 0) {
                    empSelect.innerHTML = '<option value="">All active employees already assigned</option>';
                } else {
                    empSelect.innerHTML = '<option value="">Select Employee</option>' + 
                        res.data.map(e => `<option value="${e.id}">${e.first_name} ${e.last_name} (${e.emp_id})</option>`).join('');
                }
            } else {
                empSelect.innerHTML = '<option value="">Error loading list</option>';
            }
        });

    openModal('assignTrainingModal');
}

// Form Submissions
document.getElementById('addTrainingForm').onsubmit = function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    fetch(ajaxUrl('modules/lms/api/add_training'), { method: 'POST', body: formData })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                showToast(res.message);
                closeModal('addTrainingModal');
                this.reset();
                loadTrainings();
            } else {
                showToast(res.message, 'error');
            }
        });
};

document.getElementById('assignTrainingForm').onsubmit = function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    fetch(ajaxUrl('modules/lms/api/assign_training'), { method: 'POST', body: formData })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                showToast(res.message);
                closeModal('assignTrainingModal');
                loadTrainings();
            } else {
                showToast(res.message, 'error');
            }
        });
};

// ── EDIT TRAINING ──────────────────────────────────────────────────────────
let editNewModuleCount = 0;
let deletedModules = [];

function openEditModal(id) {
    deletedModules = [];
    editNewModuleCount = 0;
    document.getElementById('edit_deleted_modules').value = '[]';
    document.getElementById('editNewModulesContainer').innerHTML = '';

    fetch(ajaxUrl(`modules/lms/api/get_training_detail?id=${id}`))
        .then(r => r.json())
        .then(res => {
            if (!res.success) { showToast(res.message, 'error'); return; }

            const t = res.training;
            document.getElementById('edit_training_id').value = t.id;
            document.getElementById('edit_title').value       = t.title;
            document.getElementById('edit_description').value = t.description || '';
            document.getElementById('edit_is_mandatory').checked = t.is_mandatory == 1;

            // Render existing modules
            const container = document.getElementById('editExistingModules');
            if (res.modules.length === 0) {
                container.innerHTML = '<p style="color:#aaa; font-size:0.9rem; text-align:center; padding:10px;">No modules yet.</p>';
            } else {
                container.innerHTML = res.modules.map(m => {
                    const typeIcon = m.module_type === 'assessment' ? 'fa-file-signature' :
                                     m.module_type === 'certificate' ? 'fa-certificate' : 'fa-circle-play';
                    const typeColor = m.module_type === 'assessment' ? '#f57c00' :
                                      m.module_type === 'certificate' ? '#ffd700' : '#1565c0';
                    
                    // Render questions for existing assessment
                    let questionsHtml = '';
                    if (m.module_type === 'assessment' && m.questions && m.questions.length > 0) {
                        questionsHtml = `
                            <div style="margin-top:10px; padding:10px; border:1px dashed #f57c00; border-radius:8px; background:#fffbf5;">
                                <div style="font-size:0.75rem; font-weight:700; color:#f57c00; margin-bottom:8px;">Existing Questions:</div>
                                ${m.questions.map((q, qidx) => `
                                    <div style="font-size:0.8rem; margin-bottom:5px; padding:5px; background:#fff; border:1px solid #eee; border-radius:4px;">
                                        <strong>Q${qidx+1}:</strong> ${q.question}
                                        <div style="font-size:0.7rem; color:#888; margin-top:2px;">Correct: ${q.correct_option}</div>
                                    </div>
                                `).join('')}
                                <p style="font-size:0.7rem; color:#aaa; font-style:italic; margin-top:5px;">Existing questions are read-only here. To change, remove module and re-add.</p>
                            </div>
                        `;
                    } else if (m.module_type === 'assessment') {
                        // Check if it was an external link
                        if (m.content_type === 'link' && m.content_path && m.content_path.includes('forms')) {
                             questionsHtml = `<div style="margin-top:5px; font-size:0.75rem; color:#f57c00; font-weight:600;"><i class="fab fa-google"></i> Linked Google Form</div>`;
                        }
                    }

                    const contentLabel = m.content_path && m.content_type !== 'link'
                        ? `<span style="font-size:0.75rem; color:#aaa; display:block; margin-top:3px; word-break:break-all;">${m.content_path.split('/').pop()}</span>`
                        : '';

                    return `
                        <div class="existing-module-row" id="emod_${m.id}" style="display:block; padding:12px 15px; background:#fafafa; border:1.5px solid #f0f0f0; border-radius:10px; margin-bottom:8px;">
                            <div style="display:flex; align-items:center; gap:12px;">
                                <div style="width:35px; height:35px; border-radius:50%; background:#e3f2fd; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                    <i class="fas ${typeIcon}" style="color:${typeColor}; font-size:0.9rem;"></i>
                                </div>
                                <div style="flex:1; min-width:0;">
                                    <input type="text" name="existing_modules[${m.id}][title]" value="${m.title.replace(/"/g, '&quot;')}" class="form-input" style="padding:6px 10px; font-size:0.85rem; margin-bottom:0;">
                                    <input type="hidden" name="existing_modules[${m.id}][type]" value="${m.module_type}">
                                    ${m.content_type === 'link' ? `<input type="text" name="existing_modules[${m.id}][url]" value="${m.content_path || ''}" class="form-input" style="padding:5px 10px; font-size:0.8rem; margin-top:5px;" placeholder="URL">` : contentLabel}
                                    ${(m.content_type === 'pdf' || m.content_type === 'video') ? `<input type="file" name="existing_module_file_${m.id}" class="form-input" style="padding:4px; font-size:0.78rem; margin-top:5px;">` : ''}
                                </div>
                                <div style="font-size:0.7rem; color:#aaa; text-transform:uppercase; letter-spacing:0.5px; text-align:center; flex-shrink:0;">
                                    ${m.module_type}
                                </div>
                                <button type="button" onclick="removeExistingModule(${m.id})" style="background:none; border:1px solid #ffcdd2; color:#d32f2f; border-radius:8px; padding:5px 10px; cursor:pointer; font-size:0.8rem; flex-shrink:0;">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                            ${questionsHtml}
                        </div>`;
                }).join('');
            }

            openModal('editTrainingModal');
        });
}

function removeExistingModule(modId) {
    if (!confirm('Remove this module? This will also delete its progress data when saved.')) return;
    document.getElementById('emod_' + modId).style.opacity = '0.3';
    document.getElementById('emod_' + modId).style.pointerEvents = 'none';
    deletedModules.push(modId);
    document.getElementById('edit_deleted_modules').value = JSON.stringify(deletedModules);
}

function addEditModuleRow() {
    editNewModuleCount++;
    const idx = editNewModuleCount;
    const html = `
        <div class="module-row card" id="edit_new_module_${idx}" style="padding:15px; margin-bottom:10px; border:1px solid #e8f5e9; background:#fafff8;">
            <div style="display:flex; justify-content:space-between; margin-bottom:10px;">
                <h4 style="font-size:0.85rem; font-weight:700; color:#1e8731; margin:0;"><i class="fas fa-plus-circle"></i> New Module #${idx}</h4>
                <button type="button" onclick="document.getElementById('edit_new_module_${idx}').remove()" style="color:#d32f2f; background:none; border:none; cursor:pointer; font-size:0.85rem;">&times; Remove</button>
            </div>
            <div style="display:grid; grid-template-columns:2fr 1fr; gap:12px; margin-bottom:10px;">
                <div class="form-group" style="margin:0;">
                    <label style="font-size:0.8rem;">Module Title</label>
                    <input type="text" name="new_modules[${idx}][title]" class="form-input" required placeholder="e.g. Advanced Design">
                </div>
                <div class="form-group" style="margin:0;">
                    <label style="font-size:0.8rem;">Module Type</label>
                    <select name="new_modules[${idx}][type]" class="form-input" onchange="toggleEditNewModuleFields(${idx}, this.value)">
                        <option value="content">Content (Video/PDF/Link)</option>
                        <option value="assessment">Assessment (Quiz/Form)</option>
                        <option value="certificate">Certificate</option>
                    </select>
                </div>
            </div>
            
            <div id="edit_new_assessment_fields_${idx}" style="display:none; padding:12px; background:#fff; border:1px dashed #ccc; border-radius:8px; margin-top:10px;">
                <div class="form-group">
                    <label style="font-size:0.8rem; font-weight:700; color:#f57c00;">Assessment Method</label>
                    <select name="new_modules[${idx}][assessment_method]" class="form-input" onchange="toggleEditAssessmentMethod(${idx}, this.value)">
                        <option value="manual">Manual Quiz</option>
                        <option value="external">External Form (Google Form)</option>
                    </select>
                </div>
                <div id="edit_new_assessment_external_${idx}" style="display:none;">
                    <label style="font-size:0.8rem;">Form Link</label>
                    <input type="text" name="new_modules[${idx}][external_url]" class="form-input" placeholder="https://...">
                </div>

                <!-- Manual Questions Section for Edit Modal -->
                <div id="edit_new_assessment_manual_${idx}">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; margin-top:10px;">
                        <h5 style="margin:0; font-size:0.8rem; color:#f57c00;"><i class="fas fa-question-circle"></i> Assessment Questions</h5>
                        <button type="button" class="btn btn-outline" style="padding:2px 8px; font-size:0.7rem;" onclick="addQuestion('edit_new_' + ${idx})">
                            <i class="fas fa-plus"></i> Add Question
                        </button>
                    </div>
                    <div id="questions_container_edit_new_${idx}">
                        <!-- Questions for new edit modules -->
                    </div>
                </div>
            </div>

            <div id="edit_new_content_${idx}">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group">
                        <label style="font-size:0.8rem;">Content Type</label>
                        <select name="new_modules[${idx}][content_type]" class="form-input" onchange="toggleEditNewContentInput(${idx}, this.value)">
                            <option value="pdf">PDF</option>
                            <option value="video">Video</option>
                            <option value="link">External Link</option>
                        </select>
                    </div>
                    <div class="form-group" id="edit_new_file_${idx}">
                        <label style="font-size:0.8rem;">Upload File</label>
                        <input type="file" name="new_module_file_${idx}" class="form-input" style="padding:4px;">
                    </div>
                </div>
                <div class="form-group" id="edit_new_url_${idx}" style="display:none;">
                    <label style="font-size:0.8rem;">URL / Link</label>
                    <input type="text" name="new_modules[${idx}][url]" class="form-input" placeholder="https://...">
                </div>
            </div>
        </div>`;
    document.getElementById('editNewModulesContainer').insertAdjacentHTML('beforeend', html);
}

function toggleEditNewModuleFields(idx, val) {
    const c = document.getElementById('edit_new_content_' + idx);
    const a = document.getElementById('edit_new_assessment_fields_' + idx);
    if (c) c.style.display = (val === 'content') ? 'block' : 'none';
    if (a) a.style.display = (val === 'assessment') ? 'block' : 'none';
}

function toggleEditNewContentInput(idx, val) {
    document.getElementById('edit_new_file_' + idx).style.display  = (val === 'pdf' || val === 'video') ? 'block' : 'none';
    document.getElementById('edit_new_url_' + idx).style.display   = (val === 'link') ? 'block' : 'none';
}

// Edit form submit
document.getElementById('editTrainingForm').onsubmit = function(e) {
    e.preventDefault();
    document.getElementById('edit_deleted_modules').value = JSON.stringify(deletedModules);
    const formData = new FormData(this);
    fetch(ajaxUrl('modules/lms/api/update_training'), { method: 'POST', body: formData })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                showToast(res.message);
                closeModal('editTrainingModal');
                loadTrainings();
            } else {
                showToast(res.message, 'error');
            }
        });
};

// ── DELETE TRAINING ────────────────────────────────────────────────────────
function deleteTraining(id, title) {
    if (!confirm(`Delete "${title}"?\n\nThis will permanently remove the training, all its modules, employee progress and assignments. This cannot be undone.`)) return;

    fetch(ajaxUrl('modules/lms/api/delete_training'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `training_id=${id}`
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            showToast(res.message);
            loadTrainings();
        } else {
            showToast(res.message, 'error');
        }
    });
}

// Initial Load
loadTrainings();
</script>

<?php include_once '../../../includes/footer.php'; ?>
