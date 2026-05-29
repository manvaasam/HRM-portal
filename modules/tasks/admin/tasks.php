<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

if (!isAdminLoggedIn()) {
    redirect('admin/login.php');
}

// Fetch all employees for the dropdown
$emp_stmt = $pdo->query("SELECT id, first_name, last_name, emp_id FROM employees WHERE status = 'Active' ORDER BY first_name ASC");
$employees = $emp_stmt->fetchAll();

// Fetch tasks per employee
$emp_task_counts = $pdo->query("
    SELECT e.first_name, e.last_name, e.emp_id, COUNT(ta.task_id) as total_tasks,
           SUM(CASE WHEN ta.status = 'completed' THEN 1 ELSE 0 END) as completed_tasks
    FROM employees e
    JOIN task_assignments ta ON e.id = ta.employee_id
    WHERE e.status = 'Active'
    GROUP BY e.id
    ORDER BY total_tasks DESC
")->fetchAll();
?>
<?php include_once '../../../includes/header.php'; ?>
<link rel="stylesheet" href="<?= url('modules/tasks/assets/css/tasks.css?v=8') ?>">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<!-- Page Header -->
<div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
    <h1 style="margin: 0;">Task Management</h1>
    <button class="btn btn-primary" onclick="openCreateTaskModal()" style="margin: 0;">
        <i class="fas fa-plus"></i> Create New Task
    </button>
</div>

            <div class="dashboard-cards" style="margin-bottom: 30px;">
                <div class="card stat-card">
                    <div class="stat-icon"><i class="fas fa-tasks"></i></div>
                    <div class="stat-info">
                        <h3>Total Tasks</h3>
                        <p id="stat-total">0</p>
                    </div>
                </div>
                <div class="card stat-card">
                    <div class="stat-icon" style="background: #e8f5e9; color: #1e8731;"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-info">
                        <h3>Completed Assignments</h3>
                        <p id="stat-completed">0</p>
                    </div>
                </div>
                <div class="card stat-card">
                    <div class="stat-icon" style="background: #fff3e0; color: #f57c00;"><i class="fas fa-spinner"></i></div>
                    <div class="stat-info">
                        <h3>In Progress</h3>
                        <p id="stat-progress">0</p>
                    </div>
                </div>
            </div>

            <!-- Date Filter Card -->
            <div class="card" style="margin-bottom: 25px; padding: 18px 25px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
                <form id="filterForm" style="display: flex; align-items: flex-end; gap: 20px; flex-wrap: wrap;">
                    <div class="form-group" style="margin: 0; flex: 1; min-width: 180px;">
                        <label style="font-size: 0.8rem; font-weight: 700; color: #555; display: block; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;">From Due Date</label>
                        <input type="date" name="from_date" id="from_date" class="form-input" style="padding: 10px 14px; border-radius: 8px; border: 1px solid #e0e0e0; width: 100%;">
                    </div>
                    <div class="form-group" style="margin: 0; flex: 1; min-width: 180px;">
                        <label style="font-size: 0.8rem; font-weight: 700; color: #555; display: block; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;">To Due Date</label>
                        <input type="date" name="to_date" id="to_date" class="form-input" style="padding: 10px 14px; border-radius: 8px; border: 1px solid #e0e0e0; width: 100%;">
                    </div>
                    <div style="display: flex; gap: 12px; margin-top: 5px;">
                        <button type="submit" class="btn btn-primary" style="padding: 10px 22px; border-radius: 8px; display: flex; align-items: center; gap: 8px; font-weight: 600;">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <button type="button" id="resetFilter" class="btn btn-outline" style="padding: 10px 22px; border-radius: 8px; display: flex; align-items: center; gap: 8px; font-weight: 600; background: #f8f9fa;">
                            <i class="fas fa-undo"></i> Reset
                        </button>
                    </div>
                </form>
            </div>

            <div class="card" style="margin-bottom: 30px;">
                <div style="padding: 15px 20px; border-bottom: 1px solid #eee;">
                    <h3 style="margin: 0; font-size: 1rem; color: #422b22;">All Tasks</h3>
                </div>
                <div class="table-responsive">
                    <table class="table no-auto-dt" id="tasksTable" style="width: 100%;">
                        <thead>
                            <tr>
                                <th>TASK ID</th>
                                <th>Task Title</th>
                                <th>Priority</th>
                                <th>Due Date</th>
                                <th>Assignment Status</th>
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
            <div class="card" style="margin-bottom: 0;">
                <div style="padding: 15px 20px; border-bottom: 1px solid #eee;">
                    <h3 style="margin: 0; font-size: 1rem; color: #422b22;">Tasks per Employee</h3>
                </div>
                <div style="padding: 15px; max-height: 500px; overflow-y: auto;">
                    <?php if (empty($emp_task_counts)): ?>
                        <p style="color: #999; text-align: center;">No tasks assigned yet.</p>
                    <?php else: ?>
                        <?php foreach ($emp_task_counts as $etc): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px; border-bottom: 1px solid #f5f5f5;">
                                <div>
                                    <div style="font-weight: 600; color: #333; font-size: 0.9rem;"><?= htmlspecialchars($etc['first_name'] . ' ' . $etc['last_name']) ?></div>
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
        </div>

    <!-- Edit Task Modal -->
    <div class="modal-overlay" id="editTaskModal">
        <div class="modal" style="max-width: 520px;">
            <div class="modal-header" style="padding: 14px 20px;">
                <h3 style="font-size: 1.1rem;">Edit Task</h3>
                <button type="button" class="modal-close" onclick="closeEditTaskModal()">&times;</button>
            </div>
            <div class="modal-body" style="padding: 16px 20px;">
                <form id="editTaskForm">
                    <input type="hidden" name="task_id" id="edit_task_id">
                    <div class="form-group" style="margin-bottom: 12px;">
                        <label style="font-size: 0.85rem; margin-bottom: 4px;">Task Title *</label>
                        <input type="text" name="title" id="edit_title" class="form-input" required style="padding: 8px 12px;">
                    </div>
                    <div class="form-group" style="margin-bottom: 12px;">
                        <label style="font-size: 0.85rem; margin-bottom: 4px;">Description</label>
                        <textarea name="description" id="edit_description" class="form-input" rows="2" style="padding: 8px 12px; resize: vertical;"></textarea>
                    </div>
                    <div class="form-row" style="gap: 12px;">
                        <div class="form-group" style="margin-bottom: 12px;">
                            <label style="font-size: 0.85rem; margin-bottom: 4px;">Priority</label>
                            <select name="priority" id="edit_priority" class="form-input" style="padding: 8px 12px;">
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom: 12px;">
                            <label style="font-size: 0.85rem; margin-bottom: 4px;">Due Date</label>
                            <input type="date" name="due_date" id="edit_due_date" class="form-input" style="padding: 8px 12px;">
                        </div>
                    </div>
                    <div style="margin-top: 14px; display: flex; justify-content: flex-end; gap: 10px;">
                        <button type="button" class="btn btn-outline" onclick="closeEditTaskModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Create Task Modal -->

    <div class="modal-overlay" id="createTaskModal">
        <div class="modal" style="max-width: 520px;">
            <div class="modal-header" style="padding: 14px 20px;">
                <h3 style="font-size: 1.1rem;">Create New Task</h3>
                <button type="button" class="modal-close" onclick="closeCreateTaskModal()">&times;</button>
            </div>
            <div class="modal-body" style="padding: 16px 20px;">
                <form id="createTaskForm">
                    <div class="form-group" style="margin-bottom: 12px;">
                        <label style="font-size: 0.85rem; margin-bottom: 4px;">Task Title *</label>
                        <input type="text" name="title" class="form-input" required style="padding: 8px 12px;">
                    </div>
                    <div class="form-group" style="margin-bottom: 12px;">
                        <label style="font-size: 0.85rem; margin-bottom: 4px;">Description</label>
                        <textarea name="description" class="form-input" rows="2" style="padding: 8px 12px; resize: vertical;"></textarea>
                    </div>
                    <div class="form-row" style="gap: 12px;">
                        <div class="form-group" style="margin-bottom: 12px;">
                            <label style="font-size: 0.85rem; margin-bottom: 4px;">Priority</label>
                            <select name="priority" class="form-input" style="padding: 8px 12px;">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom: 12px;">
                            <label style="font-size: 0.85rem; margin-bottom: 4px;">Due Date</label>
                            <input type="date" name="due_date" class="form-input" style="padding: 8px 12px;">
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom: 10px;">
                        <label style="font-size: 0.85rem; margin-bottom: 4px;">Assign to Employees *</label>
                        <select name="employee_ids[]" id="employeeSelect" class="form-input" multiple="multiple" style="width: 100%" required>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?> (<?= $emp['emp_id'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <small style="color: #999; margin-top: 3px; display: block; font-size: 0.75rem;">You can select multiple employees.</small>
                    </div>
                    <div style="margin-top: 14px; display: flex; justify-content: flex-end; gap: 10px;">
                        <button type="button" class="btn btn-outline" onclick="closeCreateTaskModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Assign Task</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            $('#employeeSelect').select2({
                placeholder: "Select employees",
                allowClear: true,
                dropdownParent: $('#createTaskModal')
            });
            loadTasks();

            $('#filterForm').on('submit', function(e) {
                e.preventDefault();
                loadTasks();
            });

            $('#resetFilter').on('click', function() {
                $('#from_date').val('');
                $('#to_date').val('');
                loadTasks();
            });

            $('#createTaskForm').on('submit', function(e) {
                e.preventDefault();
                $.ajax({
                    url: BASE_URL + '/modules/tasks/api/admin/create_task',
                    type: 'POST',
                    data: $(this).serialize(),
                    success: function(res) {
                        if (res.success) {
                            alert(res.message);
                            closeCreateTaskModal();
                            loadTasks();
                            $('#createTaskForm')[0].reset();
                            $('#employeeSelect').val(null).trigger('change');
                        } else {
                            alert(res.message);
                        }
                    },
                    error: function() {
                        alert('Error creating task.');
                    }
                });
            });
        });

        function loadTasks() {
            const fromDate = $('#from_date').val();
            const toDate = $('#to_date').val();

            $.get(BASE_URL + '/modules/tasks/api/admin/get_all_tasks', { from_date: fromDate, to_date: toDate }, function(res) {
                if (res.success) {
                    window.allTasks = res.tasks;
                    let html = '';
                    let totalTasks = res.tasks.length;
                    let totComp = 0, totProg = 0;

                    if (res.tasks.length === 0) {
                        html = '<tr><td colspan="5" class="text-center">No tasks found.</td></tr>';
                    } else {
                        res.tasks.forEach(function(t) {
                            totComp += parseInt(t.total_completed) || 0;
                            totProg += parseInt(t.total_in_progress) || 0;

                            let priorityBadge = '';
                            if(t.priority == 'high') priorityBadge = '<span class="status-badge status-rejected">High</span>';
                            else if(t.priority == 'medium') priorityBadge = '<span class="status-badge status-pending" style="background:#fff3e0;color:#e65100">Medium</span>';
                            else priorityBadge = '<span class="status-badge" style="background:#e3f2fd;color:#1565c0">Low</span>';

                            let total = parseInt(t.total_assigned) || 0;
                            let done = parseInt(t.total_completed) || 0;
                            let prog = parseInt(t.total_in_progress) || 0;
                            let pend = parseInt(t.total_pending) || 0;
                            let pct = total > 0 ? Math.round((done / total) * 100) : 0;

                            let statusText = '';
                            let rowStyle = '';
                            if(done == total && total > 0) {
                                statusText = '<span class="status-badge status-approved" style="font-size:0.8rem;"><i class="fas fa-check-circle"></i> All Completed</span>';
                                rowStyle = 'background-color: rgba(30, 135, 49, 0.08);'; // Green tint
                            } else {
                                if (prog > 0) {
                                    rowStyle = 'background-color: rgba(245, 124, 0, 0.05);'; // Orange tint
                                }
                                let barColor = pct >= 75 ? '#1e8731' : pct >= 40 ? '#f57c00' : '#e0e0e0';
                                statusText = `
                                <div style="min-width:140px;">
                                    <div style="display:flex; justify-content:space-between; font-size:0.75rem; color:#888; margin-bottom:4px;">
                                        <span>${done}/${total} completed</span>
                                        <span style="font-weight:600; color:${pct >= 75 ? '#1e8731' : '#666'}">${pct}%</span>
                                    </div>
                                    <div style="height:6px; background:#f0f0f0; border-radius:10px; overflow:hidden;">
                                        <div style="height:100%; width:${pct}%; background:linear-gradient(90deg, #1e8731, #2ecc71); border-radius:10px; transition:width 0.4s;"></div>
                                    </div>
                                    <div style="display:flex; gap:8px; margin-top:5px; font-size:0.72rem;">
                                        ${done > 0 ? '<span style="color:#1e8731;">✓ '+done+' Done</span>' : ''}
                                        ${prog > 0 ? '<span style="color:#f57c00;">● '+prog+' Active</span>' : ''}
                                        ${pend > 0 ? '<span style="color:#999;">○ '+pend+' Pending</span>' : ''}
                                    </div>
                                </div>`;
                            }

                            let formattedId = '#' + String(t.id).padStart(3, '0');

                            html += `<tr style="${rowStyle}">
                                <td><span style="font-weight: 700; color: #1e8731; background: #e8f5e9; padding: 4px 8px; border-radius: 6px; font-size: 0.8rem;">${formattedId}</span></td>
                                <td><strong>${t.title}</strong></td>
                                <td>${priorityBadge}</td>
                                <td>${t.due_date ? t.due_date : '-'}</td>
                                <td>${statusText}</td>
                                <td>
                                    <div style="display: flex; gap: 5px;">
                                        <a href="view_task.php?id=${t.id}" class="btn btn-outline" style="padding: 4px 10px; font-size: 0.8rem;" title="View Details"><i class="fas fa-eye"></i> View</a>
                                        <button onclick="openEditTaskModal(${t.id})" class="btn btn-outline" style="padding: 4px 10px; font-size: 0.8rem; color: #1565c0; border-color: #1565c0;" title="Edit Task"><i class="fas fa-edit"></i> Edit</button>
                                    </div>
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
                    $('#stat-total').text(totalTasks);
                    $('#stat-completed').text(totComp);
                    $('#stat-progress').text(totProg);
                } else {
                    $('#tasksBody').html(`<tr><td colspan="5" class="text-center text-danger">Error: ${res.message}</td></tr>`);
                }
            }).fail(function(jqXHR, textStatus, errorThrown) {
                console.error("AJAX Error:", textStatus, errorThrown);
                $('#tasksBody').html('<tr><td colspan="5" class="text-center text-danger">Failed to load tasks. Check console for details.</td></tr>');
            });
        }

        function openCreateTaskModal() {
            $('#createTaskModal').addClass('active');
        }

        function closeCreateTaskModal() {
            $('#createTaskModal').removeClass('active');
        }

        function openEditTaskModal(id) {
            const task = window.allTasks.find(t => t.id == id);
            if (task) {
                $('#edit_task_id').val(task.id);
                $('#edit_title').val(task.title);
                $('#edit_description').val(task.description);
                $('#edit_priority').val(task.priority);
                $('#edit_due_date').val(task.due_date);
                $('#editTaskModal').addClass('active');
            }
        }

        function closeEditTaskModal() {
            $('#editTaskModal').removeClass('active');
        }

        $(document).ready(function() {
            $('#editTaskForm').on('submit', function(e) {
                e.preventDefault();
                $.ajax({
                    url: BASE_URL + '/modules/tasks/api/admin/update_task',
                    type: 'POST',
                    data: $(this).serialize(),
                    success: function(res) {
                        if (res.success) {
                            alert(res.message);
                            closeEditTaskModal();
                            loadTasks();
                        } else {
                            alert(res.message);
                        }
                    },
                    error: function() {
                        alert('Error updating task.');
                    }
                });
            });
        });
</script>

<?php include_once '../../../includes/footer.php'; ?>
