<?php
// admin/dashboard.php - Admin Dashboard
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../models/Asset.php';
requireAdmin();

// Handle Form Submissions for Announcements and Meetings
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'post_announcement') {
            $stmt = $pdo->prepare("INSERT INTO announcements (title, message) VALUES (?, ?)");
            if ($stmt->execute([trim($_POST['title']), trim($_POST['message'])])) {
                // Notify all active employees
                $employees = $pdo->query("SELECT id FROM employees WHERE status = 'Active'")->fetchAll();
                foreach ($employees as $emp) {
                    createNotification(
                        $emp['id'], 
                        'Employee', 
                        'New Announcement', 
                        sanitize($_POST['title']),
                        'employee/dashboard'
                    );
                }
            }
            redirect('admin/dashboard.php');
        } elseif ($_POST['action'] === 'post_meeting') {
            $stmt = $pdo->prepare("INSERT INTO meetings (title, meeting_link, posted_by_type, posted_by_id) VALUES (?, ?, 'Admin', ?)");
            $stmt->execute([trim($_POST['title']), trim($_POST['meeting_link']), $_SESSION['admin_id']]);
            redirect('admin/dashboard.php');
        } elseif ($_POST['action'] === 'delete_announcement') {
            $stmt = $pdo->prepare("DELETE FROM announcements WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            redirect('admin/dashboard.php');
        } elseif ($_POST['action'] === 'delete_meeting') {
            $stmt = $pdo->prepare("DELETE FROM meetings WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            redirect('admin/dashboard.php');
        }
    }
}

// Fetch dashboard statistics
$total_employees = $pdo->query("SELECT COUNT(*) FROM employees WHERE status='Active'")->fetchColumn();
$present_today  = $pdo->query("SELECT COUNT(*) FROM attendance WHERE date=CURDATE() AND status='Present'")->fetchColumn();
$on_leave       = $pdo->query("SELECT COUNT(*) FROM leaves WHERE status='Approved' AND CURDATE() BETWEEN start_date AND end_date")->fetchColumn();
$absent_today   = $total_employees - $present_today - $on_leave;
$absent_today   = max(0, $absent_today);

// Fetch Announcements
$announcements = $pdo->query("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Fetch Meetings
$meetings = $pdo->query("SELECT * FROM meetings ORDER BY created_at DESC LIMIT 5")->fetchAll();
$recent_leaves = $pdo->query("
    SELECT l.*, e.first_name, e.last_name, e.emp_id, d.name as dept_name
    FROM leaves l
    JOIN employees e ON l.emp_id_fk = e.id
    LEFT JOIN departments d ON e.dept_id = d.id
    ORDER BY l.created_at DESC
    LIMIT 5
")->fetchAll();

// Recent employees
$recent_employees = $pdo->query("
    SELECT e.*, d.name as dept_name, des.name as desig_name
    FROM employees e
    LEFT JOIN departments d ON e.dept_id = d.id
    LEFT JOIN designations des ON e.desig_id = des.id
    ORDER BY e.created_at DESC
    LIMIT 5
")->fetchAll();

// Monthly attendance chart data
$chart_data = $pdo->query("
    SELECT date, COUNT(*) as count FROM attendance 
    WHERE MONTH(date) = MONTH(CURDATE()) AND status='Present'
    GROUP BY date ORDER BY date
")->fetchAll();

$chart_labels = json_encode(array_column($chart_data, 'date'));
$chart_values = json_encode(array_column($chart_data, 'count'));

// Fetch Asset Stats
$assetModel = new Asset($pdo);
$asset_stats = $assetModel->getStats();

include_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1>Dashboard</h1>
        <p style="color:#888; margin-top:5px; font-size:0.9rem;">Welcome back, <strong><?= sanitize(getAdminData()['full_name'] ?? 'Admin') ?></strong>!</p>
    </div>
    <p style="color:#888; font-size:0.9rem;"><i class="fas fa-calendar"></i> <?= date('l, d M Y') ?></p>
</div>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-info">
            <h3>Total Employees</h3>
            <p><?= $total_employees ?></p>
        </div>
        <div class="stat-icon" style="background:#e8f5e9; color:#1e8731;">
            <i class="fas fa-users"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Present Today</h3>
            <p><?= $present_today ?></p>
        </div>
        <div class="stat-icon" style="background:#e3f2fd; color:#1565c0;">
            <i class="fas fa-user-check"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>On Leave</h3>
            <p><?= $on_leave ?></p>
        </div>
        <div class="stat-icon" style="background:#fff8e1; color:#f57f17;">
            <i class="fas fa-plane-departure"></i>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Absent Today</h3>
            <p><?= $absent_today ?></p>
        </div>
        <div class="stat-icon" style="background:#fce4ec; color:#c62828;">
            <i class="fas fa-user-xmark"></i>
        </div>
    </div>
</div>

<div class="table-header" style="padding: 20px 0 10px 0; margin-bottom: 5px;">
    <h3 style="font-size: 1rem; font-weight: 700; color: var(--primary-green); text-transform: uppercase; letter-spacing: 1px;">
        <i class="fas fa-boxes-stacked"></i> Asset Management Overview
    </h3>
</div>

<!-- Asset Stats Cards -->
<div class="stats-grid">
    <div class="stat-card" style="border-bottom: 3px solid #7b1fa2;">
        <div class="stat-info">
            <h3>Total Inventory</h3>
            <p><?= $asset_stats['total'] ?></p>
        </div>
        <div class="stat-icon" style="background:#f3e5f5; color:#7b1fa2;">
            <i class="fas fa-laptop"></i>
        </div>
    </div>
    <div class="stat-card" style="border-bottom: 3px solid #ef6c00;">
        <div class="stat-info">
            <h3>Assigned Assets</h3>
            <p><?= $asset_stats['assigned'] ?></p>
        </div>
        <div class="stat-icon" style="background:#fff3e0; color:#ef6c00;">
            <i class="fas fa-user-tag"></i>
        </div>
    </div>
</div>

<!-- Charts + Recent Employees -->
<div class="grid-2" style="margin-bottom:20px;">
    <!-- Attendance Chart -->
    <div class="card-table">
        <div class="table-header">
            <h3 style="font-size:1rem; font-weight:600; color:#422b22;">Monthly Attendance Overview</h3>
        </div>
        <div style="padding:20px; position: relative; height: 300px;">
            <canvas id="attendanceChart"></canvas>
        </div>
    </div>

    <!-- Dept Distribution -->
    <div class="card-table">
        <div class="table-header">
            <h3 style="font-size:1rem; font-weight:600; color:#422b22;">Department Headcount</h3>
        </div>
        <div style="padding:20px; position: relative; height: 300px;">
            <canvas id="deptChart"></canvas>
        </div>
    </div>
</div>

<!-- Announcements + Meetings -->
<style>
    .hub-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
    @media (max-width: 992px) { .hub-grid { grid-template-columns: 1fr; } }
    .hub-card { background: #fff; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); padding: 25px; }
    .hub-card-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #f0f0f0; }
    .hub-card-header h3 { display: flex; align-items: center; gap: 10px; color: #422b22; margin: 0; }
    /* Scrollbar Styling */
    .hub-scroll-area {
        max-height: 430px;
        overflow-y: auto;
        padding-right: 8px;
    }
    .hub-scroll-area::-webkit-scrollbar { width: 6px; }
    .hub-scroll-area::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
    .hub-scroll-area::-webkit-scrollbar-thumb { background: #c1c1c1; border-radius: 10px; }
    .hub-scroll-area::-webkit-scrollbar-thumb:hover { background: #a8a8a8; }

    /* Item Styles & Hover Effects */
    .announcement-item { padding: 18px; background: #fff; border: 1px solid #eee; border-left: 4px solid #f57c00; border-radius: 10px; margin-bottom: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.02); transition: all 0.3s ease; }
    .announcement-item:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(245,124,0,0.1); border-color: #ffe0b2; }
    .meeting-item { padding: 18px; background: #fff; border: 1px solid #eee; border-left: 4px solid #1565c0; border-radius: 10px; margin-bottom: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.02); transition: all 0.3s ease; }
    .meeting-item:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(21,101,192,0.1); border-color: #bbdefb; }

    /* Add Button */
    .btn-add-modal { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border: none; border-radius: 8px; font-size: 0.85rem; font-weight: 600; cursor: pointer; transition: all 0.2s ease; }
    .btn-add-ann  { background: linear-gradient(135deg, #f57c00, #ff9800); color: #fff; }
    .btn-add-ann:hover  { background: linear-gradient(135deg, #e65100, #f57c00); transform: translateY(-1px); box-shadow: 0 4px 12px rgba(245,124,0,0.4); }
    .btn-add-meet { background: linear-gradient(135deg, #1565c0, #1976d2); color: #fff; }
    .btn-add-meet:hover { background: linear-gradient(135deg, #0d47a1, #1565c0); transform: translateY(-1px); box-shadow: 0 4px 12px rgba(21,101,192,0.4); }

    /* Modal Overlay */
    .hrm-modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center; }
    .hrm-modal-overlay.active { display: flex; }
    .hrm-modal { background: #fff; border-radius: 16px; width: 100%; max-width: 500px; margin: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.2); overflow: hidden; animation: modalSlideIn 0.3s ease; }
    @keyframes modalSlideIn { from { opacity:0; transform: translateY(-30px) scale(0.97); } to { opacity:1; transform: translateY(0) scale(1); } }
    .hrm-modal-header { padding: 20px 25px; display: flex; align-items: center; justify-content: space-between; }
    .hrm-modal-header.ann  { background: linear-gradient(135deg, #fff3e0, #ffe0b2); }
    .hrm-modal-header.meet { background: linear-gradient(135deg, #e3f2fd, #bbdefb); }
    .hrm-modal-header h4 { margin: 0; font-size: 1.1rem; font-weight: 700; display: flex; align-items: center; gap: 10px; }
    .hrm-modal-header.ann  h4 { color: #e65100; }
    .hrm-modal-header.meet h4 { color: #0d47a1; }
    .modal-close-btn { background: none; border: none; font-size: 1.3rem; cursor: pointer; color: #888; line-height: 1; padding: 4px 8px; border-radius: 6px; transition: background 0.2s; }
    .modal-close-btn:hover { background: rgba(0,0,0,0.1); color: #333; }
    .hrm-modal-body { padding: 25px; }
    .hrm-modal-body .form-group { margin-bottom: 15px; }
    .hrm-modal-body .form-group label { display: block; font-size: 0.85rem; font-weight: 600; color: #555; margin-bottom: 6px; }
    .hrm-modal-body .form-group input,
    .hrm-modal-body .form-group textarea { width: 100%; padding: 10px 14px; border: 1.5px solid #e0e0e0; border-radius: 8px; font-size: 0.9rem; box-sizing: border-box; transition: border-color 0.2s; }
    .hrm-modal-body .form-group input:focus,
    .hrm-modal-body .form-group textarea:focus { outline: none; border-color: #1e8731; }
    .hrm-modal-body .form-group textarea { resize: vertical; }
    .hrm-modal-footer { padding: 15px 25px; background: #fafafa; border-top: 1px solid #eee; display: flex; gap: 10px; justify-content: flex-end; }
    .btn-modal-cancel { padding: 9px 20px; border: 1.5px solid #ddd; background: #fff; border-radius: 8px; cursor: pointer; font-weight: 600; color: #666; transition: all 0.2s; }
    .btn-modal-cancel:hover { background: #f5f5f5; }
    .btn-modal-submit { padding: 9px 22px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; color: #fff; transition: all 0.2s; }
    .btn-modal-submit.ann  { background: linear-gradient(135deg, #f57c00, #ff9800); }
    .btn-modal-submit.ann:hover  { background: linear-gradient(135deg, #e65100, #f57c00); }
    .btn-modal-submit.meet { background: linear-gradient(135deg, #1565c0, #1976d2); }
    .btn-modal-submit.meet:hover { background: linear-gradient(135deg, #0d47a1, #1565c0); }
</style>

<div class="hub-grid">
    <!-- Announcements Section -->
    <div class="hub-card">
        <div class="hub-card-header">
            <h3><i class="fas fa-bullhorn" style="color: #f57c00;"></i> Announcements</h3>
            <button class="btn-add-modal btn-add-ann" onclick="openModal('announcementModal')">
                <i class="fas fa-plus"></i> Add Announcement
            </button>
        </div>
        <div class="hub-scroll-area">
            <?php if(empty($announcements)): ?>
                <div style="text-align:center; padding: 40px 20px; color:#bbb;">
                    <i class="fas fa-bullhorn" style="font-size:2.5rem; margin-bottom:10px; display:block;"></i>
                    <p style="margin:0; font-size:0.9rem;">No announcements yet.<br>Click <strong>Add Announcement</strong> to get started.</p>
                </div>
            <?php endif; ?>
            <?php foreach($announcements as $ann): ?>
                <div class="announcement-item" style="position: relative;">
                    <form method="POST" style="position: absolute; top: 12px; right: 12px;" onsubmit="return confirm('Delete this announcement?');">
                        <input type="hidden" name="action" value="delete_announcement">
                        <input type="hidden" name="id" value="<?= $ann['id'] ?>">
                        <button type="submit" style="background: none; border: none; color: #d32f2f; cursor: pointer; padding: 4px 6px;"><i class="fas fa-trash-alt"></i></button>
                    </form>
                    <h4 style="margin: 0 0 5px 0; color: #333; padding-right: 35px;"><?= sanitize($ann['title']) ?></h4>
                    <p style="margin: 0; font-size: 0.88rem; color: #555; line-height:1.5;"><?= nl2br(sanitize($ann['message'])) ?></p>
                    <small style="color: #bbb; display: block; margin-top: 8px;"><i class="fas fa-clock"></i> <?= date('d M Y, h:i A', strtotime($ann['created_at'])) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Meetings Section -->
    <div class="hub-card">
        <div class="hub-card-header">
            <h3><i class="fas fa-video" style="color: #1565c0;"></i> Meeting Links</h3>
            <button class="btn-add-modal btn-add-meet" onclick="openModal('meetingModal')">
                <i class="fas fa-plus"></i> Add Meeting
            </button>
        </div>
        <div class="hub-scroll-area">
            <?php if(empty($meetings)): ?>
                <div style="text-align:center; padding: 40px 20px; color:#bbb;">
                    <i class="fas fa-video" style="font-size:2.5rem; margin-bottom:10px; display:block;"></i>
                    <p style="margin:0; font-size:0.9rem;">No meeting links shared yet.<br>Click <strong>Add Meeting</strong> to get started.</p>
                </div>
            <?php endif; ?>
            <?php foreach($meetings as $meet): ?>
                <div class="meeting-item" style="position: relative;">
                    <form method="POST" style="position: absolute; top: 12px; right: 12px;" onsubmit="return confirm('Delete this meeting link?');">
                        <input type="hidden" name="action" value="delete_meeting">
                        <input type="hidden" name="id" value="<?= $meet['id'] ?>">
                        <button type="submit" style="background: none; border: none; color: #d32f2f; cursor: pointer; padding: 4px 6px;"><i class="fas fa-trash-alt"></i></button>
                    </form>
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; padding-right: 38px;">
                        <div>
                            <h4 style="margin: 0 0 5px 0; color: #333;"><?= sanitize($meet['title']) ?></h4>
                            <p style="margin: 0; font-size: 0.8rem; color: #888;">
                                Shared by: <span style="background:#e3f2fd; color:#1565c0; padding:2px 8px; border-radius:10px; font-size:0.78rem; font-weight:600;"><?= sanitize($meet['posted_by_type']) ?></span>
                            </p>
                        </div>
                        <a href="<?= sanitize($meet['meeting_link']) ?>" target="_blank" style="padding: 6px 14px; font-size: 0.82rem; background: linear-gradient(135deg,#1565c0,#1976d2); color: #fff; border-radius:7px; text-decoration:none; font-weight:600; white-space:nowrap;">Join</a>
                    </div>
                    <small style="color: #bbb; display: block; margin-top: 8px;"><i class="fas fa-clock"></i> <?= date('d M Y, h:i A', strtotime($meet['created_at'])) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- ===== ANNOUNCEMENT MODAL ===== -->
<div class="hrm-modal-overlay" id="announcementModal" onclick="closeModalOnOverlay(event, 'announcementModal')">
    <div class="hrm-modal">
        <div class="hrm-modal-header ann">
            <h4><i class="fas fa-bullhorn"></i> New Announcement</h4>
            <button class="modal-close-btn" onclick="closeModal('announcementModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="post_announcement">
            <div class="hrm-modal-body">
                <div class="form-group">
                    <label>Announcement Title <span style="color:#d32f2f;">*</span></label>
                    <input type="text" name="title" placeholder="e.g. Office closed on Friday" required autofocus>
                </div>
                <div class="form-group">
                    <label>Message <span style="color:#d32f2f;">*</span></label>
                    <textarea name="message" rows="4" placeholder="Write your announcement details here..." required></textarea>
                </div>
            </div>
            <div class="hrm-modal-footer">
                <button type="button" class="btn-modal-cancel" onclick="closeModal('announcementModal')">Cancel</button>
                <button type="submit" class="btn-modal-submit ann"><i class="fas fa-bullhorn"></i> Post Announcement</button>
            </div>
        </form>
    </div>
</div>

<!-- ===== MEETING MODAL ===== -->
<div class="hrm-modal-overlay" id="meetingModal" onclick="closeModalOnOverlay(event, 'meetingModal')">
    <div class="hrm-modal">
        <div class="hrm-modal-header meet">
            <h4><i class="fas fa-video"></i> Share Meeting Link</h4>
            <button class="modal-close-btn" onclick="closeModal('meetingModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="post_meeting">
            <div class="hrm-modal-body">
                <div class="form-group">
                    <label>Meeting Title / Topic <span style="color:#d32f2f;">*</span></label>
                    <input type="text" name="title" placeholder="e.g. Weekly Team Sync" required>
                </div>
                <div class="form-group">
                    <label>Meeting Link <span style="color:#d32f2f;">*</span></label>
                    <input type="url" name="meeting_link" placeholder="https://zoom.us/j/... or meet.google.com/..." required>
                </div>
            </div>
            <div class="hrm-modal-footer">
                <button type="button" class="btn-modal-cancel" onclick="closeModal('meetingModal')">Cancel</button>
                <button type="submit" class="btn-modal-submit meet"><i class="fas fa-share-alt"></i> Share Link</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id) {
        document.getElementById(id).classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    function closeModal(id) {
        document.getElementById(id).classList.remove('active');
        document.body.style.overflow = '';
    }
    function closeModalOnOverlay(e, id) {
        if (e.target === document.getElementById(id)) closeModal(id);
    }
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.hrm-modal-overlay.active').forEach(m => {
                m.classList.remove('active');
                document.body.style.overflow = '';
            });
        }
    });
</script>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Attendance Line Chart
const ctx1 = document.getElementById('attendanceChart').getContext('2d');
new Chart(ctx1, {
    type: 'line',
    data: {
        labels: <?= $chart_labels ?>,
        datasets: [{
            label: 'Present',
            data: <?= $chart_values ?>,
            borderColor: '#1e8731',
            backgroundColor: 'rgba(30, 135, 49, 0.1)',
            borderWidth: 2.5,
            tension: 0.4,
            fill: true,
            pointBackgroundColor: '#1e8731',
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false } },
            y: { beginAtZero: true, grid: { color: '#f0f0f0' } }
        }
    }
});

// Dept Doughnut Chart
const ctx2 = document.getElementById('deptChart').getContext('2d');
fetch(ajaxUrl('ajax/charts.php?type=dept'))
    .then(r => r.json())
    .then(data => {
        new Chart(ctx2, {
            type: 'doughnut',
            data: {
                labels: data.labels,
                datasets: [{ data: data.values, backgroundColor: ['#1e8731','#0a0909','#28a745','#1a1a1a','#81c784'], borderWidth: 0 }]
            },
            options: { 
                responsive: true, 
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }, 
                cutout: '65%' 
            }
        });
    });
</script>

<?php include_once '../includes/footer.php'; ?>
