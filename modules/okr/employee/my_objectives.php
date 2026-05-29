<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

if (!isEmployeeLoggedIn()) {
    redirect('employee/login.php');
}
?>
<?php include_once '../../../includes/header.php'; ?>
<link rel="stylesheet" href="<?= url('modules/okr/assets/css/okr.css?v=1') ?>">

<!-- Page Header -->
<div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
    <h1 style="margin: 0;"><i class="fas fa-bullseye" style="color: var(--primary-green); margin-right: 8px;"></i>My Objectives</h1>
</div>

<!-- Stats -->
<div class="okr-stats">
    <div class="okr-stat-card">
        <div class="okr-stat-icon" style="background: #e3f2fd; color: #1565c0;"><i class="fas fa-bullseye"></i></div>
        <div class="okr-stat-info">
            <h4>My Objectives</h4>
            <p id="stat-total">0</p>
        </div>
    </div>
    <div class="okr-stat-card">
        <div class="okr-stat-icon" style="background: #e8f5e9; color: #1e8731;"><i class="fas fa-trophy"></i></div>
        <div class="okr-stat-info">
            <h4>Completed</h4>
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
</div>

<!-- Objectives List -->
<div id="objectivesList">
    <div class="okr-empty">
        <i class="fas fa-spinner fa-spin"></i>
        Loading your objectives...
    </div>
</div>

<script>
    $(document).ready(function() {
        loadMyObjectives();
    });

    function loadMyObjectives() {
        $.get(BASE_URL + '/modules/okr/api/employee/get_my_objectives', function(res) {
            if (res.success) {
                let html = '';
                let total = res.objectives.length;
                let complete = 0, progress = 0;

                if (total === 0) {
                    html = `<div class="okr-empty">
                        <i class="fas fa-bullseye"></i>
                        <p>No objectives assigned to you yet.</p>
                    </div>`;
                } else {
                    res.objectives.forEach(function(o) {
                        let pct = parseInt(o.progress);
                        if (pct === 100) complete++;
                        else if (pct > 0) progress++;

                        let fillClass = pct >= 70 ? '' : pct >= 30 ? 'medium' : 'low';
                        let pctColor = pct >= 70 ? '#1e8731' : pct >= 30 ? '#f57c00' : '#999';
                        let statusBadge = pct === 100
                            ? '<span class="status-badge status-approved" style="font-size:0.75rem;"><i class="fas fa-trophy"></i> Completed</span>'
                            : pct > 0
                            ? '<span class="status-badge status-pending" style="background:#fff3e0;color:#e65100;font-size:0.75rem;">In Progress</span>'
                            : '<span class="status-badge" style="background:#f5f5f5;color:#999;font-size:0.75rem;">Not Started</span>';

                        html += `
                        <div class="okr-card">
                            <div class="okr-card-header">
                                <div style="flex:1; min-width:0;">
                                    <h3 class="okr-card-title">${sanitize(o.title)}</h3>
                                    <p class="okr-card-desc">${o.description ? sanitize(o.description) : '<em style="color:#ccc;">No description</em>'}</p>
                                </div>
                                <div class="okr-card-meta">
                                    ${statusBadge}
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
                                <a href="view_objective.php?id=${o.id}" class="btn btn-primary" style="padding:4px 14px; font-size:0.8rem;">
                                    <i class="fas fa-list-check"></i> View & Update
                                </a>
                            </div>
                        </div>`;
                    });
                }

                $('#objectivesList').html(html);
                $('#stat-total').text(total);
                $('#stat-complete').text(complete);
                $('#stat-progress').text(progress);
            } else {
                $('#objectivesList').html(`<div class="okr-empty"><i class="fas fa-exclamation-triangle" style="color:#d32f2f;"></i><p>Error: ${res.message}</p></div>`);
            }
        }).fail(function() {
            $('#objectivesList').html(`<div class="okr-empty"><i class="fas fa-wifi" style="color:#d32f2f;"></i><p>Network Error or Server is down.</p></div>`);
        });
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
