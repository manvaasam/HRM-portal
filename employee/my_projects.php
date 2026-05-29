<?php
// employee/my_projects.php - Employee Projects Module
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireEmployee();

$emp_id = $_SESSION['emp_id'];

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    // Basic authorization check to ensure they are a contributor could be added here, 
    // but we'll assume valid input for now or check in query
    $stmt = $pdo->prepare("UPDATE projects SET status = ? WHERE id = ? AND id IN (SELECT project_id FROM project_contributors WHERE employee_id = ?)");
    $stmt->execute([$_POST['status'], $_POST['project_id'], $emp_id]);
    redirect('employee/my_projects.php');
}

// Fetch projects assigned to the employee
$sql = "
    SELECT p.* 
    FROM projects p
    JOIN project_contributors pc ON p.id = pc.project_id
    WHERE pc.employee_id = ?
    ORDER BY p.deadline ASC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$emp_id]);
$projects = $stmt->fetchAll();

// Group all contributors by project to show the whole team
$project_ids = array_column($projects, 'id');
$project_contributors = [];

if (!empty($project_ids)) {
    $in = str_repeat('?,', count($project_ids) - 1) . '?';
    $team_sql = "
        SELECT pc.project_id, e.first_name, e.last_name, e.id as emp_id
        FROM project_contributors pc
        JOIN employees e ON pc.employee_id = e.id
        WHERE pc.project_id IN ($in)
    ";
    $team_stmt = $pdo->prepare($team_sql);
    $team_stmt->execute($project_ids);
    $contributors_data = $team_stmt->fetchAll();
    
    foreach ($contributors_data as $row) {
        $project_contributors[$row['project_id']][] = $row;
    }
}

include_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1>My Projects</h1>
        <p style="color:#888; margin-top:5px; font-size:0.9rem;">View your assigned projects and deadlines</p>
    </div>
</div>

<style>
    .timer-countdown { font-family: monospace; font-size: 1.1rem; font-weight: 700; color: #422b22; }
    .timer-expired { color: #d32f2f; }
    .avatar-stack { display: flex; align-items: center; }
    .avatar-stack img { width: 30px; height: 30px; border-radius: 50%; border: 2px solid #fff; margin-left: -8px; position: relative; }
    .avatar-stack img:first-child { margin-left: 0; }
    .avatar-stack img.me { border-color: #1e8731; border-width: 2px; }
    .avatar-stack .more-count { width: 30px; height: 30px; border-radius: 50%; background: #eee; color: #555; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 600; border: 2px solid #fff; margin-left: -8px; z-index: 10; }
</style>

<div class="card-table">
    <div class="table-responsive">
        <table class="table" style="width: 100%;">
            <thead>
                <tr>
                    <th>Project Name</th>
                    <th>Description</th>
                    <th>Deadline</th>
                    <th>Team</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($projects)): ?>
                <tr>
                    <td colspan="4" style="text-align: center; padding: 40px; color: #888;">
                        <i class="fas fa-mug-hot" style="font-size: 2rem; color: #ddd; margin-bottom: 10px; display:block;"></i>
                        You currently have no active projects assigned to you.
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($projects as $proj): 
                        $team = $project_contributors[$proj['id']] ?? [];
                        $deadline_js = date('Y-m-d\TH:i:s', strtotime($proj['deadline']));
                    ?>
                    <tr>
                        <td>
                            <strong><?= sanitize($proj['name']) ?></strong>
                        </td>
                        <td>
                            <?php if (!empty($proj['description'])): ?>
                                <button class="btn btn-outline" style="padding: 4px 10px; font-size: 0.8rem;" onclick="viewDescription('<?= htmlspecialchars(json_encode($proj['description']), ENT_QUOTES, 'UTF-8') ?>')">
                                    <i class="fas fa-eye"></i> View
                                </button>
                            <?php else: ?>
                                <span style="color:#999; font-size:0.85rem;">None</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="timer-countdown" data-deadline="<?= $deadline_js ?>" data-status="<?= sanitize($proj['status']) ?>">Loading...</div>
                            <small style="color:#888;"><?= date('d M Y, h:i A', strtotime($proj['deadline'])) ?></small>
                        </td>
                        <td>
                            <div class="avatar-stack">
                                <?php 
                                $limit = 4;
                                $count = count($team);
                                for ($i = 0; $i < min($limit, $count); $i++) {
                                    $emp = $team[$i];
                                    $name = $emp['first_name'] . ' ' . $emp['last_name'];
                                    $is_me = ($emp['emp_id'] == $emp_id) ? 'me' : '';
                                    $title = $is_me ? "You" : sanitize($name);
                                    echo '<img src="https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=random&color=fff" title="' . $title . '" class="' . $is_me . '">';
                                }
                                if ($count > $limit) {
                                    echo '<div class="more-count" title="'.($count - $limit).' more">+' . ($count - $limit) . '</div>';
                                }
                                ?>
                            </div>
                        </td>
                        <td>
                            <form method="POST">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="project_id" value="<?= $proj['id'] ?>">
                                <select name="status" onchange="this.form.submit()" class="form-input" style="padding: 4px 8px; border-radius: 8px; border: 1.5px solid #bae6fd; font-size: 0.85rem; background: #e0f2fe; color: #0369a1; cursor: pointer; outline: none; font-weight: 600;">
                                    <option value="Ongoing" <?= $proj['status'] === 'Ongoing' ? 'selected' : '' ?>>Ongoing</option>
                                    <option value="Completed" <?= $proj['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                    <option value="On Hold" <?= $proj['status'] === 'On Hold' ? 'selected' : '' ?>>On Hold</option>
                                </select>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Timer Logic
function updateTimers() {
    const timers = document.querySelectorAll('.timer-countdown');
    const now = new Date().getTime();

    timers.forEach(timer => {
        const status = timer.dataset.status;
        
        if (status === 'Completed') {
            timer.innerHTML = '<span style="color:#1e8731; font-size: 1rem;"><i class="fas fa-check-circle"></i> Completed</span>';
            timer.classList.remove('timer-expired');
            return;
        } else if (status === 'On Hold') {
            timer.innerHTML = '<span style="color:#f59e0b; font-size: 1rem;"><i class="fas fa-pause-circle"></i> On Hold</span>';
            timer.classList.remove('timer-expired');
            return;
        } else if (status === 'Cancelled') {
            timer.innerHTML = '<span style="color:#6b7280; font-size: 1rem;"><i class="fas fa-times-circle"></i> Cancelled</span>';
            timer.classList.remove('timer-expired');
            return;
        }

        const deadline = new Date(timer.dataset.deadline).getTime();
        const distance = deadline - now;

        if (distance < 0) {
            timer.innerHTML = "EXPIRED";
            timer.classList.add('timer-expired');
        } else {
            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);

            let timeStr = "";
            if (days > 0) timeStr += `${days}d `;
            timeStr += `${hours.toString().padStart(2, '0')}h ${minutes.toString().padStart(2, '0')}m ${seconds.toString().padStart(2, '0')}s`;
            
            timer.innerHTML = timeStr;
            timer.classList.remove('timer-expired');
            
            if (days < 2) {
                timer.style.color = '#d32f2f'; // Red warning
            } else {
                timer.style.color = ''; 
            }
        }
    });
}

setInterval(updateTimers, 1000);
updateTimers();
</script>

<!-- View Description Modal -->
<div class="modal-overlay" id="viewDescModal">
    <div class="modal" style="max-width:500px; width:95%;">
        <div class="modal-header">
            <h3><i class="fas fa-align-left"></i> Project Description</h3>
            <button class="modal-close" onclick="closeModal('viewDescModal')">&times;</button>
        </div>
        <div class="modal-body">
            <p id="viewDescContent" style="white-space: pre-wrap; line-height: 1.6; color: #444; margin: 0;"></p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" onclick="closeModal('viewDescModal')">Close</button>
        </div>
    </div>
</div>

<style>
.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 2000; display: none; align-items: center; justify-content: center; padding: 20px; }
.modal-overlay.active { display: flex; animation: fadeIn 0.2s ease; }
.modal { background: white; border-radius: 16px; box-shadow: 0 25px 50px rgba(0,0,0,0.2); overflow: hidden; max-height: 90vh; overflow-y: auto; }
.modal-header { padding: 20px 25px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f0f0f0; }
.modal-close { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #999; }
.modal-body { padding: 25px; }
.modal-footer { padding: 15px 25px; display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #f0f0f0; }
.btn-outline { background: transparent; border: 1.5px solid #1565c0; color: #1565c0; border-radius: 8px; cursor: pointer; }
.btn-outline:hover { background: #1565c0; color: #fff !important; }
</style>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }

function viewDescription(descJson) {
    const desc = JSON.parse(descJson);
    document.getElementById('viewDescContent').textContent = desc;
    openModal('viewDescModal');
}
</script>

<?php include_once '../includes/footer.php'; ?>
