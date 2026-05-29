<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireAdmin();

include_once '../../../includes/header.php';

// Fetch options for filters
$trainings = $pdo->query("SELECT id, title FROM trainings ORDER BY title")->fetchAll();
$departments = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();
$employees = $pdo->query("SELECT id, first_name, last_name FROM employees WHERE status='Active' ORDER BY first_name")->fetchAll();
?>

<div class="page-header">
    <h1>LMS Reports & Analytics</h1>
    <p style="color:var(--text-muted); margin-top:5px; font-size:0.9rem;">Track completion status across the organization.</p>
</div>

<!-- Filters -->
<div class="card-table" style="padding:25px; margin-bottom:30px;">
    <form id="filterForm" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:20px; align-items:end;">
        <div class="form-group" style="margin:0;">
            <label style="color:var(--text-muted); font-size:0.8rem; text-transform:uppercase;">Training</label>
            <select name="training_id" id="filter_training" class="form-input">
                <option value="">All Trainings</option>
                <?php foreach ($trainings as $t): ?>
                    <option value="<?= $t['id'] ?>"><?= sanitize($t['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin:0;">
            <label style="color:var(--text-muted); font-size:0.8rem; text-transform:uppercase;">Department</label>
            <select name="dept_id" id="filter_dept" class="form-input">
                <option value="">All Departments</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= $d['id'] ?>"><?= sanitize($d['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin:0;">
            <label style="color:var(--text-muted); font-size:0.8rem; text-transform:uppercase;">Employee</label>
            <select name="employee_id" id="filter_emp" class="form-input">
                <option value="">All Employees</option>
                <?php foreach ($employees as $e): ?>
                    <option value="<?= $e['id'] ?>"><?= sanitize($e['first_name'] . ' ' . $e['last_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="display:flex; gap:10px;">
            <button type="submit" class="btn btn-primary" style="flex:2;">
                <i class="fas fa-filter"></i> Filter
            </button>
            <button type="button" class="btn btn-outline" style="flex:1;" onclick="resetFilters()">
                <i class="fas fa-undo"></i>
            </button>
        </div>
    </form>
</div>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-info">
            <h3>Total Assigned</h3>
            <p id="stat_total">0</p>
        </div>
        <div class="stat-icon" style="background:#e3f2fd; color:#1565c0;"><i class="fas fa-users"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Completed</h3>
            <p id="stat_completed" style="color:var(--primary-green);">0</p>
        </div>
        <div class="stat-icon" style="background:#e8f5e9; color:var(--primary-green);"><i class="fas fa-check-double"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Pending</h3>
            <p id="stat_pending" style="color:#d63031;">0</p>
        </div>
        <div class="stat-icon" style="background:#fce8e6; color:#d63031;"><i class="fas fa-hourglass-half"></i></div>
    </div>
</div>

<!-- Detailed Table -->
<div class="card-table">
    <div class="table-header">
        <h3 style="font-family:'Inter', sans-serif;">Assignment Details</h3>
        <button class="btn btn-outline" style="padding:8px 15px; font-size:0.8rem;" onclick="exportReport()">
            <i class="fas fa-file-export"></i> Export CSV
        </button>
    </div>
    <table>
        <thead>
            <tr>
                <th>Employee</th>
                <th>Department</th>
                <th>Training</th>
                <th>Status</th>
                <th>Completed At</th>
            </tr>
        </thead>
        <tbody id="reportData">
            <!-- Loaded via AJAX -->
        </tbody>
    </table>
    <div id="reportPagination" style="padding:15px; display:flex; justify-content:flex-end; gap:10px; border-top:1px solid #eee;"></div>
</div>


<!-- Assessment Results Section -->
<div class="card-table" style="margin-top:40px;">
    <div class="table-header">
        <h3 style="font-family:'Inter', sans-serif;">Assessment Scores (Individual Quizzes)</h3>
        <p style="font-size:0.8rem; color:var(--text-muted);">Scores are saved for manual quizzes only.</p>
    </div>
    <table>
        <thead>
            <tr>
                <th>Employee</th>
                <th>Training</th>
                <th>Module (Assessment)</th>
                <th>Score</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody id="assessmentResults">
            <!-- Loaded via AJAX -->
        </tbody>
    </table>
    <div id="assessmentPagination" style="padding:15px; display:flex; justify-content:flex-end; gap:10px; border-top:1px solid #eee;"></div>
</div>

<script>
let allReports = [];
let allAssessments = [];
let reportPage = 1;
let assessmentPage = 1;
const perPage = 10;

function renderReportPagination() {
    const container = document.getElementById('reportPagination');
    const totalPages = Math.max(1, Math.ceil(allReports.length / perPage));
    
    let html = '';
    html += `<button class="btn btn-outline" style="padding:5px 10px; font-size:0.8rem;" onclick="changeReportPage(${reportPage - 1})" ${reportPage === 1 ? 'disabled' : ''}>Prev</button>`;
    html += `<span style="font-size:0.85rem; padding:5px 10px; color:var(--text-muted);">Page ${reportPage} of ${totalPages}</span>`;
    html += `<button class="btn btn-outline" style="padding:5px 10px; font-size:0.8rem;" onclick="changeReportPage(${reportPage + 1})" ${reportPage === totalPages ? 'disabled' : ''}>Next</button>`;
    container.innerHTML = html;
}

function changeReportPage(page) {
    const totalPages = Math.ceil(allReports.length / perPage);
    if (page < 1 || page > totalPages) return;
    reportPage = page;
    renderReports();
}

function renderReports() {
    const tbody = document.getElementById('reportData');
    if (allReports.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; color:#888; padding:30px;">No records found matching filters.</td></tr>';
        renderReportPagination();
        return;
    }
    const start = (reportPage - 1) * perPage;
    const paginated = allReports.slice(start, start + perPage);
    tbody.innerHTML = paginated.map(r => `
        <tr>
            <td><div style="font-weight:600; color:var(--dark-brown);">${r.first_name} ${r.last_name}</div></td>
            <td><span style="font-size:0.85rem; color:var(--text-muted);">${r.department_name}</span></td>
            <td>
                <div style="font-weight:600; color:var(--dark-brown);">${r.training_title}</div>
                ${r.is_mandatory == 1 ? '<span class="badge badge-absent" style="font-size:0.65rem; padding:2px 8px;">MANDATORY</span>' : ''}
            </td>
            <td>
                <span class="badge ${r.status === 'completed' ? 'badge-present' : (r.status === 'in_progress' ? 'badge-pending' : 'badge-outline')}" style="${r.status === 'not_started' ? 'border:1px solid #ddd; color:#888;' : ''}">
                    ${r.status.replace('_', ' ').toUpperCase()}
                </span>
            </td>
            <td style="color:var(--text-muted); font-size:0.85rem;">${r.completed_at ? new Date(r.completed_at).toLocaleString('en-GB', { day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' }) : '—'}</td>
        </tr>
    `).join('');
    renderReportPagination();
}

function loadReports() {
    const training_id = document.getElementById('filter_training').value;
    const dept_id = document.getElementById('filter_dept').value;
    const employee_id = document.getElementById('filter_emp').value;

    const url = ajaxUrl(`modules/lms/api/get_reports?training_id=${training_id}&dept_id=${dept_id}&employee_id=${employee_id}`);

    fetch(url)
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                document.getElementById('stat_total').innerText = res.stats.total_assigned || 0;
                document.getElementById('stat_completed').innerText = res.stats.completed || 0;
                document.getElementById('stat_pending').innerText = res.stats.pending || 0;

                allReports = res.records || [];
                reportPage = 1;
                renderReports();
            }
        });

    // Load Quiz Results
    loadQuizResults(training_id, dept_id, employee_id);
}

function renderAssessmentPagination() {
    const container = document.getElementById('assessmentPagination');
    const totalPages = Math.max(1, Math.ceil(allAssessments.length / perPage));

    let html = '';
    html += `<button class="btn btn-outline" style="padding:5px 10px; font-size:0.8rem;" onclick="changeAssessmentPage(${assessmentPage - 1})" ${assessmentPage === 1 ? 'disabled' : ''}>Prev</button>`;
    html += `<span style="font-size:0.85rem; padding:5px 10px; color:var(--text-muted);">Page ${assessmentPage} of ${totalPages}</span>`;
    html += `<button class="btn btn-outline" style="padding:5px 10px; font-size:0.8rem;" onclick="changeAssessmentPage(${assessmentPage + 1})" ${assessmentPage === totalPages ? 'disabled' : ''}>Next</button>`;
    container.innerHTML = html;
}

function changeAssessmentPage(page) {
    const totalPages = Math.ceil(allAssessments.length / perPage);
    if (page < 1 || page > totalPages) return;
    assessmentPage = page;
    renderAssessments();
}

function renderAssessments() {
    const tbody = document.getElementById('assessmentResults');
    if (allAssessments.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; color:#888; padding:30px;">No assessment results found.</td></tr>';
        renderAssessmentPagination();
        return;
    }
    const start = (assessmentPage - 1) * perPage;
    const paginated = allAssessments.slice(start, start + perPage);
    tbody.innerHTML = paginated.map(r => `
        <tr>
            <td><div style="font-weight:600; color:var(--dark-brown);">${r.first_name} ${r.last_name}</div></td>
            <td>${r.training_title}</td>
            <td style="font-weight:600;">${r.module_title}</td>
            <td>
                ${r.score === null 
                    ? '<span class="badge badge-present" style="font-size:0.75rem; padding:3px 10px; background:#e8f5e9; color:var(--primary-green); border:none;">Done</span>' 
                    : `<div style="font-weight:700; font-size:1.1rem; color:${r.score >= 70 ? 'var(--primary-green)' : '#d32f2f'};">${r.score}%</div>`
                }
            </td>
            <td style="color:var(--text-muted); font-size:0.85rem;">${new Date(r.completed_at).toLocaleString('en-GB', { day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' })}</td>
        </tr>
    `).join('');
    renderAssessmentPagination();
}

function loadQuizResults(trainingId, deptId, employeeId) {
    fetch(ajaxUrl(`modules/lms/api/get_assessment_results?training_id=${trainingId}&dept_id=${deptId}&employee_id=${employeeId}`))
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                allAssessments = res.data || [];
                assessmentPage = 1;
                renderAssessments();
            }
        });
}

document.getElementById('filterForm').onsubmit = function(e) {
    e.preventDefault();
    loadReports();
};

function resetFilters() {
    document.getElementById('filterForm').reset();
    loadReports();
}

function exportReport() {
    const table = document.querySelector("table");
    let csv = [];
    for (let i = 0; i < table.rows.length; i++) {
        let row = [], cols = table.rows[i].cells;
        for (let j = 0; j < cols.length; j++) row.push('"' + cols[j].innerText.trim().replace(/\n/g, ' ') + '"');
        csv.push(row.join(","));
    }
    const csvContent = "data:text/csv;charset=utf-8," + csv.join("\n");
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "lms_report_" + new Date().getTime() + ".csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

loadReports();
</script>

<?php include_once '../../../includes/footer.php'; ?>
