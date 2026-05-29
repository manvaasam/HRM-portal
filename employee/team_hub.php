<?php
// employee/team_hub.php - Live Team Directory
require_once '../includes/db.php';
require_once '../includes/auth.php';

if (!isAdminLoggedIn() && !isEmployeeLoggedIn()) {
    redirect('admin/login');
}

// Fetch all active employees and their live status
$stmt = $pdo->query("
    SELECT e.id, e.first_name, e.last_name, e.current_status, d.name as dept_name, des.name as desig_name, e.last_active
    FROM employees e
    LEFT JOIN departments d ON e.dept_id = d.id
    LEFT JOIN designations des ON e.desig_id = des.id
    WHERE e.status = 'Active'
    ORDER BY e.current_status ASC, e.first_name ASC
");
$team = $stmt->fetchAll();

include_once '../includes/header.php';
?>

<div class="page-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:15px;">
    <div>
        <h1>Team Hub</h1>
        <p style="color:#888; margin-top:5px; font-size:0.9rem;">Real-time visibility of your colleagues</p>
    </div>
    <div class="status-filters" style="display:flex; gap:10px; flex-wrap:wrap;">
        <button class="filter-btn active" data-filter="all" onclick="filterTeam('all')">All</button>
        <button class="filter-btn" data-filter="Active" onclick="filterTeam('Active')" style="--btn-color: #2ecc71;">Active</button>
        <button class="filter-btn" data-filter="Away" onclick="filterTeam('Away')" style="--btn-color: #f1c40f;">Away</button>
        <button class="filter-btn" data-filter="In-Meeting" onclick="filterTeam('In-Meeting')" style="--btn-color: #9b59b6;">Meeting</button>
        <button class="filter-btn" data-filter="Offline" onclick="filterTeam('Offline')" style="--btn-color: #95a5a6;">Offline</button>
    </div>
</div>

<style>
.filter-btn {
    padding: 8px 18px;
    border-radius: 50px;
    border: 1.5px solid #eee;
    background: white;
    color: #666;
    font-size: 0.85rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}
.filter-btn:hover {
    border-color: var(--btn-color, #1e8731);
    color: var(--btn-color, #1e8731);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}
.filter-btn.active {
    background: var(--btn-color, #1e8731);
    border-color: var(--btn-color, #1e8731);
    color: white;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}
</style>

<script>
function filterTeam(status) {
    $('.filter-btn').removeClass('active');
    $(`.filter-btn[data-filter="${status}"]`).addClass('active');
    
    if (status === 'all') {
        $('.team-member-card').fadeIn(300);
    } else {
        $('.team-member-card').hide();
        $(`.team-member-card[data-status="${status}"]`).fadeIn(300);
    }
}
</script>

<div class="grid-4">
    <?php foreach ($team as $member): ?>
    <?php 
        $status = (!empty($member['current_status'])) ? $member['current_status'] : 'Offline';
        $status_class = str_replace(' ', '-', $status);
        $name = sanitize($member['first_name'] . ' ' . $member['last_name']);
    ?>
    <div class="card-table team-member-card" data-status="<?= $status_class ?>" style="padding: 20px; text-align: center; transition: transform 0.3s ease; position: relative; overflow: hidden;">
        <!-- Status Banner -->
        <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%;" class="bg-<?= $status_class ?>"></div>
        
        <div style="position: relative; display: inline-block; margin-bottom: 15px;">
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($name) ?>&background=f0f0f0&color=333&size=80&bold=true" 
                 style="width: 80px; height: 80px; border-radius: 50%; border: 3px solid #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
            <span class="status-indicator bg-<?= $status_class ?>" 
                  style="position: absolute; bottom: 5px; right: 5px; width: 15px; height: 15px; border: 3px solid #fff; box-shadow: 0 2px 5px rgba(0,0,0,0.2);"></span>
        </div>

        <h3 style="font-size: 1.05rem; font-weight: 700; color: #422b22; margin-bottom: 5px;"><?= $name ?></h3>
        <p style="font-size: 0.8rem; color: #888; margin-bottom: 12px;"><?= sanitize($member['desig_name'] ?? 'Team Member') ?></p>
        
        <div class="status-badge status-<?= $status_class ?>" style="display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; background: rgba(0,0,0,0.03); color: inherit;">
            <i class="fas <?= $status === 'Active' ? 'fa-check-circle' : ($status === 'Away' ? 'fa-clock' : ($status === 'In Meeting' ? 'fa-video' : 'fa-moon')) ?>" style="margin-right: 4px;"></i>
            <?= $status ?>
        </div>

        <div style="margin-top: 15px; font-size: 0.7rem; color: #aaa; margin-bottom: 15px;">
            <?php 
            if ($status === 'Active') {
                echo '<span style="color: #2ecc71; font-weight: 600;"><i class="fas fa-circle" style="font-size: 0.5rem; margin-right: 4px;"></i>Active Now</span>';
            } else if ($member['last_active']) {
                $last_active = strtotime($member['last_active']);
                $diff = time() - $last_active;
                if ($diff < 60) {
                    echo 'Active just now';
                } elseif ($diff < 3600) {
                    echo 'Active ' . floor($diff / 60) . 'm ago';
                } elseif ($diff < 86400) {
                    echo 'Active ' . floor($diff / 3600) . 'h ago';
                } else {
                    echo 'Last seen: ' . date('d M', $last_active);
                }
            } else {
                echo 'Offline';
            }
            ?>
        </div>

        <a href="<?= url('modules/chat/employee/index.php') ?>?user_id=<?= $member['id'] ?>" class="btn-chat-hub" style="display: flex; align-items: center; justify-content: center; gap: 8px; padding: 8px 0; background: #f0f7ff; color: #1565c0; border-radius: 8px; text-decoration: none; font-size: 0.8rem; font-weight: 700; transition: all 0.3s ease; border: 1px solid #d0e3ff; width: 100%;">
            <i class="fas fa-comment-alt"></i>
            <span>Chat Now</span>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<style>
.btn-chat-hub:hover {
    background: #1565c0;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(21, 101, 192, 0.2);
}
</style>

<style>
.grid-4 {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 20px;
}
.card-table:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.1) !important;
}

.bg-Active { background: #2ecc71 !important; box-shadow: 0 0 10px rgba(46, 204, 113, 0.4); }
.bg-Away { background: #f1c40f !important; box-shadow: 0 0 10px rgba(241, 196, 15, 0.4); }
.bg-In-Meeting { background: #9b59b6 !important; box-shadow: 0 0 10px rgba(155, 89, 182, 0.4); }
.bg-Offline { background: #95a5a6 !important; }

.status-Active { color: #27ae60 !important; }
.status-Away { color: #f39c12 !important; }
.status-In-Meeting { color: #8e44ad !important; }
.status-Offline { color: #7f8c8d !important; }
</style>

<?php include_once '../includes/footer.php'; ?>
