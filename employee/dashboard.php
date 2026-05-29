<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireEmployee();

$emp_id = $_SESSION['emp_id'];

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'post_meeting') {
        $stmt = $pdo->prepare("INSERT INTO meetings (title, meeting_link, posted_by_type, posted_by_id) VALUES (?, ?, 'Employee', ?)");
        $stmt->execute([trim($_POST['title']), trim($_POST['meeting_link']), $_SESSION['emp_id']]);
        redirect('employee/dashboard.php');
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete_meeting') {
        $stmt = $pdo->prepare("DELETE FROM meetings WHERE id = ? AND posted_by_type = 'Employee' AND posted_by_id = ?");
        $stmt->execute([$_POST['id'], $_SESSION['emp_id']]);
        redirect('employee/dashboard.php');
    }
}

// Fetch employee details
$stmt = $pdo->prepare("SELECT e.*, d.name as dept_name, des.name as desig_name, s.name as shift_name, s.start_time, s.end_time
                       FROM employees e
                       LEFT JOIN departments d ON e.dept_id = d.id
                       LEFT JOIN designations des ON e.desig_id = des.id
                       LEFT JOIN employee_shifts es ON e.id = es.emp_id_fk
                       LEFT JOIN shifts s ON es.shift_id_fk = s.id
                       WHERE e.id = ?");
$stmt->execute([$emp_id]);
$employee = $stmt->fetch();

// Fetch Announcements
$announcements = $pdo->query("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Fetch Meetings
$meetings = $pdo->query("SELECT * FROM meetings ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Attendance stats (this month)
$att_stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE emp_id_fk = ? AND status = 'Present' AND MONTH(date) = MONTH(CURDATE())");
$att_stmt->execute([$emp_id]);
$present_days = $att_stmt->fetchColumn();

// Leave stats (pending)
$leave_stmt = $pdo->prepare("SELECT COUNT(*) FROM leaves WHERE emp_id_fk = ? AND status = 'Pending'");
$leave_stmt->execute([$emp_id]);
$pending_leaves = $leave_stmt->fetchColumn();

// Recent leaves
$recent_leaves_stmt = $pdo->prepare("SELECT * FROM leaves WHERE emp_id_fk = ? ORDER BY created_at DESC LIMIT 5");
$recent_leaves_stmt->execute([$emp_id]);
$recent_leaves = $recent_leaves_stmt->fetchAll();

// Check if already clocked in today
$today_stmt = $pdo->prepare("SELECT * FROM attendance WHERE emp_id_fk = ? AND date = CURDATE()");
$today_stmt->execute([$emp_id]);
$today_att = $today_stmt->fetch();

// --- NEW STATS FOR CARDS ---
// Total Completed Tasks (Lifetime)
$task_stmt = $pdo->prepare("SELECT COUNT(*) FROM task_assignments WHERE employee_id = ? AND status = 'completed'");
$task_stmt->execute([$emp_id]);
$completed_tasks_count = $task_stmt->fetchColumn() ?: 0;

// Total Work Hours (Lifetime)
$hours_stmt = $pdo->prepare("
    SELECT SUM(GREATEST(0, CASE 
        WHEN clock_out IS NULL AND date = CURDATE() THEN TIMESTAMPDIFF(SECOND, clock_in, CURRENT_TIME)
        WHEN clock_out IS NULL THEN 0
        WHEN clock_out < clock_in THEN TIMESTAMPDIFF(SECOND, clock_in, clock_out) + 86400
        ELSE TIMESTAMPDIFF(SECOND, clock_in, clock_out)
    END - COALESCE(idle_minutes, 0) * 60)) as total_seconds
    FROM attendance 
    WHERE emp_id_fk = ? AND status IN ('Present', 'Late', 'WFH') AND clock_in IS NOT NULL
");
$hours_stmt->execute([$emp_id]);
$total_seconds = $hours_stmt->fetchColumn() ?: 0;
$total_hours_count = round($total_seconds / 3600, 1);

// Total Courses Assigned
$course_stmt = $pdo->prepare("SELECT COUNT(*) FROM training_progress WHERE employee_id = ?");
$course_stmt->execute([$emp_id]);
$total_courses_count = $course_stmt->fetchColumn() ?: 0;

// Fetch Upcoming Holidays
$hol_stmt = $pdo->query("SELECT * FROM holidays WHERE date >= CURDATE() ORDER BY date ASC LIMIT 4");
$upcoming_holidays = $hol_stmt->fetchAll();

// Fetch Current Month Leave Balance
$bal_stmt = $pdo->prepare("SELECT SUM(paid_days) as paid, SUM(lop_days) as lop FROM leaves WHERE emp_id_fk = ? AND status = 'Approved' AND MONTH(start_date) = MONTH(CURDATE()) AND YEAR(start_date) = YEAR(CURDATE())");
$bal_stmt->execute([$emp_id]);
$balance = $bal_stmt->fetch();
$paid_used = $balance['paid'] ?: 0;
$lop_used = $balance['lop'] ?: 0;
$paid_left = max(0, 1 - $paid_used);
?>

<?php include_once '../includes/header.php'; ?>

<div class="page-header" style="flex-direction: column; text-align: center;">
    <h1>Welcome, <?= sanitize($employee['first_name']) ?>!</h1>
    <p style="color:#888; margin-top:5px; font-size:0.9rem;">Here's an overview of your work status</p>
</div>

<div class="page-container">
    <div class="stats-grid" style="margin-bottom: 30px;">
    <div class="stat-card">
        <div class="stat-info">
            <h3>Attendance (Month)</h3>
            <p style="font-size:1rem; font-weight:700; color:var(--dark-brown);"><?= $present_days ?> Days</p>
        </div>
        <div class="stat-icon" style="background:#e8f5e9; color:#1e8731;">
            <i class="fas fa-calendar-check"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Pending Leaves</h3>
            <p style="font-size:1rem; font-weight:700; color:var(--dark-brown);"><?= $pending_leaves ?></p>
        </div>
        <div class="stat-icon" style="background:#fff8e1; color:#f57f17;">
            <i class="fas fa-clock"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Department</h3>
            <p style="font-size:1rem; font-weight:700; color:var(--dark-brown);"><?= sanitize($employee['dept_name'] ?? 'Not Assigned') ?></p>
        </div>
        <div class="stat-icon" style="background:#e3f2fd; color:#1565c0;">
            <i class="fas fa-building"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Current Shift</h3>
            <p style="font-size:1rem; font-weight:700; color:var(--dark-brown); margin-bottom:0;">
                <?= $employee['shift_name'] ? sanitize($employee['shift_name']) : 'Not Assigned' ?>
            </p>
            <small style="color:#888; font-size:0.75rem; font-weight:500;">
                <?= $employee['shift_name'] ? date('h:i A', strtotime($employee['start_time'])) . ' – ' . date('h:i A', strtotime($employee['end_time'])) : '' ?>
            </small>
        </div>
        <div class="stat-icon" style="background:#f3e5f5; color:#7b1fa2;">
            <i class="fas fa-clock"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Completed Tasks</h3>
            <p style="font-size:1rem; font-weight:700; color:var(--dark-brown);"><?= $completed_tasks_count ?></p>
        </div>
        <div class="stat-icon" style="background:#e8f5e9; color:#1e8731;">
            <i class="fas fa-check-double"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Total Hours</h3>
            <p style="font-size:1rem; font-weight:700; color:var(--dark-brown);"><?= $total_hours_count ?> Hrs</p>
        </div>
        <div class="stat-icon" style="background:#e3f2fd; color:#1565c0;">
            <i class="fas fa-user-clock"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Courses Assigned</h3>
            <p style="font-size:1rem; font-weight:700; color:var(--dark-brown);"><?= $total_courses_count ?></p>
        </div>
        <div class="stat-icon" style="background:#fff3e0; color:#e65100;">
            <i class="fas fa-book-reader"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Available leave</h3>
            <p style="font-size:1rem; font-weight:700; color:#1e8731;"><?= $paid_left ?> Day</p>
        </div>
        <div class="stat-icon" style="background:#e8f5e9; color:#1e8731;">
            <i class="fas fa-hand-holding-heart"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>LOP Days (Month)</h3>
            <p style="font-size:1rem; font-weight:700; color:#d32f2f;"><?= $lop_used ?> Days</p>
        </div>
        <div class="stat-icon" style="background:#ffebee; color:#d32f2f;">
            <i class="fas fa-money-bill-wave"></i>
        </div>
    </div>
</div>

<!-- Upcoming Holidays Section -->
<?php if (!empty($upcoming_holidays)): ?>
<div style="margin-bottom: 25px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <h3 style="font-size:1rem; font-weight:600; color:#422b22; margin:0;"><i class="fas fa-umbrella-beach" style="color:#1e8731;"></i> Upcoming Holidays</h3>
        <a href="<?= url('employee/holidays') ?>" style="font-size:0.85rem; color:#1e8731; text-decoration:none;">View All <i class="fas fa-arrow-right"></i></a>
    </div>
    <div class="grid-4" style="gap:15px;">
        <?php foreach ($upcoming_holidays as $h): ?>
        <div class="card-table" style="padding:15px; display:flex; align-items:center; gap:12px; border:1px solid #f0f0f0;">
            <div style="width:40px; height:40px; background:#e8f5e9; color:#1e8731; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.1rem; flex-shrink:0;">
                <i class="fas fa-calendar-day"></i>
            </div>
            <div style="overflow:hidden;">
                <div style="font-weight:700; font-size:0.85rem; color:#333; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= sanitize($h['name']) ?></div>
                <div style="font-size:0.75rem; color:#888;"><?= date('d M (D)', strtotime($h['date'])) ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- My OKR Progress -->
<?php
$okr_stmt = $pdo->prepare("
    SELECT 
        o.title,
        (SELECT COUNT(*) FROM key_results kr WHERE kr.objective_id = o.id) AS total_kr,
        (SELECT COUNT(*) FROM key_results kr WHERE kr.objective_id = o.id AND kr.status = 'completed') AS completed_kr
    FROM objectives o
    WHERE o.assigned_to = ?
    ORDER BY o.created_at DESC
    LIMIT 2
");
$okr_stmt->execute([$emp_id]);
$my_okrs = $okr_stmt->fetchAll();

if (!empty($my_okrs)): ?>
<div style="margin-bottom: 25px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <h3 style="font-size:1rem; font-weight:600; color:#422b22; margin:0;"><i class="fas fa-bullseye" style="color:var(--primary-green);"></i> Active OKRs</h3>
        <a href="<?= url('modules/okr/employee/my_objectives.php') ?>" style="font-size:0.85rem; color:var(--primary-green); text-decoration:none;">View All <i class="fas fa-arrow-right"></i></a>
    </div>
    <div class="grid-2">
        <?php foreach ($my_okrs as $o): 
            $total = intval($o['total_kr']);
            $done = intval($o['completed_kr']);
            $pct = $total > 0 ? round(($done / $total) * 100) : 0;
        ?>
        <div class="card-table" style="padding:15px 20px;">
            <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                <span style="font-weight:600; font-size:0.9rem; color:#333;"><?= sanitize($o['title']) ?></span>
                <span style="font-weight:700; color:var(--primary-green); font-size:0.9rem;"><?= $pct ?>%</span>
            </div>
            <div style="height:6px; background:#f0f0f0; border-radius:10px; overflow:hidden; margin-bottom:8px;">
                <div style="height:100%; width:<?= $pct ?>%; background:linear-gradient(90deg, #1e8731, #2ecc71); border-radius:10px; transition:width 0.4s;"></div>
            </div>
            <div style="font-size:0.75rem; color:#888;">
                <?= $done ?> of <?= $total ?> key results completed
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Redesigned Profile Card -->
<div class="card-table" style="overflow: hidden; margin-bottom: 25px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.08);">
    <!-- Profile Header Background -->
    <div style="height: 120px; background: linear-gradient(135deg, #1e8731, #2ecc71); position: relative;">
        <div style="position: absolute; bottom: -45px; left: 30px; border: 5px solid #fff; border-radius: 50%; box-shadow: 0 8px 20px rgba(0,0,0,0.15); overflow: hidden; background: #fff;">
             <img src="https://ui-avatars.com/api/?name=<?= urlencode($employee['first_name'].' '.$employee['last_name']) ?>&background=1e8731&color=fff&size=100" 
                  style="width:100px; height:100px; display: block;" alt="avatar">
        </div>
    </div>
    
    <!-- Profile Content -->
    <div style="padding: 60px 30px 30px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 20px;">
            <div>
                <h2 style="font-size: 1.8rem; font-weight: 800; color: #2d3436; margin-bottom: 5px; font-family: 'Outfit', sans-serif;">
                    <?= sanitize($employee['first_name'] . ' ' . $employee['last_name']) ?>
                </h2>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 1rem; color: #636e72; font-weight: 500;"><?= sanitize($employee['desig_name'] ?? 'Employee') ?></span>
                    <span style="width: 5px; height: 5px; background: #ddd; border-radius: 50%;"></span>
                    <span style="font-size: 0.9rem; color: #1e8731; font-weight: 600;"><?= sanitize($employee['dept_name'] ?? 'General') ?></span>
                </div>
            </div>
            <div style="text-align: right;">
                 <span class="badge badge-present" style="padding: 10px 20px; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 8px; border-radius: 12px; box-shadow: 0 5px 15px rgba(30,135,49,0.2);">
                    <i class="fas fa-shield-check"></i> <?= $employee['status'] ?? 'Active' ?> Account
                 </span>
            </div>
        </div>
        
        <div style="height: 1px; background: linear-gradient(90deg, #eee, transparent); margin: 30px 0;"></div>
        
        <div class="grid-4" style="gap: 15px;">
            <div class="profile-info-item">
                <i class="fas fa-id-badge"></i>
                <div>
                    <label>Employee ID</label>
                    <span><?= sanitize($employee['emp_id']) ?></span>
                </div>
            </div>
            <div class="profile-info-item">
                <i class="fas fa-envelope"></i>
                <div>
                    <label>Work Email</label>
                    <span><?= sanitize($employee['email']) ?></span>
                </div>
            </div>
            <div class="profile-info-item">
                <i class="fas fa-phone-alt"></i>
                <div>
                    <label>Phone Number</label>
                    <span><?= sanitize($employee['phone'] ?? '—') ?></span>
                </div>
            </div>
            <div class="profile-info-item">
                <i class="fas fa-calendar-day"></i>
                <div>
                    <label>Joined Date</label>
                    <span><?= $employee['join_date'] ? date('d M Y', strtotime($employee['join_date'])) : '—' ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.profile-info-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px;
    background: #fcfdfc;
    border-radius: 14px;
    border: 1px solid #f0f0f0;
    transition: all 0.3s ease;
}
.profile-info-item:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.04);
    border-color: #1e8731;
    background: #fff;
}
.profile-info-item i {
    font-size: 1.1rem;
    color: #1e8731;
    width: 42px;
    height: 42px;
    background: #e8f5e9;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    flex-shrink: 0;
}
.profile-info-item label {
    display: block;
    font-size: 0.7rem;
    color: #888;
    text-transform: uppercase;
    font-weight: 700;
    letter-spacing: 0.8px;
    margin-bottom: 3px;
}
.profile-info-item span {
    display: block;
    font-size: 0.88rem;
    color: #333;
    font-weight: 600;
    word-break: break-all;
}
</style>

<!-- Bottom Row: Announcements (left) | Meetings (right) -->
<div class="grid-2">
    <!-- Announcements - Bottom Left -->
    <div class="card-table" style="padding:25px;">
        <h3 style="font-size:1rem; font-weight:600; color:#422b22; margin-bottom:15px;"><i class="fas fa-bullhorn" style="color: #f57c00;"></i> Official Announcements</h3>
        <div style="max-height: 400px; overflow-y: auto; padding-right: 10px;">
            <?php if(empty($announcements)): ?>
                <p style="color: #999; text-align: center;">No announcements yet.</p>
            <?php endif; ?>
            <?php foreach($announcements as $ann): ?>
                <div style="padding: 15px; background: #fdfaf6; border-left: 4px solid #f57c00; border-radius: 6px; margin-bottom: 15px;">
                    <h4 style="margin: 0 0 5px 0; color: #333;"><?= sanitize($ann['title']) ?></h4>
                    <p style="margin: 0; font-size: 0.9rem; color: #555;"><?= nl2br(sanitize($ann['message'])) ?></p>
                    <small style="color: #999; display: block; margin-top: 8px;"><i class="fas fa-clock"></i> <?= date('d M Y, h:i A', strtotime($ann['created_at'])) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Meetings - Bottom Right -->
    <div class="card-table" style="padding:25px;">
        <h3 style="font-size:1rem; font-weight:600; color:#422b22; margin-bottom:15px;"><i class="fas fa-video" style="color: #1565c0;"></i> Meeting Links</h3>
        <form method="POST" style="margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #eee;">
            <input type="hidden" name="action" value="post_meeting">
            <div style="display:flex; flex-direction:column; gap:10px;">
                <input type="text" name="title" placeholder="Meeting Title / Topic" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
                <div style="display:flex; gap:10px;">
                    <input type="url" name="meeting_link" placeholder="https://zoom.us/j/..." required style="flex:1; padding:10px; border:1px solid #ddd; border-radius:6px;">
                    <button type="submit" style="background:#1565c0; color:#fff; padding:10px 16px; border:none; border-radius:6px; cursor:pointer; white-space:nowrap;">Share</button>
                </div>
            </div>
        </form>
        <div style="max-height: 400px; overflow-y: auto; padding-right: 10px;">
            <?php if(empty($meetings)): ?>
                <p style="color: #999; text-align: center;">No meeting links shared yet.</p>
            <?php endif; ?>
            <?php foreach($meetings as $meet): 
                $is_my_meeting = ($meet['posted_by_type'] === 'Employee' && $meet['posted_by_id'] == $_SESSION['emp_id']);
            ?>
                <div style="padding: 15px; background: #f3f8ff; border-left: 4px solid #1565c0; border-radius: 6px; margin-bottom: 15px; position:relative;">
                    <?php if($is_my_meeting): ?>
                    <form method="POST" style="position: absolute; top: 10px; right: 10px;" onsubmit="return confirm('Delete your meeting link?');">
                        <input type="hidden" name="action" value="delete_meeting">
                        <input type="hidden" name="id" value="<?= $meet['id'] ?>">
                        <button type="submit" style="background: none; border: none; color: #d32f2f; cursor: pointer; padding: 5px;"><i class="fas fa-trash"></i></button>
                    </form>
                    <?php endif; ?>
                    <div style="padding-right: <?= $is_my_meeting ? '30px' : '0' ?>;">
                        <h4 style="margin: 0 0 5px 0; color: #333;"><?= sanitize($meet['title']) ?></h4>
                        <p style="margin: 0 0 8px 0; font-size: 0.8rem; color: #666;">
                            Shared by: <span class="badge" style="background: #e0e0e0; color: #333;"><?= sanitize($meet['posted_by_type']) ?> <?= $is_my_meeting ? '(You)' : '' ?></span>
                        </p>
                        <a href="<?= sanitize($meet['meeting_link']) ?>" target="_blank" class="btn btn-outline" style="padding: 5px 12px; font-size: 0.85rem; background: #1565c0; color: #fff; border: none; display:inline-block;">Join Meeting</a>
                    </div>
                    <small style="color: #999; display: block; margin-top: 10px;"><i class="fas fa-clock"></i> <?= date('d M Y, h:i A', strtotime($meet['created_at'])) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

</div>
<?php include_once '../includes/footer.php'; ?>
