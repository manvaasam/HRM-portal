<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

if (!isEmployeeLoggedIn()) {
    redirect('employee/login.php');
}

// Fetch tasks per employee for leaderboard
$emp_task_counts = $pdo->query("
    SELECT e.first_name, e.last_name, e.emp_id, COUNT(ta.task_id) as total_tasks,
           SUM(CASE WHEN ta.status = 'completed' THEN 1 ELSE 0 END) as completed_tasks
    FROM employees e
    JOIN task_assignments ta ON e.id = ta.employee_id
    WHERE e.status = 'Active'
    GROUP BY e.id
    ORDER BY total_tasks DESC
")->fetchAll();

include_once '../../../includes/header.php';
?>
<link rel="stylesheet" href="<?= url('modules/tasks/assets/css/tasks.css?v=4') ?>">

<!-- Page Header -->
<div class="page-header flex-responsive" style="justify-content: space-between; align-items: center;">
    <h1 style="margin: 0;">My Tasks</h1>
</div>

<div class="grid-3" style="margin-bottom: 30px;">
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-tasks"></i></div>
        <div class="stat-info">
            <h3>Assigned Tasks</h3>
            <p id="stat-total">0</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: #fff3e0; color: #f57c00;"><i class="fas fa-spinner"></i></div>
        <div class="stat-info">
            <h3>In Progress</h3>
            <p id="stat-progress">0</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: #e8f5e9; color: #1e8731;"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
            <h3>Completed</h3>
            <p id="stat-completed">0</p>
        </div>
    </div>
</div>

<div class="card" style="margin-bottom: 30px;">
    <div style="padding: 15px 20px; border-bottom: 1px solid #eee;">
        <h3 style="margin: 0; font-size: 1rem; color: #422b22;">My Assigned Tasks</h3>
    </div>
    <div class="table-responsive">
        <table class="table no-auto-dt" id="tasksTable" style="width: 100%;">
            <thead>
                <tr>
                    <th>TASK ID</th>
                    <th>Task Title</th>
                    <th>Priority</th>
                    <th>Due Date</th>
                    <th>My Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="tasksBody">
                <tr><td colspan="5" class="text-center">Loading tasks...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Employee Task Breakdown -->
<div class="card">
    <div style="padding: 15px 20px; border-bottom: 1px solid #eee;">
        <h3 style="margin: 0; font-size: 1rem; color: #422b22;">Team Task Leaderboard</h3>
    </div>
    <div style="padding: 15px; max-height: 500px; overflow-y: auto;">
        <?php if (empty($emp_task_counts)): ?>
            <p style="color: #999; text-align: center;">No tasks assigned yet.</p>
        <?php else: ?>
            <?php foreach ($emp_task_counts as $etc): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px; border-bottom: 1px solid #f5f5f5;">
                    <div>
                        <div style="font-weight: 600; color: #333; font-size: 0.9rem;">
                            <?= htmlspecialchars($etc['first_name'] . ' ' . $etc['last_name']) ?>
                            <?php if($etc['emp_id'] == $_SESSION['emp_id']): ?>
                                <span class="badge" style="background:#1e8731; color:white; font-size:0.6rem; padding: 2px 5px; margin-left: 5px;">You</span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size: 0.75rem; color: #888;"><?= htmlspecialchars($etc['emp_id']) ?></div>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-weight: bold; color: #1565c0; font-size: 1rem;"><?= $etc['total_tasks'] ?> <span style="font-size:0.7rem; font-weight:normal; color:#666;">Total</span></div>
                        <div style="font-size: 0.75rem; color: #1e8731;"><?= $etc['completed_tasks'] ?> Completed</div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
    
    $(document).ready(function() {
        loadTasks();
    });

    function loadTasks() {
        $.get(BASE_URL + '/modules/tasks/api/employee/get_my_tasks', function(res) {
            if (res.success) {
                let html = '';
                let total = res.tasks.length;
                let comp = 0, prog = 0;

                if (total === 0) {
                    html = '<tr><td colspan="5" class="text-center">No tasks assigned to you.</td></tr>';
                } else {
                    res.tasks.forEach(function(t) {
                        if(t.my_status == 'completed') comp++;
                        if(t.my_status == 'in_progress') prog++;

                        let priorityBadge = '';
                        if(t.priority == 'high') priorityBadge = '<span class="status-badge status-rejected">High</span>';
                        else if(t.priority == 'medium') priorityBadge = '<span class="status-badge status-pending" style="background:#fff3e0;color:#e65100">Medium</span>';
                        else priorityBadge = '<span class="status-badge" style="background:#e3f2fd;color:#1565c0">Low</span>';

                        let statusBadge = '';
                        let rowStyle = '';
                        if(t.my_status == 'completed') {
                            statusBadge = '<span class="status-badge status-approved">Completed</span>';
                            rowStyle = 'background-color: rgba(30, 135, 49, 0.08);'; // Green tint
                        }
                        else if(t.my_status == 'in_progress') {
                            statusBadge = '<span class="status-badge status-pending" style="background:#fff3e0;color:#e65100">In Progress</span>';
                            rowStyle = 'background-color: rgba(245, 124, 0, 0.05);'; // Orange tint
                        }
                        else {
                            statusBadge = '<span class="status-badge" style="background:#e3f2fd;color:#1565c0">Pending</span>';
                        }

                        // Check overdue
                        let dueHtml = t.due_date ? t.due_date : '-';
                        if (t.due_date && t.my_status !== 'completed') {
                            let dueD = new Date(t.due_date);
                            let today = new Date();
                            today.setHours(0,0,0,0);
                            if (dueD < today) {
                                dueHtml = `<span style="color:red; font-weight:bold;"><i class="fas fa-exclamation-circle"></i> ${t.due_date} (Overdue)</span>`;
                            }
                        }

                        let formattedId = '#' + String(t.task_id).padStart(3, '0');

                        html += `<tr style="${rowStyle}">
                            <td><span style="font-weight: 700; color: #1e8731; background: #e8f5e9; padding: 4px 8px; border-radius: 6px; font-size: 0.8rem;">${formattedId}</span></td>
                            <td><strong>${t.title}</strong></td>
                            <td>${priorityBadge}</td>
                            <td>${dueHtml}</td>
                            <td>${statusBadge}</td>
                            <td>
                                <a href="view_task.php?id=${t.task_id}" class="btn btn-outline" style="padding: 4px 10px; font-size: 0.8rem; white-space: nowrap;">Open Task</a>
                            </td>
                        </tr>`;
                    });
                }
                if ($.fn.DataTable.isDataTable('#tasksTable')) {
                    $('#tasksTable').DataTable().destroy();
                }
                $('#tasksBody').html(html);
                if (res.tasks.length > 0) {
                    $('#tasksTable').DataTable({
                        "pageLength": 10,
                        "lengthMenu": [[5, 10, 25, 50, -1], [5, 10, 25, 50, "All"]],
                        "language": { "search": "", "searchPlaceholder": "Search..." },
                        "autoWidth": false
                    });
                }
                $('#stat-total').text(total);
                $('#stat-completed').text(comp);
                $('#stat-progress').text(prog);
            } else {
                $('#tasksBody').html(`<tr><td colspan="6" class="text-center" style="color:#d32f2f;"><i class="fas fa-exclamation-triangle"></i> Error: ${res.message}</td></tr>`);
            }
        }).fail(function() {
            $('#tasksBody').html('<tr><td colspan="6" class="text-center" style="color:#d32f2f;"><i class="fas fa-wifi"></i> Network Error or Server is down.</td></tr>');
        });
    }
</script>

<?php include_once '../../../includes/footer.php'; ?>
