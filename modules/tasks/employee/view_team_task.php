<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireEmployee();

if (!isManager()) {
    redirect('employee/dashboard');
}

$task_id = $_GET['id'] ?? 0;
if (!$task_id) {
    echo "Task ID missing.";
    exit;
}

$manager_id = $_SESSION['emp_id'];

// Verify access: is the manager the creator of the task OR is the manager of at least one employee assigned to the task?
$auth_stmt = $pdo->prepare("
    SELECT 1 FROM tasks t
    WHERE t.id = ? AND t.created_by = ? AND t.created_by_type = 'employee'
    UNION
    SELECT 1 FROM task_assignments ta
    JOIN employees e ON ta.employee_id = e.id
    WHERE ta.task_id = ? AND e.reporting_manager_id = ? AND e.status = 'Active'
");
$auth_stmt->execute([$task_id, $manager_id, $task_id, $manager_id]);
if (!$auth_stmt->fetch()) {
    echo "Access denied or task not found.";
    exit;
}

// Fetch task details
$stmt = $pdo->prepare("
    SELECT t.*, 
           CASE 
               WHEN t.created_by_type = 'employee' THEN CONCAT(e.first_name, ' ', e.last_name, ' (Manager)')
               ELSE a.full_name 
           END as creator_name 
    FROM tasks t 
    LEFT JOIN admins a ON t.created_by = a.id AND t.created_by_type = 'admin'
    LEFT JOIN employees e ON t.created_by = e.id AND t.created_by_type = 'employee'
    WHERE t.id = ?
");
$stmt->execute([$task_id]);
$task = $stmt->fetch();

if (!$task) {
    echo "Task not found.";
    exit;
}

// Fetch assignments (only for those who report to this manager, for security)
$stmt_assign = $pdo->prepare("
    SELECT ta.*, e.first_name, e.last_name, e.emp_id 
    FROM task_assignments ta
    JOIN employees e ON ta.employee_id = e.id
    WHERE ta.task_id = ? AND e.reporting_manager_id = ? AND e.status = 'Active'
");
$stmt_assign->execute([$task_id, $manager_id]);
$assignments = $stmt_assign->fetchAll();

?>
<?php include_once '../../../includes/header.php'; ?>
<link rel="stylesheet" href="<?= url('modules/tasks/assets/css/tasks.css?v=8') ?>">

<!-- Page Header -->
<div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
    <h1 style="margin: 0;">Team Task Details</h1>
    <div>
        <?php if ($task['created_by'] == $manager_id && $task['created_by_type'] == 'employee'): ?>
            <button onclick="deleteTask(<?= $task_id ?>)" class="btn btn-primary" style="background:#f44336; border:none; margin-right:10px;"><i class="fas fa-trash"></i> Delete Task</button>
        <?php endif; ?>
        <a href="manage_tasks.php" class="btn btn-outline" style="margin: 0;"><i class="fas fa-arrow-left"></i> Back to Tasks</a>
    </div>
</div>

<div class="task-view-grid">
    
    <!-- Left Column: Task Info & Assignments -->
    <div class="task-info-column">
        <div class="card" style="margin-bottom: 0;">
            <h2 style="margin-top:0; font-size: 1.5rem;"><?= htmlspecialchars($task['title']) ?></h2>
            <p style="color: #666; font-size: 0.9rem; margin-bottom: 20px;">
                <i class="fas fa-calendar-alt"></i> Created: <?= date('d M Y', strtotime($task['created_at'])) ?>
                &nbsp; | &nbsp;
                <i class="fas fa-user-circle"></i> Assigned By: <strong><?= htmlspecialchars($task['creator_name']) ?></strong>
                &nbsp; | &nbsp;
                <i class="fas fa-flag"></i> Priority: <strong style="text-transform: capitalize;"><?= $task['priority'] ?></strong>
                &nbsp; | &nbsp;
                <i class="fas fa-clock"></i> Due: <strong><?= $task['due_date'] ? date('d M Y', strtotime($task['due_date'])) : 'No Due Date' ?></strong>
            </p>
            
            <h4>Description</h4>
            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; border: 1px solid #eee; min-height: 80px; margin-bottom: 20px;">
                <?= nl2br(htmlspecialchars($task['description'])) ?>
                <?php if(empty($task['description'])) echo "<em>No description provided.</em>"; ?>
            </div>
        </div>

        <div class="card" style="margin-bottom: 0;">
            <h3>Assigned Team Progress</h3>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Status</th>
                            <th>Last Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($assignments)): ?>
                        <tr>
                            <td colspan="3" style="text-align:center; color:#999; padding: 20px;">
                                No team members are currently assigned to this task.
                            </td>
                        </tr>
                        <?php endif; ?>

                        <?php foreach($assignments as $a): 
                            $badge_class = '';
                            if($a['status'] == 'completed') $badge_class = 'status-approved';
                            elseif($a['status'] == 'in_progress') $badge_class = 'status-pending" style="background:#fff3e0;color:#e65100"';
                            else $badge_class = 'status-rejected" style="background:#e3f2fd;color:#1565c0"';
                        ?>
                        <tr>
                            <td style="white-space: nowrap;">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($a['first_name'].' '.$a['last_name']) ?>&background=1e8731&color=fff" style="width:34px;height:34px;border-radius:50%">
                                    <div>
                                        <div style="font-weight:700; font-size:0.95rem; color:#333; line-height:1.2;"><?= htmlspecialchars($a['first_name'] . ' ' . $a['last_name']) ?></div>
                                        <div style="font-size:0.75rem; color:#888;"><?= $a['emp_id'] ?></div>
                                    </div>
                                </div>
                            </td>
                            <td style="white-space: nowrap; vertical-align: middle;">
                                <span class="status-badge <?= $badge_class ?>"><?= str_replace('_', ' ', ucfirst($a['status'])) ?></span>
                                <?php if($a['status'] != 'completed'): ?>
                                    <button onclick="markCompleted(<?= $a['id'] ?>)" class="btn btn-outline" style="padding:4px 12px; font-size:0.75rem; margin-left:10px; display:inline-flex; align-items:center; gap:5px;"><i class="fas fa-check-circle"></i> Mark Done</button>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 0.88rem; color: #444; white-space: nowrap; font-weight: 500; vertical-align: middle;">
                                <i class="far fa-clock" style="color:#888; margin-right:5px;"></i> <?= $a['updated_at'] ? date('d M Y, h:i A', strtotime($a['updated_at'])) : '-' ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Discussion Thread -->
    <div class="comments-section">
        <div class="comments-header">
            <i class="fas fa-comments" style="color: var(--primary-green);"></i> Task Discussion
        </div>
        <div class="comments-list" id="commentsList">
            <!-- Comments loaded via AJAX -->
        </div>
        <form class="comment-input-area" id="commentForm">
            <input type="hidden" name="task_id" value="<?= $task_id ?>">
            <input type="text" name="message" id="messageInput" placeholder="Type a comment..." required autocomplete="off">
            <button type="submit" class="btn-send"><i class="fas fa-paper-plane"></i></button>
        </form>
    </div>
</div>

<script>
    var TASK_ID = <?= $task_id ?>;
    var lastCommentCount = 0;

    $(document).ready(function() {
        loadComments();
        // Auto refresh comments every 5 seconds
        setInterval(loadComments, 5000);

        $('#commentForm').on('submit', function(e) {
            e.preventDefault();
            let msg = $('#messageInput').val().trim();
            if(!msg) return;

            $.ajax({
                url: BASE_URL + '/modules/tasks/api/shared/add_task_comment',
                type: 'POST',
                data: $(this).serialize(),
                success: function(res) {
                    if (res.success) {
                        $('#messageInput').val('');
                        loadComments(true); // force scroll to bottom
                    } else {
                        alert(res.message);
                    }
                }
            });
        });
    });

    function deleteTask(id) {
        if(confirm('Are you sure you want to delete this entire task? This cannot be undone.')) {
            $.post(BASE_URL + '/modules/tasks/api/employee/delete_task', { task_id: id }, function(res) {
                if(res.success) {
                    window.location.href = 'manage_tasks.php';
                } else {
                    alert(res.message);
                }
            });
        }
    }

    function markCompleted(assignment_id) {
        if(confirm('Mark this employee\'s assignment as completed?')) {
            $.post(BASE_URL + '/modules/tasks/api/employee/mark_assignment_completed', { assignment_id: assignment_id }, function(res) {
                if(res.success) {
                    location.reload();
                } else {
                    alert(res.message);
                }
            });
        }
    }

    function loadComments(forceScroll = false) {
        $.get(BASE_URL + '/modules/tasks/api/shared/get_task_comments?task_id=' + TASK_ID, function(res) {
            if (res.success) {
                if (res.comments.length !== lastCommentCount || forceScroll) {
                    lastCommentCount = res.comments.length;
                    let html = '';
                    if (res.comments.length === 0) {
                        html = '<div style="text-align:center; color:#999; margin-top:50px;">No comments yet.<br>Start the discussion!</div>';
                    } else {
                        res.comments.forEach(function(c) {
                            // Message is sent if is_admin = 0 AND sender_id matches current user ID (which is employee ID)
                            let isSent = (!res.is_admin && c.is_admin == 0 && c.sender_id == res.current_user_id);
                            let cls = isSent ? 'sent' : 'received';
                            
                            let senderDisplay = c.is_admin == 1 ? c.sender_name + ' (Admin)' : c.sender_name;

                            html += `
                            <div class="comment ${cls}">
                                <div class="sender-name">${senderDisplay}</div>
                                <div class="comment-bubble">
                                    ${c.message.replace(/</g, "&lt;").replace(/>/g, "&gt;")}
                                </div>
                                <div class="comment-meta">
                                    ${formatDate(c.created_at)}
                                </div>
                            </div>`;
                        });
                    }
                    
                    let list = $('#commentsList');
                    let isAtBottom = list[0].scrollHeight - list.scrollTop() <= list.outerHeight() + 50;
                    
                    list.html(html);
                    
                    if (forceScroll || isAtBottom) {
                        list.scrollTop(list[0].scrollHeight);
                    }
                }
            }
        });
    }

    function formatDate(dateStr) {
        let d = new Date(dateStr);
        let hours = d.getHours();
        let ampm = hours >= 12 ? 'PM' : 'AM';
        hours = hours % 12;
        hours = hours ? hours : 12;
        let mins = d.getMinutes().toString().padStart(2, '0');
        return d.getDate() + ' ' + d.toLocaleString('en-US', {month:'short'}) + ' ' + hours + ':' + mins + ' ' + ampm;
    }
</script>

<?php include_once '../../../includes/footer.php'; ?>
