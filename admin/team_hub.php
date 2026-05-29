<?php
// admin/team_hub.php - Team Hub & Leaderboard
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'post_announcement') {
            $stmt = $pdo->prepare("INSERT INTO announcements (title, message) VALUES (?, ?)");
            $stmt->execute([trim($_POST['title']), trim($_POST['message'])]);
            redirect('admin/team_hub.php');
        } elseif ($_POST['action'] === 'post_meeting') {
            $stmt = $pdo->prepare("INSERT INTO meetings (title, meeting_link, posted_by_type, posted_by_id) VALUES (?, ?, 'Admin', ?)");
            $stmt->execute([trim($_POST['title']), trim($_POST['meeting_link']), $_SESSION['admin_id']]);
            redirect('admin/team_hub.php');
        } elseif ($_POST['action'] === 'delete_announcement') {
            $stmt = $pdo->prepare("DELETE FROM announcements WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            redirect('admin/team_hub.php');
        } elseif ($_POST['action'] === 'delete_meeting') {
            $stmt = $pdo->prepare("DELETE FROM meetings WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            redirect('admin/team_hub.php');
        }
    }
}

// Fetch Announcements
$announcements = $pdo->query("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 10")->fetchAll();

// Fetch Meetings
$meetings = $pdo->query("SELECT * FROM meetings ORDER BY created_at DESC LIMIT 10")->fetchAll();

// Fetch Total Login Hours Leaderboard
$leaderboard = $pdo->query("
    SELECT e.id, e.first_name, e.last_name, e.emp_id, 
           SUM(TIMESTAMPDIFF(SECOND, a.clock_in, a.clock_out)) as total_seconds
    FROM attendance a
    JOIN employees e ON a.emp_id_fk = e.id
    WHERE a.status = 'Present' AND a.clock_in IS NOT NULL AND a.clock_out IS NOT NULL
    GROUP BY e.id
    ORDER BY total_seconds DESC
")->fetchAll();

include_once '../includes/header.php';
?>

<style>
    .hub-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px; }
    .hub-card { background: #fff; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); padding: 25px; }
    .hub-card h3 { display: flex; align-items: center; gap: 10px; color: #422b22; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #f0f0f0; }
    .announcement-item { padding: 15px; background: #fdfaf6; border-left: 4px solid #f57c00; border-radius: 6px; margin-bottom: 15px; }
    .meeting-item { padding: 15px; background: #f3f8ff; border-left: 4px solid #1565c0; border-radius: 6px; margin-bottom: 15px; }
    .leaderboard-item { display: flex; align-items: center; justify-content: space-between; padding: 12px; border-bottom: 1px solid #eee; }
    .leaderboard-item:last-child { border-bottom: none; }
    .rank-badge { width: 30px; height: 30px; border-radius: 50%; background: #1e8731; color: white; display: flex; align-items: center; justify-content: center; font-weight: bold; }
    .rank-1 { background: #FFD700; color: #856404; }
    .rank-2 { background: #C0C0C0; color: #383d41; }
    .rank-3 { background: #CD7F32; color: #721c24; }
    
    .form-group input, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; margin-top: 5px; }
    .btn-submit { background: #1e8731; color: #fff; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; width: 100%; }
    .btn-submit:hover { background: #156624; }
</style>

<div class="page-header">
    <h1>Team Hub & Leaderboard</h1>
    <p style="color:#888;">Manage announcements, share meeting links, and view total working hours.</p>
</div>

<div class="hub-grid">
    <!-- Announcements Section -->
    <div class="hub-card">
        <h3><i class="fas fa-bullhorn" style="color: #f57c00;"></i> Announcements</h3>
        
        <form method="POST" style="margin-bottom: 25px; padding-bottom: 20px; border-bottom: 1px solid #eee;">
            <input type="hidden" name="action" value="post_announcement">
            <div class="form-group" style="margin-bottom: 10px;">
                <input type="text" name="title" placeholder="Announcement Title" required>
            </div>
            <div class="form-group" style="margin-bottom: 10px;">
                <textarea name="message" rows="3" placeholder="Write your announcement here..." required></textarea>
            </div>
            <button type="submit" class="btn-submit">Post Announcement</button>
        </form>

        <div style="max-height: 400px; overflow-y: auto; padding-right: 10px;">
            <?php if(empty($announcements)): ?>
                <p style="color: #999; text-align: center;">No announcements yet.</p>
            <?php endif; ?>
            <?php foreach($announcements as $ann): ?>
                <div class="announcement-item" style="position: relative;">
                    <form method="POST" style="position: absolute; top: 15px; right: 15px;" onsubmit="return confirm('Delete this announcement?');">
                        <input type="hidden" name="action" value="delete_announcement">
                        <input type="hidden" name="id" value="<?= $ann['id'] ?>">
                        <button type="submit" style="background: none; border: none; color: #d32f2f; cursor: pointer; padding: 5px;"><i class="fas fa-trash"></i></button>
                    </form>
                    <h4 style="margin: 0 0 5px 0; color: #333; padding-right: 30px;"><?= sanitize($ann['title']) ?></h4>
                    <p style="margin: 0; font-size: 0.9rem; color: #555;"><?= nl2br(sanitize($ann['message'])) ?></p>
                    <small style="color: #999; display: block; margin-top: 8px;"><i class="fas fa-clock"></i> <?= date('d M Y, h:i A', strtotime($ann['created_at'])) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Meetings Section -->
    <div class="hub-card">
        <h3><i class="fas fa-video" style="color: #1565c0;"></i> Meeting Links</h3>
        
        <form method="POST" style="margin-bottom: 25px; padding-bottom: 20px; border-bottom: 1px solid #eee;">
            <input type="hidden" name="action" value="post_meeting">
            <div class="form-group" style="margin-bottom: 10px;">
                <input type="text" name="title" placeholder="Meeting Title / Topic" required>
            </div>
            <div class="form-group" style="margin-bottom: 10px;">
                <input type="url" name="meeting_link" placeholder="https://zoom.us/j/..." required>
            </div>
            <button type="submit" class="btn-submit" style="background: #1565c0;">Share Meeting Link</button>
        </form>

        <div style="max-height: 400px; overflow-y: auto; padding-right: 10px;">
            <?php if(empty($meetings)): ?>
                <p style="color: #999; text-align: center;">No meeting links shared yet.</p>
            <?php endif; ?>
            <?php foreach($meetings as $meet): ?>
                <div class="meeting-item" style="position: relative;">
                    <form method="POST" style="position: absolute; top: 15px; right: 15px;" onsubmit="return confirm('Delete this meeting link?');">
                        <input type="hidden" name="action" value="delete_meeting">
                        <input type="hidden" name="id" value="<?= $meet['id'] ?>">
                        <button type="submit" style="background: none; border: none; color: #d32f2f; cursor: pointer; padding: 5px;"><i class="fas fa-trash"></i></button>
                    </form>
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; padding-right: 35px;">
                        <div>
                            <h4 style="margin: 0 0 5px 0; color: #333;"><?= sanitize($meet['title']) ?></h4>
                            <p style="margin: 0; font-size: 0.8rem; color: #666;">
                                Shared by: <span class="badge" style="background: #e0e0e0; color: #333;"><?= sanitize($meet['posted_by_type']) ?></span>
                            </p>
                        </div>
                        <a href="<?= sanitize($meet['meeting_link']) ?>" target="_blank" class="btn btn-outline" style="padding: 5px 12px; font-size: 0.85rem; background: #1565c0; color: #fff; border: none;">Join</a>
                    </div>
                    <small style="color: #999; display: block; margin-top: 8px;"><i class="fas fa-clock"></i> <?= date('d M Y, h:i A', strtotime($meet['created_at'])) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>



<?php include_once '../includes/footer.php'; ?>
