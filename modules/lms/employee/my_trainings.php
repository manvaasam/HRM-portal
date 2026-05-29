<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireEmployee();

include_once '../../../includes/header.php';
?>
<link rel="stylesheet" href="<?= url('modules/lms/assets/css/lms.css') ?>?v=1">

<div class="page-header lms-portal-page" style="margin-bottom:40px;">
    <h1>My Trainings</h1>
    <p style="color:var(--text-muted); margin-top:5px; font-size:0.95rem;">Complete your assigned courses and mandatory certifications.</p>
</div>

<!-- Mandatory Training Alert -->
<div id="mandatoryAlert" style="display:none; background:rgba(214, 48, 49, 0.05); border-left:4px solid #d63031; padding:18px 25px; margin-bottom:30px; border-radius:var(--radius-sm);">
    <p style="color:#d63031; font-weight:600; margin:0; display:flex; align-items:center; gap:12px;">
        <i class="fas fa-exclamation-circle" style="font-size:1.2rem;"></i> 
        <span>Action Required: You have pending mandatory trainings. Please complete them to stay compliant.</span>
    </p>
</div>

<div class="grid-3 lms-portal-page" id="trainingStats" style="margin-bottom:40px;">
    <!-- Stats injected via JS -->
</div>

<div id="trainingsGrid" class="grid-3 lms-portal-page">
    <!-- Training cards injected via JS -->
</div>

<script>
function loadMyTrainings() {
    fetch(ajaxUrl('modules/lms/api/get_my_trainings'))
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                const grid = document.getElementById('trainingsGrid');
                const stats = document.getElementById('trainingStats');
                let pendingMandatory = false;
                
                let completedCount = 0;
                let inProgressCount = 0;
                let notStartedCount = 0;

                if (res.data.length === 0) {
                    grid.innerHTML = '<div style="grid-column: 1/-1; text-align:center; padding:50px; background:white; border-radius:var(--radius-md); color:var(--text-muted);">No trainings assigned to you yet.</div>';
                } else {
                    grid.innerHTML = res.data.map(t => {
                        if (t.status === 'completed') completedCount++;
                        else if (t.status === 'in_progress') inProgressCount++;
                        else notStartedCount++;

                        if (t.is_mandatory == 1 && t.status !== 'completed') {
                            pendingMandatory = true;
                        }

                        let statusClass = 'badge-pending';
                        let statusText = 'Not Started';
                        let btnText = 'Start Course';
                        let btnClass = 'btn-primary';

                        if (t.status === 'in_progress') {
                            statusClass = 'badge-pending'; // Keep pending for in_progress
                            statusText = 'In Progress';
                            btnText = 'Continue';
                            btnClass = 'btn-outline';
                        } else if (t.status === 'completed') {
                            statusClass = 'badge-present';
                            statusText = 'Completed';
                            btnText = 'Review Content';
                            btnClass = 'btn-outline';
                        }

                        // Bug 7 Fix: Modular trainings have content_type='link' by default — show modules icon instead
                        const typeIcon = t.is_modular == 1 ? 'fa-layer-group' : (t.content_type === 'pdf' ? 'fa-file-pdf' : (t.content_type === 'video' ? 'fa-play-circle' : 'fa-external-link-alt'));
                        const typeColor = t.is_modular == 1 ? '#6c5ce7' : (t.content_type === 'pdf' ? '#e74c3c' : (t.content_type === 'video' ? '#3498db' : '#2ecc71'));
                        const typeLabel = t.is_modular == 1 ? (t.module_count > 0 ? t.module_count + ' MODULES' : 'MODULAR') : t.content_type.toUpperCase();

                        return `
                            <div class="stat-card" style="flex-direction:column; align-items:stretch; padding:0; overflow:hidden; border:${t.is_mandatory == 1 && t.status !== 'completed' ? '2px solid rgba(214, 48, 49, 0.2)' : '1px solid rgba(0,0,0,0.05)'};">
                                <div style="padding:25px; flex:1;">
                                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                                        <div style="display:flex; gap:8px;">
                                            ${t.is_mandatory == 1 ? '<span class="badge" style="background:rgba(214, 48, 49, 0.1); color:#d63031; font-size:0.65rem;">MANDATORY</span>' : '<span class="badge" style="background:#f1f2f6; color:#747d8c; font-size:0.65rem;">OPTIONAL</span>'}
                                        </div>
                                        <span class="badge ${statusClass}" style="font-size:0.65rem;">${statusText}</span>
                                    </div>
                                    <h3 style="font-size:1.15rem; margin-bottom:12px; color:var(--dark-brown); font-weight:600; line-height:1.3;">${t.title}</h3>
                                    <p style="color:var(--text-muted); font-size:0.9rem; line-height:1.5; height:65px; overflow:hidden; display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical;">${t.description || 'No description available for this training.'}</p>
                                    ${t.is_modular == 1 && t.module_count > 0 ? `
                                        <div style="margin-top:15px;">
                                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:5px; font-size:0.75rem; font-weight:600; color:var(--text-muted);">
                                                <span>Progress</span>
                                                <span>${t.completed_module_count || 0}/${t.module_count} Modules (${Math.round(((t.completed_module_count || 0) / t.module_count) * 100)}%)</span>
                                            </div>
                                            <div style="height:6px; background:#f0f0f0; border-radius:3px; overflow:hidden;">
                                                <div style="height:100%; width:${Math.round(((t.completed_module_count || 0) / t.module_count) * 100)}%; background:${t.status === 'completed' ? 'var(--primary-green)' : '#f39c12'}; border-radius:3px; transition:width 0.3s ease;"></div>
                                            </div>
                                        </div>
                                    ` : ''}
                                </div>
                                <div style="padding:15px 25px; border-top:1px solid #f8f9fa; display:flex; justify-content:space-between; align-items:center; background:#fafafa;">
                                    <div style="display:flex; align-items:center; gap:8px; color:var(--text-muted); font-size:0.85rem; font-weight:500;">
                                        <i class="fas ${typeIcon}" style="color:${typeColor};"></i>
                                        <span>${typeLabel}</span>
                                    </div>
                                    <a href="view_training.php?id=${t.training_id}" class="btn ${btnClass}" style="padding:6px 15px; font-size:0.85rem; border-radius:30px; white-space:nowrap; display:flex; align-items:center; gap:8px;">
                                        ${btnText} <i class="fas fa-chevron-right" style="font-size:0.7rem;"></i>
                                    </a>
                                </div>
                            </div>
                        `;
                    }).join('');
                }

                if (pendingMandatory) {
                    document.getElementById('mandatoryAlert').style.display = 'block';
                }

                stats.innerHTML = `
                    <div class="stat-card">
                        <div class="stat-info"><h3>Total Courses</h3><p>${res.data.length}</p></div>
                        <div class="stat-icon" style="background:#e3f2fd; color:#1565c0;"><i class="fas fa-graduation-cap"></i></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-info"><h3>Completed</h3><p>${completedCount}</p></div>
                        <div class="stat-icon" style="background:#e8f5e9; color:var(--primary-green);"><i class="fas fa-certificate"></i></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-info"><h3>Pending</h3><p>${notStartedCount + inProgressCount}</p></div>
                        <div class="stat-icon" style="background:#fff7e6; color:#f39c12;"><i class="fas fa-spinner"></i></div>
                    </div>
                `;
            }
        });
}

loadMyTrainings();
</script>

<?php include_once '../../../includes/footer.php'; ?>
