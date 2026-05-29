<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

if (!isEmployeeLoggedIn()) {
    redirect('employee/login.php');
}

$task_id = $_GET['id'] ?? 0;
$emp_id = $_SESSION['emp_id'];

if (!$task_id) {
    echo "Task ID missing.";
    exit;
}

// Fetch task details AND verify assignment
$stmt = $pdo->prepare("
    SELECT t.*, 
           CASE 
               WHEN t.created_by_type = 'employee' THEN CONCAT(e.first_name, ' ', e.last_name, ' (Manager)')
               ELSE a.full_name 
           END as creator_name,
           ta.status as my_status 
    FROM tasks t 
    JOIN task_assignments ta ON t.id = ta.task_id
    LEFT JOIN admins a ON t.created_by = a.id AND t.created_by_type = 'admin'
    LEFT JOIN employees e ON t.created_by = e.id AND t.created_by_type = 'employee'
    WHERE t.id = ? AND ta.employee_id = ?
");
$stmt->execute([$task_id, $emp_id]);
$task = $stmt->fetch();

if (!$task) {
    echo "Task not found or not assigned to you.";
    exit;
}
?>
<?php include_once '../../../includes/header.php'; ?>
<link rel="stylesheet" href="<?= url('modules/tasks/assets/css/tasks.css?v=4') ?>">
<style>
@keyframes slideInToast {
    from { opacity: 0; transform: translateY(20px); }
    to   { opacity: 1; transform: translateY(0); }
}
</style>

<!-- Page Header -->
<div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
    <h1 style="margin: 0;">Task Overview</h1>
    <a href="my_tasks.php" class="btn btn-outline" style="margin: 0;"><i class="fas fa-arrow-left"></i> Back to My Tasks</a>
</div>

            <div class="task-view-grid">
                
                <!-- Left Column: Task Info & Update Status -->
                <div class="task-info-column">
                    <div class="card" style="margin-bottom: 0;">
                        <h2 style="margin-top:0; font-size: 1.5rem;"><?= htmlspecialchars($task['title']) ?></h2>
                        <div class="task-meta-info" style="color: #666; font-size: 0.9rem; margin-bottom: 20px; display: flex; flex-wrap: wrap; gap: 10px 20px;">
                            <span><i class="fas fa-user"></i> Assigned By: <?= htmlspecialchars($task['creator_name']) ?></span>
                            <span><i class="fas fa-calendar-alt"></i> Created: <?= date('d M Y', strtotime($task['created_at'])) ?></span>
                            <span><i class="fas fa-flag"></i> Priority: <strong style="text-transform: capitalize;"><?= $task['priority'] ?></strong></span>
                            <span><i class="fas fa-clock"></i> Due: <strong><?= $task['due_date'] ? date('d M Y', strtotime($task['due_date'])) : 'No Due Date' ?></strong></span>
                        </div>
                        
                        <h4>Description</h4>
                        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; border: 1px solid #eee; min-height: 80px; margin-bottom: 20px;">
                            <?= nl2br(htmlspecialchars($task['description'])) ?>
                            <?php if(empty($task['description'])) echo "<em>No description provided.</em>"; ?>
                        </div>
                    </div>

                    <div class="card" style="margin-bottom: 0;">
                        <h3 style="margin-top: 0; display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-tasks" style="color: var(--primary-green);"></i> Update My Status
                        </h3>
                        
                        <?php if($task['my_status'] == 'completed'): ?>
                            <div style="background: #e8f5e9; border: 1px solid #c8e6c9; padding: 20px; border-radius: 12px; display: flex; align-items: center; gap: 15px;">
                                <div style="width: 45px; height: 45px; background: #2ecc71; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; flex-shrink: 0;">
                                    <i class="fas fa-check"></i>
                                </div>
                                <div>
                                    <h4 style="margin: 0; color: #1b5e20;">Task Completed</h4>
                                    <p style="margin: 3px 0 0; font-size: 0.85rem; color: #2e7d32;">This task has been verified by the Administrator.</p>
                                </div>
                            </div>
                        <?php else: ?>
                            <form id="updateStatusForm" class="status-update-form" style="margin-top: 15px;" onsubmit="return false;">
                                <input type="hidden" name="task_id" value="<?= $task_id ?>">
                                <div style="flex: 1;">
                                    <select name="status" class="form-input" style="width: 100%; padding: 12px 15px; border-radius: 10px; border: 1px solid #ddd; background: #f9f9f9; outline: none; transition: 0.3s; height: 50px;">
                                        <option value="pending" <?= $task['my_status'] == 'pending' ? 'selected' : '' ?>>🕒 Pending</option>
                                        <option value="in_progress" <?= $task['my_status'] == 'in_progress' ? 'selected' : '' ?>>⚡ In Progress</option>
                                        <option value="completed" <?= $task['my_status'] == 'completed' ? 'selected' : '' ?>>✅ Completed</option>
                                    </select>
                                </div>
                                <button type="button" class="btn btn-primary" id="updateStatusBtn" style="height: 50px; padding: 0 25px; border-radius: 10px; font-weight: 600;">
                                    <i class="fas fa-sync-alt"></i> Update
                                </button>
                            </form>
                        <?php endif; ?>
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

        var isUpdating = false;
        $(document).ready(function() {
            loadComments();
            // Auto refresh comments every 5 seconds
            setInterval(loadComments, 5000);

            $('#updateStatusBtn').on('click', function(e) {
                e.preventDefault();
                if (isUpdating) return;
                isUpdating = true;
                
                let $btn = $(this);
                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Updating...');

                $.ajax({
                    url: BASE_URL + '/modules/tasks/api/employee/update_task_status',
                    type: 'POST',
                    data: $('#updateStatusForm').serialize(),
                    success: function(res) {
                        if (res.success) {
                            showToast(res.message, 'success');
                            setTimeout(function() {
                                location.reload();
                            }, 1200);
                        } else {
                            // If already completed (stale page), auto reload to show completed banner
                            if (res.message && res.message.toLowerCase().includes('already completed')) {
                                showToast('Task is already completed! Refreshing...', 'success');
                                setTimeout(function() { location.reload(); }, 1500);
                            } else {
                                showToast(res.message, 'error');
                                isUpdating = false;
                                $btn.prop('disabled', false).html('<i class="fas fa-sync-alt"></i> Update');
                            }
                        }
                    },
                    error: function() {
                        showToast('Something went wrong. Try again!', 'error');
                        isUpdating = false;
                        $btn.prop('disabled', false).html('<i class="fas fa-sync-alt"></i> Update');
                    }
                });
            });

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
                                // For employee, sent means it's from current user AND is_admin = 0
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

        function showToast(message, type) {
            let existing = document.getElementById('statusToast');
            if (existing) existing.remove();

            let bgColor = type === 'success' ? '#1e8731' : '#e53935';
            let icon    = type === 'success' ? 'fa-check-circle' : 'fa-times-circle';

            let toast = $(`
                <div id="statusToast" style="
                    position: fixed;
                    bottom: 30px;
                    right: 30px;
                    background: ${bgColor};
                    color: #fff;
                    padding: 14px 22px;
                    border-radius: 10px;
                    font-size: 0.95rem;
                    font-weight: 600;
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    box-shadow: 0 6px 24px rgba(0,0,0,0.18);
                    z-index: 9999;
                    animation: slideInToast 0.3s ease;
                ">
                    <i class="fas ${icon}"></i> ${message}
                </div>
            `);
            $('body').append(toast);
            setTimeout(function() { toast.fadeOut(400, function(){ $(this).remove(); }); }, 3000);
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
