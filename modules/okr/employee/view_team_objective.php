<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireEmployee();

if (!isManager()) {
    redirect('employee/dashboard');
}

$objective_id = intval($_GET['id'] ?? 0);
if ($objective_id <= 0) {
    redirect('modules/okr/employee/manage_objectives.php');
}

$manager_id = $_SESSION['emp_id'];

// Verify access: does the assigned employee report to this manager?
$auth_stmt = $pdo->prepare("
    SELECT 1 FROM objectives o
    JOIN employees e ON o.assigned_to = e.id
    WHERE o.id = ? AND e.reporting_manager_id = ? AND e.status = 'Active'
");
$auth_stmt->execute([$objective_id, $manager_id]);
if (!$auth_stmt->fetch()) {
    echo "Access denied or objective not found.";
    exit;
}
?>
<?php include_once '../../../includes/header.php'; ?>
<link rel="stylesheet" href="<?= url('modules/okr/assets/css/okr.css?v=1') ?>">

<!-- Page Header -->
<div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
    <h1 style="margin: 0;" id="objTitle"><i class="fas fa-bullseye" style="color: var(--primary-green); margin-right: 8px;"></i>Team Objective Details</h1>
    <a href="manage_objectives.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to OKRs</a>
</div>

<div class="okr-detail-grid">
    <!-- Left: Content Area -->
    <div class="okr-detail-card" style="padding: 0;">
        <!-- Tabs -->
        <div style="display: flex; border-bottom: 1px solid #eee; background: #fafafa; border-radius: 12px 12px 0 0;">
            <button class="okr-tab active" id="tab-kr" onclick="switchTab('kr')" style="flex: 1; padding: 15px; border: none; background: transparent; font-weight: 600; cursor: pointer; border-bottom: 2px solid var(--primary-green); color: var(--primary-green); transition: 0.3s;">
                <i class="fas fa-list-check"></i> Key Results
            </button>
            <button class="okr-tab" id="tab-feedback" onclick="switchTab('feedback')" style="flex: 1; padding: 15px; border: none; background: transparent; font-weight: 600; cursor: pointer; border-bottom: 2px solid transparent; color: #888; transition: 0.3s;">
                <i class="fas fa-comments"></i> Feedback
            </button>
        </div>

        <!-- Key Results Content -->
        <div id="content-kr" style="padding: 22px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                <h3 style="margin:0; font-size:1.1rem; color:#333;">Checklist</h3>
                <span id="krCount" style="font-size:0.8rem; color:#888;"></span>
            </div>
            <ul class="kr-list" id="krList" style="margin-top:0;">
                <li class="kr-item" style="justify-content:center; color:#bbb;">Loading...</li>
            </ul>
            
            <!-- Add new KR -->
            <form class="add-kr-form" id="addKRForm" style="flex-direction: column; gap: 10px;">
                <input type="hidden" name="objective_id" value="<?= $objective_id ?>">
                <div style="display: flex; gap: 10px;">
                    <input type="text" name="key_results[]" placeholder="Add a new key result..." required style="flex:1;">
                    <input type="date" name="deadlines[]" title="Deadline (Optional)" style="width: 130px; padding: 8px; border: 1px solid #ddd; border-radius: 8px; font-size: 0.8rem;">
                </div>
                <button type="submit" style="width: 100%;"><i class="fas fa-plus"></i> Add Key Result</button>
            </form>
        </div>

        <!-- Feedback Content -->
        <div id="content-feedback" style="padding: 22px; display: none;">
            <div style="margin-bottom: 20px;">
                <h3 style="margin:0 0 15px 0; font-size:1.1rem; color:#333;">Add Feedback</h3>
                <form id="addFeedbackForm">
                    <input type="hidden" name="objective_id" value="<?= $objective_id ?>">
                    <div style="margin-bottom: 10px;">
                        <label style="font-size:0.85rem; font-weight:600; color:#555;">Feedback Type:</label>
                        <div style="display: flex; gap: 15px; margin-top: 5px;">
                            <label style="cursor:pointer; display:flex; align-items:center; gap:5px;"><input type="radio" name="feedback_type" value="appreciation"> <span class="badge" style="background:#dcfce7; color:#166534; border:1px solid #bbf7d0;"><i class="fas fa-thumbs-up"></i> Appreciation</span></label>
                            <label style="cursor:pointer; display:flex; align-items:center; gap:5px;"><input type="radio" name="feedback_type" value="correction"> <span class="badge" style="background:#fee2e2; color:#991b1b; border:1px solid #fecaca;"><i class="fas fa-exclamation-circle"></i> Correction</span></label>
                            <label style="cursor:pointer; display:flex; align-items:center; gap:5px;"><input type="radio" name="feedback_type" value="general" checked> <span class="badge" style="background:#f1f5f9; color:#475569; border:1px solid #e2e8f0;"><i class="fas fa-comment"></i> General</span></label>
                        </div>
                    </div>
                    <textarea name="feedback_text" rows="3" placeholder="Write your feedback here..." required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px; resize:vertical; font-family:inherit; margin-bottom:10px; outline:none;"></textarea>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit Feedback</button>
                </form>
            </div>
            
            <h3 style="margin:0 0 15px 0; font-size:1.1rem; color:#333; border-top:1px solid #eee; padding-top:20px;">Previous Feedback</h3>
            <div id="feedbackList" style="display:flex; flex-direction:column; gap:15px;">
                <div style="text-align:center; color:#888; padding:20px;">Loading feedback...</div>
            </div>
        </div>
    </div>

    <!-- Right: Progress Overview -->
    <div>
        <div class="okr-detail-card" style="margin-bottom: 20px;">
            <div class="card-head">
                <i class="fas fa-chart-pie"></i> Progress
            </div>
            <div class="progress-ring-wrap">
                <div class="progress-ring">
                    <svg width="140" height="140">
                        <circle class="progress-ring-bg" cx="70" cy="70" r="60"/>
                        <circle class="progress-ring-fill" id="progressCircle" cx="70" cy="70" r="60"
                            stroke-dasharray="376.99"
                            stroke-dashoffset="376.99"/>
                    </svg>
                    <div class="progress-ring-text" id="progressText">0%</div>
                </div>
                <div class="progress-ring-label" id="progressLabel">0 / 0 completed</div>
            </div>
        </div>

        <div class="okr-detail-card">
            <div class="card-head">
                <i class="fas fa-info-circle"></i> Details
            </div>
            <div style="padding: 18px 22px;">
                <div style="margin-bottom: 12px;">
                    <label style="font-size:0.75rem; color:#888; text-transform:uppercase; letter-spacing:0.5px;">Description</label>
                    <p id="objDesc" style="margin:4px 0 0; font-size:0.9rem; color:#555; line-height:1.5;">—</p>
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="font-size:0.75rem; color:#888; text-transform:uppercase; letter-spacing:0.5px;">Assigned To</label>
                    <p id="objAssignee" style="margin:4px 0 0; font-size:0.9rem; color:#333; font-weight:600;">—</p>
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="font-size:0.75rem; color:#888; text-transform:uppercase; letter-spacing:0.5px;">Overall Deadline</label>
                    <p id="objDeadline" style="margin:4px 0 0; font-size:0.9rem; color:#d32f2f; font-weight:600;">—</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- View Summary Modal -->
<div id="viewSummaryModal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h3 style="margin:0;"><i class="fas fa-info-circle" style="color:var(--primary-green);"></i> Work Summary</h3>
            <button class="modal-close" onclick="closeSummaryModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <p style="margin-top:0; font-size:0.9rem; color:#666;">Key Result: <strong id="summaryKrTitle" style="color:#333;"></strong></p>
            
            <div style="margin-top:20px; padding:15px; background:#f9f9f9; border:1px solid #eee; border-radius:8px;">
                <label style="font-weight:600; font-size:0.85rem; margin-bottom:8px; display:block; color:#888;">Reported Summary:</label>
                <p id="summaryText" style="margin:0; font-size:0.95rem; color:#444; line-height:1.5; white-space:pre-wrap;"></p>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" onclick="closeSummaryModal()">Close</button>
        </div>
    </div>
</div>

<script>
    const OBJ_ID = <?= $objective_id ?>;

    $(document).ready(function() {
        loadKeyResults();
        loadFeedback();

        $('#addKRForm').on('submit', function(e) {
            e.preventDefault();
            $.ajax({
                url: BASE_URL + '/modules/okr/api/employee/add_key_results',
                type: 'POST',
                data: $(this).serialize(),
                success: function(res) {
                    if (res.success) {
                        loadKeyResults();
                        $('#addKRForm input[name="key_results[]"]').val('');
                    } else {
                        alert(res.message);
                    }
                }
            });
        });

        $('#addFeedbackForm').on('submit', function(e) {
            e.preventDefault();
            $.ajax({
                url: BASE_URL + '/modules/okr/api/shared/add_feedback',
                type: 'POST',
                data: $(this).serialize(),
                success: function(res) {
                    if (res.success) {
                        loadFeedback();
                        $('#addFeedbackForm textarea').val('');
                    } else {
                        alert(res.message);
                    }
                }
            });
        });
    });

    function switchTab(tab) {
        $('.okr-tab').css({'border-bottom': '2px solid transparent', 'color': '#888'});
        $('#tab-' + tab).css({'border-bottom': '2px solid var(--primary-green)', 'color': 'var(--primary-green)'});
        
        $('#content-kr').hide();
        $('#content-feedback').hide();
        
        $('#content-' + tab).show();
    }

    function loadFeedback() {
        $.get(BASE_URL + '/modules/okr/api/shared/get_feedback', { objective_id: OBJ_ID }, function(res) {
            if (res.success) {
                let html = '';
                if (res.feedbacks.length === 0) {
                    html = '<div style="text-align:center; color:#bbb; padding:30px;"><i class="fas fa-comment-slash" style="font-size:2rem; margin-bottom:10px; display:block;"></i>No feedback yet.</div>';
                } else {
                    res.feedbacks.forEach(f => {
                        let badgeHtml = '';
                        if (f.feedback_type === 'appreciation') {
                            badgeHtml = '<span style="font-size:0.7rem; background:#dcfce7; color:#166534; padding:2px 6px; border-radius:4px; margin-left:8px;"><i class="fas fa-thumbs-up"></i> Appreciation</span>';
                        } else if (f.feedback_type === 'correction') {
                            badgeHtml = '<span style="font-size:0.7rem; background:#fee2e2; color:#991b1b; padding:2px 6px; border-radius:4px; margin-left:8px;"><i class="fas fa-exclamation-circle"></i> Correction</span>';
                        } else {
                            badgeHtml = '<span style="font-size:0.7rem; background:#f1f5f9; color:#475569; padding:2px 6px; border-radius:4px; margin-left:8px;"><i class="fas fa-comment"></i> General</span>';
                        }

                        let roleBadge = '';
                        if (f.provider_role === 'Administrator') {
                            roleBadge = '<span style="font-size:0.65rem; background:#e0f2fe; color:#0369a1; padding:2px 5px; border-radius:3px; margin-left:6px;">Admin</span>';
                        } else if (f.provider_role === 'Boss') {
                            roleBadge = '<span style="font-size:0.65rem; background:#fef3c7; color:#d97706; padding:2px 5px; border-radius:3px; margin-left:6px;">Boss</span>';
                        } else if (f.provider_role === 'Manager') {
                            roleBadge = '<span style="font-size:0.65rem; background:#e0f2fe; color:#0369a1; padding:2px 5px; border-radius:3px; margin-left:6px;">Manager</span>';
                        }

                        let deleteBtn = f.can_delete ? `<button onclick="deleteFeedback(${f.id})" style="background:none; border:none; color:#ef4444; cursor:pointer; margin-left:auto; padding:5px;" title="Delete Feedback"><i class="fas fa-trash-alt"></i></button>` : '';

                        html += `
                        <div style="background:#fff; border:1px solid #eee; border-radius:10px; padding:15px; box-shadow:0 1px 3px rgba(0,0,0,0.02);">
                            <div style="display:flex; align-items:center; margin-bottom:10px;">
                                <img src="${f.provider_avatar}" style="width:32px; height:32px; border-radius:50%; margin-right:10px;">
                                <div>
                                    <div style="font-weight:600; font-size:0.9rem; color:#333; display:flex; align-items:center;">
                                        ${sanitize(f.provider_name)} ${roleBadge} ${badgeHtml}
                                    </div>
                                    <div style="font-size:0.75rem; color:#888;">${formatDate(f.created_at)}</div>
                                </div>
                                ${deleteBtn}
                            </div>
                            <div style="font-size:0.9rem; color:#444; line-height:1.5; white-space:pre-wrap;">${sanitize(f.feedback_text)}</div>
                        </div>
                        `;
                    });
                }
                $('#feedbackList').html(html);
            }
        });
    }

    function deleteFeedback(id) {
        if (!confirm('Are you sure you want to delete this feedback?')) return;
        $.post(BASE_URL + '/modules/okr/api/shared/delete_feedback', { feedback_id: id }, function(res) {
            if (res.success) {
                loadFeedback();
            } else {
                alert(res.message);
            }
        });
    }

    function loadKeyResults() {
        $.get(BASE_URL + '/modules/okr/api/shared/get_key_results', { objective_id: OBJ_ID }, function(res) {
            if (!res.success) {
                alert(res.message);
                return;
            }

            // Update details
            if (res.objective) {
                $('#objTitle').html('<i class="fas fa-bullseye" style="color: var(--primary-green); margin-right: 8px;"></i>' + sanitize(res.objective.title));
                $('#objDesc').text(res.objective.description || '—');
                $('#objAssignee').text(res.objective.employee_name);
                $('#objDeadline').text(res.objective.deadline ? formatDate(res.objective.deadline) : 'No deadline set');
            }

            // Update progress ring
            let pct = res.progress;
            let circumference = 2 * Math.PI * 60; // r=60
            let offset = circumference - (pct / 100) * circumference;
            $('#progressCircle').css('stroke-dashoffset', offset);
            $('#progressText').text(pct + '%');
            $('#progressLabel').text(res.completed + ' / ' + res.total + ' completed');
            $('#krCount').text(res.completed + '/' + res.total);

            // Color the ring
            let color = pct >= 70 ? '#1e8731' : pct >= 30 ? '#f57c00' : '#bdbdbd';
            $('#progressCircle').css('stroke', color);

            // Render KR list
            let html = '';
            if (res.key_results.length === 0) {
                html = '<li class="kr-item" style="justify-content:center; color:#bbb;"><i class="fas fa-inbox" style="margin-right:8px;"></i>No key results yet. Add one below.</li>';
            } else {
                res.key_results.forEach(function(kr) {
                    let isDone = kr.status === 'completed';
                    let checkClass = isDone ? 'kr-checkbox checked disabled' : 'kr-checkbox disabled';
                    let checkIcon = isDone ? '<i class="fas fa-check"></i>' : '';
                    let titleClass = isDone ? 'kr-title done' : 'kr-title';
                    let dateStr = isDone && kr.completed_at ? formatDate(kr.completed_at) : '';

                    let viewBtn = isDone ? `<button onclick="viewSummary('${sanitize(kr.title)}', '${sanitize(kr.work_summary || 'No details provided')}')" class="btn btn-outline" style="padding:2px 8px; font-size:0.7rem; border-radius:4px; height:auto; margin-left:10px;">View Summary</button>` : '';
                    let krDeadlineStr = kr.deadline ? `<span style="font-size:0.7rem; color:#888; margin-left:10px;"><i class="far fa-clock"></i> Due: ${formatDate(kr.deadline)}</span>` : '';

                    html += `
                    <li class="kr-item">
                        <div class="${checkClass}">${checkIcon}</div>
                        <div style="flex:1; display:flex; align-items:center;">
                            <span class="${titleClass}">${sanitize(kr.title)}</span>
                            ${krDeadlineStr}
                            ${viewBtn}
                        </div>
                        ${dateStr ? '<span class="kr-date" style="margin-left:auto;"><i class="fas fa-check-circle" style="color:#1e8731; margin-right:3px;"></i>' + dateStr + '</span>' : ''}
                    </li>`;
                });
            }
            $('#krList').html(html);
        });
    }

    function viewSummary(title, summary) {
        $('#summaryKrTitle').text(title);
        $('#summaryText').text(summary);
        openModal('viewSummaryModal');
    }

    function closeSummaryModal() {
        closeModal('viewSummaryModal');
    }

    function sanitize(str) {
        if (!str) return '';
        let d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }

    function formatDate(dt) {
        if (!dt) return '';
        let d = new Date(dt);
        return d.toLocaleDateString('en-IN', { day:'2-digit', month:'short', year:'numeric' });
    }
</script>

<?php include_once '../../../includes/footer.php'; ?>
